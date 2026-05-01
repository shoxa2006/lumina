<?php
// FILE: /api/get_status.php
header('Content-Type: application/json');
session_start();

// 1. Security & Connection
require_once '../db.php'; // Adjust path to your db.php

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);
$orderIds = $input['order_ids'] ?? [];

if (empty($orderIds)) {
    echo json_encode([]);
    exit;
}

// 2. Fetch Latest Statuses for these specific orders
// We use IN clause to fetch multiple orders at once efficiently
$placeholders = implode(',', array_fill(0, count($orderIds), '?'));
$sql = "SELECT order_id, status FROM orders WHERE user_id = ? AND order_id IN ($placeholders)";
$stmt = $pdo->prepare($sql);
$params = array_merge([$userId], $orderIds);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Helper Function (Same logic as your frontend)
function getStatusConfigAPI($statusRaw) {
    $s = strtolower($statusRaw ?? 'pending');

    // Default
    $config = ['label' => 'Pending', 'class' => 'status-pending', 'icon' => '<span class="status-dot"></span>'];

    if ($s === 'confirmed') {
        $config = ['label' => 'Confirmed', 'class' => 'status-processing', 'icon' => '<span class="status-dot"></span>'];
    } elseif ($s === 'ready_for_pickup') {
        $config = ['label' => 'Ready for Pickup', 'class' => 'status-pickup', 'icon' => '<span class="status-dot"></span>'];
    } elseif ($s === 'completed') {
        $config = ['label' => 'Completed', 'class' => 'status-completed', 'icon' => '<i class="fas fa-check-circle"></i>'];
    } elseif (str_contains($s, 'cancel') || in_array($s, ['failed', 'refunded'])) {
        $config = ['label' => 'Cancelled', 'class' => 'status-cancelled', 'icon' => '<i class="fas fa-times-circle"></i>'];

        if ($s === 'cancelled_user') $config['label'] = 'Cancelled by You';
        elseif ($s === 'cancelled_admin') $config['label'] = 'Cancelled by Support';
        elseif ($s === 'refunded') $config['label'] = 'Refunded';
    }
    return $config;
}

// 4. Build Response
$response = [];
foreach ($orders as $order) {
    $config = getStatusConfigAPI($order['status']);
    $response[$order['order_id']] = [
        'raw_status' => $order['status'], // Used for comparison
        'html_label' => $config['label'],
        'html_icon'  => $config['icon'],
        'css_class'  => $config['class']
    ];
}

echo json_encode($response);
?>