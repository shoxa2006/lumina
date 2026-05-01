<?php
session_start();
require_once 'db.php';

// 1. Get Category ID safely
$cat_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 2. Fetch Category Info
$stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = ?");
$stmt->execute([$cat_id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header("Location: categories.php");
    exit;
}

// 3. Fetch Products + Cart Logic
$user_id = $_SESSION['user_id'] ?? 0;

$sql = "SELECT p.*, 
        COALESCE(SUM(c.quantity), 0) as user_quantity 
        FROM products p 
        LEFT JOIN cart_items c ON p.product_id = c.product_id AND c.user_id = :uid 
        WHERE p.category_id = :cid 
        GROUP BY p.product_id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':uid' => $user_id, ':cid' => $cat_id]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

    <div class="container" style="margin-top: 40px; margin-bottom: 60px;">

        <div class="cp-header-section">

            <div class="cp-top-row">
                <a href="categories.php" class="cp-back-pill">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>

            <div class="cp-header-card">

                <div class="cp-header-left">
                    <div class="cp-header-icon-box">
                        <i class="<?= htmlspecialchars($category['icon_class'] ?: 'fas fa-layer-group') ?>"></i>
                    </div>
                    <div class="cp-header-text-group">
                        <div class="cp-header-label">Viewing Category</div>
                        <h1 class="cp-header-title"><?= htmlspecialchars($category['name']) ?></h1>
                    </div>
                </div>

                <div class="cp-header-right">
                <span class="cp-count-pill">
                    <?php if (count($products) > 0): ?>
                        <?= count($products) ?> Products Found
                    <?php else: ?>
                        No items yet • Check back later
                    <?php endif; ?>
                </span>
                </div>

            </div>
        </div>

        <?php if (count($products) > 0): ?>
            <div class="cp-grid">
                <?php foreach ($products as $index => $p):
                    // --- LOGIC ---
                    $stock = (int)$p['stock_quantity'];
                    $inCart = (int)$p['user_quantity'];
                    $canBuy = $stock - $inCart;

                    $isOutOfStock = ($stock <= 0);
                    $isMaxedOut   = ($stock > 0 && $canBuy <= 0);
                    $isLowStock   = ($stock > 0 && $stock <= 5);

                    // Animation Delay (Cascading Effect)
                    $animDelay = $index * 0.1;
                    ?>

                    <div class="cp-card cp-anim-up" style="animation-delay: <?= $animDelay ?>s;">

                        <a href="product.php?id=<?= $p['product_id'] ?>" class="cp-card-link"></a>

                        <div class="cp-img-wrap">
                            <img src="<?= htmlspecialchars($p['image_url']) ?>" class="cp-img" loading="lazy" alt="<?= htmlspecialchars($p['name']) ?>">

                            <?php if ($isOutOfStock): ?>
                                <span class="cp-badge cp-badge-out">Sold Out</span>
                            <?php elseif ($isMaxedOut): ?>
                                <span class="cp-badge cp-badge-max" style="opacity:1; transform:translateY(0);">In Cart</span>
                            <?php elseif ($isLowStock): ?>
                                <span class="cp-badge cp-badge-low">Only <?= $stock ?> Left</span>
                            <?php endif; ?>
                        </div>

                        <div class="cp-info">
                            <div class="cp-cat-name"><?= htmlspecialchars($category['name']) ?></div>
                            <h3 class="cp-prod-title"><?= htmlspecialchars($p['name']) ?></h3>

                            <div class="cp-bottom-row">
                                <span class="cp-price">$<?= number_format($p['price'], 2) ?></span>

                                <?php if ($isOutOfStock): ?>
                                    <button class="cp-btn cp-btn-disabled add-btn-mini disabled" disabled><i class="fas fa-ban"></i></button>
                                <?php elseif ($isMaxedOut): ?>
                                    <button class="cp-btn cp-btn-disabled add-btn-mini btn-maxed" disabled><i class="fas fa-check"></i></button>
                                <?php else: ?>
                                    <button class="cp-btn cp-btn-add"
                                            onclick="event.preventDefault(); addToCart(<?= $p['product_id'] ?>)">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="cp-empty-state">
                <i class="fas fa-box-open"></i>
                <h3>No products found here.</h3>
            </div>
        <?php endif; ?>

    </div>

<?php include 'footer.php'; ?>