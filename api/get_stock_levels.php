<?php
// api/get_stock_levels.php
require_once '../db.php'; // Adjust path to your DB connection

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ids'])) {
    $ids = json_decode($_POST['ids']);

    if (empty($ids)) {
        echo json_encode([]);
        exit;
    }

    // Prepare placeholders for SQL IN clause (?,?,?)
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("SELECT product_id, stock_quantity FROM products WHERE product_id IN ($placeholders)");
    $stmt->execute($ids);

    $result = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $result[$row['product_id']] = $row['stock_quantity'];
    }

    echo json_encode($result);
}
?>