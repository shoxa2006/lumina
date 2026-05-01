<?php
session_start();
require_once '../db.php';
include 'header.php';

if($_SESSION['role']!='admin') die;

$id = $_GET['id'] ?? 0;

// 1. Fetch Product Data
$p = $pdo->prepare("SELECT * FROM products WHERE product_id=?");
$p->execute([$id]);
$prod = $p->fetch();

if(!$prod) die("Product not found");

// 2. Fetch Categories
$cats = $pdo->query("SELECT * FROM categories")->fetchAll();

// 3. Handle Update
if($_POST){
    $name = trim($_POST['name']);
    $desc = trim($_POST['desc']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock']; // NEW: Get Stock
    $cat = $_POST['cat'];
    $img = trim($_POST['img']);

    // Validation
    if ($price <= 0) {
        echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','Price must be a positive value.','error'));</script>";
    } elseif ($stock < 0) {
        echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','Stock cannot be negative.','error'));</script>";
    } else {
        // SQL Update
        $sql = "UPDATE products SET name=?, description=?, price=?, stock_quantity=?, category_id=?, image_url=? WHERE product_id=?";
        $stmt = $pdo->prepare($sql);

        if($stmt->execute([$name, $desc, $price, $stock, $cat, $img, $id])) {
            echo "<script>window.location.href='products.php';</script>";
            exit;
        } else {
            echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','Database update failed.','error'));</script>";
        }
    }
}
?>

    <style>
        .product-form-card {
            background: white; border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.04);
            border: 1px solid #e2e8f0; padding: 50px;
            max-width: 750px; margin: 30px auto 80px auto;
        }
        .form-header {
            margin-bottom: 35px; padding-bottom: 20px; border-bottom: 1px solid #f1f5f9;
            display: flex; align-items: center; gap: 15px;
        }
        .form-header h2 { margin: 0; font-size: 1.8rem; font-weight: 800; color: #1e293b; }
        .header-icon-box {
            width: 45px; height: 45px; background: #eff6ff; color: #3b82f6;
            border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;
        }
        .modern-label { display: block; font-weight: 700; font-size: 0.95rem; color: #334155; margin-bottom: 10px; }

        /* Inputs */
        .modern-input, .modern-select, .modern-textarea {
            width: 100%; padding: 14px 18px; border-radius: 10px;
            border: 2px solid #e2e8f0; font-size: 1rem; color: #0f172a;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); background: #fff; box-sizing: border-box;
        }

        /* Force Matching Heights */
        .modern-input, .modern-select {
            height: 54px !important; padding-top: 0 !important; padding-bottom: 0 !important;
            line-height: 50px !important; display: block;
        }
        .modern-select {
            appearance: none; -webkit-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat; background-position: right 50px center; background-size: 16px;
            padding-left: 15px !important;
        }

        .modern-input:focus, .modern-select:focus, .modern-textarea:focus {
            border-color: #3b82f6; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); outline: none;
        }

        /* Input Groups */
        .input-group-wrapper, .category-wrapper { position: relative; display: flex; align-items: center; }
        .modern-select:hover { cursor: pointer; }
        .input-icon {
            position: absolute; left: 18px; color: #94a3b8; font-weight: 600; font-size: 1rem; pointer-events: none; z-index: 2;
        }
        .has-icon { padding-left: 45px !important; }

        .category-icon-preview {
            position: absolute; right: 15px; color: #3b82f6; background: #eff6ff;
            width: 30px; height: 30px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; font-size: 0.9rem; pointer-events: none;
        }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 25px; }
        .form-group { margin-bottom: 25px; }

        .btn-submit {
            background: #0D6EFD; color: white; font-weight: 700; padding: 16px;
            border-radius: 12px; border: none; width: 100%; font-size: 1.1rem;
            cursor: pointer; transition: all 0.2s ease; margin-top: 20px;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
        }
        .btn-submit:hover { background: #0b5ed7; transform: translateY(-2px); box-shadow: 0 8px 15px rgba(13, 110, 253, 0.3); }

        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; gap: 0; } .product-form-card { padding: 25px; margin: 20px; } }
    </style>

    <div class="container" style="margin-top:40px;">

        <div style="margin-bottom: 25px;">
            <a href="products.php" class="btn btn-secondary btn-sm" style="display:inline-flex; align-items:center; gap:8px; padding: 8px 15px; border-radius:8px;">
                <i class="fas fa-arrow-left"></i> Back to Products
            </a>
        </div>

        <div class="product-form-card">

            <div class="form-header">
                <div class="header-icon-box"><i class="fas fa-edit"></i></div>
                <h2>Edit Product</h2>
            </div>

            <form method="post">

                <div class="form-row">
                    <div class="form-group">
                        <label class="modern-label">Product Name</label>
                        <input name="name" value="<?= htmlspecialchars($prod['name']) ?>" class="modern-input" required>
                    </div>

                    <div class="form-group">
                        <label class="modern-label">Category</label>
                        <div class="category-wrapper">
                            <select name="cat" id="catSelect" class="modern-select">
                                <?php foreach($cats as $c): ?>
                                    <option value="<?= $c['category_id'] ?>"
                                            data-icon="<?= htmlspecialchars($c['icon_class'] ?: 'fas fa-layer-group') ?>"
                                            <?= $prod['category_id'] == $c['category_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="category-icon-preview">
                                <i id="catIconDisplay" class="fas fa-layer-group"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="modern-label">Price</label>
                        <div class="input-group-wrapper">
                            <span class="input-icon"><i class="fas fa-dollar-sign"></i></span>
                            <input name="price" type="number" step="0.01"
                                   value="<?= htmlspecialchars($prod['price']) ?>"
                                   class="modern-input has-icon" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="modern-label">Current Stock</label>
                        <div class="input-group-wrapper">
                            <span class="input-icon"><i class="fas fa-cubes"></i></span>
                            <input name="stock" type="number" min="0"
                                   value="<?= htmlspecialchars($prod['stock_quantity'] ?? 0) ?>"
                                   class="modern-input has-icon" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="modern-label">Image URL</label>
                    <div class="input-group-wrapper">
                        <span class="input-icon"><i class="fas fa-link"></i></span>
                        <input name="img" value="<?= htmlspecialchars($prod['image_url']) ?>" class="modern-input has-icon" required>
                    </div>
                    <?php if(!empty($prod['image_url'])): ?>
                        <div style="margin-top: 10px; display:flex; align-items:center; gap:10px;">
                            <img src="<?= htmlspecialchars($prod['image_url']) ?>" style="width:40px; height:40px; border-radius:6px; object-fit:cover; border:1px solid #e2e8f0;">
                            <span style="font-size:0.8rem; color:#64748b;">Current Image</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="modern-label">Description</label>
                    <textarea name="desc" class="modern-textarea" rows="5"><?= htmlspecialchars($prod['description']) ?></textarea>
                </div>

                <button class="btn-submit">
                    <i class="fas fa-save" style="margin-right: 8px;"></i> Save Changes
                </button>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const select = document.getElementById('catSelect');
            const iconDisplay = document.getElementById('catIconDisplay');

            function updateIcon() {
                const selectedOption = select.options[select.selectedIndex];
                const iconClass = selectedOption.getAttribute('data-icon');
                iconDisplay.className = iconClass;
            }

            select.addEventListener('change', updateIcon);
            updateIcon(); // Run immediately to show current category icon
        });
    </script>

<?php include 'footer.php'; ?>