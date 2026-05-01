<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Access Denied');
}

// 1. Get Category ID
$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 2. Fetch Category Info
$stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = ?");
$stmt->execute([$cat_id]);
$category = $stmt->fetch();

if (!$category) {
    die("Category not found.");
}

// 3. Fetch Products
$sql = "SELECT * FROM products WHERE category_id = ? ORDER BY product_id ASC";
$productsStmt = $pdo->prepare($sql);
$productsStmt->execute([$cat_id]);
$products = $productsStmt->fetchAll();

include 'header.php';
?>

    <style>
        /* --- 1. HEADER CARD (Gradient on Left) --- */
        .category-header-card {
            /* The gradient starts blueish on the left and fades to white */
            background: linear-gradient(90deg, #eff6ff 0%, #ffffff 40%);
            border: 1px solid #dbeafe;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.02);
        }

        .cat-big-icon {
            width: 64px; height: 64px;
            /* Vibrant Blue Gradient Icon */
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem;
            /* Soft blue glow behind the icon */
            box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.5);
        }

        /* --- 2. THE ROW HOVER EFFECT --- */
        .admin-table tbody tr {
            transition: transform 0.2s ease, background-color 0.2s;
        }
        .admin-table tbody tr:hover {
            background-color: #f8fafc;
            transform: scale(1.01);
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            z-index: 10;
            position: relative;
        }

        /* --- 3. ACTION BUTTONS (Exact Logic) --- */
        .action-btn {
            width: 40px; height: 40px;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 12px; border: none; cursor: pointer; text-decoration: none;
            font-size: 1.1rem;
            transition: all 0.2s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        /* Colors */
        .edit-btn { background-color: #e0f2fe; color: #0284c7; }
        .delete-btn { background-color: #fee2e2; color: #dc2626; }

        /* Hover (Solid Color) */
        .edit-btn:hover { background-color: #0284c7; color: white; transform: translateY(-3px); box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3); }
        .delete-btn:hover { background-color: #dc2626; color: white; transform: translateY(-3px); box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3); }

        /* Active (Scale 0.8 + Darker) */
        .action-btn:active {
            transform: scale(0.8) translateY(0);
            filter: brightness(0.65);
            transition: transform 0.1s ease-out, filter 0.1s;
            box-shadow: none;
        }

        /* --- 4. TABLE STYLING --- */
        .table-container {
            background: white; border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid #e2e8f0; overflow: hidden; margin-bottom: 60px;
        }
        .admin-table { width: 100%; border-collapse: collapse; margin: 0; }

        .admin-table th {
            background: #f8fafc; color: #64748b; font-weight: 700; text-transform: uppercase;
            font-size: 0.75rem; letter-spacing: 0.5px; padding: 18px 25px;
            border-bottom: 2px solid #e2e8f0;
        }

        .admin-table td {
            padding: 16px 25px; vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #334155; font-size: 0.95rem;
        }

        /* --- 5. PRODUCT CELL & BADGES --- */
        .product-cell {
            display: flex; align-items: center; gap: 20px;
        }

        /* ID Badge (Bordered text) */
        .id-badge {
            font-family: 'Consolas', monospace; font-weight: 700; color: #64748b;
            border: 1px solid #e2e8f0; background: #f8fafc;
            padding: 8px 12px; border-radius: 8px;
            min-width: 45px; text-align: center;
        }

        /* Image */
        .product-img {
            width: 50px; height: 50px; border-radius: 10px; object-fit: cover;
            border: 1px solid #e2e8f0; padding: 2px; background: white;
        }

        /* Stock Badge */
        .stock-badge {
            display: inline-flex; align-items: center; gap: 6px;
            font-weight: 700; font-size: 0.85rem; padding: 6px 14px;
            border-radius: 8px; border: 1px solid transparent;
        }
        .stock-ok { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
        .stock-low { background: #fef3c7; color: #b45309; border-color: #fde68a; }
        .stock-out { background: #fee2e2; color: #991b1b; border-color: #fecaca; }

        /* Price Tag (Bordered text) */
        .price-tag {
            font-family: 'Consolas', monospace; font-weight: 700; color: #0f172a;
            background: #fff; border: 1px solid #e2e8f0;
            padding: 8px 14px; border-radius: 8px;
            display: inline-block;
        }
    </style>

    <div class="container" style="margin-top:40px;">

        <div style="margin-bottom: 20px;">
            <a href="categories.php" class="btn btn-secondary btn-sm" style="display:inline-flex; align-items:center; gap:8px; padding: 10px 18px; border-radius:10px; border:1px solid #e2e8f0; background:white; color:#475569; font-weight:600; transition:all 0.2s;">
                <i class="fas fa-arrow-left"></i> Back to Categories
            </a>
        </div>

        <div class="category-header-card">
            <div style="display:flex; align-items:center; gap:25px;">
                <div class="cat-big-icon">
                    <i class="<?= htmlspecialchars($category['icon_class'] ?: 'fas fa-layer-group') ?>"></i>
                </div>

                <div>
                    <h6 style="margin:0; color:#94a3b8; font-size:0.8rem; font-weight:700; letter-spacing:1px; text-transform:uppercase;">Viewing Category</h6>
                    <h1 style="margin:5px 0 0; font-size:2.2rem; font-weight:800; color:#1e293b; letter-spacing: -0.5px;">
                        <?= htmlspecialchars($category['name']) ?>
                    </h1>
                </div>
            </div>

            <div>
            <span style="background:white; padding:12px 24px; border-radius:50px; border:1px solid #e2e8f0; font-weight:700; color:#334155; box-shadow: 0 2px 10px rgba(0,0,0,0.03);">
                <?= count($products) ?> Products Found
            </span>
            </div>
        </div>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                <tr>
                    <th style="width: 50%;">Product Details</th>
                    <th>Stock Status</th>
                    <th>Price</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="4" style="text-align:center; padding:80px; color:#94a3b8;">
                            <i class="fas fa-box-open" style="font-size:3.5rem; margin-bottom:20px; opacity:0.3;"></i>
                            <p style="font-size:1.1rem; margin-bottom:20px;">No products found in this category.</p>
                            <a href="add_product.php" style="color:#0D6EFD; font-weight:700; text-decoration:none; border:2px solid #e0f2fe; padding:10px 20px; border-radius:10px;">+ Add New Product</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach($products as $p): ?>
                        <?php
                        $stock = (int)$p['stock_quantity'];
                        if($stock == 0) { $sClass = 'stock-out'; $sIcon = 'fa-times'; $sText = 'Out of Stock'; }
                        elseif($stock < 10) { $sClass = 'stock-low'; $sIcon = 'fa-exclamation'; $sText = $stock.' Left (Low)'; }
                        else { $sClass = 'stock-ok'; $sIcon = 'fa-check'; $sText = $stock.' In Stock'; }
                        ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <div class="id-badge">#<?= $p['product_id'] ?></div>

                                    <img src="<?= htmlspecialchars($p['image_url']) ?>" class="product-img">

                                    <span style="font-weight:700; color:#1e293b; font-size:1rem;">
                                    <?= htmlspecialchars($p['name']) ?>
                                </span>
                                </div>
                            </td>

                            <td>
                                <div class="stock-badge <?= $sClass ?>">
                                    <i class="fas <?= $sIcon ?>"></i>
                                    <?= $sText ?>
                                </div>
                            </td>

                            <td>
                                <div class="price-tag">$<?= number_format($p['price'], 2) ?></div>
                            </td>

                            <td style="text-align:right;">
                                <div style="display:inline-flex; gap:12px; justify-content:flex-end;">
                                    <a href="edit_product.php?id=<?= $p['product_id'] ?>" class="action-btn edit-btn" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button"
                                            onclick="confirmDelete('delete_product.php?id=<?= $p['product_id'] ?>')"
                                            class="action-btn delete-btn"
                                            title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <script src="../js/app.js"></script>
<?php include 'footer.php'; ?>