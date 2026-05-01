<?php
session_start();
require_once '../db.php'; // Adjust path to your db.php

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_POST['product_id']) || !isset($_POST['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$user_id = $_SESSION['user_id'];
$product_id = (int)$_POST['product_id'];
$new_qty = (int)$_POST['quantity'];

try {
    // 1. Update the Quantity in Database
    if ($new_qty > 0) {
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$new_qty, $user_id, $product_id]);
    } else {
        // Optional: Remove if qty is 0 (though your UI prevents this usually)
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
    }

    // 2. CRITICAL: Recalculate the Grand Total from Scratch
    $stmt = $pdo->prepare("
        SELECT SUM(p.price * ci.quantity) as grand_total 
        FROM cart_items ci 
        JOIN products p ON ci.product_id = p.product_id 
        WHERE ci.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    // Default to 0 if cart is empty
    $grand_total = $result['grand_total'] ? $result['grand_total'] : 0;

    // 3. Return the new Total to the JS
    echo json_encode([
        'success' => true,
        'new_total' => number_format($grand_total, 2)
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>