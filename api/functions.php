<?php
//// Function to get standardized status details
//function getStatusConfig($statusRaw) {
//    $s = strtolower($statusRaw ?? 'pending');
//
//    // Default Config (Pending)
//    $config = [
//        'label' => 'Pending',
//        'class' => 'status-pending', // Orange
//        'icon'  => '<span class="status-dot"></span>',
//        'desc'  => 'We have received your order and are waiting to process it.'
//    ];
//
//    // --- 1. COMPLETED GROUP (Green / Checkmark) ---
//    if (in_array($s, ['completed', 'delivered'])) {
//        $config = [
//            'label' => 'Completed',
//            'class' => 'status-completed',
//            'icon'  => '<i class="fas fa-check-circle"></i>',
//            'desc'  => 'Your order has been successfully completed.'
//        ];
//    }
//
//    // --- 2. PROCESSING GROUP (Blue / Dot) ---
//    elseif (in_array($s, ['processing', 'shipped', 'paid'])) {
//        $config = [
//            'label' => 'Processing',
//            'class' => 'status-paid', // Reusing your blue style
//            'icon'  => '<span class="status-dot" style="background-color:#0D6EFD;"></span>',
//            'desc'  => 'We are currently preparing your items for you.'
//        ];
//    }
//
//    // --- 3. CANCELLED / FAILED GROUP (Red / X) ---
//    elseif (str_contains($s, 'cancel') || in_array($s, ['failed', 'refunded'])) {
//        // Base Red Config
//        $config = [
//            'label' => 'Cancelled',
//            'class' => 'status-cancelled',
//            'icon'  => '<i class="fas fa-times-circle"></i>',
//            'desc'  => 'This order has been cancelled.'
//        ];
//
//        // Specific Text Logic
//        if ($s === 'cancelled_user') {
//            $config['label'] = 'Cancelled by You';
//            $config['desc']  = 'You cancelled this order manually.';
//        } elseif ($s === 'cancelled_admin') {
//            $config['label'] = 'Cancelled by Support';
//            $config['desc']  = 'Our support team cancelled this order.';
//        } elseif ($s === 'refunded') {
//            $config['label'] = 'Refunded';
//            $config['desc']  = 'The payment for this order has been refunded.';
//        }
//    }
//
//    return $config;
//}
//?>