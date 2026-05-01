<?php
session_start();
require_once 'db.php';
include 'header.php';

// 1. Check Session & Previous Step
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='login.php';</script>";
    exit;
}

// 2. Save Shipping Info from Step 1 into Session
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['checkout_shipping'] = $_POST;
}

// If they jumped here directly without shipping info, send them back
if (empty($_SESSION['checkout_shipping'])) {
    echo "<script>window.location.href='checkout.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];
$shippingInfo = $_SESSION['checkout_shipping'];

// 3. Fetch Cart Totals
$stmt = $pdo->prepare("SELECT p.price, ci.quantity FROM cart_items ci JOIN products p ON ci.product_id = p.product_id WHERE ci.user_id = ?");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$subtotal = 0;
foreach ($items as $item) $subtotal += $item['price'] * $item['quantity'];
$tax = $subtotal * 0.05;
$shipping = $subtotal > 100 ? 0 : 10;
$total = $subtotal + $tax + $shipping;
?>

    <div class="container" style="margin-top: 40px; margin-bottom: 80px; max-width: 800px;">

        <div style="display:flex; justify-content:center; margin-bottom: 40px; gap: 15px;">
            <div style="display:flex; align-items:center; gap:8px; color:var(--primary); opacity: 0.6;">
                <div style="width:30px; height:30px; background:#e0f2fe; color:var(--primary); border-radius:50%; display:flex; align-items:center; justify-content:center;"><i class="fas fa-check"></i></div>
                Shipping
            </div>
            <div style="width: 50px; height: 2px; background: var(--primary); margin-top: 15px;"></div>
            <div style="display:flex; align-items:center; gap:8px; color:var(--primary); font-weight:700;">
                <div style="width:30px; height:30px; background:var(--primary); color:white; border-radius:50%; display:flex; align-items:center; justify-content:center;">2</div>
                Payment
            </div>
        </div>

        <div class="layout-grid" style="grid-template-columns: 1.5fr 1fr; gap: 30px; align-items:start;">

            <div class="admin-card">
                <h3 style="margin-bottom:20px;">Payment Method</h3>

                <div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px; border-radius:8px; display:flex; align-items:center; gap:10px; font-size:0.9rem; margin-bottom:20px;">
                    <i class="fas fa-lock"></i> All transactions are secure and encrypted.
                </div>

                <label>Card Number</label>
                <div style="position:relative; margin-bottom:20px;">
                    <input type="text" class="form-control" placeholder="0000 0000 0000 0000" maxlength="19">
                    <i class="fab fa-cc-visa" style="position:absolute; right:15px; top:12px; font-size:1.5rem; color:#64748b;"></i>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
                    <div>
                        <label>Expiration</label>
                        <input type="text" class="form-control" placeholder="MM / YY">
                    </div>
                    <div>
                        <label>CVV</label>
                        <input type="text" class="form-control" placeholder="123">
                    </div>
                </div>

                <div style="margin-top: 30px; display:flex; justify-content:space-between; align-items:center;">
                    <a href="checkout.php" style="color:var(--text-muted); text-decoration:none;">
                        <i class="fas fa-arrow-left"></i> Change Address
                    </a>
                </div>
            </div>

            <div class="admin-card" style="background: #f8fafc;">
                <h3 style="margin-bottom:20px; font-size:1.1rem;">Order Summary</h3>

                <div style="margin-bottom:20px; padding-bottom:15px; border-bottom:1px dashed var(--border);">
                    <div style="font-size:0.85rem; color:var(--text-muted);">Ship to:</div>
                    <div style="font-weight:600;"><?= htmlspecialchars($shippingInfo['address']) ?></div>
                    <div style="font-size:0.9rem;"><?= htmlspecialchars($shippingInfo['city']) ?>, <?= htmlspecialchars($shippingInfo['state']) ?></div>
                </div>

                <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                    <span style="color:var(--text-muted);">Subtotal</span>
                    <span>$<?= number_format($subtotal, 2) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                    <span style="color:var(--text-muted);">Shipping</span>
                    <span style="color:#16a34a;"><?= $shipping == 0 ? 'Free' : '$'.number_format($shipping, 2) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:20px; font-weight:800; font-size:1.2rem;">
                    <span>Total</span>
                    <span style="color:var(--primary);">$<?= number_format($total, 2) ?></span>
                </div>

                <button onclick="processPayment()" id="payBtn" class="btn btn-primary w-100" style="padding:15px; border-radius:50px; font-size:1.1rem; box-shadow:0 4px 15px rgba(13,110,253,0.3);">
                    Pay $<?= number_format($total, 2) ?>
                </button>
            </div>
        </div>
    </div>

    <script>
        async function processPayment() {
            const btn = document.getElementById('payBtn');
            const originalText = btn.innerHTML;

            // 1. UI Loading State
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;

            // 2. Simulate Delay
            await new Promise(r => setTimeout(r, 1500));

            // 3. Send to API
            const fd = new FormData();
            fd.append('action', 'checkout');

            try {
                const res = await fetch('api/cart_actions.php', { method: 'POST', body: fd });
                const data = await res.json();

                if (data.success) {
                    modal.show('Success', 'Order confirmed! Redirecting...', 'success', 'index.php');
                } else {
                    modal.show('Error', data.message || 'Failed.', 'error');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            } catch(e) {
                modal.show('Error', 'Network error', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }
    </script>

<?php include 'footer.php'; ?>