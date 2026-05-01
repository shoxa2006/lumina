<?php
session_start();
require_once '../db.php';
include 'header.php';

// 1. Fetch Data
$sql = "
    SELECT ci.*, u.user_id, u.full_name, u.email, p.name as product_name, p.price, p.image_url
    FROM cart_items ci
    JOIN users u ON ci.user_id = u.user_id
    JOIN products p ON ci.product_id = p.product_id
    ORDER BY u.full_name ASC, ci.added_at DESC
";
$raw_items = $pdo->query($sql)->fetchAll();

// 2. Group Data by User
$carts = [];
foreach($raw_items as $item) {
    $uid = $item['user_id'];
    if (!isset($carts[$uid])) {
        $carts[$uid] = [
                'user' => ['name' => $item['full_name'], 'email' => $item['email'], 'id' => $uid],
                'items' => [],
                'cart_total' => 0
        ];
    }
    $carts[$uid]['items'][] = $item;
    $carts[$uid]['cart_total'] += ($item['price'] * $item['quantity']);
}
?>

    <div class="container" style="padding-bottom: 80px; margin-top:40px;">

        <div class="admin-header" style="margin-bottom: 30px; display:flex; align-items:center; gap:15px;">
            <div>
                <h2 style="margin:0; font-weight: 800; font-size: 1.6rem; color:#0f172a;">Active Carts</h2>
                <p style="margin:0; color:#64748b; font-size:0.9rem;">Monitoring <?= count($carts) ?> users with active items</p>
            </div>
        </div>

        <?php if (empty($carts)): ?>
            <div class="empty-state">
                <i class="fas fa-ghost"></i>
                <p>No active carts at the moment.</p>
            </div>
        <?php else: ?>

            <div style="display: flex; flex-direction: column; gap: 30px;">
                <?php foreach ($carts as $user_cart): ?>

                    <div class="cart-group-card" id="user-card-<?= $user_cart['user']['id'] ?>">

                        <div class="cart-user-header">
                            <div class="user-info">
                                <div class="user-avatar">
                                    <?= strtoupper(substr($user_cart['user']['name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <h3 style="margin:0; font-size:1.1rem; font-weight:700; color:#1e293b;">
                                        <?= htmlspecialchars($user_cart['user']['name']) ?>
                                    </h3>
                                    <a href="mailto:<?= $user_cart['user']['email'] ?>" style="font-size:0.85rem; color:#64748b; text-decoration:none;">
                                        <?= htmlspecialchars($user_cart['user']['email']) ?>
                                    </a>
                                </div>
                            </div>
                            <div class="cart-summary-badge">
                                <span>Potential Revenue:</span>
                                <strong id="cart-total-<?= $user_cart['user']['id'] ?>" data-total="<?= $user_cart['cart_total'] ?>">
                                    $<?= number_format($user_cart['cart_total'], 2) ?>
                                </strong>
                            </div>
                        </div>

                        <div class="cart-items-wrapper">
                            <table class="simple-table">
                                <?php foreach ($user_cart['items'] as $item): ?>
                                    <tr id="cart-item-<?= $item['cart_item_id'] ?>" data-price="<?= $item['price'] ?>">

                                        <td width="60">
                                            <img src="<?= $item['image_url'] ?>" class="item-thumb">
                                        </td>

                                        <td>
                                            <div class="item-title"><?= htmlspecialchars($item['product_name']) ?></div>
                                            <div class="item-price">$<?= number_format($item['price'], 2) ?></div>
                                        </td>

                                        <td width="150">
                                            <div class="modern-qty">
                                                <button onclick="updateQty(<?= $item['cart_item_id'] ?>, -1, this, <?= $user_cart['user']['id'] ?>)">−</button>
                                                <input type="text" id="qty-input-<?= $item['cart_item_id'] ?>" value="<?= $item['quantity'] ?>" readonly>
                                                <button onclick="updateQty(<?= $item['cart_item_id'] ?>, 1, this, <?= $user_cart['user']['id'] ?>)">+</button>
                                            </div>
                                        </td>

                                        <td width="100" style="text-align:right; font-weight:700; color:#0f172a;">
                                            $<span id="item-total-<?= $item['cart_item_id'] ?>"><?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                        </td>

                                        <td width="50" style="text-align:right;">
                                            <button style="margin-left: 8px; margin-right: 27px" onclick="deleteItem(<?= $item['cart_item_id'] ?>, this, <?= $user_cart['user']['id'] ?>)" class="btn-icon-danger">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </div>

    <style>
        .cart-group-card {
            background: white; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); transition: opacity 0.3s ease;
        }
        .cart-user-header {
            background: #f8fafc; padding: 15px 25px; border-bottom: 1px solid #e2e8f0;
            display: flex; justify-content: space-between; align-items: center;
        }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .user-avatar {
            width: 40px; height: 40px; background: #3b82f6; color: white;
            border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700;
        }
        .cart-summary-badge {
            background: #fff; border: 1px solid #cbd5e1; padding: 8px 16px;
            border-radius: 50px; font-size: 0.9rem; color: #475569;
        }
        .cart-summary-badge strong { color: #16a34a; margin-left: 5px; }
        .cart-items-wrapper { padding: 0 0; padding-left: 25px; }
        .simple-table { width: 100%; border-collapse: collapse; }
        .simple-table tr { width: 100%; border-bottom: 1px solid #f1f5f9; transition: background 0.2s, opacity 0.3s; }
        /* Add this to your existing styles */
        .simple-table tr:hover {
            background-color: #f8fafc; /* Light gray-blue highlight */
            box-shadow: 0 2px 4px rgba(0,0,0,0.02); /* Very soft shadow */
            z-index: 10;
            position: relative; /* Required for z-index/transform to work */
        }
        .simple-table tr:last-child { border-bottom: none; }
        .simple-table td { padding: 15px 0; vertical-align: middle; }
        .item-thumb { width: 48px; height: 48px; border-radius: 8px; object-fit: cover; border: 1px solid #eee; }
        .item-title { font-weight: 600; color: #334155; font-size: 0.95rem; }
        .item-price { color: #94a3b8; font-size: 0.85rem; }
        .modern-qty {
            display: flex; align-items: center; border: 1px solid #e2e8f0; border-radius: 8px;
            overflow: hidden; width: 100px; background: white !important;
        }
        .modern-qty button {
            width: 30px; height: 32px; border: none; background: #fff; cursor: pointer; color: #64748b; font-weight: 700; transition: background 0.2s;
        }
        .modern-qty button:hover { background: #f1f5f9; color: #0f172a; }
        .modern-qty input { width: 40px; border: none; text-align: center; font-weight: 600; font-size: 0.9rem; color: #334155; outline: none; }
        .btn-icon-danger {
            width: 32px; height: 32px; border-radius: 6px; border: none; background: #fef2f2; color: #ef4444;
            cursor: pointer; transition: all 0.2s; display: flex; align-items: center; justify-content: center;
        }
        .btn-icon-danger:hover { background: #fee2e2; }
        .empty-state {
            text-align: center; padding: 60px; color: #94a3b8; background: white; border-radius: 16px; border: 2px dashed #e2e8f0;
        }
        .empty-state i { font-size: 3rem; margin-bottom: 15px; opacity: 0.5; }
    </style>

    <script>
        // Format currency like PHP number_format
        const formatMoney = (amount) => {
            return amount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        };

        async function updateQty(itemId, change, btn, userId) {
            const row = document.getElementById('cart-item-' + itemId);
            const input = document.getElementById('qty-input-' + itemId);
            const itemTotalEl = document.getElementById('item-total-' + itemId);
            const cartTotalEl = document.getElementById('cart-total-' + userId);

            let currentQty = parseInt(input.value);
            let newQty = currentQty + change;
            let price = parseFloat(row.dataset.price);

            // 1. Validation (Zero Check)
            if (newQty < 1) {
                if(confirm("Reduce quantity to 0? This will remove the item.")) {
                    deleteItem(itemId, btn, userId);
                }
                return;
            }

            // 2. Optimistic UI Updates (Instant!)
            input.value = newQty; // Update input
            btn.disabled = true;  // Prevent spam clicks

            // Update Item Total Text
            let newItemTotal = price * newQty;
            itemTotalEl.innerText = formatMoney(newItemTotal);

            // Update Cart Total Text
            let currentCartTotal = parseFloat(cartTotalEl.dataset.total);
            let diff = (newQty - currentQty) * price;
            let newCartTotal = currentCartTotal + diff;

            // Save new total to data attribute and text
            cartTotalEl.dataset.total = newCartTotal;
            cartTotalEl.innerText = '$' + formatMoney(newCartTotal);

            // 3. Send to Server (Silent Background Update)
            const fd = new FormData();
            fd.append('action', 'update_qty');
            fd.append('cart_item_id', itemId);
            fd.append('quantity', newQty);

            try {
                const res = await fetch('../api/admin_cart_ops.php', { method: 'POST', body: fd });
                const data = await res.json();

                if (!data.success) {
                    // Revert if server failed
                    alert("Update failed: " + data.message);
                    input.value = currentQty;
                    itemTotalEl.innerText = formatMoney(price * currentQty);
                    cartTotalEl.innerText = '$' + formatMoney(currentCartTotal);
                    cartTotalEl.dataset.total = currentCartTotal;
                }
            } catch (e) {
                console.error("Network error", e);
            } finally {
                btn.disabled = false;
            }
        }

        async function deleteItem(itemId, btn, userId) {
            if(!confirm("Are you sure you want to remove this item?")) return;

            const row = document.getElementById('cart-item-' + itemId);
            const cartTotalEl = document.getElementById('cart-total-' + userId);
            const userCard = document.getElementById('user-card-' + userId);

            // Calculate values before removing
            let price = parseFloat(row.dataset.price);
            let qty = parseInt(document.getElementById('qty-input-' + itemId).value);
            let lostAmount = price * qty;

            // Visual Feedback (Fade out)
            row.style.opacity = '0.3';
            row.style.pointerEvents = 'none';

            // Send to Server
            const fd = new FormData();
            fd.append('action', 'delete_item');
            fd.append('cart_item_id', itemId);

            try {
                const res = await fetch('../api/admin_cart_ops.php', { method: 'POST', body: fd });
                const data = await res.json();

                if (data.success) {
                    // 1. Remove Row
                    row.remove();

                    // 2. Update Cart Total
                    let currentCartTotal = parseFloat(cartTotalEl.dataset.total);
                    let newCartTotal = currentCartTotal - lostAmount;
                    cartTotalEl.dataset.total = newCartTotal;
                    cartTotalEl.innerText = '$' + formatMoney(newCartTotal);

                    // 3. Check if user has any items left
                    const remainingItems = userCard.querySelectorAll('tr[id^="cart-item-"]');
                    if (remainingItems.length === 0) {
                        // If no items, remove the whole User Card nicely
                        userCard.style.opacity = '0';
                        setTimeout(() => userCard.remove(), 300);
                    }

                } else {
                    alert("Error deleting: " + data.message);
                    row.style.opacity = '1'; // Restore
                    row.style.pointerEvents = 'auto';
                }
            } catch (e) {
                console.error(e);
                alert("Server error");
                row.style.opacity = '1';
            }
        }
    </script>

<?php include 'footer.php'; ?>