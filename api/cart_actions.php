<?php
// 1. DISABLE HTML ERROR REPORTING (Critical for APIs)
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();
require_once '../db.php';
header('Content-Type: application/json');

// 2. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

try {
    // ------------------------------------------------
    // ACTION: ADD TO CART
    // ------------------------------------------------
    if ($action === 'add') {
        $product_id = $_POST['product_id'];
        $quantity   = (int)$_POST['quantity'];

        // --- START SECURITY CHECK ---
        // 1. Get real stock from DB
        $stockStmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE product_id = ?");
        $stockStmt->execute([$product_id]);
        $current_stock = $stockStmt->fetchColumn();

        // 2. Get amount user ALREADY has in cart
        $cartStmt = $pdo->prepare("SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
        $cartStmt->execute([$user_id, $product_id]);
        $already_in_cart = $cartStmt->fetchColumn() ?: 0;

        // 3. Check if Total (Cart + New) exceeds Stock
        if (($already_in_cart + $quantity) > $current_stock) {
            echo json_encode([
                'success' => false,
                'message' => "Only $current_stock items left in stock. You already have $already_in_cart."
            ]);
            exit;
        }

        $stmt = $pdo->prepare("SELECT cart_item_id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            $newQty = $existing['quantity'] + $quantity;
            $update = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
            $update->execute([$newQty, $existing['cart_item_id']]);
        } else {
            $insert = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $insert->execute([$user_id, $product_id, $quantity]);
        }
        echo json_encode(['success' => true]);
    }

    // ------------------------------------------------
    // ACTION: UPDATE QUANTITY (The fix you need)
    // ------------------------------------------------

    elseif ($action === 'update_qty') {
        $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $quantity   = isset($_POST['quantity'])   ? (int)$_POST['quantity']   : 0;

        if ($quantity > 0) {

            // --- START SECURITY CHECK ---
            $stockStmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE product_id = ?");
            $stockStmt->execute([$product_id]);
            $current_stock = $stockStmt->fetchColumn();

            if ($quantity > $current_stock) {
                echo json_encode([
                    'success' => false,
                    'message' => "We only have $current_stock of these in stock."
                ]);
                exit;
            }
            // --- END SECURITY CHECK ---

            // 1. Update the quantity
            $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$quantity, $user_id, $product_id]);

            // 2. Get this specific item's new total price
            $stmt = $pdo->prepare("SELECT p.price FROM products p WHERE product_id = ?");
            $stmt->execute([$product_id]);
            $price = $stmt->fetchColumn();
            $newItemTotal = $price * $quantity;

            // 3. Get the new Grand Total for the whole cart
            $stmt = $pdo->prepare("
                SELECT SUM(p.price * ci.quantity) 
                FROM cart_items ci 
                JOIN products p ON ci.product_id = p.product_id 
                WHERE ci.user_id = ?
            ");
            $stmt->execute([$user_id]);
            $newGrandTotal = $stmt->fetchColumn() ?: 0;

            echo json_encode([
                'success' => true,
                'new_qty' => $quantity,
                'item_total' => number_format($newItemTotal, 2),
                'grand_total' => number_format($newGrandTotal, 2)
            ]);
        } else {
            // If 0, delete it
            $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);

            // Get new grand total after deletion
            $stmt = $pdo->prepare("
                SELECT SUM(p.price * ci.quantity) 
                FROM cart_items ci 
                JOIN products p ON ci.product_id = p.product_id 
                WHERE ci.user_id = ?
            ");
            $stmt->execute([$user_id]);
            $newGrandTotal = $stmt->fetchColumn() ?: 0;

            echo json_encode([
                'success' => true,
                'action' => 'removed',
                'grand_total' => number_format($newGrandTotal, 2)
            ]);
        }
    }
    // ------------------------------------------------
    // ACTION: REMOVE ITEM
    // ------------------------------------------------
    elseif ($action === 'remove') {
        $product_id = $_POST['product_id'];
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE product_id = ? AND user_id = ?");
        $stmt->execute([$product_id, $user_id]);
        echo json_encode(['success' => true]);
    }

    // ------------------------------------------------
    // ACTION: CHECKOUT
    // ------------------------------------------------
    elseif ($action === 'checkout') {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT ci.*, p.price FROM cart_items ci JOIN products p ON ci.product_id = p.product_id WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll();

        if (!$items) {
            throw new Exception("Cart is empty");
        }

        $total = 0;
        foreach ($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total) VALUES (?, ?) RETURNING order_id");
        $orderStmt->execute([$user_id, $total]);
        $order_id = $orderStmt->fetchColumn();

        $detailStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($items as $item) {
            $detailStmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
        }

        $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?")->execute([$user_id]);

        $pdo->commit();
        echo json_encode(['success' => true]);
    }

    else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Return error as JSON, not HTML
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>