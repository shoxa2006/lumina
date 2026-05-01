<?php
session_start();
require_once 'db.php';
include 'header.php';

// 1. Security & Data Fetching
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='login.php';</script>";
    exit;
}

$order_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// A. Fetch Main Order Details
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    echo "<div class='container' style='padding:50px; text-align:center;'>
            <h2>Order not found</h2>
            <a href='profile.php' class='btn btn-primary'>Back to Orders</a>
          </div>";
    include 'footer.php';
    exit;
}

// B. Fetch Order Items + Product Info (Image, Category Icon, Current Stock)
$itemStmt = $pdo->prepare("
    SELECT oi.*, p.name, p.image_url, p.category_id, p.stock_quantity as current_stock, 
           c.name as cat_name, c.icon_class as cat_icon
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$order_id]);
$items = $itemStmt->fetchAll();

// --- GLOBAL VARIABLES ---

// 1. Standardize Status
$statusRaw = strtolower($order['status'] ?? 'pending');

// 2. Define Cancelled State (Checks for all variations)
$isCancelled = in_array($statusRaw, [
        'cancelled',
        'cancelled_user',
        'cancelled_admin',
        'failed',
        'refunded'
]);

// 3. Format Date for Header
$placedDate = date('M d, Y', strtotime($order['created_at']));
$placedTime = date('h:i A', strtotime($order['created_at']));

?>

