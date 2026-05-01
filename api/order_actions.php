<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

if ($_POST['action'] === 'cancel_order' && isset($_SESSION['user_id'])) {
    $oid = $_POST['order_id'];
    $uid = $_SESSION['user_id'];

    try {
        // 1. Start Transaction (Safety first!)
        $pdo->beginTransaction();

        // 2. Fetch current status & verify ownership
        // We lock the row 'FOR UPDATE' to prevent race conditions
        $chk = $pdo->prepare("SELECT status FROM orders WHERE order_id=? AND user_id=? FOR UPDATE");
        $chk->execute([$oid, $uid]);
        $curr = $chk->fetch();

        // Define allowed statuses
        $cancellableStatuses = ['pending'];
        $currentStatus = strtolower($curr['status'] ?? '');

        if ($curr && in_array($currentStatus, $cancellableStatuses)) {

            // --- STEP A: RESTOCK ITEMS ---

            // Get all items in this order
            $stmtItems = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $stmtItems->execute([$oid]);
            $items = $stmtItems->fetchAll();

            // Loop through items and add stock back to products table
            $restockStmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE product_id = ?");

            foreach ($items as $item) {
                $restockStmt->execute([$item['quantity'], $item['product_id']]);
            }

            // --- STEP B: CANCEL ORDER ---

            // Update status and set the cancellation timestamp
            $upd = $pdo->prepare("UPDATE orders SET status='cancelled_user', cancelled_at=NOW() WHERE order_id=?");
            $upd->execute([$oid]);

            // 3. Commit Transaction (Save all changes)
            $pdo->commit();

            echo json_encode(['success' => true]);

        } else {
            // Validation Failed - Rollback not strictly needed here as we didn't write, but good practice
            $pdo->rollBack();

            $actualStatus = $curr['status'] ?? 'Order Not Found';
            $debugReason = "Validation Failed: Order #$oid status is '$actualStatus'. Allowed: " . implode(', ', $cancellableStatuses);

            echo json_encode([
                'success' => false,
                'message' => 'Cannot cancel this order.',
                'debug_reason' => $debugReason
            ]);
        }

    } catch (Exception $e) {
        // If anything goes wrong (SQL error), undo everything
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Log error and return message
        echo json_encode([
            'success' => false,
            'message' => 'System error during cancellation.',
            'debug_reason' => $e->getMessage()
        ]);
    }
}
?>