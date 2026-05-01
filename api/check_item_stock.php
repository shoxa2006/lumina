<?php
// FILE: api/check_item_stock.php
header('Content-Type: application/json');
require_once '../db.php';

$product_id = $_GET['id'] ?? 0;

if (!$product_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

// Fetch available stock from the "shelf"
$stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if ($product) {
    echo json_encode([
        'success' => true,
        'stock'   => (int)$product['stock_quantity']
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Product not found']);
}
?>