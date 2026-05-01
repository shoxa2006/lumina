<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

// Get the current page name
$current_page = basename($_SERVER['PHP_SELF']);

header("Content-Security-Policy: default-src * 'self' 'unsafe-inline' 'unsafe-eval' data: gap: content: https://ssl.gstatic.com; media-src *; img-src * data:; font-src * data:;");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self' 'unsafe-inline' 'unsafe-eval' data: https:;">
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <title>Lumina | Premium eCommerce</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .nav-links a.active { color: var(--primary); font-weight: 700; }
    </style>
</head>
<body>

<div class="modal-overlay" id="globalModal">
    <div class="modal-box">
        <div class="modal-icon"><i class="fas fa-check-circle"></i></div>
        <h3 class="modal-title">Success</h3>
        <p class="modal-msg">Operation completed successfully.</p>
    </div>
</div>

<nav class="navbar">
    <div class="container nav-flex">

        <a href="index.php" class="brand">
            <i class="fas fa-bolt" style="color: var(--primary);"></i> Lumina
        </a>

        <button class="hamburger" id="userHamburger">
            <i class="fas fa-bars"></i>
        </button>

        <div class="menu-backdrop" id="menuBackdrop"></div>

        <div class="nav-menu-wrapper" id="userNavMenu">

            <div class="nav-links">
                <a href="index.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>">
                    <i class="fas fa-home" style="width:20px;"></i> Home
                </a>
                <a href="products.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'products.php') ? 'active' : '' ?>">
                    <i class="fas fa-shopping-bag" style="width:20px;"></i> Shop
                </a>
                <a href="categories.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : '' ?>">
                    <i class="fas fa-th-large" style="width:20px;"></i> Categories
                </a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="cart.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'cart.php') ? 'active' : '' ?>">
                        <i class="fas fa-shopping-cart" style="width:20px;"></i> Cart
                    </a>
                    <a href="profile.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : '' ?>">
                        <i class="fas fa-user-circle" style="width:20px;"></i> Profile
                    </a>

                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="admin/index.php" class="nav-link admin-pill">
                            <i class="fas fa-shield-alt" style="width:20px;"></i> Admin Panel
                        </a>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="auth-buttons" style="display: flex; align-items: center; gap: 10px;">

                        <a href="login.php"
                           class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'login.php') ? 'active' : '' ?>"
                           style="border-radius: 50px; padding: 8px 16px; font-weight: 500; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-sign-in-alt" style="width:20px; text-align:center;"></i>
                            Login
                        </a>

                        <a href="register.php"
                           class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'register.php') ? 'active' : '' ?>"
                           style="border-radius: 50px; padding: 8px 16px; font-weight: 500; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-user-plus" style="width:20px; text-align:center;"></i>
                            Register
                        </a>

                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</nav>

<script>
    const hamburger = document.getElementById('userHamburger');
    const menu = document.getElementById('userNavMenu');
    const backdrop = document.getElementById('menuBackdrop');
    const icon = hamburger.querySelector('i');

    function toggleMenu() {
        const isActive = menu.classList.contains('active');

        if (isActive) {
            // Close
            menu.classList.remove('active');
            backdrop.classList.remove('active');
            hamburger.classList.remove('is-active');
            icon.classList.remove('fa-times');
            icon.classList.add('fa-bars');
        } else {
            // Open
            menu.classList.add('active');
            backdrop.classList.add('active');
            hamburger.classList.add('is-active'); // Turns blue
            icon.classList.remove('fa-bars');
            icon.classList.add('fa-times');
        }
    }

    // Trigger on Button Click
    hamburger.addEventListener('click', toggleMenu);

    // Trigger on Backdrop Click (Touching outside)
    backdrop.addEventListener('click', toggleMenu);
</script>