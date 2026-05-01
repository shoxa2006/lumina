<?php
// FILE: api/get_tracker.php
header('Content-Type: application/json');
require_once '../db.php'; // Adjust path to your db connection

if (!isset($_POST['order_id'])) { echo json_encode([]); exit; }

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
$stmt->execute([$_POST['order_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) { echo json_encode([]); exit; }

function formatTrackDateAPI($dateStr) {
    return $dateStr ? date('M d, h:i A', strtotime($dateStr)) : null;
}

// Logic to determine steps
$st = strtolower($order['status'] ?? 'pending');
$isCancelled = in_array($st, ['cancelled', 'cancelled_user', 'cancelled_admin', 'failed', 'refunded']);
$mapping = ['pending'=>0, 'confirmed'=>1, 'ready_for_pickup'=>2, 'completed'=>3, 'picked_up'=>3];
$idx = $mapping[$st] ?? 0;

// Connector Logic
function getConnClass($pos, $curr) {
    if ($pos === 3) return '';
    $next = $pos + 1;
    if ($curr > $next) return 'connector-solid-completed';
    if ($curr == $next && $curr > $pos) {
        if ($next == 2) return 'connector-completed-to-pickup';
        if ($next == 3) return 'connector-completed-to-delivered';
        return 'connector-completed-to-active';
    }
    if ($curr == $pos) {
        if ($pos == 2) return 'connector-pickup-to-pending';
        return 'connector-active-to-pending';
    }
    return 'connector-pending';
}

$steps = [];
$steps[0] = ['date' => formatTrackDateAPI($order['created_at']), 'class' => ($idx > 0 ? 'completed' : ($idx==0 ? 'active' : '')), 'conn' => getConnClass(0, $idx)];
$steps[1] = ['date' => $idx >= 1 ? formatTrackDateAPI($order['confirmed_at']) : 'Pending', 'class' => ($idx > 1 ? 'completed' : ($idx==1 ? 'active' : '')), 'conn' => getConnClass(1, $idx)];
$steps[2] = ['date' => $idx >= 2 ? (formatTrackDateAPI($order['ready_for_pickup_at']) ?? 'Ready Now') : 'Waiting', 'class' => ($idx > 2 ? 'completed' : ($idx==2 ? 'active pickup-active' : '')), 'conn' => getConnClass(2, $idx)];
$steps[3] = ['date' => $idx >= 3 ? (formatTrackDateAPI($order['completed_at']) ?? 'Finished') : 'Expected soon', 'class' => ($idx >= 3 ? 'active step-delivered' : ''), 'conn' => ''];

echo json_encode([
    'idx' => $idx,
    'is_cancelled' => $isCancelled, // <--- IMPORTANT NEW FLAG
    'cancelled_at' => $order['cancelled_at'] ? date('M d, Y h:i A', strtotime($order['cancelled_at'])) : null,
    'steps' => $steps
]);?>