<?php
session_start();
require_once 'db.php';

// 1. Get Product ID
$id = $_GET['id'] ?? 0;
$userId = $_SESSION['user_id'] ?? 0; // Assuming you store user_id in session

// 2. Fetch Product + Category + USER CART QUANTITY
// We use a LEFT JOIN on the cart table to see how many the user already has.
// Corrected table name: 'cart_items' instead of 'cart'
// Removed 'session_id' check because the column doesn't exist in your DB.
$sql = "
    SELECT p.*, c.name as cat_name, c.icon_class,
           COALESCE(ci.quantity, 0) as user_quantity
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.category_id 
    LEFT JOIN cart_items ci ON p.product_id = ci.product_id 
         AND ci.user_id = ? 
    WHERE p.product_id = ?
";

$stmt = $pdo->prepare($sql);
// Only pass userId and productId (removed sessionId)
$stmt->execute([$userId, $id]);
$product = $stmt->fetch();

include 'header.php';

// 3. Advanced Stock Logic (Calculated on Server Side first)
if ($product) {
    $stock = (int)$product['stock_quantity'];
    $inCart = (int)$product['user_quantity'];
    $canBuy = $stock - $inCart;

    // Status Flags
    $isOutOfStock = ($stock <= 0);
    $isMaxedOut   = ($stock > 0 && $canBuy <= 0);
    $isLowStock   = ($stock > 0 && $stock <= 5); // "Hurry! Only X left"

    // Initial Badge State
    // We prepare the visibility of both badges (Stock Status vs In Cart Status)
    $showMaxBadge = $isMaxedOut ? 'opacity: 1; transform: translateY(0);' : 'opacity: 0; transform: translateY(-10px);';
    $showStockBadge = $isMaxedOut ? 'opacity: 0; transform: translateY(10px);' : 'opacity: 1; transform: translateY(0);';
}
?>

    <style>
        /* --- ANIMATION STYLES --- */

        .price-stock-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between; /* changed from space-between */
            gap: 20px; /* Adjusts distance between Price and Badge */
        }

        /* Specific Colors */
        .badge-in   { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .badge-low  { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .badge-out  { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .badge-max  { background: #d1fae5; color: #047857; border: 1px solid #6ee7b7; }

        /* --- LAYOUT STYLES --- */

        .product-page-container {
            max-width: 1200px;
            margin: 40px auto 80px;
            padding: 0 20px;
        }

        .product-grid {
            display: grid;
            grid-template-columns: 1.1fr 1fr; /* Image gets slightly more space */
            gap: 60px;
            align-items: start; /* Align to top instead of center looks better for long descriptions */
        }

        /* Card Containers */
        .product-gallery, .product-info {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 20px -5px rgba(0,0,0,0.05);
        }

        /* Image Handling */
        .product-gallery {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .main-image {
            width: 100%;
            height: auto;
            max-width: 100%;
            border-radius: 12px;
            object-fit: contain; /* Prevents image distortion */
        }

        /* Info Sections */
        .info-section {
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .info-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        /* Typography */
        .cat-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: #f8fafc; border: 1px solid #e2e8f0;
            color: #64748b; padding: 6px 14px; border-radius: 50px;
            font-size: 0.8rem; font-weight: 700; text-transform: uppercase;
            text-decoration: none; transition: all 0.2s;
        }
        .cat-badge:hover { border-color: #0D6EFD; color: #0D6EFD; background: white; }

        .product-title {
            font-size: 2.4rem; font-weight: 800; color: #1e293b;
            line-height: 1.2; margin: 15px 0 0; letter-spacing: -0.5px;
        }

        .product-price {
            font-size: 2.2rem; font-weight: 800; color: #0D6EFD;
        }

        .product-desc {
            color: #475569; font-size: 1.05rem; line-height: 1.7;
        }

        /* --- BUTTON STYLES --- */

        .btn-add-cart {
            background: #0D6EFD; color: white; border: none;
            width: 100%; padding: 18px;
            font-size: 1.1rem; font-weight: 700; border-radius: 12px;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px -1px rgba(13, 110, 253, 0.2);
        }

        .btn-add-cart:hover:not(:disabled) {
            background: #0b5ed7;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(13, 110, 253, 0.3);
        }

        .btn-add-cart:active:not(:disabled) {
            transform: scale(0.98);
        }

        /* Maxed / Disabled State */
        .btn-add-cart:disabled, .btn-add-cart.disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }

        .btn-add-cart.btn-maxed {
            background-color: #64748b !important; /* Slate Gray */
            color: #ffffff;
            cursor: not-allowed;
            opacity: 1 !important;
            box-shadow: none;
        }

        /* Trust Box */
        .trust-box {
            display: flex; gap: 20px; margin-top: 25px; padding: 15px;
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;
            justify-content: space-around;
        }
        .trust-item {
            display: flex; align-items: center; gap: 8px;
            font-size: 0.85rem; color: #64748b; font-weight: 600;
        }

        /* Back Button */
        .btn-back-shop {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px; background: white; border: 1px solid #e2e8f0;
            border-radius: 8px; color: #475569; font-weight: 600; text-decoration: none;
            transition: all 0.2s; margin-bottom: 25px;
        }
        .btn-back-shop:hover {
            border-color: #cbd5e1; color: #1e293b; transform: translateX(-3px);
        }

        /* --- MOBILE RESPONSIVENESS --- */
        @media (max-width: 900px) {
            .product-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            .product-gallery {
                padding: 20px;
            }
            .product-title {
                font-size: 1.8rem;
            }
            /* Stack price and badge on very small screens if needed */
            .price-stock-wrapper {
                flex-wrap: wrap;
            }
        }
    </style>

    <div class="product-page-container">

        <?php if(!$product): ?>
            <div style="text-align:center; padding:80px;">
                <h2>Product not found</h2>
                <a href="products.php" class="btn btn-secondary">Back to Shop</a>
            </div>
        <?php else: ?>

            <a href="products.php" class="btn-back-shop">
                <i class="fas fa-arrow-left"></i> Back to Shop
            </a>

            <div class="product-grid">

                <div class="product-gallery">
                    <img src="<?= htmlspecialchars($product['image_url']) ?>" class="main-image">
                </div>

                <div class="product-info">

                    <div class="info-section">
                        <a href="products.php?cat=<?= $product['category_id'] ?>" class="cat-badge">
                            <i class="<?= htmlspecialchars($product['icon_class'] ?: 'fas fa-layer-group') ?>"></i>
                            <?= htmlspecialchars($product['cat_name'] ?: 'Uncategorized') ?>
                        </a>
                        <h1 class="product-title"><?= htmlspecialchars($product['name']) ?></h1>
                    </div>

                    <div class="info-section">
                        <div class="price-stock-wrapper">
                            <div class="product-price">$<?= number_format($product['price'], 2) ?></div>

                            <div class="badge-wrapper" style="width: 160px;">

                                <div id="badge-stock-<?= $product['product_id'] ?>"
                                     class="dynamic-badge <?= $isOutOfStock ? 'badge-out' : ($isLowStock ? 'badge-low' : 'badge-in') ?>"
                                     style="<?= $showStockBadge ?>">
                                    <?php if($isOutOfStock): ?>
                                        <i class="fas fa-times-circle"></i> Out of Stock
                                    <?php elseif($isLowStock): ?>
                                        <i class="fas fa-exclamation-circle"></i> Hurry! Only <?= $stock ?> left
                                    <?php else: ?>
                                        <i class="fas fa-check-circle"></i> In Stock
                                    <?php endif; ?>
                                </div>

                                <div id="badge-incart-<?= $product['product_id'] ?>"
                                     class="dynamic-badge badge-max"
                                     style="<?= $showMaxBadge ?>">
                                    <i class="fas fa-check"></i> In Cart
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="info-section">
                        <div class="product-desc">
                            <?= nl2br(htmlspecialchars($product['description'])) ?>
                        </div>
                    </div>

                    <div class="info-section">
                        <?php if($isOutOfStock): ?>
                            <button disabled class="btn-add-cart disabled">
                                <i class="fas fa-ban"></i> Out of Stock
                            </button>
                        <?php elseif($isMaxedOut): ?>
                            <button disabled class="btn-add-cart btn-maxed">
                                <i class="fas fa-check"></i> Max Quantity Reached
                            </button>
                        <?php else: ?>
                            <button class="btn-add-cart"
                                    id="btn-add-<?= $product['product_id'] ?>"
                                    data-stock="<?= $stock ?>"
                                    data-incart="<?= $inCart ?>"
                                    onclick="addToCart(<?= $product['product_id'] ?>)">
                                <i class="fas fa-shopping-bag"></i> Add to Cart
                            </button>
                        <?php endif; ?>

                        <div class="trust-box">
                            <div class="trust-item">
                                <i class="fas fa-shield-alt" style="color:#0D6EFD;"></i> Secure Payment
                            </div>
                            <div class="trust-item">
                                <i class="fas fa-truck" style="color:#0D6EFD;"></i> Fast Delivery
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        <?php endif; ?>

    </div>

    <script>
        // We hook into the existing logic.
        // Ensure your main.js 'addToCart' function handles the IDs we just set up.
        // Specifically: 'badge-stock-{id}' and 'badge-incart-{id}'

        // If your main.js doesn't support the 'badge-stock-' ID specifically,
        // you can add this helper here to ensure animations work on this page:

        document.addEventListener('DOMContentLoaded', () => {
            // Optional: If you need specific initialization for this page
        });
    </script>

<?php include 'footer.php'; ?>