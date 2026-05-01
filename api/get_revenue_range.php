<?php
// api/get_revenue_range.php
require '../db.php';
header('Content-Type: application/json');

try {
    $start = $_GET['start'] ?? date('Y-m-01');
    $end = $_GET['end'] ?? date('Y-m-t');

    // UPDATED QUERY: Joins order_items to count quantities (qty)
    // We sum (price * quantity) for revenue to be accurate with the join
    $sql = "
        SELECT 
            o.created_at::DATE as date, 
            SUM(oi.price * oi.quantity) as revenue,
            SUM(oi.quantity) as items_sold
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        WHERE o.created_at::DATE BETWEEN :start AND :end
        GROUP BY o.created_at::DATE
        ORDER BY date ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['start' => $start, 'end' => $end]);

    $labels = [];
    $revenueData = [];
    $qtyData = []; // New array for quantities

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $labels[] = date('M j', strtotime($row['date']));
        $revenueData[] = (float)$row['revenue'];
        $qtyData[] = (int)$row['items_sold']; // Capture count
    }

    echo json_encode([
        'status' => 'success',
        'labels' => $labels,
        'data' => $revenueData,
        'quantities' => $qtyData // Send to JS
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>