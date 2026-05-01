<?php
session_start();
require_once 'db.php';
include 'header.php';

// --- 1. SECURITY & ACCESS CONTROL ---
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='login.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['id'] ?? 0;

// Security: Validate Integer
if (!filter_var($order_id, FILTER_VALIDATE_INT)) {
    die("Invalid Order ID");
}

// --- 2. FETCH ORDER & CHECK STATUS ---
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    echo "<div class='container pt-5'><h3>Order not found.</h3></div>";
    include 'footer.php';
    exit;
}

if (strtolower($order['status']) !== 'pending') {
    echo "<div class='container pt-5'>
            <div class='alert alert-warning'>
                <i class='fas fa-lock'></i> Order is <strong>".htmlspecialchars($order['status'])."</strong> and cannot be edited.
                <br><a href='order_details.php?id=$order_id' class='btn btn-sm btn-dark mt-2'>Return to Details</a>
            </div>
          </div>";
    include 'footer.php';
    exit;
}

// --- 3. HANDLE FORM SUBMISSION (Secure Update) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $quantities = $_POST['qty'] ?? [];
    $toRemove   = $_POST['remove_item'] ?? [];
    $newTotal   = 0;

    try {
        // Start Transaction: All or Nothing
        $pdo->beginTransaction();

        foreach ($quantities as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;

            // A. Fetch SNAPSHOT of current order item (Before Update)
            $currStmt = $pdo->prepare("SELECT quantity FROM order_items WHERE order_id = ? AND product_id = ?");
            $currStmt->execute([$order_id, $pid]);
            $existingQty = $currStmt->fetchColumn();

            // Skip if hacking attempt (item not in this order)
            if ($existingQty === false) continue;

            // B. Fetch LIVE Product Data (Price & Stock)
            $prodStmt = $pdo->prepare("SELECT price, stock_quantity FROM products WHERE product_id = ? FOR UPDATE");
            $prodStmt->execute([$pid]);
            $prod = $prodStmt->fetch();

            if (!$prod) continue;

            $currentPrice = $prod['price'];
            $shelfStock   = $prod['stock_quantity'];

            // C. LOGIC: Is item being removed?
            if (in_array($pid, $toRemove) || $qty <= 0) {
                // DELETE Item
                $del = $pdo->prepare("DELETE FROM order_items WHERE order_id = ? AND product_id = ?");
                $del->execute([$order_id, $pid]);

                // RESTORE STOCK: We put the items back on the shelf
                $restoreStock = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE product_id = ?");
                $restoreStock->execute([$existingQty, $pid]);

            } else {
                // D. LOGIC: Quantity Change
                $diff = $qty - $existingQty;

                if ($diff > 0) {
                    // We are INCREASING quantity. Check if we have enough on shelf.
                    if ($diff > $shelfStock) {
                        throw new Exception("Stock validation failed for Item #$pid. Only $shelfStock available, you wanted $diff more.");
                    }
                    // DEDUCT from Shelf
                    $adj = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?");
                    $adj->execute([$diff, $pid]);

                } elseif ($diff < 0) {
                    // We are DECREASING quantity.
                    // ADD back to Shelf
                    $positiveDiff = abs($diff);
                    $adj = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE product_id = ?");
                    $adj->execute([$positiveDiff, $pid]);
                }

                // Update Order Item
                $upd = $pdo->prepare("UPDATE order_items SET quantity = ? WHERE order_id = ? AND product_id = ?");
                $upd->execute([$qty, $order_id, $pid]);

                // Add to Order Total
                $newTotal += ($currentPrice * $qty);
            }
        }

        // E. Update Grand Total
        $updOrder = $pdo->prepare("UPDATE orders SET total = ? WHERE order_id = ?");
        $updOrder->execute([$newTotal, $order_id]);

        $pdo->commit();

        echo "<script>alert('Order updated successfully!'); window.location.href='order_details.php?id=$order_id';</script>";
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// --- 4. FETCH ITEMS FOR UI ---
$itemsStmt = $pdo->prepare("
    SELECT oi.*, p.name, p.image_url, p.stock_quantity, p.price as current_price
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
");
$itemsStmt->execute([$order_id]);
$items = $itemsStmt->fetchAll();
?>

    <style>
        /* Add this specific style for the stock loader */
        @keyframes pulse-text { 0% { opacity: 0.6; } 50% { opacity: 1; } 100% { opacity: 0.6; } }

        .edit-stock-info-page.loading {
            opacity: 0.6;
            animation: pulse-text 1s infinite;
            pointer-events: none;
        }

        @keyframes spin { 100% { transform: rotate(360deg); } }
        .fa-spin-custom { animation: spin 1s linear infinite; }
    </style>

    <div class="container edit-container-page">

        <?php if(isset($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="editOrderForm">

            <div class="edit-card-page">

                <div class="edit-header-page">
                    <h1 class="edit-title-page">Edit Order #<?= $order_id ?></h1>
                    <a href="order_details.php?id=<?= $order_id ?>" class="btn-action-edit btn-cancel-edit" style="padding: 8px 16px; font-size: 0.9rem;">
                        <i class="fas fa-arrow-left"></i> Go Back
                    </a>
                </div>

                <ul class="edit-list-page">
                    <?php
                    $grandTotal = 0;
                    foreach($items as $item):
                        $subtotal = $item['price'] * $item['quantity'];
                        $grandTotal += $subtotal;
                        ?>
                        <li class="edit-item-page" id="row-<?= $item['product_id'] ?>">

                            <div class="edit-img-box-page">
                                <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="Product" class="edit-img-page">
                            </div>

                            <div class="edit-details-page">
                                <a href="product.php?id=<?= $item['product_id'] ?>" class="edit-name-page">
                                    <?= htmlspecialchars($item['name']) ?>
                                </a>

                                <span class="edit-stock-info-page" id="stock-display-<?= $item['product_id'] ?>">
                                    <i class="fas fa-box-open"></i> <?= $item['stock_quantity'] ?> in stock
                                </span>
                            </div>

                            <div class="edit-controls-page">
                                <div class="qty-group-edit">
                                    <button type="button" class="qty-btn-edit"
                                            onclick="handleQtyChange(<?= $item['product_id'] ?>, -1, this)">-</button>

                                    <input type="checkbox" name="remove_item[]" value="<?= $item['product_id'] ?>"
                                           class="chk-remove-edit" id="chk-<?= $item['product_id'] ?>">

                                    <input type="number"
                                           name="qty[<?= $item['product_id'] ?>]"
                                           id="qty-<?= $item['product_id'] ?>"
                                           value="<?= $item['quantity'] ?>"
                                           class="qty-input-edit"
                                           readonly
                                           data-price="<?= $item['price'] ?>">

                                    <button type="button" class="qty-btn-edit"
                                            onclick="handleQtyChange(<?= $item['product_id'] ?>, 1, this)">+</button>
                                </div>

                                <div class="price-block-edit">
                            <span class="item-total-edit" id="total-<?= $item['product_id'] ?>">
                                $<?= number_format($subtotal, 2) ?>
                            </span>
                                    <span class="item-single-edit">
                                $<?= number_format($item['price'], 2) ?> each
                            </span>
                                </div>

                                <button type="button" class="btn-remove-edit" title="Remove Item" onclick="removeItem(<?= $item['product_id'] ?>)">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="edit-footer-page">
                    <div class="summary-box-edit">
                        <span class="summary-label-edit">Estimated Total</span>
                        <span class="summary-total-edit" id="grand-total">$<?= number_format($grandTotal, 2) ?></span>
                    </div>

                    <button type="button" class="btn-action-edit btn-cancel-edit" onclick="window.location.href='order_details.php?id=<?= $order_id ?>'">
                        Cancel
                    </button>

                    <button type="submit" name="update_order" class="btn-action-edit btn-save-edit">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        async function handleQtyChange(pid, change, btn) {
            const input = document.getElementById(`qty-${pid}`);
            const stockDisplay = document.getElementById(`stock-display-${pid}`);

            // 1. UI: Disable button & Show Spinner
            btn.disabled = true;
            if (stockDisplay) {
                stockDisplay.classList.add('loading');
                stockDisplay.innerHTML = '<i class="fas fa-spinner fa-spin-custom"></i> Checking...';
            }

            try {
                // 2. AJAX: Fetch REAL Global Stock from DB
                const res = await fetch(`api/check_item_stock.php?id=${pid}`);
                const data = await res.json();

                if (!data.success) {
                    throw new Error("API Error");
                }

                const serverStock = parseInt(data.stock); // Total available on shelf (DB)

                // 3. LOGIC: Calculate Remaining Stock for THIS Session
                // We need to know how many we have *already added* in this session pending save.
                // input.defaultValue holds the quantity from when page loaded (DB state).
                const originalQty = parseInt(input.defaultValue) || 0;
                const currentQty  = parseInt(input.value) || 0;

                // Delta = How many extra we have added locally (e.g., Started 2, now 3 -> Delta 1)
                const sessionAdded = currentQty - originalQty;

                // True Available = Server Stock - What we've already taken in this session
                const trueAvailable = serverStock - sessionAdded;

                // 4. UI: Update the Text to show REMAINING availability
                if (stockDisplay) {
                    stockDisplay.classList.remove('loading');
                    // Visual feedback: Flash green to show updated/verified
                    stockDisplay.style.color = '#10b981';
                    stockDisplay.style.transition = 'none';

                    // Show the calculated remaining stock
                    const displayCount = Math.max(0, trueAvailable);
                    stockDisplay.innerHTML = `<i class="fas fa-box-open"></i> ${displayCount} in stock`;

                    // Reset color fade
                    setTimeout(() => {
                        stockDisplay.style.transition = 'color 0.5s ease';
                        stockDisplay.style.color = '';
                    }, 200);
                }

                // 5. VALIDATION: Can we change?
                const newQty = currentQty + change;

                // SCENARIO A: DECREASE (Always allowed until 0)
                if (change < 0) {
                    updateInputVal(pid, newQty);
                    // Update display immediately to reflect returned stock
                    if(stockDisplay) stockDisplay.innerHTML = `<i class="fas fa-box-open"></i> ${trueAvailable + 1} in stock`;
                }
                // SCENARIO B: INCREASE
                else if (change > 0) {
                    // We can only add if we have 'trueAvailable' stock left > 0
                    if (trueAvailable > 0) {
                        updateInputVal(pid, newQty);
                        // Update display immediately to reflect taken stock
                        if(stockDisplay) stockDisplay.innerHTML = `<i class="fas fa-box-open"></i> ${trueAvailable - 1} in stock`;
                    } else {
                        alert(`Limit Reached! Only ${serverStock} items are available in the warehouse.`);
                    }
                }

            } catch (err) {
                console.error(err);
                alert("Could not verify stock. Please try again.");
                if (stockDisplay) {
                    stockDisplay.classList.remove('loading');
                    stockDisplay.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error';
                }
            } finally {
                // Re-enable button
                btn.disabled = false;
            }
        }

        // Helper: Update Input & Trigger Visual State
        function updateInputVal(pid, newVal) {
            const input = document.getElementById(`qty-${pid}`);

            if (newVal <= 0) {
                input.value = 0;
                toggleRemoveState(pid, true);
            } else {
                input.value = newVal;
                toggleRemoveState(pid, false);
            }
            recalcPrices();
        }

        function removeItem(pid) {
            updateInputVal(pid, 0);
        }

        // Helper: Visually mark row for deletion
        function toggleRemoveState(pid, isRemoved) {
            const row = document.getElementById(`row-${pid}`);
            const chk = document.getElementById(`chk-${pid}`);

            chk.checked = isRemoved; // Mark hidden PHP checkbox

            if (isRemoved) {
                row.classList.add('marked-delete-edit');
                row.style.opacity = '0.5';
                row.style.filter = 'grayscale(100%)'; // Add grayscale for clear "Removed" look
            } else {
                row.classList.remove('marked-delete-edit');
                row.style.opacity = '1';
                row.style.filter = 'none';
            }
        }

        // Helper: Update Totals
        function recalcPrices() {
            let grandTotal = 0;
            const inputs = document.querySelectorAll('.qty-input-edit');

            inputs.forEach(input => {
                const pid = input.id.replace('qty-', '');
                const price = parseFloat(input.getAttribute('data-price'));
                const qty = parseInt(input.value);
                const totalSpan = document.getElementById(`total-${pid}`);

                let lineTotal = (qty > 0) ? price * qty : 0;

                totalSpan.innerText = '$' + lineTotal.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

                grandTotal += lineTotal;
            });

            const grandSpan = document.getElementById('grand-total');
            grandSpan.style.opacity = '0.5';

            setTimeout(() => {
                grandSpan.innerText = '$' + grandTotal.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                grandSpan.style.opacity = '1';
            }, 150);
        }
    </script>

<?php include 'footer.php'; ?>