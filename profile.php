<?php
session_start();
require_once 'db.php';
include 'header.php';

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='login.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];

// 2. Fetch User Info
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    echo "<script>alert('Account not found. You have been logged out.'); window.location.href='login.php';</script>";
    exit;
}

// 3. Fetch Orders & Calculate Stats
$orderStmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orderStmt->execute([$user_id]);
$orders = $orderStmt->fetchAll();

$totalSpent = 0;
foreach($orders as $o) { $totalSpent += $o['total']; }
$totalOrders = count($orders);

?>

    <div class="container" style="margin-top: 40px; margin-bottom: 80px;">

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px;">
            <h2 style="font-weight: 800; font-size: 2rem; color: #1e293b;">My Account</h2>
            <a href="logout.php" class="btn-logout-modern">
                <i class="fas fa-sign-out-alt"></i> Secure Logout
            </a>
        </div>

        <div class="layout-column-wrapper" style="display: flex !important; flex-direction: column !important; gap: 40px !important;">

            <div class="ph-card">
                <div class="ph-row">
                    <div class="ph-user-group">
                        <div class="ph-avatar">
                            <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div class="ph-info">
                            <h3 class="ph-name"><?= htmlspecialchars($user['full_name']) ?></h3>
                            <p class="ph-email"><?= htmlspecialchars($user['email']) ?></p>
                            <span class="ph-badge <?= ($user['role'] ?? 'customer') == 'admin' ? 'ph-badge-admin' : 'ph-badge-sec' ?>">
                            <?= strtoupper($user['role'] ?? 'CUSTOMER') ?> MEMBER
                        </span>
                        </div>
                    </div>

                    <div class="ph-actions-group">
                        <div class="ph-stats-container">
                            <div class="ph-stat-box">
                                <span class="ph-stat-label">Total Spent</span>
                                <strong class="ph-stat-value text-primary" title="$<?= number_format($totalSpent, 2) ?>">
                                    $<?= number_format($totalSpent, 2) ?>
                                </strong>
                            </div>
                            <div class="ph-stat-box">
                                <span class="ph-stat-label">Orders</span>
                                <strong class="ph-stat-value">
                                    <?= $totalOrders ?>
                                </strong>
                            </div>
                        </div>
                        <a href="edit_profile.php" class="ph-btn-edit">Edit Profile</a>
                    </div>
                </div>
            </div>

            <div class="orders-section-profile">
                <h3 class="section-title-profile">Order History</h3>

                <?php if (empty($orders)): ?>

                    <div class="empty-orders-state">
                        <div class="icon-circle">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <h3>No orders yet</h3>
                        <p>Looks like you haven't made your first purchase. Check out our latest products!</p>
                        <a href="products.php" class="btn btn-primary start-shopping-btn">
                            Start Shopping
                        </a>
                    </div>

                <?php else: ?>

                    <div class="responsive-table-wrapper-profile">
                        <table class="table-profile-modern">
                            <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date Placed</th>
                                <th>Total Amount</th>
                                <th>Current Status</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $i = 0;
                            foreach($orders as $o):
                                $delay = ($i < 10) ? $i * 0.1 : 0;
                                $i++;

                                // 1. USE THE HELPER FUNCTION
                                // This gets the Label, Class, Icon, and Description automatically
                                $statusData = getStatusConfig($o['status']);
                                ?>
                                <tr class="row-card-profile" id="order-row-<?= $o['order_id'] ?>" style="animation-delay: <?= $delay ?>s">

                                    <td data-label="Order ID">
                                        <span class="text-id-profile">#<?= $o['order_id'] ?></span>
                                    </td>

                                    <td data-label="Date">
                                        <div class="date-wrapper-profile">
                                            <span class="main-date"><?= date('M d, Y', strtotime($o['created_at'])) ?></span>
                                            <span class="sub-time"><?= date('h:i A', strtotime($o['created_at'])) ?></span>
                                        </div>
                                    </td>

                                    <td data-label="Total">
                                        <span class="text-total-profile">$<?= number_format($o['total'], 2) ?></span>
                                    </td>

                                    <td data-label="Status">
                                        <div id="status-badge-<?= $o['order_id'] ?>"
                                             class="status-badge-profile <?= $statusData['class'] ?>"
                                             data-current-status="<?= $o['status'] ?>">

                                            <span class="badge-icon-container">
                                                <?= $statusData['icon'] ?>
                                            </span>

                                            <span class="badge-label-container">
                                                <?= htmlspecialchars($statusData['label']) ?>
                                            </span>
                                        </div>
                                    </td>

                                    <td class="action-cell-profile" style="text-align: right;">
                                        <a href="order_details.php?id=<?= $o['order_id'] ?>" class="btn-details-profile">
                                            View Details <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>
            </div>

        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            // 1. Gather all Order IDs present on the page
            const orderRows = document.querySelectorAll('[id^="order-row-"]');
            if (orderRows.length === 0) return; // No orders to check

            const orderIds = Array.from(orderRows).map(row => {
                return row.id.replace('order-row-', '');
            });

            // 2. Function to check statuses
            function checkOrderStatuses() {
                fetch('/api/get_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_ids: orderIds })
                })
                    .then(response => response.json())
                    .then(data => {
                        // Loop through the returned data
                        for (const [orderId, info] of Object.entries(data)) {
                            updateOrderUI(orderId, info);
                        }
                    })
                    .catch(err => console.error("Auto-update error:", err));
            }

            // 3. Function to update UI with Animation
            function updateOrderUI(orderId, newInfo) {
                const badge = document.getElementById(`status-badge-${orderId}`);
                if (!badge) return;

                const currentStatus = badge.getAttribute('data-current-status');

                // Only proceed if status has changed
                if (currentStatus !== newInfo.raw_status) {

                    const iconContainer = badge.querySelector('.badge-icon-container');
                    const labelContainer = badge.querySelector('.badge-label-container');

                    // 1. Lock the CURRENT width so it doesn't jump
                    const startWidth = badge.offsetWidth;
                    badge.style.width = startWidth + 'px';

                    // 2. Show Spinner momentarily
                    const originalIcon = iconContainer.innerHTML; // Save strictly for backup
                    iconContainer.innerHTML = '<div class="update-spinner"></div>';

                    // Wait 800ms for the spinner animation (simulating work)
                    setTimeout(() => {
                        // --- CRITICAL STEP: MEASURE TARGET SIZE ---

                        // A. Save current state
                        const oldClass = badge.className;
                        const oldLabel = labelContainer.textContent;
                        const oldIcon  = iconContainer.innerHTML;

                        // B. Apply NEW state temporarily to measure
                        badge.className = `status-badge-profile ${newInfo.css_class}`;
                        labelContainer.textContent = newInfo.html_label;
                        iconContainer.innerHTML = newInfo.html_icon;

                        // C. Temporarily release width constraint to get "Natural" target size
                        badge.style.width = 'auto';
                        const targetWidth = badge.offsetWidth; // <--- This captures the SHRINKING size

                        // D. Snap BACK to the START width instantly (User sees nothing yet)
                        badge.style.width = startWidth + 'px';

                        // Optional: If you want the text to change DURING the slide, keep new content.
                        // If you want text to change AFTER slide, revert content here.
                        // We will keep new content so it fits perfectly.

                        // 3. TRIGGER ANIMATION
                        // Force browser to register the 'startWidth' before we change it
                        badge.offsetHeight;

                        // Set to Target Width (CSS transition takes over)
                        badge.style.width = targetWidth + 'px';

                        // Update Data Attribute
                        badge.setAttribute('data-current-status', newInfo.raw_status);

                        // 4. CLEANUP
                        // After animation ends (0.4s), remove the hardcoded width
                        setTimeout(() => {
                            badge.style.width = 'auto';
                        }, 300);

                    }, 600);
                }
            }

            // 4. Start the Timer (Every 5 seconds)
            setInterval(checkOrderStatuses, 5000);
        });
    </script>

<?php include 'footer.php'; ?>