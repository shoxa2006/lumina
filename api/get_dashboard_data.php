<?php
// api/get_dashboard_data.php
require '../db.php';
header('Content-Type: application/json');

try {
    // --- 1. TOP 5 CATEGORIES ---
    $stmt = $pdo->query("
        SELECT 
            c.name as category_name, 
            SUM(oi.quantity) as total_sold 
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        JOIN categories c ON p.category_id = c.category_id
        GROUP BY c.category_id, c.name
        ORDER BY total_sold DESC
        LIMIT 5
    ");

    $catLabels = [];
    $catData = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $catLabels[] = $row['category_name'];
        $catData[] = (int)$row['total_sold'];
    }

    // --- 2. NEW USER SIGNUPS (Last 7 Days) ---
    $stmt = $pdo->query("
        SELECT 
            created_at::DATE as date, 
            COUNT(user_id) as count 
        FROM users 
        WHERE created_at >= NOW() - INTERVAL '30 days'
        GROUP BY created_at::DATE
        ORDER BY date ASC
    ");

    $userLabels = [];
    $userData = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $userLabels[] = date('D', strtotime($row['date']));
        $userData[] = (int)$row['count'];
    }

    echo json_encode([
        'status' => 'success',
        'categories' => [
            'labels' => $catLabels,
            'data' => $catData
        ],
        'users' => [
            'labels' => $userLabels,
            'data' => $userData
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>