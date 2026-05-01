<?php
session_start();
require_once '../db.php';

// 1. Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// 2. Fetch Products + Category Name & Icon
$sql = "SELECT p.*, c.name as cat_name, c.icon_class 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        ORDER BY p.product_id DESC";
$products = $pdo->query($sql)->fetchAll();

include 'header.php';
?>

    <style>
        /* Table Container */
        .table-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-bottom: 60px;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .admin-table th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 18px 25px;
            border-bottom: 1px solid #e2e8f0;
        }

        .admin-table td {
            padding: 16px 25px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 0.95rem;
        }

        /* --- ROW HOVER EFFECT (Smooth Zoom) --- */
        .admin-table tbody tr {
            transition: transform 0.2s ease, background-color 0.2s;
            will-change: transform;
        }
        .admin-table tbody tr:hover {
            background-color: #f8fafc;
            transform: scale(1.005); /* The subtle pop effect */
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            z-index: 10;
            position: relative;
        }

        /* --- PRODUCT IDENTITY (Image + Text) --- */
        .product-cell { display: flex; align-items: center; gap: 15px; }
        .product-img {
            width: 48px; height: 48px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        /* Zoom image slightly when hovering the row */
        .admin-table tbody tr:hover .product-img {
            transform: scale(1.1);
        }

        .product-name {
            font-weight: 700;
            color: #1e293b;
            display: block;
            margin-bottom: 2px;
        }
        .product-id {
            font-size: 0.75rem;
            color: #94a3b8;
            font-weight: 600;
            background: #f1f5f9;
            padding: 2px 6px;
            border-radius: 4px;
        }

        /* --- CATEGORY PILL (Bordered + Hover) --- */
        .category-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 6px 14px 6px 6px; /* Optimized padding */
            border: 2px solid #e2e8f0;
            border-radius: 50px; /* Fully rounded pill */
            background: white;
            color: #475569;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.2s ease;
            cursor: default;
        }
        .category-pill:hover {
            border-color: #3b82f6;
            color: #0D6EFD;
            background: #eff6ff;
            transform: translateY(-2px);
        }

        /* Icon inside the pill */
        .cat-icon-circle {
            width: 28px; height: 28px;
            background: #f1f5f9;
            color: #64748b;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.8rem;
            transition: all 0.2s;
        }
        .category-pill:hover .cat-icon-circle {
            background: #3b82f6;
            color: white;
        }

        /* --- STOCK BADGES --- */
        .stock-badge {
            display: inline-flex; align-items: center; gap: 6px;
            font-weight: 700;
            font-size: 0.85rem;
            padding: 6px 12px;
            border-radius: 8px;
        }
        .stock-ok { background: #dcfce7; color: #166534; }
        .stock-low { background: #fef3c7; color: #b45309; }
        .stock-out { background: #fee2e2; color: #991b1b; }

        /* Price Tag */
        .price-tag {
            font-family: 'Consolas', monospace;
            font-weight: 700;
            color: #0f172a;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 6px 10px;
            border-radius: 6px;
        }

        /* --- ACTION BUTTONS TRANSITIONS --- */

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
    </style>

    <div class="container" style="margin-top:40px;">

        <div class="admin-header" style="margin-bottom: 25px; display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h2 style="margin:0; font-weight:800; color:#1e293b; font-size:1.8rem;">Products</h2>
                <p style="margin:5px 0 0; color:#64748b;">Managing <?= count($products) ?> items</p>
            </div>
            <a href="add_product.php" class="btn btn-primary btn-sm" style="padding: 12px 24px; border-radius: 10px; font-weight:700; box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2);">
                <i class="fas fa-plus" style="margin-right:8px;"></i> Add Product
            </a>
        </div>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                <tr>
                    <th style="width: 35%;">Product</th>
                    <th>Category</th>
                    <th>Stock Status</th>
                    <th>Price</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:60px; color:#94a3b8;">
                            <i class="fas fa-box-open" style="font-size:3rem; margin-bottom:15px; opacity:0.4;"></i>
                            <p>No products found.</p>
                            <a href="add_product.php" style="color:#0D6EFD; font-weight:600;">Add New</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach($products as $p): ?>
                        <?php
                        // Logic for Stock
                        $stock = (int)$p['stock_quantity'];
                        if($stock == 0) {
                            $sClass = 'stock-out'; $sIcon = 'fa-times'; $sText = 'Out of Stock';
                        } elseif($stock < 10) {
                            $sClass = 'stock-low'; $sIcon = 'fa-exclamation-triangle'; $sText = $stock.' Left (Low)';
                        } else {
                            $sClass = 'stock-ok'; $sIcon = 'fa-check'; $sText = $stock.' In Stock';
                        }
                        ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <img src="<?= htmlspecialchars($p['image_url']) ?>" class="product-img">
                                    <div>
                                        <span class="product-name"><?= htmlspecialchars($p['name']) ?></span>
                                        <span class="product-id">#<?= $p['product_id'] ?></span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <?php if($p['cat_name']): ?>
                                    <div class="category-pill">
                                        <div class="cat-icon-circle">
                                            <i class="<?= htmlspecialchars($p['icon_class'] ?: 'fas fa-layer-group') ?>"></i>
                                        </div>
                                        <span><?= htmlspecialchars($p['cat_name']) ?></span>
                                    </div>
                                <?php else: ?>
                                    <span style="color:#cbd5e1; font-style:italic;">No Category</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="stock-badge <?= $sClass ?>">
                                    <i class="fas <?= $sIcon ?>" style="margin-bottom: 2px;"></i>
                                    <?= $sText ?>
                                </div>
                            </td>

                            <td>
                                <div class="price-tag">$<?= number_format($p['price'], 2) ?></div>
                            </td>

                            <td class="admin-actions" style="text-align:right;">
                                <div style="display:flex; justify-content:flex-end; gap:8px;">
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

<?php include 'footer.php'; ?>