<?php
// 1. START OUTPUT BUFFERING (Crucial Fix)
// This catches any stray text/errors so they don't break the JSON
ob_start();

// 2. Safe Session Start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Error Configuration (Show errors internally, hide from output)
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {
    // 4. Include DB
    if (!file_exists('../db.php')) {
        throw new Exception("Database file '../db.php' not found.");
    }
    require_once '../db.php';

    if (!isset($pdo)) {
        throw new Exception("\$pdo variable not found in db.php");
    }

    // 5. Get User ID
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

    // 6. Get Search Parameters
    $q    = $_GET['q'] ?? '';
    $cat  = $_GET['category'] ?? '';
    $min  = $_GET['min'] ?? '';
    $max  = $_GET['max'] ?? '';
    $sort = $_GET['sort'] ?? 'newest';

    // 7. Build Query
    // We use COALESCE to return '0' if the user hasn't added the item
    $sql = "SELECT p.*, c.name as category_name, 
            COALESCE(cart.quantity, 0) as user_quantity 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.category_id 
            LEFT JOIN cart_items cart ON p.product_id = cart.product_id AND cart.user_id = ?
            WHERE 1=1";

    $params = [$user_id];

    // Search Filter
    if (!empty($q)) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$q%";
        $params[] = "%$q%";
    }

    // Category Filter
    if (!empty($cat)) {
        $sql .= " AND p.category_id = ?";
        $params[] = $cat;
    }

    // Price Filter
    if (is_numeric($min)) {
        $sql .= " AND p.price >= ?";
        $params[] = $min;
    }
    if (is_numeric($max)) {
        $sql .= " AND p.price <= ?";
        $params[] = $max;
    }

    // Sorting
    switch ($sort) {
        case 'price_asc':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_desc':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'oldest':
            $sql .= " ORDER BY p.created_at ASC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY p.created_at DESC";
            break;
    }

    // 8. Execute Query
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 9. CLEAN OUTPUT BUFFER & SEND JSON
    // We wipe any previous text (warnings/spaces) and send pure JSON
    ob_end_clean();
    echo json_encode($results);

} catch (PDOException $e) {
    // Database specific error
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        "error" => "Database Error",
        "message" => $e->getMessage(),
        "suggestion" => "Check if table 'cart_items' exists and has columns 'product_id', 'user_id', 'quantity'."
    ]);
} catch (Exception $e) {
    // General error
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        "error" => "Server Error",
        "message" => $e->getMessage()
    ]);
}
?>