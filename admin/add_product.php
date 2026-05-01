<?php
session_start();
require_once '../db.php';
include 'header.php';

if($_SESSION['role']!='admin') die;

// Fetch categories for the dropdown
$cats = $pdo->query("SELECT * FROM categories")->fetchAll();

if($_POST){
    $name = trim($_POST['name']);
    $desc = trim($_POST['desc']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $cat = $_POST['cat'];
    $img = trim($_POST['img']);

    if ($price <= 0) {
        echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','Price must be a positive value.','error'));</script>";
    } elseif ($stock < 0) {
        echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','Stock cannot be negative.','error'));</script>";
    } else {
        $stmt=$pdo->prepare("INSERT INTO products (name, description, price, stock_quantity, category_id, image_url) VALUES (?,?,?,?,?,?)");
        if($stmt->execute([$name, $desc, $price, $stock, $cat, $img])) {
            echo "<script>window.location.href='products.php';</script>";
            exit;
        }
    }
}
?>

    <style>
        /* Main Card Layout */
        .product-form-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.04);
            border: 1px solid #e2e8f0;
            padding: 50px;
            max-width: 750px;
            margin: 30px auto 80px auto;
        }

        .form-header {
            margin-bottom: 35px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .form-header h2 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: -0.5px;
        }
        .header-icon-box {
            width: 45px; height: 45px;
            background: #eff6ff; color: #3b82f6;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
        }

        /* Labels & Inputs */
        .form-group { margin-bottom: 25px; }

        .modern-label {
            display: block;
            font-weight: 700;
            font-size: 0.95rem;
            color: #334155;
            margin-bottom: 10px;
        }

        .modern-input, .modern-select, .modern-textarea {
            width: 100%;
            padding: 14px 18px; /* Comfortable padding */
            border-radius: 10px;
            border: 1px solid #cbd5e1; /* Thicker border */
            font-size: 1rem;
            color: #0f172a;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            background: #fff;
            box-sizing: border-box; /* Fixes padding issues */
        }
        /* --- FIX: FORCE MATCHING HEIGHTS --- */

        /* 1. Target both Input and Select to force same height */
        .modern-input, .modern-select {
            height: 54px !important;      /* Explicit fixed height */
            padding-top: 0 !important;    /* Reset padding */
            padding-bottom: 0 !important; /* Reset padding */
            line-height: 50px !important; /* Centers text vertically (Height - Border) */
            display: block;
        }

        /* 2. Fix the Select dropdown specific quirks */
        .modern-select {
            /* "appearance: none" removes the ugly default browser styling that adds bulk */
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;

            /* Re-add a custom clean arrow because we removed the default one */
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 50px center; /* Position arrow nicely */
            background-size: 16px;
            padding-left: 15px !important;
        }

        .modern-select:hover { cursor: pointer; }

        .modern-input:focus, .modern-select:focus, .modern-textarea:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
            outline: none;
        }

        /* Input Groups with Icons */
        .input-group-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 18px; /* Perfectly aligned */
            color: #94a3b8;
            font-weight: 600;
            font-size: 1rem;
            pointer-events: none;
            z-index: 2;
        }

        .has-icon {
            padding-left: 45px !important; /* Space for the icon */
        }

        /* Category Select Wrapper */
        .category-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        /* The Icon displayed inside the select box on the right */
        .category-icon-preview {
            position: absolute;
            right: 15px;
            color: #3b82f6;
            background: #eff6ff;
            width: 30px; height: 30px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.9rem;
            pointer-events: none;
        }

        /* Grid for 2-Column Layout */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        /* Submit Button */
        .btn-submit {
            background: #0D6EFD;
            color: white;
            font-weight: 700;
            padding: 16px;
            border-radius: 12px;
            border: none;
            width: 100%;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 20px;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
        }
        .btn-submit:hover {
            background: #0b5ed7;
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(13, 110, 253, 0.3);
        }
        .btn-submit:active { transform: translateY(0); }

        /* Helper Text */
        .helper-text {
            color: #94a3b8; font-size: 0.85rem; margin-top: 6px; display: block;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; gap: 0; }
            .product-form-card { padding: 25px; margin: 20px; }
        }
    </style>

    <div class="container" style="margin-top:40px;">

        <div style="margin-bottom: 25px;">
            <a href="products.php" class="btn btn-secondary btn-sm" style="display:inline-flex; align-items:center; gap:8px; padding: 8px 15px; border-radius:8px;">
                <i class="fas fa-arrow-left"></i> Back to Products
            </a>
        </div>

        <div class="product-form-card">

            <div class="form-header">
                <div class="header-icon-box"><i class="fas fa-box-open"></i></div>
                <h2>New Product</h2>
            </div>

            <form method="post">

                <div class="form-row">
                    <div class="form-group">
                        <label class="modern-label">Product Name</label>
                        <input name="name" class="modern-input" required placeholder="e.g. Nike Air Max">
                    </div>

                    <div class="form-group">
                        <label class="modern-label">Category</label>
                        <div class="category-wrapper">
                            <select name="cat" id="catSelect" class="modern-select">
                                <?php foreach($cats as $c): ?>
                                    <option value="<?= $c['category_id'] ?>" data-icon="<?= htmlspecialchars($c['icon_class'] ?: 'fas fa-layer-group') ?>">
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
                            <input name="price" type="number" step="0.01" class="modern-input has-icon" required placeholder="0.00">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="modern-label">Initial Stock</label>
                        <div class="input-group-wrapper">
                            <span class="input-icon"><i class="fas fa-cubes"></i></span>
                            <input name="stock" type="number" min="0" class="modern-input has-icon" required placeholder="e.g. 50">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="modern-label">Image URL</label>
                    <div class="input-group-wrapper">
                        <span class="input-icon"><i class="fas fa-link"></i></span>
                        <input name="img" class="modern-input has-icon" required placeholder="https://example.com/image.jpg">
                    </div>
                    <small class="helper-text">Paste a direct link to a JPG, PNG or WEBP image.</small>
                </div>

                <div class="form-group">
                    <label class="modern-label">Description</label>
                    <textarea name="desc" class="modern-textarea" rows="5" placeholder="Describe the product details..."></textarea>
                </div>

                <button class="btn-submit">
                    <i class="fas fa-plus-circle" style="margin-right: 8px;"></i> Create Product
                </button>
            </form>
        </div>

    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const select = document.getElementById('catSelect');
            const iconDisplay = document.getElementById('catIconDisplay');

            function updateIcon() {
                // Get selected option
                const selectedOption = select.options[select.selectedIndex];
                // Get icon class from data attribute
                const iconClass = selectedOption.getAttribute('data-icon');
                // Update the <i> tag class
                iconDisplay.className = iconClass;
            }

            // Run on change
            select.addEventListener('change', updateIcon);

            // Run once on load to set initial icon
            updateIcon();
        });
    </script>

<?php include 'footer.php'; ?>