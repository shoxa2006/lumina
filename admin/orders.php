<?php
session_start();
require_once '../db.php';

// 1. Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// 2. Fetch Orders
$stmt = $pdo->query("
    SELECT o.*, u.full_name, u.email 
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusOptions = [
        'pending'          => 'Pending',
        'confirmed'        => 'Confirmed',
        'ready_for_pickup' => 'Ready for Pickup',
        'completed'        => 'Completed',
        'cancelled_admin'  => 'Cancel (Admin)',
        'cancelled_user'   => 'Cancelled (User)',
        'cancelled'        => 'Cancelled (General)',
        'refunded'         => 'Refunded'
];

include 'header.php';
?>

    <style>
        /* --- CONTAINER --- */
        .toast-stack {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: flex-end; /* Prevents toasts from stretching to the widest one */
        }

        /* --- TOAST BOX --- */
        .toast-box {
            background: white;
            border-radius: 12px;
            /* Stronger shadow for "floating" effect */
            box-shadow: 0 15px 35px rgba(0,0,0,0.1), 0 5px 15px rgba(0,0,0,0.05);
            border-left: 6px solid; /* Slightly thicker border */

            /* Typography */
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-weight: 600;
            font-size: 1rem;

            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 340px;

            overflow: hidden;

            /* --- INITIAL STATE --- */
            opacity: 0;
            max-height: 0;
            margin-top: 0;
            padding: 0 24px;
            transform: translateY(20px) scale(0.9);
            transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        /* --- COLOR VARIANTS (New) --- */

        /* SUCCESS STYLE */
        .toast-box.t-success {
            border-left-color: #10b981; /* Bright Green Border */
            background: #f0fdf4;        /* Very Light Green Background */
            color: #15803d;             /* Dark Green Text for readability */
        }
        .toast-box.t-success .toast-icon {
            color: #10b981;             /* Bright Green Icon */
            background: rgba(16, 185, 129, 0.15); /* Soft icon background bubble */
        }

        /* ERROR STYLE */
        .toast-box.t-error {
            border-left-color: #ef4444; /* Bright Red Border */
            background: #fef2f2;        /* Very Light Red Background */
            color: #b91c1c;             /* Dark Red Text */
        }
        .toast-box.t-error .toast-icon {
            color: #ef4444;
            background: rgba(239, 68, 68, 0.15);
        }

        /* --- ICON STYLE --- */
        .toast-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%; /* Circle shape */
            font-size: 1.1rem;
            flex-shrink: 0; /* Prevents squishing */
        }

        /* --- SHOW/HIDE STATES (Kept from previous logic) --- */
        .toast-box.show {
            opacity: 1;
            max-height: 100px;
            margin-top: 15px;
            padding: 16px 24px;
            transform: translateY(0) scale(1);
        }

        .toast-box.hide {
            transform: translateX(100px) scale(0.95);
            opacity: 0;
            max-height: 0;
            margin-top: 15px;
            padding: 0 24px;
        }

        /* --- SHARED STYLES --- */
        .action-btn {
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 1.1rem;
            transition: all 0.2s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        /* --- CLASSIC COLORS (Normal State) --- */
        .view-btn { background-color: #f3e8ff; color: #9333ea; }
        .edit-btn { background-color: #e0f2fe; color: #0284c7; }

        /* --- HOVER STATE (Solid Color + White Icon) --- */

        /* 1. View (Purple Hover) */
        .view-btn:hover {
            background-color: #9333ea; /* Vibrant Purple */
            color: white;              /* White Icon */
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(147, 51, 234, 0.3); /* Purple Shadow */
        }

        /* 2. Edit (Blue Hover) */
        .edit-btn:hover {
            background-color: #0284c7; /* Vibrant Blue */
            color: white;              /* White Icon */
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3); /* Blue Shadow */
        }

        /* --- ACTIVE STATE (The "Click" Transition) --- */
        .action-btn:active:not(.active) {
            /* 1. Physical Press Effect */
            transform: scale(0.9) translateY(0) !important;

            /* 2. Darken slightly */
            filter: brightness(0.65);

            /* 3. The Transition You Asked For */
            /* fast (0.1s) so it feels responsive, but not instant */
            transition: transform 0.1s ease-out, filter 0.1s;

            box-shadow: none;
        }

        /* --- STATUS BUTTON STYLES --- */

        /* Base Style for Status Buttons (Inactive State: Gray) */
        .status-btn {
            background-color: #f1f5f9; /* Light Gray */
            color: #94a3b8;            /* Gray Icon */
            margin: 0 4px;             /* Spacing between buttons */
            transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1); /* Bouncy transition */
            position: relative;
        }

        .status-btn:active::after {
            content: '';
            position: absolute;
            top: -5px;
            left: -5px;
            right: -5px;
            bottom: -5px;
            z-index: 999;
        }

        /* --- ACTIVE STATE (The "Current Status") --- */
        /* It gets bigger, solid color, and shadow */
        .status-btn.active {
            transform: scale(1.2); /* Bigger */
            color: white;
            z-index: 10;           /* Sit on top */
            cursor: default;       /* Don't look clickable if active */
        }

        /* --- HOVER STATE (For Inactive Buttons) --- */
        .status-btn:hover:not(.active) {
            transform: translateY(-3px) scale(1.1);
            color: white;
            /* Backgrounds handled below */
        }

        /* 1. Pending (Orange) */
        .btn-pending:hover, .btn-pending.active {
            background-color: #f97316;
            box-shadow: 0 5px 15px rgba(249, 115, 22, 0.4);
        }

        /* 2. Confirmed (Blue) */
        .btn-confirmed:hover, .btn-confirmed.active {
            background-color: #3b82f6;
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
        }

        /* 3. Ready for Pickup (Purple) */
        .btn-pickup:hover, .btn-pickup.active {
            background-color: #a855f7;
            box-shadow: 0 5px 15px rgba(168, 85, 247, 0.4);
        }

        /* 4. Completed (Green) */
        .btn-completed:hover, .btn-completed.active {
            background-color: #22c55e;
            box-shadow: 0 5px 15px rgba(34, 197, 94, 0.4);
        }

        /* 5. Cancelled/Refunded (Red) */
        .btn-cancel:hover, .btn-cancel.active {
            background-color: #ef4444;
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.4);
        }
    </style>

    <div class="container" style="margin-top:40px; margin-bottom: 60px; max-width: 100%;">

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;">
            <div>
                <h2 style="margin:0; font-weight:700; color:#1e293b;">Order Management</h2>
                <p style="margin:5px 0 0; color:#64748b;">Manage statuses and track customer orders</p>
            </div>
            <div class="admo-summary-box">
                <div class="admo-summary-icon admo-bg-blue"><i class="fas fa-list"></i></div>
                <div>
                    <span style="display:block; font-size:1.2rem; font-weight:700;"><?= count($orders) ?></span>
                    <span style="font-size:0.8rem; color:#64748b;">Total Orders</span>
                </div>
            </div>
        </div>

        <div class="admo-table-container">
            <div class="admo-table-wrapper">
                <table class="admo-grid-table">
                    <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Date Placed</th>
                        <th>Total</th>
                        <th style="text-align:center;">Progress & Status</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (count($orders) > 0): ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><span class="admo-badge-id">#<?= $order['order_id'] ?></span></td>

                                <td>
                                    <div class="admo-user-info">
                                        <div class="admo-user-avatar"><?= strtoupper(substr($order['full_name'], 0, 1)) ?></div>
                                        <div>
                                            <div class="admo-text-name"><?= htmlspecialchars($order['full_name']) ?></div>
                                            <div class="admo-text-email"><?= htmlspecialchars($order['email']) ?></div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="admo-date-wrapper">
                                        <span class="admo-date-primary"><?= date('M d, Y', strtotime($order['created_at'])) ?></span>
                                        <span class="admo-date-secondary"><?= date('h:i A', strtotime($order['created_at'])) ?></span>
                                    </div>
                                </td>

                                <td><span class="admo-price-text">$<?= number_format($order['total'], 2) ?></span></td>

                                <td style="text-align: center; padding: 16px 0;">
                                    <div class="status-toolbar" id="toolbar-<?= $order['order_id'] ?>">

                                        <button class="action-btn status-btn btn-pending <?= $order['status'] == 'pending' ? 'active' : '' ?>"
                                                onclick="updateOrderStatus(<?= $order['order_id'] ?>, 'pending', this)"
                                                title="Set to Pending">
                                            <i class="fas fa-clock"></i>
                                        </button>

                                        <button class="action-btn status-btn btn-confirmed <?= $order['status'] == 'confirmed' ? 'active' : '' ?>"
                                                onclick="updateOrderStatus(<?= $order['order_id'] ?>, 'confirmed', this)"
                                                title="Set to Confirmed">
                                            <i class="fas fa-thumbs-up"></i>
                                        </button>

                                        <button class="action-btn status-btn btn-pickup <?= $order['status'] == 'ready_for_pickup' ? 'active' : '' ?>"
                                                onclick="updateOrderStatus(<?= $order['order_id'] ?>, 'ready_for_pickup', this)"
                                                title="Ready for Pickup">
                                            <i class="fas fa-shopping-bag"></i>
                                        </button>

                                        <button class="action-btn status-btn btn-completed <?= $order['status'] == 'completed' ? 'active' : '' ?>"
                                                onclick="updateOrderStatus(<?= $order['order_id'] ?>, 'completed', this)"
                                                title="Mark Completed">
                                            <i class="fas fa-check-double"></i>
                                        </button>

                                        <?php
                                        $isCancelled = in_array($order['status'], ['cancelled', 'cancelled_admin', 'cancelled_user', 'refunded']);
                                        ?>
                                        <button class="action-btn status-btn btn-cancel <?= $isCancelled ? 'active' : '' ?>"
                                                onclick="updateOrderStatus(<?= $order['order_id'] ?>, 'cancelled_admin', this)"
                                                title="Cancel Order">
                                            <i class="fas fa-times"></i>
                                        </button>

                                    </div>
                                </td>

                                <td>
                                    <div class="admo-actions-row" style="justify-content: center;">
                                        <a href="view_order.php?id=<?= $order['order_id'] ?>" class="action-btn view-btn"><i class="fas fa-eye"></i></a>
                                        <a href="edit_order.php?id=<?= $order['order_id'] ?>" class="action-btn edit-btn"><i class="fas fa-pen"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center; padding: 30px;">No orders found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="toast-container" class="toast-stack"></div>

    <script>
        // --- 1. CONFIGURATION: Status Colors ---
        const statusColors = {
            'pending':          '#f97316', // Orange
            'confirmed':        '#3b82f6', // Blue
            'ready_for_pickup': '#a855f7', // Purple
            'completed':        '#16a34a', // Green
            'cancelled_admin':  '#ef4444', // Red
            'cancelled_user':   '#ef4444', // Red
            'cancelled':        '#ef4444', // Red
            'refunded':         '#ef4444'  // Red
        };

        // --- 2. FORMATTER: Text Beautifier ---
        function formatStatus(status) {
            return status
                .replace(/_/g, ' ')
                .toLowerCase()
                .replace(/\b\w/g, char => char.toUpperCase());
        }

        // --- 3. MAIN UPDATE FUNCTION ---
        async function updateOrderStatus(orderId, newStatus, btnElement) {
            if (btnElement.classList.contains('active')) return;

            const icon = btnElement.querySelector('i');
            const originalIconClass = icon.className;

            // Spinner
            icon.className = 'fas fa-spinner fa-spin';

            try {
                const response = await fetch('api_update_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId, new_status: newStatus })
                });

                const result = await response.json();

                if (result.success) {
                    // UI Visuals
                    const toolbar = document.getElementById(`toolbar-${orderId}`);
                    toolbar.querySelectorAll('.status-btn').forEach(b => b.classList.remove('active'));
                    btnElement.classList.add('active');

                    // --- NEW COLOR LOGIC IS HERE ---
                    const readableStatus = formatStatus(newStatus);
                    const colorCode = statusColors[newStatus] || '#334155'; // Fallback to dark gray

                    // We inject the color style directly into the span
                    showToast(`<b>Order #${orderId}</b> marked as <span style="color: ${colorCode}; font-weight: 800;">${readableStatus}</span>`);

                } else {
                    showToast(result.message || 'Error updating', true);
                }

            } catch (error) {
                console.error('Fetch error:', error);
                showToast('Server connection failed', true);
            } finally {
                icon.className = originalIconClass;
            }
        }

        // --- 4. TOAST FUNCTION (No changes needed here, just keep it) ---
        function showToast(message, isError = false) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');

            // Base classes
            toast.className = `toast-box ${isError ? 't-error' : 't-success'}`;
            const iconClass = isError ? 'fas fa-exclamation' : 'fas fa-check';

            toast.innerHTML = `
            <div class="toast-icon">
                <i class="${iconClass}"></i>
            </div>
            <span>${message}</span>
        `;

            container.appendChild(toast);

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    toast.classList.add('show');
                });
            });

            setTimeout(() => {
                toast.classList.remove('show');
                toast.classList.add('hide');
                toast.addEventListener('transitionend', () => {
                    if (toast.parentNode) toast.parentNode.removeChild(toast);
                });
            }, 3000);
        }
    </script>

<?php include 'footer.php'; ?>