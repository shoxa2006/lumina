<?php
// 1. Session & Security Check
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Lumina</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="modal-overlay" id="globalModal">
    <div class="modal-box">
        <div class="modal-icon"><i class="fas fa-check-circle"></i></div>
        <h3 class="modal-title">Title</h3>
        <p class="modal-msg">Message.</p>
        <div class="modal-actions">
            <button class="btn btn-primary w-100" id="modalOkBtn">Okay</button>
        </div>
    </div>
</div>

<nav class="navbar-admin">
    <div class="container nav-flex">

        <a href="index.php" class="brand">
            <i class="fas fa-bolt" style="color:var(--primary);"></i> Lumina
            <span class="admin-badge">Admin</span>
        </a>

        <div class="nav-links">
            <a href="index.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>

            <a href="products.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'products.php') ? 'active' : '' ?>">
                <i class="fas fa-box"></i> Products
            </a>

            <a href="categories.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : '' ?>">
                <i class="fas fa-tags"></i> Categories
            </a>

            <a href="slider.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'slider.php') ? 'active' : '' ?>">
                <i class="fas fa-images"></i> Slider
            </a>

            <a href="users.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'users.php') ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Users
            </a>

            <a href="carts.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'carts.php') ? 'active' : '' ?>">
                <i class="fas fa-shopping-cart"></i> Carts
            </a>

            <a href="orders.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'orders.php') ? 'active' : '' ?>">
                <i class="fas fa-clipboard-list"></i> Orders
            </a>

            <div style="width:1px; height:24px; background:rgba(255,255,255,0.2); margin:0 10px;"></div>

            <a href="../index.php" class="btn-shop">
                <i class="fas fa-external-link-alt"></i> Shop
            </a>

            <a href="../logout.php" class="btn btn-sm">
                Logout
            </a>
        </div>
    </div>
</nav>

