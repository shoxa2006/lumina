<?php
// 1. Start Session & Connect
session_start();
require_once '../db.php';

// Set header immediately so the browser knows JSON is coming
header('Content-Type: application/json');

// 2. PREPARE DEFAULT RESPONSE
$response = [
    'success' => false,
    'message' => 'An unknown error occurred.'
];

// 3. SECURITY: Method Check
// Only allow POST requests. Direct URL access (GET) gets blocked.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

// 4. SECURITY: Authentication Check
// Ensure the user is logged in AND is an admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403); // Forbidden
    $response['message'] = 'Unauthorized access.';
    echo json_encode($response);
    exit;
}

// 5. DATA PROCESSING
// Get the raw POST data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Check if JSON decoding failed
if (json_last_error() !== JSON_ERROR_NONE) {
    $response['message'] = 'Invalid JSON data.';
    echo json_encode($response);
    exit;
}

// 6. VALIDATION
// Define EXACTLY what statuses are allowed.
// This prevents hackers from inserting garbage status names.
$allowedStatuses = [
    'pending',
    'confirmed',
    'ready_for_pickup',
    'completed',
    'cancelled_admin',
    'cancelled_user',
    'cancelled',
    'refunded'
];

if (empty($data['order_id']) || empty($data['new_status'])) {
    $response['message'] = 'Missing required fields.';
}
elseif (!is_numeric($data['order_id'])) {
    $response['message'] = 'Invalid Order ID.';
}
elseif (!in_array($data['new_status'], $allowedStatuses)) {
    $response['message'] = 'Invalid status value provided.';
}
else {
    // 7. EXECUTION (Safe & Secure)
    try {
        $orderId = (int)$data['order_id'];
        $status  = $data['new_status'];

        // Prepare the SQL statement
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$status, $orderId]);

        // Check if any row was actually modified
        // Note: If you save the SAME status (e.g., Pending -> Pending), rowCount() returns 0.
        // We can consider that a "success" or just ignore it.
        if ($stmt->rowCount() > 0) {
            $response['success'] = true;
            $response['message'] = 'Status updated successfully.';
            $response['new_status'] = $status;
        } else {
            // Check if order exists to give better error
            $check = $pdo->prepare("SELECT order_id FROM orders WHERE order_id = ?");
            $check->execute([$orderId]);
            if ($check->fetch()) {
                $response['success'] = true; // Technically success, just no change needed
                $response['message'] = 'Status is already set to ' . $status;
            } else {
                $response['message'] = 'Order ID not found.';
            }
        }

    } catch (PDOException $e) {
        // Log the actual error internally, but show a generic message to user for security
        error_log("Database Error in api_update_status: " . $e->getMessage());
        $response['message'] = 'A database error occurred.';
    }
}

// 8. OUTPUT
echo json_encode($response);
exit;
?>