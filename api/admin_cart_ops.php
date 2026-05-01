<?php
// api/admin_cart_ops.php
require_once '../db.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

try {
    // 1. UPDATE QUANTITY
    if ($action === 'update_qty') {
        $cart_item_id = $_POST['cart_item_id'];
        $qty = (int)$_POST['quantity'];

        if ($qty < 1) {
            // Delete if quantity is 0 or less
            $pdo->prepare("DELETE FROM cart_items WHERE cart_item_id = ?")->execute([$cart_item_id]);
            echo json_encode(['success' => true, 'action' => 'deleted']);
        } else {
            // Update Quantity
            $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?")->execute([$qty, $cart_item_id]);
            echo json_encode(['success' => true, 'action' => 'updated']);
        }
    }

    // 2. DELETE ITEM
    elseif ($action === 'delete_item') {
        $cart_item_id = $_POST['cart_item_id'];
        $pdo->prepare("DELETE FROM cart_items WHERE cart_item_id = ?")->execute([$cart_item_id]);
        echo json_encode(['success' => true]);
    }

    // 3. CLEAR USER'S ENTIRE CART
    elseif ($action === 'clear_user_cart') {
        $user_id = $_POST['user_id'];
        $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?")->execute([$user_id]);
        echo json_encode(['success' => true]);
    }

    else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>