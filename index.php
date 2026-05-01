<?php
require_once 'db.php';
include 'header.php';

// 1. Fetch Featured Categories (Top 4)
$catStmt = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) as p_count FROM categories c LIMIT 4");
$cats = $catStmt->fetchAll();

// 2. Fetch User's Current Cart Quantities (Map: product_id => quantity)
$cartMap = [];
if (isset($_SESSION['user_id'])) {
    $cStmt = $pdo->prepare("SELECT product_id, quantity FROM cart_items WHERE user_id = ?");
    $cStmt->execute([$_SESSION['user_id']]);
    // Creates an array like: [101 => 2, 105 => 1] (Product 101 has 2 in cart)
    $cartMap = $cStmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// 3. Your Existing Product Fetch (No changes needed here)
$prodStmt = $pdo->query("
    SELECT p.*, c.name as cat_name, c.icon_class 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.category_id 
    ORDER BY RANDOM() 
    LIMIT 8
");
$featured = $prodStmt->fetchAll();
?>

    <section style="background: var(--bg-card); padding: 80px 0; border-bottom: 1px solid var(--border); position: relative; overflow: hidden; margin-bottom: 0 !important;">
<!--        <div class="hero-blob-animated"></div>-->
        <div class="container" style="position: relative; z-index: 1; text-align: center;">
            <span class="badge" style="background: #e0f2fe; color: #0284c7; font-size: 0.9rem; margin-bottom: 20px; display: inline-block;">New Collection 2025</span>
            <h1 style="font-size: 4rem; font-weight: 800; line-height: 1.1; margin-bottom: 20px; letter-spacing: -2px;">
                Next Gen <span style="background: var(--accent-grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Technology</span>
            </h1>
            <p style="font-size: 1.25rem; color: var(--text-muted); max-width: 600px; margin: 0 auto 30px;">
                Upgrade your lifestyle with our curated selection of premium electronics and minimalist fashion staples.
            </p>
            <div class="hero-actions-group">
                <a href="products.php" class="btn-hero-primary">
                    Shop Now
                </a>

                <a href="#trending" class="btn-hero-secondary">
                    View Trending
                </a>
            </div>
        </div>
    </section>

    <div style="background: white; border-bottom: 1px solid var(--border);">
        <div class="container">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px; padding: 50px 0;">

                <div style="display: flex; align-items: center; gap: 20px;">
                    <div class="feature-icon-box grad-blue">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 1.1rem; margin: 0; font-weight:700;">Free Shipping</h4>
                        <span style="font-size: 0.9rem; color: var(--text-muted);">On orders over $100</span>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 20px;">
                    <div class="feature-icon-box grad-green">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 1.1rem; margin: 0; font-weight:700;">Secure Payment</h4>
                        <span style="font-size: 0.9rem; color: var(--text-muted);">100% protected</span>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 20px;">
                    <div class="feature-icon-box grad-purple">
                        <i class="fas fa-undo"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 1.1rem; margin: 0; font-weight:700;">Easy Returns</h4>
                        <span style="font-size: 0.9rem; color: var(--text-muted);">30 day guarantee</span>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 20px;">
                    <div class="feature-icon-box grad-orange">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 1.1rem; margin: 0; font-weight:700;">24/7 Support</h4>
                        <span style="font-size: 0.9rem; color: var(--text-muted);">Dedicated team</span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="container">

        <?php
        // 1. Fetch ONLY ACTIVE Admin Slides
        $slides = $pdo->query("
    SELECT s.*, c.name as category_name, c.icon_class
    FROM slider_slides s
    LEFT JOIN products p ON s.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE s.is_active = 1  -- ADDED THIS LINE
    ORDER BY s.display_order ASC, s.slide_id DESC
")->fetchAll();

        // 2. Fallback: If no slides, get 3 Random Products
        if(empty($slides)) {
            $slides = $pdo->query("
        SELECT p.product_id, p.name as heading, p.description as subheading, p.image_url, c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        ORDER BY RANDOM() LIMIT 3
    ")->fetchAll();

            // Normalize data structure for fallback
            foreach($slides as &$s) {
                $s['btn_text'] = 'View Details';
                $s['btn_link'] = 'product.php?id=' . $s['product_id'];
                // Truncate description for subheading
                $s['subheading'] = substr($s['subheading'], 0, 60) . '...';
            }
        }
        ?>

        <div class="ms-container">

            <button class="ms-nav-btn ms-prev" id="msPrevBtn" aria-label="Previous Slide">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="ms-nav-btn ms-next" id="msNextBtn" aria-label="Next Slide">
                <i class="fas fa-chevron-right"></i>
            </button>

            <div class="ms-track" id="msTrack">
                <?php foreach($slides as $index => $s): ?>
                    <div class="ms-slide">
                        <div class="ms-image" style="background-image: url('<?= htmlspecialchars($s['image_url']) ?>');"></div>

                        <div class="ms-overlay">
                            <div class="ms-content">
                                <?php if(!empty($s['category_name'])): ?>
                                    <span class="ms-badge">
                                        <i class="<?= !empty($s['icon_class']) ? htmlspecialchars($s['icon_class']) : 'fas fa-layer-group' ?>"style="margin-right: 6px;"></i>
                                        <?= strtoupper(htmlspecialchars($s['category_name'])) ?>
                                    </span>
                                <?php endif; ?>

                                <h2 class="ms-title"><?= htmlspecialchars($s['heading']) ?></h2>

                                <?php if(!empty($s['subheading'])): ?>
                                    <p class="ms-desc"><?= htmlspecialchars($s['subheading']) ?></p>
                                <?php endif; ?>

                                <a href="<?= htmlspecialchars($s['btn_link'] ?? '#') ?>" class="ms-btn">
                                    <?= htmlspecialchars($s['btn_text']) ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="ms-dots">
                <?php foreach($slides as $i => $s): ?>
                    <button class="ms-dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" aria-label="Go to slide <?= $i + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: end; margin: 80px 0 30px;">
            <div>
                <h2 class="section-title" style="text-align: left; margin: 0;">Browse by Category</h2>
                <p style="color: var(--text-muted); margin-top: 5px;">Find exactly what you need.</p>
            </div>
            <a href="categories.php" style="color: var(--primary); font-weight: 600;">View All <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="cat-grid">
            <?php foreach($cats as $c): ?>
                <div class="cat-card" onclick="location.href='products.php?category_id=<?= $c['category_id'] ?>'">
                    <div style="font-size: 2.5rem; color: var(--primary); margin-bottom: 15px; opacity: 0.8;">
                        <i class="<?= htmlspecialchars($c['icon_class'] ?: 'fas fa-layer-group') ?>"></i>
                    </div>
                    <div class="cat-name" style="font-size: 1.1rem; font-weight: 700;"><?= htmlspecialchars($c['name']) ?></div>
                    <div class="cat-count"><?= $c['p_count'] ?> products</div>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="trending" style="margin-top: 80px; margin-bottom: 30px;">
            <h2 class="section-title" style="margin: 0;">Trending Now</h2>
            <p class="text-center" style="color: var(--text-muted);">Top picks for this week.</p>
        </div>

        <div class="products-grid" style="margin-bottom: 100px;">
            <?php foreach($featured as $index => $p): ?>
                <?php
                // --- 1. PHP INITIAL CALCULATION ---
                $stock = (int)$p['stock_quantity'];

                // Check how many this user ALREADY has in cart (from the map we built earlier)
                $inCart = isset($cartMap[$p['product_id']]) ? (int)$cartMap[$p['product_id']] : 0;

                // Math: Can they buy more?
                $canBuy = $stock - $inCart;

                // Flags
                $isOutOfStock = ($stock <= 0);
                $isMaxedOut = ($stock > 0 && $canBuy <= 0); // User has all available items
                $isLowStock = ($stock > 0 && $stock <= 5);
                $daysOld = (time() - strtotime($p['created_at'])) / (60 * 60 * 24);
                $isNew = ($daysOld <= 7);

                // ... inside your foreach loop ...

                // BADGE LOGIC
                $badgeHTML = '';

                // 1. "Sold Out" (Permanent)
                if ($isOutOfStock) {
                    $badgeHTML .= '<span class="prod-badge badge-out">Sold Out</span>';
                }

                // 2. "In Cart" (Hidden by default, shown by JS or PHP if maxed)
                // Note: We use style="opacity:1; transform:translateY(0)" if already maxed out
                $inCartStyle = $isMaxedOut ? 'opacity: 1; transform: translateY(0);' : 'opacity: 0; transform: translateY(-5px);';
                $badgeHTML .= '<span class="prod-badge badge-max" id="badge-incart-'.$p['product_id'].'" style="'.$inCartStyle.'">In Cart</span>';

                // 3. "Low Stock" (Give it an ID so JS can hide it)
                if ($isLowStock && !$isMaxedOut) {
                    $badgeHTML .= '<span class="prod-badge badge-low" id="badge-low-'.$p['product_id'].'">Only '.$stock.' Left</span>';
                }

                // 4. "New" (Give it an ID so JS can hide it)
                if ($isNew && !$isLowStock && !$isMaxedOut && !$isOutOfStock) {
                    $badgeHTML .= '<span class="prod-badge badge-new" id="badge-new-'.$p['product_id'].'">NEW</span>';
                }

                $catIcon = !empty($p['icon_class']) ? $p['icon_class'] : 'fas fa-layer-group';
                ?>

                <div class="product-card" style="animation-delay: <?= $index * 0.05 ?>s">

                    <a href="product.php?id=<?= $p['product_id'] ?>" class="full-card-link"></a>

                    <div class="product-img-wrap">
                        <img src="<?= htmlspecialchars($p['image_url']) ?>" class="product-img" alt="<?= htmlspecialchars($p['name']) ?>">
                        <?= $badgeHTML ?>
                    </div>

                    <div class="product-info">
                        <div class="product-cat">
                            <i class="<?= htmlspecialchars($catIcon) ?>"></i>
                            <?= htmlspecialchars($p['cat_name'] ?? 'General') ?>
                        </div>

                        <h3 class="product-title"><?= htmlspecialchars($p['name']) ?></h3>

                        <div class="product-bottom">
                            <span class="product-price">$<?= number_format($p['price'], 2) ?></span>

                            <?php if ($isOutOfStock): ?>
                                <button class="add-btn-mini disabled" disabled><i class="fas fa-ban"></i></button>

                            <?php elseif ($isMaxedOut): ?>
                                <button class="add-btn-mini btn-maxed" disabled>
                                    <i class="fas fa-check"></i>
                                </button>

                            <?php else: ?>
                                <button class="add-btn-mini"
                                        id="btn-add-<?= $p['product_id'] ?>"
                                        data-stock="<?= $stock ?>"
                                        data-incart="<?= $inCart ?>"
                                        style="position: relative; z-index: 2;"
                                        onclick="event.preventDefault(); addToCart(<?= $p['product_id'] ?>)">
                                    <i class="fas fa-plus"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

<?php include 'footer.php'; ?>

<script>

    async function addToCart(productId) {
        const btn = document.getElementById('btn-add-' + productId);
        const icon = btn.querySelector('i');

        // 1. SECURITY LOCK
        if (btn.classList.contains('processing')) return;
        btn.classList.add('processing');
        btn.disabled = true;

        // UI: Spinner
        const originalIconClass = 'fas fa-plus';
        icon.className = 'fas fa-spinner fa-spin';

        let stock = parseInt(btn.getAttribute('data-stock'));
        let inCart = parseInt(btn.getAttribute('data-incart'));

        try {
            const fd = new FormData();
            fd.append('action', 'add');
            fd.append('product_id', productId);
            fd.append('quantity', 1);

            const response = await fetch('api/cart_actions.php', { method: 'POST', body: fd });
            const data = await response.json();

            if (data.success) {
                inCart++;
                btn.setAttribute('data-incart', inCart);

                // 2. DETERMINE FUTURE STATE (But don't apply it yet)
                // We just update the BADGES here so the background looks correct
                const isNowMaxed = (inCart >= stock);

                if (isNowMaxed) {
                    // Update Badges immediately (Visual feedback)
                    const lowBadge = document.getElementById('badge-low-' + productId);
                    const newBadge = document.getElementById('badge-new-' + productId);
                    if (lowBadge) lowBadge.style.opacity = '0';
                    if (newBadge) newBadge.style.opacity = '0';

                    const incartBadge = document.getElementById('badge-incart-' + productId);
                    if (incartBadge) {
                        incartBadge.style.opacity = '1';
                        incartBadge.style.transform = 'translateY(0)';
                    }
                }

                // 3. SAVE STATE GLOBAL (Waiting for Modal Close)
                activeCartState = {
                    btnId: 'btn-add-' + productId,
                    isMaxed: isNowMaxed,
                    originalIcon: originalIconClass
                };

                // 4. SHOW MODAL (Button is STILL spinning)
                if (typeof modal !== 'undefined') {
                    modal.show('Added to Cart', 'Item added successfully!', 'success');
                }

                if(typeof updateCartCount === 'function') updateCartCount(data.total_items);

            } else {
                // Error: Unlock immediately
                icon.className = originalIconClass;
                btn.classList.remove('processing');
                btn.disabled = false;
                alert(data.message);
            }

        } catch (e) {
            console.error(e);
            icon.className = originalIconClass;
            btn.classList.remove('processing');
            btn.disabled = false;
        }
    }

</script>