<style>
    /* 1. Text Fade Effect (Applied by JS when date changes) */
    .fade-update {
        opacity: 0.2;
        transform: translateY(2px);
        transition: opacity 0.3s ease, transform 0.3s ease;
    }

    /* 2. Live Sync Indicator (The small badge next to title) */
    #tracker-sync-status {
        font-size: 0.75rem;
        color: #64748b;
        margin-left: 12px;
        opacity: 0; /* Hidden by default */
        transition: opacity 0.5s ease;
        background: #f1f5f9;
        padding: 2px 8px;
        border-radius: 12px;
    }

    /* JS adds this class to make it visible */
    #tracker-sync-status.visible {
        opacity: 1;
    }

    /* 3. Smooth Connector Transition (Only if you don't have it) */
    .od-step, .od-step::after {
        transition: all 0.6s cubic-bezier(0.25, 0.8, 0.25, 1);
    }

    .od-step::after {
        content: '';
        position: absolute;
        top: 18px;
        left: 50%;
        width: 100%;
        height: 4px;
        background: #e2e8f0;
        z-index: -1;
        transition: background 0.35s ease;
    }

    .od-step:last-child::after { display: none; }

    /* completed -> active (normal steps) */
    .od-step.connector-completed-to-active::after {
        background: linear-gradient(90deg, #475569 0%, #0D6EFD 100%);
    }

    /* completed -> ready for pickup (purple) */
    .od-step.connector-completed-to-pickup::after {
        background: linear-gradient(90deg, #475569 0%, #7e22ce 100%);
    }

    /* active (blue) -> pending */
    .od-step.connector-active-to-pending::after {
        background: linear-gradient(90deg, #0D6EFD 0%, #e2e8f0 100%);
    }

    /* ready for pickup -> pending (purple -> light purple) */
    .od-step.connector-pickup-to-pending::after {
        background: linear-gradient(90deg, #7e22ce 0%, #e9d5ff 100%);
    }

    /* both completed (solid, no gradient) */
    .od-step.connector-solid-completed::after {
        background: #475569;
    }

    /* completed -> delivered */
    .od-step.connector-completed-to-delivered::after {
        background: linear-gradient(90deg, #475569 0%, #10b981 100%);
    }

    /* ready for pickup active step */
    .od-step.pickup-active {
        /*background: #f3e8ff;*/
        border-radius: 12px;
    }

    /* dot */
    .od-step.pickup-active .od-step-dot {
        background: #7e22ce;
        color: #ffffff;
        border: 2px solid #7e22ce;
        animation: pulse-purple-dot 2s infinite !important;
    }

    /* label */
    .od-step.pickup-active .od-step-label {
        color: #7e22ce;
        font-weight: 600;
    }

    /* date text */
    .od-step.pickup-active .od-step-date {
        color: #7e22ce;
    }

    /* completed steps */
    .od-step.completed .od-step-label {
        color: #475569;
    }

    .od-step.completed .od-step-date {
        color: #64748b;
    }

    /* active (blue) */
    .od-step.active:not(.pickup-active) .od-step-label {
        color: #0D6EFD;
    }

    .od-step.active:not(.pickup-active) .od-step-date {
        color: #0D6EFD;
    }

    /* delivered */
    .od-step.step-delivered .od-step-label,
    .od-step.step-delivered .od-step-date {
        color: #10b981 !important;
    }

    /*!* 1. The Icon Animation ("Him") *!*/
    /*.od-alert-cancelled .od-alert-icon {*/
    /*    animation: slide-in-text 0.5s ease-out forwards;*/
    /*    opacity: 0;*/
    /*    transform: translateX(15px);*/
    /*}*/

    /*!* We target the direct div sibling of the icon *!*/
    /*.od-alert-cancelled > div, .od-track-order {*/
    /*    opacity: 0;*/
    /*    transform: translateX(15px); !* Start slightly to the right *!*/
    /*    animation: slide-in-text 0.5s ease-out forwards;*/
    /*}*/

    /*!*!* --- Keyframes --- *!*!*/
    /*!*@keyframes pop-in-icon {*!*/
    /*!*    to { opacity: 1; transform: scale(1), translateX(0); }*!*/
    /*!*}*!*/

    /*@keyframes slide-in-text {*/
    /*    to { opacity: 1; transform: translateX(0); }*/
    /*}*/

    /* 1. Animation for switching TO Cancelled (Shrink & Fade) */
    .morph-to-cancelled {
        opacity: 0;
        transform: scale(0.95);
    }

    /* 2. Animation for switching BACK to Tracker (Unfold) */
    .animate-restore-tracker {
        animation: unfold-tracker 0.6s ease-out forwards;
    }

    @keyframes unfold-tracker {
        from {
            opacity: 0;
            transform: translateY(-20px);
            max-height: 100px;
        }
        to {
            opacity: 1;
            transform: translateY(0);
            max-height: 800px; /* Big enough to fit tracker */
        }
    }

    /* 3. Staggered entry for the steps (Ordered, Confirmed...) */
    .restore-step-entry {
        opacity: 0;
        transform: translateX(-20px);
        animation: slide-in-step 0.4s ease-out forwards;
    }

    @keyframes slide-in-step {
        to { opacity: 1; transform: translateX(0); }
    }

    /* Delays for each step so they appear one by one */
    .restore-step-entry:nth-child(1) { animation-delay: 0.1s; }
    .restore-step-entry:nth-child(2) { animation-delay: 0.2s; }
    .restore-step-entry:nth-child(3) { animation-delay: 0.3s; }
    .restore-step-entry:nth-child(4) { animation-delay: 0.4s; }

</style>

    <div class="od-container">

        <div class="od-header">

            <a href="profile.php" class="od-back-btn">
                <i class="fas fa-arrow-left"></i>
                <span>Back to My Orders</span>
            </a>

            <div class="od-header-main">

                <div class="od-header-info">
                    <h1 class="od-title">Order #<?= htmlspecialchars($order['order_id']) ?></h1>

                    <span class="od-date">
                        <i class="far fa-calendar-alt"></i>
                        Placed on <?= $placedDate ?> at <?= $placedTime ?>
                    </span>
                </div>

                <div class="od-header-status">
                    <?php
                    // 1. Get standardized data
                    $statusData = getStatusConfig($statusRaw);
                    ?>

                    <span class="od-status-pill large-pill <?= $statusData['class'] ?>">
                        <?= $statusData['icon'] ?>
                        <?= htmlspecialchars($statusData['label']) ?>
                    </span>

                    <div style="margin-top:8px; text-align:right; color:#64748b; font-size:0.85rem;">
                        <?= htmlspecialchars($statusData['desc']) ?>
                    </div>
                </div>
                <div style="
                width: 100%;
                border-top: 1px solid #e2e8f0;
                margin-top: 25px;
                padding-top: 20px;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
            ">

                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="
                        background: #e0f2fe;
                        color: #0284c7;
                        width: 42px;
                        height: 42px;
                        border-radius: 10px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1.1rem;
                    ">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; margin-bottom: 2px;">
                                Student ID
                            </div>
                            <div style="font-size: 1rem; color: #1e293b; font-weight: 600;">
                                <?= htmlspecialchars($order['student_id'] ?? 'Not Provided') ?>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="
                        background: #dcfce7;
                        color: #16a34a;
                        width: 42px;
                        height: 42px;
                        border-radius: 10px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1.1rem;
                    ">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; margin-bottom: 2px;">
                                Contact Phone
                            </div>
                            <div style="font-size: 1rem; color: #1e293b; font-weight: 600;">
                                <?= htmlspecialchars($order['phone'] ?? 'Not Provided') ?>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="
                        background: #f3e8ff;
                        color: #9333ea;
                        width: 42px;
                        height: 42px;
                        border-radius: 10px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1.1rem;
                    ">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; margin-bottom: 2px;">
                                Scheduled Pickup
                            </div>
                            <div style="font-size: 1rem; color: #1e293b; font-weight: 600;">
                                <?php
                                if (!empty($order['pickup_date'])) {
                                    echo date('l, M d, Y', strtotime($order['pickup_date']));
                                } else {
                                    echo '<span style="color:#94a3b8; font-style:italic;">Date not set</span>';
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>

        <div class="od-wrapper">

            <div class="od-main">

                <?php if ($isCancelled): ?>
                    <div class="od-tracker-box">
                        <div class="od-alert-cancelled">
                            <div style="margin-bottom: 0px; display: flex; align-items: center;">
                                <h4 style="margin:0; font-weight:700; color:#334155;">Track Order</h4>
                                <span id="tracker-sync-status">
                                    <i class="fas fa-sync fa-spin" style="font-size: 0.9em; margin-right: 5px;"></i>
                                    Updating...
                                </span>
                            </div>
                            <i class="fas fa-times-circle od-alert-icon"></i>
                            <div>
                                <strong>Order Cancelled</strong>

                                <?php
                                // Use the specific 'cancelled_at' column from your DB screenshot
                                if (!empty($order['cancelled_at'])) {
                                    $cancelDate = date('M d, Y', strtotime($order['cancelled_at']));
                                    $cancelTime = date('h:i A', strtotime($order['cancelled_at']));
                                    echo "<p style='margin: 4px 0 0 0; font-size: 0.9rem; color: #64748b;'>
                                    Cancelled on $cancelDate at $cancelTime
                                  </p>";
                                } else {
                                    echo "<p style='margin: 4px 0 0 0; font-size: 0.9rem; color: #64748b;'>
                                    This order has been cancelled.
                                  </p>";
                                }
                                ?>

                                <p style='margin: 5px 0 0 0; font-size: 0.9rem; color: #64748b;'>
                                    No further action is required.
                                </p>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <?php
                    function formatTrackDate($dateStr) {
                        if (!$dateStr) return null;
                        return date('M d, h:i A', strtotime($dateStr));
                    }

                    $d_ordered   = formatTrackDate($order['created_at']);
                    $d_confirmed = formatTrackDate($order['confirmed_at'] ?? null);
                    $d_pickup    = formatTrackDate($order['ready_for_pickup_at'] ?? null);
                    $d_completed = formatTrackDate($order['completed_at'] ?? null);

                    $st = strtolower($order['status'] ?? 'pending');
                    $mapping = [
                            'pending'          => 0,
                            'confirmed'        => 1,
                            'ready_for_pickup' => 2,
                            'completed'        => 3,
                            'picked_up'        => 3
                    ];
                    $idx = $mapping[$st] ?? 0;

                    /* helper to decide connector class from step position ($pos) and current index ($idx) */
                    function connectorClassFor($pos, $idx) {
                        // last step has no connector
                        if ($pos === 3) return '';

                        $next = $pos + 1;

                        /* CASE 1: both current and next are completed -> solid line */
                        if ($idx > $next) {
                            return 'connector-solid-completed';
                        }

                        /* CASE 2: current completed, next is active */
                        if ($idx == $next && $idx > $pos) {

                            // completed -> pickup (purple)
                            if ($next == 2) {
                                return 'connector-completed-to-pickup';
                            }

                            // completed -> delivered (final)
                            if ($next == 3) {
                                return 'connector-completed-to-delivered';
                            }

                            // completed -> normal active (blue)
                            return 'connector-completed-to-active';
                        }

                        /* CASE 3: current is active, next is pending */
                        if ($idx == $pos) {

                            // pickup active (purple)
                            if ($pos == 2) {
                                return 'connector-pickup-to-pending';
                            }

                            // normal active (blue)
                            return 'connector-active-to-pending';
                        }

                        /* CASE 4: default pending */
                        return 'connector-pending';
                    }

                    ?>


                    <div class="od-tracker-box">
                        <div style="margin-bottom: 20px; display: flex; align-items: center;">
                            <h4 style="margin:0; font-weight:700; color:#334155;">Track Order</h4>
                            <span id="tracker-sync-status">
                                <i class="fas fa-sync fa-spin" style="font-size: 0.9em; margin-right: 5px;"></i>
                                Updating...
                            </span>
                        </div>

                        <ul class="od-tracker" id="order-tracker-ul" data-order-id="<?= $order_id ?>">

                            <li id="step-0" class="od-step <?= ($idx > 0 ? 'completed' : ($idx==0 ? 'active' : '')) ?> <?= connectorClassFor(0, $idx) ?>">
                                <div class="od-step-dot"><i class="fas fa-clipboard-list"></i></div>
                                <span class="od-step-label">Ordered</span>
                                <span id="date-0" class="od-step-date"><?= $d_ordered ?></span>
                            </li>

                            <li id="step-1" class="od-step <?= ($idx > 1 ? 'completed' : ($idx==1 ? 'active' : '')) ?> <?= connectorClassFor(1, $idx) ?>">
                                <div class="od-step-dot"><i class="fas fa-user-check"></i></div>
                                <span class="od-step-label">Confirmed</span>
                                <span id="date-1" class="od-step-date"><?= $idx >= 1 ? ($d_confirmed ?? 'Confirmed') : 'Pending' ?></span>
                            </li>

                            <li id="step-2" class="od-step <?= ($idx > 2 ? 'completed' : ($idx==2 ? 'active pickup-active' : '')) ?> <?= connectorClassFor(2, $idx) ?>">
                                <div class="od-step-dot"><i class="fas fa-store"></i></div>
                                <span class="od-step-label">Ready for Pickup</span>
                                <span id="date-2" class="od-step-date"><?= $idx >= 2 ? ($d_pickup ?? 'Ready Now') : 'Waiting' ?></span>
                            </li>

                            <li id="step-3" class="od-step <?= ($idx >= 3 ? 'active step-delivered' : '') ?>">
                                <div class="od-step-dot"><i class="fas fa-check-circle"></i></div>
                                <span class="od-step-label">Completed</span>
                                <span id="date-3" class="od-step-date"><?= $idx >= 3 ? ($d_completed ?? 'Finished') : 'Expected soon' ?></span>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="od-items-container">
                    <?php
                    // --- STEP 1: Get Cart Quantities (Map ID -> Qty) ---
                    // We need to know HOW MANY are in the cart to compare against stock.
                    $cartData = []; // Format: [ ProductID => QuantityInCart ]

                    $checkUid = $user_id ?? $_SESSION['user_id'];

                    if ($checkUid) {
                        try {
                            // Select Product ID AND Quantity
                            $cartStmt = $pdo->prepare("SELECT product_id, quantity FROM cart_items WHERE user_id = ?");
                            $cartStmt->execute([$checkUid]);
                            $cartRows = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

                            // Map the results for easy lookup
                            // Example Result: [ 2 => 5, 4 => 1 ] (Product 2 has 5 in cart)
                            foreach ($cartRows as $row) {
                                $cartData[$row['product_id']] = $row['quantity'];
                            }

                        } catch (Exception $e) {
                            $cartData = [];
                        }
                    }

                    foreach($items as $item):
                        $lineTotal = $item['price'] * $item['quantity'];

                        // --- STEP 2: Precise Data Types ---
                        $currentId = (int)$item['product_id'];
                        $stock     = (int)$item['current_stock'];
                        $catId     = $item['category_id'] ?? '#';

                        // Get quantity currently in cart (0 if not in cart)
                        $qtyInCart = isset($cartData[$currentId]) ? (int)$cartData[$currentId] : 0;

                        // --- STEP 3: The New Logic ---

                        // Condition A: Is the item completely out of stock globally?
                        $isGlobalOutOfStock = ($stock <= 0);

                        // Condition B: Have we maxed out? (Cart Quantity >= Available Stock)
                        // If stock is 5 and we have 5 in cart, we cannot add more.
                        $isMaxedInCart = ($qtyInCart >= $stock);

                        // Icon Logic
                        $dbIcon = $item['cat_icon'] ?? '';
                        $finalIcon = !empty($dbIcon) ? $dbIcon : 'fas fa-tag';
                        ?>
                        <div class="od-item-card">
                            <div class="od-img-wrapper">
                                <a href="product.php?id=<?= $currentId ?>">
                                    <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="Product" class="od-img">
                                </a>
                            </div>
                            <div class="od-item-details">
                                <div style="margin-bottom: 8px;">
                    <span class="od-pill-category">
                        <a href="products.php?category_id=<?= $catId ?>" class="od-cat-link">
                            <i class="<?= htmlspecialchars($finalIcon) ?> od-cat-icon"></i>
                            <?= htmlspecialchars($item['cat_name'] ?? 'General') ?>
                        </a>
                    </span>
                                </div>
                                <h3 class="od-item-title">
                                    <a href="product.php?id=<?= $currentId ?>" class="od-title-link">
                                        <?= htmlspecialchars($item['name']) ?>
                                    </a>
                                </h3>
                                <div class="od-meta-row">
                    <span class="od-pill-meta" title="Unique Product ID">
                        <i class="fas fa-hashtag" style="font-size:0.7em; opacity:0.5;"></i>
                        Item ID: <strong><?= $currentId ?></strong>
                    </span>
                                    <span class="od-pill-meta" title="Quantity Ordered">
                        <i class="fas fa-layer-group" style="font-size:0.7em; opacity:0.5;"></i>
                        Qty: <strong><?= $item['quantity'] ?></strong>
                    </span>
                                </div>
                                <div class="od-price-container">
                                    <div class="od-price-math">
                                        <span class="od-unit-price">$<?= number_format($item['price'], 2) ?></span>
                                        <span class="od-math-symbol">×</span>
                                        <span class="od-qty-num"><?= $item['quantity'] ?></span>
                                    </div>
                                    <div class="od-line-total">
                                        $<?= number_format($lineTotal, 2) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="od-item-actions">

                                <?php if ($isGlobalOutOfStock): ?>
                                    <button class="od-btn od-btn-disabled" disabled>
                                        <i class="fas fa-ban"></i> Out of Stock
                                    </button>

                                <?php elseif ($isMaxedInCart): ?>
                                    <a href="cart.php" class="od-btn od-btn-check">
                                        <i class="fas fa-check-circle"></i> In Cart (Max)
                                    </a>

                                <?php else: ?>
                                    <button class="od-btn od-btn-primary" onclick="buyAgain(<?= $currentId ?>, 1, <?= $stock ?>)">
                                        <i class="fas fa-cart-plus"></i> Buy Again
                                    </button>

                                <?php endif; ?>

                                <?php if(isset($statusRaw) && $statusRaw === 'completed'): ?>
                                    <a href="submit_review.php?product_id=<?= $currentId ?>" class="od-btn od-btn-outline">
                                        <i class="far fa-star"></i> Write Review
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>

            <div class="od-sidebar">
                <div class="od-summary-card">
                    <h3 style="margin-top:0; margin-bottom:20px;">Order Summary</h3>
                    <div class="od-summary-row">
                        <span>Subtotal</span>
                        <span>$<?= number_format($order['total'], 2) ?></span>
                    </div>
                    <div class="od-summary-row">
                        <span>Shipping</span>
                        <span>Free</span>
                    </div>
                    <div class="od-total-row">
                        <span class="od-total-label">Grand Total</span>
                        <span class="od-total-val">$<?= number_format($order['total'], 2) ?></span>
                    </div>
                </div>

                <div class="od-support-box">
                    <h4 style="margin-bottom:15px; color:#1e293b;">Need Help?</h4>

                    <?php if ($statusRaw === 'pending'): ?>
                        <a href="edit_order.php?id=<?= $order_id ?>" class="od-btn od-btn-outline od-support-btn">
                            <i class="fas fa-edit"></i> Edit Order Items
                        </a>
                    <?php endif; ?>

                    <?php if ($statusRaw === 'pending'): ?>
                        <button onclick="confirmCancelOrder(<?= $order_id ?>)" class="od-btn od-btn-danger od-support-btn">
                            <i class="fas fa-times"></i> Cancel Order
                        </button>
                    <?php endif; ?>

                    <a href="contact.php" class="od-btn od-btn-outline od-support-btn" style="margin-top:5px; text-decoration:none;">
                        <i class="fas fa-envelope"></i> Contact Support
                    </a>
                </div>
            </div>

        </div>
    </div>

    <script>
        async function buyAgain(productId, qty, availableStock) {
            // --- 1. Client-Side Stock Check ---
            // If the stock passed from PHP is 0 (or less than the requested qty), stop immediately.
            if (availableStock < qty) {
                alert("Sorry, this item is currently out of stock.");
                return; // STOP! Do not send request to server.
            }

            // --- 2. Proceed with API Request ---
            const fd = new FormData();
            fd.append('action', 'add');
            fd.append('product_id', productId);
            fd.append('quantity', qty);

            try {
                const res = await fetch('api/cart_actions.php', { method: 'POST', body: fd });
                const data = await res.json();

                if (data.success) {
                    alert("Item added to cart!");
                    if(typeof updateCartCount === 'function') updateCartCount(data.total_items);
                } else {
                    // This handles if the SERVER says "Out of Stock"
                    // (e.g., if stock ran out 1 second ago)
                    alert(data.message || "Could not add item (Out of Stock).");
                }
            } catch (e) {
                console.error(e);
                alert("Connection error");
            }
        }

        function confirmCancelOrder(orderId) {
            if(confirm("Are you sure you want to cancel this order? This action cannot be undone.")) {
                // Send cancel request
                const fd = new FormData();
                fd.append('action', 'cancel_order');
                fd.append('order_id', orderId);

                fetch('api/order_actions.php', { method: 'POST', body: fd })
                    .then(res => res.json())
                    .then(data => {
                        if(data.success) {
                            alert("Order cancelled successfully.");
                            location.reload();
                        } else {
                            // --- NEW CONSOLE LOGGING CODE ---

                            // 1. Log a standard error object
                            console.error("❌ Action Refused by Server");

                            // 2. Log the specific "Why" with Custom CSS (Red Background)
                            if (data.debug_reason) {
                                console.log(
                                    "%c API ERROR %c " + data.debug_reason,
                                    "background: #dc3545; color: white; padding: 3px 6px; border-radius: 4px; font-weight: bold;",
                                    "color: #dc3545; font-weight: bold; margin-left: 5px;"
                                );
                            } else {
                                console.warn("No debug reason provided by server.");
                            }

                            // 3. Show standard alert to user
                            alert(data.message || "Error cancelling order.");
                        }
                    })
                    .catch(e => {
                        console.error("Network/System Error:", e);
                        alert("Connection failed");
                    });
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            // 1. SELECT ELEMENTS
            const container = document.querySelector('.od-tracker-box');
            const trackerUl = document.getElementById('order-tracker-ul');

            // Safety check
            if(!container || !trackerUl) return;

            const syncLabel = document.getElementById('tracker-sync-status');
            const orderId   = trackerUl.getAttribute('data-order-id');

            // 2. STATE MANAGEMENT
            // We save the original HTML of the tracker so we can restore it later!
            const originalTrackerHTML = container.innerHTML;

            let isSystemCancelled = false; // Tracks if we are currently showing the "Cancelled" screen
            let currentIndex = parseInt('<?= $idx ?>') || 0;

            function updateTracker() {
                // Show "Live" Badge
                if(syncLabel) syncLabel.classList.add('visible');

                const fd = new FormData();
                fd.append('order_id', orderId);

                fetch('api/get_tracker.php', { method: 'POST', body: fd })
                    .then(res => res.json())
                    .then(data => {

                        // ============================================================
                        // SCENARIO A: Order just became CANCELLED (Active -> Cancelled)
                        // ============================================================
                        if (data.is_cancelled && !isSystemCancelled) {
                            isSystemCancelled = true; // Mark state

                            // 1. Animate Out
                            container.classList.add('morph-to-cancelled');

                            // 2. Swap Content (Wait 400ms for fade out)
                            setTimeout(() => {
                                const cancelDate = data.cancelled_at || 'Just now';

                                // Inject Cancelled HTML
                                container.innerHTML = `
                             <div style="margin-bottom: 0px; display: flex; align-items: center;">
                                <h4 style="margin:0; font-weight:700; color:#334155;">Track Order</h4>
                            </div>
                            <div class="od-alert-cancelled">
                                <i class="fas fa-times-circle od-alert-icon"></i>
                                <div>
                                    <strong>Order Cancelled</strong>
                                    <p style='margin: 4px 0 0 0; font-size: 0.9rem; color: #64748b;'>
                                        Cancelled on ${cancelDate}
                                    </p>
                                    <p style='margin: 5px 0 0 0; font-size: 0.9rem; color: #64748b;'>
                                        No further action is required.
                                    </p>
                                </div>
                            </div>
                        `;

                                // 3. Animate In
                                container.classList.remove('morph-to-cancelled');

                                // 4. Force animation on the new elements
                                const alertBox = container.querySelector('.od-alert-cancelled');
                                if(alertBox) alertBox.style.animation = "none"; // Reset
                                setTimeout(() => { if(alertBox) alertBox.style.animation = ""; }, 10);

                            }, 400);
                            return;
                        }

                        // ============================================================
                        // SCENARIO B: Order just became ACTIVE (Cancelled -> Active)
                        // ============================================================
                        if (!data.is_cancelled && isSystemCancelled) {
                            isSystemCancelled = false; // Mark state

                            // 1. Animate Out (Fade the Cancel box)
                            container.classList.add('morph-to-cancelled');

                            // 2. Restore Original Tracker (Wait 400ms)
                            setTimeout(() => {
                                // Restore the HTML we saved at the start
                                container.innerHTML = originalTrackerHTML;

                                // 3. Add "Unfold" Animation classes to the container
                                container.classList.remove('morph-to-cancelled');
                                container.classList.add('animate-restore-tracker');

                                // 4. Add Staggered Animation to the list items (<li>)
                                const listItems = container.querySelectorAll('.od-step');
                                listItems.forEach(li => li.classList.add('restore-step-entry'));

                                // 5. Clean up animation classes after they finish
                                setTimeout(() => {
                                    container.classList.remove('animate-restore-tracker');
                                    listItems.forEach(li => li.classList.remove('restore-step-entry'));
                                }, 1000);

                                // 6. Immediate Update: Apply correct classes/dates immediately
                                // (We recurse once to ensure data is fresh)
                                applyVisualUpdates(data);

                            }, 400);
                            return;
                        }

                        // ============================================================
                        // SCENARIO C: Normal Update (Active -> Active)
                        // ============================================================
                        if (!isSystemCancelled && data.steps) {
                            applyVisualUpdates(data);
                        }

                        if (data.idx !== currentIndex) currentIndex = data.idx;
                    })
                    .catch(console.error)
                    .finally(() => {
                        // Re-select sync label in case HTML was swapped
                        const currentLabel = document.getElementById('tracker-sync-status');
                        if(currentLabel) {
                            setTimeout(() => { currentLabel.classList.remove('visible'); }, 750);
                        }
                    });
            }

            // Helper function to update classes and text
            function applyVisualUpdates(data) {
                for (let i = 0; i <= 3; i++) {
                    // Re-select elements because DOM might have been replaced
                    const stepLi = document.getElementById(`step-${i}`);
                    const dateSpan = document.getElementById(`date-${i}`);
                    const newData = data.steps[i];

                    if (stepLi && newData) {
                        let finalClass = 'od-step';
                        // Add staggered animation class if restoring (handled in block above, but safe here)
                        if (stepLi.classList.contains('restore-step-entry')) {
                            // Keep the animation class
                            finalClass += ' restore-step-entry';
                        }

                        if (newData.class) finalClass += ` ${newData.class}`;
                        if (newData.conn) finalClass += ` ${newData.conn}`;

                        if (stepLi.className !== finalClass) stepLi.className = finalClass;

                        if (dateSpan && dateSpan.innerText !== newData.date) {
                            dateSpan.classList.add('fade-update');
                            setTimeout(() => {
                                dateSpan.innerText = newData.date;
                                dateSpan.classList.remove('fade-update');
                            }, 300);
                        }
                    }
                }
            }

            // Run every 5 seconds (Never stop it!)
            setInterval(updateTracker, 5000);
        });

    </script>

<?php include 'footer.php'; ?>