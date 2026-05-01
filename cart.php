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

// 2. Fetch Cart Items
$stmt = $pdo->prepare("
    SELECT ci.*, p.name, p.price, p.image_url, p.stock_quantity, p.category_id,
           c.name AS cat_name, c.icon_class         
    FROM cart_items ci 
    JOIN products p ON ci.product_id = p.product_id 
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE ci.user_id = ? 
    ORDER BY ci.cart_item_id DESC
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- AUTOMATIC CLEANUP & ADJUSTMENT LOGIC ---
$adjusted_items = [];
$deleted_items = []; // Store names of items we removed

foreach ($cart_items as $key => &$item) {

    // PRIORITY 1: SOLD OUT -> AUTO DELETE
    if ($item['stock_quantity'] <= 0) {
        // 1. Capture Name
        $deleted_items[] = $item['name'];

        // 2. Remove from Database
        $delStmt = $pdo->prepare("DELETE FROM cart_items WHERE cart_item_id = ?");
        $delStmt->execute([$item['cart_item_id']]);

        // 3. Remove from current View Array (so it doesn't render)
        unset($cart_items[$key]);
    }

    // PRIORITY 2: AVAILABLE BUT OVER STOCK -> AUTO ADJUST
    elseif ($item['quantity'] > $item['stock_quantity']) {

        $adjusted_items[] = [
                'name' => $item['name'],
                'old' => $item['quantity'],
                'new' => $item['stock_quantity']
        ];

        // 1. Update Database
        $updateStmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
        $updateStmt->execute([$item['stock_quantity'], $item['cart_item_id']]);

        // 2. Update View Data
        $item['quantity'] = $item['stock_quantity'];
        $item['was_adjusted'] = true;
    }
}
unset($item); // Break reference

// 3. Calculate Totals (Only for items that survived the loop)
$grand_total = 0;
foreach($cart_items as $item) {
    $grand_total += ($item['price'] * $item['quantity']);
}
?>

    <div class="container" style="margin-top: 40px; margin-bottom: 60px;">

        <?php if (empty($cart_items)): ?>
            <div style="text-align: center; padding: 80px; background: white; border-radius: 20px; border: 1px solid #e2e8f0;">
                <div style="font-size: 3rem; color: #cbd5e1; margin-bottom: 20px;"><i class="fas fa-shopping-cart"></i></div>
                <h2 style="color:#1e293b;">Your Cart is Empty</h2>
                <a href="products.php" class="btn btn-primary" style="margin-top:20px; border-radius:50px;">Start Shopping</a>
            </div>
        <?php else: ?>

            <div class="cart-header-section">
                <div>
                    <h2 class="cart-title">Your Shopping Cart</h2>
                    <p style="color: #64748b;">You have <span class="cart-count-badge"><?= count($cart_items) ?></span> items ready</p>
                </div>
                <div style="text-align: right;">
                    <span style="color: #64748b; font-size: 0.9rem;">Estimated Total</span>
                    <span style="font-size: 2rem; font-weight: 800; color: #1e293b;">
                    $<span id="header-total"><?= number_format($grand_total, 2) ?></span>
                </span>
                </div>
            </div>

            <?php if (!empty($deleted_items)): ?>
                <div class="cart-notification notif-danger">
                    <div class="notif-icon"><i class="fas fa-trash-alt"></i></div>
                    <div class="notif-content">
                        <h4>Items Removed</h4>
                        <p>
                            The following items are sold out and were removed from your cart:<br>
                            <?php foreach($deleted_items as $name): ?>
                                <span style="display:block; margin-top:4px; font-weight:600;">• <?= htmlspecialchars($name) ?></span>
                            <?php endforeach; ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($adjusted_items)): ?>
                <div class="cart-notification notif-warning">
                    <div class="notif-icon"><i class="fas fa-sync-alt fa-spin" style="animation-duration: 3s;"></i></div>
                    <div class="notif-content">
                        <h4>Quantities Adjusted</h4>
                        <p>
                            Due to high demand, we've updated your quantities to match stock.<br>
                            <?php foreach($adjusted_items as $adj): ?>
                                <span style="display:block; margin-top:4px; font-weight:600;">
                            • <?= htmlspecialchars($adj['name']) ?>: <?= $adj['old'] ?> &rarr; <?= $adj['new'] ?>
                        </span>
                            <?php endforeach; ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="cart-container">
                <?php foreach($cart_items as $x):
                    $wasAdjusted = isset($x['was_adjusted']) && $x['was_adjusted'] === true;
                    ?>

                    <div class="cart-row-card" id="row-<?= $x['product_id'] ?>" style="position: relative;">

                        <div class="item-group">
                            <a href="product.php?id=<?= $x['product_id'] ?>">
                                <img src="<?= htmlspecialchars($x['image_url']) ?>" class="cart-img" alt="Product">
                            </a>
                            <div class="item-info">
                                <a href="#" class="cat-link-badge info-badge">
                                    <i class="<?= htmlspecialchars($x['icon_class'] ?: 'fas fa-tag') ?>"></i>
                                    <?= htmlspecialchars($x['cat_name'] ?: 'General') ?>
                                </a>
                                <a href="product.php?id=<?= $x['product_id'] ?>" class="item-title">
                                    <?= htmlspecialchars($x['name']) ?>
                                </a>
                                <div class="info-badge price-badge">$<?= number_format($x['price'], 2) ?></div>
                            </div>
                        </div>

                        <div class="qty-group">
                            <div class="qty-wrapper">

                                <button class="qty-btn" id="btn-minus-<?= $x['product_id'] ?>"
                                        onclick="updateQty(<?= $x['product_id'] ?>, -1, <?= $x['stock_quantity'] ?>)"
                                        <?= ($x['quantity'] <= 1) ? 'disabled' : '' ?>>
                                    <i class="fas fa-minus"></i>
                                </button>

                                <input type="text"
                                       class="qty-input <?= $wasAdjusted ? 'adjusted-highlight' : '' ?>"
                                       id="qty-<?= $x['product_id'] ?>"
                                       value="<?= $x['quantity'] ?>"
                                       data-price="<?= $x['price'] ?>"
                                       readonly>


                                <button class="qty-btn" id="btn-plus-<?= $x['product_id'] ?>"
                                        onclick="updateQty(<?= $x['product_id'] ?>, 1, <?= $x['stock_quantity'] ?>)"
                                        <?= ($x['quantity'] >= $x['stock_quantity']) ? 'disabled' : '' ?>>
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <?php if($wasAdjusted): ?>
                                <span class="adjustment-note">Adjusted to max</span>
                            <?php endif; ?>

                        </div>

                        <div class="total-group">
                            $<span id="total-<?= $x['product_id'] ?>"><?= number_format($x['price'] * $x['quantity'], 2) ?></span>
                        </div>

                        <div class="action-group">
                            <button onclick="removeFromCart(<?= $x['product_id'] ?>)" class="btn-delete-cart">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top: 30px; display: flex; justify-content: space-between; align-items: center; padding: 20px; background: white; border-radius: 16px;">
                <a href="products.php" class="btn btn-secondary" style="border-radius: 50px; padding: 12px 25px;">
                    <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Continue Shopping
                </a>

                <a href="checkout.php" class="btn btn-primary" style="border-radius: 50px; padding: 14px 40px; font-size: 1.1rem; box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);">
                    Proceed to Checkout <i class="fas fa-check-circle" style="margin-left: 8px;"></i>
                </a>
            </div>

        <?php endif; ?>
    </div>

    <div id="global-stock-warning">
        <i class="fas fa-exclamation-circle"></i> <span id="global-warning-text">Max Stock Reached</span>
    </div>

    <script>
        function updateQty(productId, change, maxStock) {
            const qtyInput = document.getElementById('qty-' + productId);
            const rowTotalSpan = document.getElementById('total-' + productId);
            const headerTotalSpan = document.getElementById('header-total');

            const plusBtn = document.getElementById('btn-plus-' + productId);
            const minusBtn = document.getElementById('btn-minus-' + productId);

            let currentQty = parseInt(qtyInput.value);
            let newQty = currentQty + change;

            if (newQty < 1) return;

            // Manual Warning: If user tries to click "+" beyond stock
            if (change > 0 && newQty > maxStock) {
                showGlobalWarning(plusBtn, maxStock);
                return;
            }

            qtyInput.value = newQty;
            // Interaction stops animation
            qtyInput.classList.remove('adjusted-highlight');

            if (minusBtn) minusBtn.disabled = (newQty <= 1);
            if (plusBtn) plusBtn.disabled = (newQty >= maxStock);

            const fd = new FormData();
            fd.append('action', 'update_qty');
            fd.append('product_id', productId);
            fd.append('quantity', newQty);

            fetch('api/cart_actions.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        if(headerTotalSpan) headerTotalSpan.innerText = data.grand_total;
                        const price = parseFloat(qtyInput.getAttribute('data-price') || 0);
                        if(rowTotalSpan) {
                            rowTotalSpan.innerText = (price * newQty).toLocaleString('en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    }
                })
                .catch(err => console.error('Network Error:', err));
        }

        function showGlobalWarning(targetElement, maxStock) {
            const popup = document.getElementById('global-stock-warning');
            const textSpan = document.getElementById('global-warning-text');

            if(!popup || !targetElement) return;

            textSpan.innerText = "Max limit: " + maxStock;
            const rect = targetElement.getBoundingClientRect();
            const topPos = rect.top - 45;
            const leftPos = rect.left + (rect.width / 2) - (popup.offsetWidth / 2);

            popup.style.top = topPos + 'px';
            popup.style.left = leftPos + 'px';
            popup.classList.add('show');

            if(window.warningTimer) clearTimeout(window.warningTimer);
            window.warningTimer = setTimeout(() => {
                popup.classList.remove('show');
            }, 1500);
        }

        function removeFromCart(productId) {
            if(!confirm('Remove this item?')) return;
            const fd = new FormData();
            fd.append('action', 'update_qty');
            fd.append('product_id', productId);
            fd.append('quantity', 0);

            fetch('api/cart_actions.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        const row = document.getElementById('row-' + productId);
                        if(row) row.remove();
                        document.getElementById('header-total').innerText = data.grand_total;
                        if(data.grand_total === "0.00") location.reload();
                    }
                });
        }
    </script>

<?php include 'footer.php'; ?>