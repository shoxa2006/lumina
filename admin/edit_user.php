<?php
session_start();
require_once '../db.php';
include 'header.php';

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href='../login.php';</script>";
    exit;
}

$id = $_GET['id'] ?? 0;

// 1. FETCH USER DETAILS
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if(!$user) {
    echo "<div class='container' style='padding:20px;'><h2>User not found</h2></div>";
    include 'footer.php';
    exit;
}

// 2. FETCH ORDER HISTORY & STATS
$orderStmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orderStmt->execute([$id]);
$orders = $orderStmt->fetchAll();

// Calculate Stats
$totalSpent = 0;
foreach($orders as $o) { $totalSpent += $o['total']; }
$totalOrders = count($orders);


// 3. HANDLE UPDATE FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $new_pass = trim($_POST['password']);

    // Base SQL
    $sql = "UPDATE users SET full_name = ?, email = ?, role = ? WHERE user_id = ?";
    $params = [$name, $email, $role, $id];

    // Password Logic
    if (!empty($new_pass)) {
        $sql = "UPDATE users SET full_name = ?, email = ?, role = ?, password_hash = ? WHERE user_id = ?";
        $hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $params = [$name, $email, $role, $hash, $id];
    }

    $update = $pdo->prepare($sql);
    if($update->execute($params)) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => modal.show('Success', 'User profile updated successfully!', 'success', 'users.php'));</script>";
    } else {
        echo "<script>document.addEventListener('DOMContentLoaded', () => modal.show('Error', 'Update failed.', 'error'));</script>";
    }
}
?>

    <div class="container" style="padding-bottom: 60px; margin-top:40px;">

        <div style="margin-bottom: 25px;">
            <a href="users.php" class="btn btn-secondary btn-sm" style="margin-bottom: 15px;">
                <i class="fas fa-arrow-left"></i> Back to Users
            </a>
            <h2 style="font-weight: 800; font-size: 1.8rem;">User Details</h2>
        </div>

        <div class="layout-grid profile-edit-wrapper" style="grid-template-columns: 1fr 2fr; gap: 30px; align-items: start;">

            <div class="admin-card modern-profile-layout">

                <div class="profile-banner">

                    <div class="identity-section">
                        <div class="profile-avatar-large">
                            <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                        </div>
                        <div class="identity-text">
                            <h3><?= htmlspecialchars($user['full_name']) ?></h3>
                            <div class="sub-info">
                                <span class="email-text"><?= htmlspecialchars($user['email']) ?></span>
                                <span class="badge-pill <?= $user['role'] == 'admin' ? 'badge-purple' : 'badge-blue' ?>">
                        <?= strtoupper($user['role']) ?> MEMBER
                    </span>
                            </div>
                        </div>
                    </div>

                    <div class="stats-section">
                        <div class="stat-box">
                            <span class="stat-label">TOTAL SPENT</span>
                            <span class="stat-value text-blue">$<?= number_format($totalSpent, 2) ?></span>
                        </div>
                        <div class="stat-divider"></div>
                        <div class="stat-box">
                            <span class="stat-label">ORDERS</span>
                            <span class="stat-value text-dark"><?= $totalOrders ?></span>
                        </div>
                    </div>
                </div>

                <hr class="divider-line">

                <form method="POST" class="profile-form-grid">

                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control modern-input" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control modern-input" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Role Permission</label>
                        <select name="role" class="form-control modern-input">
                            <option value="customer" <?= $user['role'] == 'customer' ? 'selected' : '' ?>>Customer</option>
                            <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Member Since</label>
                        <input type="text" class="form-control modern-input" value="<?= date('F j, Y', strtotime($user['created_at'])) ?>" disabled style="background-color: #f8fafc;">
                    </div>

                    <div class="form-group full-width" style="margin-top: 10px;">
                        <label style="color: #dc3545; font-weight:600;">Reset Password</label>
                        <input type="text" name="password" class="form-control modern-input" placeholder="Enter new password to reset (leave empty to keep current)">
                    </div>

                    <div class="form-actions full-width">
                        <button type="submit" class="btn btn-primary btn-save">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>


            <div class="admin-card">
                <h3 style="margin-bottom: 20px; font-size: 1.2rem;">My Orders</h3>

                <?php if (empty($orders)): ?>
                    <div style="text-align:center; padding: 40px; color: var(--text-muted);">
                        <i class="fas fa-shopping-basket" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i>
                        <p>No orders placed yet.</p>
                    </div>
                <?php else: ?>
                    <div class="responsive-order-wrapper">
                        <table class="admin-table">
                            <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach($orders as $o): ?>
                                <tr class="order-row-card">
                                    <td data-label="Order ID" style="font-weight:700;">
                                        #<?= $o['order_id'] ?>
                                    </td>
                                    <td data-label="Date">
                                        <?= date('M d, Y', strtotime($o['created_at'])) ?>
                                    </td>
                                    <td data-label="Total">
                                        <span style="font-weight:700; color:var(--text-main);">$<?= number_format($o['total'], 2) ?></span>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge-status status-paid">Paid</span>
                                    </td>
                                    <td class="action-cell">
                                        <button class="btn btn-secondary btn-sm mobile-full-btn">Details</button>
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

<?php include 'footer.php'; ?>