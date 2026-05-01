<?php
session_start();
require_once 'db.php';

// 1. Security & Cart Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$order_success = false; // Initialize variable

// 2. Fetch User & Cart Items
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$cartStmt = $pdo->prepare("
    SELECT ci.*, p.name, p.price, p.image_url, p.stock_quantity 
    FROM cart_items ci 
    JOIN products p ON ci.product_id = p.product_id 
    WHERE ci.user_id = ?
");
$cartStmt->execute([$user_id]);
$cart_items = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($cart_items)) {
    header("Location: products.php");
    exit;
}

$total = 0;
foreach($cart_items as $item) {
    $total += ($item['price'] * $item['quantity']);
}

// 3. HANDLE ORDER SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $phone = trim($_POST['phone']);
    $pickup_date = $_POST['pickup_date'];
    $student_id = trim($_POST['student_id']);

    if (empty($phone) || empty($pickup_date) || empty($student_id)) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            $pdo->beginTransaction();

            // A. Create Order Record (UPDATED SQL)
            $sql = "INSERT INTO orders (user_id, total, status, phone, pickup_date, student_id, created_at) 
                    VALUES (?, ?, 'pending', ?, ?, ?, NOW())";

            $pdo->prepare($sql)->execute([
                    $user_id,
                    $total,
                    $phone,
                    $pickup_date,
                    $student_id
            ]);

            $order_id = $pdo->lastInsertId();

            // B. Process Items
            foreach ($cart_items as $item) {
                if ($item['stock_quantity'] < $item['quantity']) {
                    throw new Exception("Sorry! Not enough stock for " . $item['name']);
                }

                $updateStock = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?");
                $updateStock->execute([$item['quantity'], $item['product_id']]);

                $sqlItem = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
                $pdo->prepare($sqlItem)->execute([
                        $order_id,
                        $item['product_id'],
                        $item['quantity'],
                        $item['price']
                ]);
            }

            // C. Clear Cart
            $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?")->execute([$user_id]);

            $pdo->commit();

            // D. Success State
            $order_success = true;
            $success_date = htmlspecialchars($pickup_date);

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

include 'header.php';
?>

    <style>
        /* Inline CSS Improvement for cleaner UI */
        .checkout-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .full-width {
            grid-column: span 2;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #475569;
            margin-bottom: 8px;
            display: block;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: #0D6EFD;
            outline: none;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
        }

        .form-note {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            padding: 15px;
            border-radius: 8px;
            color: #1e40af;
            font-size: 0.9rem;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .checkout-form-grid {
                grid-template-columns: 1fr;
            }
            .full-width {
                grid-column: span 1;
            }
        }
    </style>

    <div class="container" style="margin-top: 40px; margin-bottom: 80px; max-width: 1280px;">

        <h2 style="font-weight: 800; font-size: 2rem; margin-bottom: 30px; color: #1e293b;">
            Checkout
        </h2>

        <?php if($error): ?>
            <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fecaca;">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="checkout-grid">

                <div class="checkout-card">
                    <h3 style="margin-bottom: 25px; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px;">
                        <i class="fas fa-user-check" style="color: #0D6EFD; margin-right: 10px;"></i>
                        Pickup Details
                    </h3>

                    <div class="checkout-form-grid">

                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" readonly style="background: #f1f5f9; color: #64748b; cursor: not-allowed;">
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-id-card" style="color:#64748b; margin-right:5px;"></i>
                                Student ID <span style="color:red">*</span>
                            </label>
                            <input type="text" name="student_id" class="form-control" placeholder="e.g. U2010155" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background: #f1f5f9; color: #64748b; cursor: not-allowed;">
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-phone-alt" style="color:#64748b; margin-right:5px;"></i>
                                Phone Number <span style="color:red">*</span>
                            </label>
                            <input type="tel" name="phone" class="form-control" placeholder="+998 90 123 45 67" required>
                        </div>

                        <div class="form-group full-width">
                            <label class="form-label">
                                <i class="fas fa-calendar-alt" style="color:#64748b; margin-right:5px;"></i>
                                Preferred Pickup Date <span style="color:red">*</span>
                            </label>
                            <input type="date" name="pickup_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="full-width form-note">
                            <i class="fas fa-info-circle" style="margin-top: 3px;"></i>
                            <div>
                                <strong>Important:</strong> Please bring your Student ID card when collecting your order.
                                Orders must be picked up within 24 hours of the selected date.
                            </div>
                        </div>

                    </div>
                </div>

                <div class="checkout-card" style="background: #f8fafc; height: fit-content;">
                    <h3 style="margin-bottom: 25px;">Order Summary</h3>

                    <div class="summary-list-wrapper" style="margin-bottom: 25px;">
                        <?php foreach($cart_items as $item): ?>
                            <div class="summary-item">
                                <div class="item-left">
                                    <img src="<?= htmlspecialchars($item['image_url']) ?>" class="item-img" alt="Product">
                                    <div>
                                        <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                                        <div class="item-qty">Qty: <?= $item['quantity'] ?></div>
                                    </div>
                                </div>
                                <div class="item-price">
                                    $<?= number_format($item['price'] * $item['quantity'], 2) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding-top: 20px; border-top: 2px solid #e2e8f0;">
                        <span style="font-size: 1.1rem; color: #64748b;">Total Amount</span>
                        <span style="font-size: 1.8rem; font-weight: 800; color: #0D6EFD;">
                        $<?= number_format($total, 2) ?>
                    </span>
                    </div>

                    <button type="submit" class="btn-confirm">
                        Confirm & Place Order <i class="fas fa-arrow-right" style="margin-left: 8px;"></i>
                    </button>

                    <a href="cart.php" style="display: block; text-align: center; margin-top: 20px; color: #64748b; text-decoration: none; font-size: 0.9rem;">
                        Back to Cart
                    </a>
                </div>

            </div>
        </form>
    </div>

<?php include 'footer.php'; ?>

<?php if ($order_success): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof modal !== 'undefined') {
                modal.show(
                    'Order Confirmed!',
                    'Order placed successfully! Please pick it up on <?= $success_date ?>. Don\'t forget your ID!',
                    'success',
                    'profile.php'
                );
            } else {
                alert('Order Placed Successfully! Pickup Date: <?= $success_date ?>');
                window.location.href = 'profile.php';
            }
        });
    </script>
<?php endif; ?>