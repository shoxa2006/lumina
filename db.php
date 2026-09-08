<?php
$host = 'localhost';
$db   = 'ecommerce_db';
$user = 'postgres';
$pass = 'Shoxa_2006';
$port = "5432";

$dsn = "pgsql:host=$host;port=$port;dbname=$db;";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Function to get standardized status details
// Updated getStatusConfig with 'isAdmin' context check
function getStatusConfig(?string $statusRaw, bool $isAdmin = false) {
    $s = strtolower($statusRaw ?? 'pending');

    // 1. DEFAULT: PENDING (Orange)
    $config = [
        'label' => 'Pending',
        'class' => 'status-pending',
        'icon'  => '<span class="status-dot"></span>', // CSS will make this Orange
        'desc'  => 'We have received your order and are waiting for confirmation.'
    ];

    // 2. CONFIRMED (Blue)
    if ($s === 'confirmed') {
        $config = [
            'label' => 'Confirmed',
            'class' => 'status-processing', // CSS will make the dot inside this Blue
            'icon'  => '<span class="status-dot"></span>',
            'desc'  => 'Order confirmed and being prepared.'
        ];
    }

    // 3. READY FOR PICKUP (Purple)
    elseif ($s === 'ready_for_pickup') {
        $config = [
            'label' => 'Ready for Pickup',
            'class' => 'status-pickup', // CSS will make the dot inside this Purple
            'icon'  => '<span class="status-dot"></span>',
            'desc'  => 'Your items are ready! Please visit our store.'
        ];
    }

    // 4. COMPLETED (Green Checkmark)
    elseif ($s === 'completed') {
        $config = [
            'label' => 'Completed',
            'class' => 'status-completed',
            'icon'  => '<i class="fas fa-check-circle"></i>',
            'desc'  => 'Order has been successfully completed.'
        ];
    }

    // 5. CANCELLED / FAILED (Red X)
    elseif (str_contains($s, 'cancel') || in_array($s, ['failed', 'refunded'])) {
        $config = [
            'label' => 'Cancelled',
            'class' => 'status-cancelled',
            'icon'  => '<i class="fas fa-times-circle"></i>',
            'desc'  => 'This order has been cancelled.'
        ];

        // Custom Labels
        if ($s === 'cancelled_user') {
            $config['label'] = $isAdmin ? 'Cancelled by User' : 'Cancelled by You';
            $config['desc']  = $isAdmin ? 'Customer cancelled manually.' : 'You cancelled this order.';
        } elseif ($s === 'cancelled_admin') {
            $config['label'] = $isAdmin ? 'Cancelled by Admin' : 'Cancelled by Support';
            $config['desc']  = 'Order cancelled by staff.';
        } elseif ($s === 'refunded') {
            $config['label'] = 'Refunded';
            $config['desc']  = 'Payment has been refunded.';
        }
    }

    return $config;
}

?>
