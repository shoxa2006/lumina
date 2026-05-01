<nav class="navbar">
    <div class="container nav-flex">

        <a href="index.php" class="brand">
            <i class="fas fa-bolt" style="color: var(--primary);"></i> Lumina
        </a>

        <button class="hamburger" id="userHamburger">
            <i class="fas fa-bars"></i>
        </button>

        <div class="nav-menu-wrapper" id="userNavMenu">

            <div class="nav-links">
                <a href="index.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>">
                    Home
                </a>
                <a href="categories.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : '' ?>">
                    Categories
                </a>
                <a href="products.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'products.php') ? 'active' : '' ?>">
                    Shop
                </a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="cart.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'cart.php') ? 'active' : '' ?>">
                        <i class="fas fa-shopping-cart"></i> Cart
                    </a>

                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="admin/index.php" class="admin-link">
                            Admin Panel
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="auth-buttons">
                    <a href="profile.php" class="btn-profile">
                        <i class="fas fa-user-circle" style="color:var(--primary);"></i> Profile
                    </a>
                    <a href="logout.php" class="btn-logout">
                        Logout
                    </a>
                </div>
            <?php else: ?>
                <div class="auth-buttons" style="border:none;">
                    <a href="login.php" style="color:var(--text-main); font-weight:600; text-decoration:none; display:flex; gap:5px; align-items:center;">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="register.php" style="background:var(--primary); color:white; padding:8px 20px; border-radius:50px; text-decoration:none; font-weight:600; font-size:0.9rem;">
                        Get Started <i class="fas fa-arrow-right" style="font-size:0.8rem;"></i>
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</nav>

<script>
    // Mobile Toggle Logic
    document.getElementById('userHamburger').addEventListener('click', function() {
        document.getElementById('userNavMenu').classList.toggle('active');
        const icon = this.querySelector('i');
        icon.classList.toggle('fa-bars');
        icon.classList.toggle('fa-times');
    });
</script>