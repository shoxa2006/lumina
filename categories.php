<?php
require_once 'db.php';
include 'header.php';

// Fetch all categories with product counts
$sql = "SELECT c.*, 
        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) as p_count 
        FROM categories c 
        ORDER BY name";
$categories = $pdo->query($sql)->fetchAll();
?>

    <div style="background: white; border-bottom: 1px solid var(--border); padding: 40px 0;">
        <div class="container">
            <h1 style="font-size: 2rem; margin: 0; font-weight: 800;">All Categories</h1>
            <p style="color: var(--text-muted); margin: 5px 0 0; font-size: 1rem;">
                Explore our wide range of premium collections.
            </p>
        </div>
    </div>

    <div class="container" style="margin-top: 60px; margin-bottom: 100px;">

        <?php if (empty($categories)): ?>
            <div style="text-align: center; padding: 60px; background: white; border-radius: 12px; border: 1px solid var(--border);">
                <i class="fas fa-box-open" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 20px;"></i>
                <h3>No categories found</h3>
                <p style="color: var(--text-muted);">Check back later for updates.</p>
            </div>
        <?php else: ?>

            <div class="cat-grid">
                <?php foreach($categories as $c): ?>
                    <div class="cat-card" onclick="location.href='category.php?id=<?= $c['category_id'] ?>'">

                        <div class="icon-circle" style="font-size: 2rem; color: var(--primary); margin-bottom: 15px;">
                            <i class="<?= htmlspecialchars($c['icon_class'] ?: 'fas fa-layer-group') ?>"></i>
                        </div>

                        <div class="cat-name"><?= htmlspecialchars($c['name']) ?></div>
                        <div class="cat-count"><?= $c['p_count'] ?> products</div>

                        <div style="margin-top: 15px; font-size: 0.9rem; color: var(--primary); font-weight: 600;">
                            Browse Collection <i class="fas fa-arrow-right" style="font-size: 0.8rem; margin-left: 5px;"></i>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

    </div>

<?php include 'footer.php'; ?>