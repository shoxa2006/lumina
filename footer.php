<?php
// Ensure DB connection if not already present
require_once __DIR__ . '/db.php';

// Fetch Categories for the footer links
$footerCats = $pdo->query("SELECT * FROM categories ORDER BY name LIMIT 5")->fetchAll();
?>

<footer class="modern-footer">
    <div class="container">
        <div class="footer-content">

            <div class="lumina-footer">
                <div style="font-size: 1.4rem; font-weight: 700; color: white; margin-bottom: 10px;">
                    <i class="fas fa-bolt" style="color: #0D6EFD;"></i> Lumina
                </div>
                <p style="line-height: 1.5; opacity: 0.8;">
                    Elevating your lifestyle with premium electronics and minimalist fashion. Quality meets modern design.
                </p>
                <div class="social-row social-icons">
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
<!--                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>-->
<!--                    <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>-->
                    <a href="#" class="social-icon"><i class="fab fa-telegram"></i></a>
                </div>
            </div>

            <div class="footer-not-show">
                <div class="footer-heading">Shop</div>
                <ul class="footer-nav">
                    <li><a href="products.php" class="footer-link-item">
                            <i class="fas fa-border-all footer-icon"></i>
                            <span>All Products</span>
                        </a></li>
                    <?php foreach($footerCats as $cat):
                        $catIcon = !empty($cat['icon_class']) ? $cat['icon_class'] : 'fas fa-tag';
                        ?>
                        <li>
                            <a href="products.php?category_id=<?= $cat['category_id'] ?>" class="footer-link-item">

                                <i class="<?= htmlspecialchars($catIcon) ?> footer-icon"></i>

                                <span><?= htmlspecialchars($cat['name']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div>
                <div class="footer-heading">Company</div>
                <ul class="footer-nav">
                    <li>
                        <a href="about.php" class="footer-link-item">
                            <i class="fas fa-info-circle footer-icon"></i>
                            <span>About Us</span>
                        </a>
                    </li>
                    <li>
                        <a href="contact.php" class="footer-link-item">
                            <i class="fas fa-headset footer-icon"></i>
                            <span>Contact Support</span>
                        </a>
                    </li>
                    <li>
                        <a href="returns.php" class="footer-link-item">
                            <i class="fas fa-undo footer-icon"></i>
                            <span>Returns & Refunds</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <div>&copy; <?php echo date('Y'); ?> Lumina Inc. All rights reserved.</div>
        </div>
    </div>
</footer>

<script src="js/app.js"></script>
<script src="js/slider.js"></script>
</body>
</html>