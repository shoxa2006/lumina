<?php
session_start();
require_once '../db.php';
include 'header.php';

// ==========================================
// 1. HANDLE ACTIONS (LOGIC UNCHANGED)
// ==========================================
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM slider_slides WHERE slide_id=?")->execute([$_GET['delete']]);
    echo "<script>window.location.href='slider.php';</script>";
}

if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $pdo->prepare("UPDATE slider_slides SET is_active = 1 - is_active WHERE slide_id = ?")->execute([$id]);
    echo "<script>window.location.href='slider.php';</script>";
}

// 2. HANDLE FORM SUBMIT
$editMode = false;
$editData = [];

if (isset($_GET['edit'])) {
    $editMode = true;
    $stmt = $pdo->prepare("SELECT * FROM slider_slides WHERE slide_id = ?");
    $stmt->execute([$_GET['edit']]);
    $editData = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prod_id = !empty($_POST['product_id']) ? $_POST['product_id'] : null;
    $heading = $_POST['heading'];
    $subheading = $_POST['subheading'];
    $image = $_POST['image'];
    $btn_text = $_POST['btn_text'];
    $link = $_POST['link'];

    if ($prod_id && empty($link)) $link = "product.php?id=" . $prod_id;

    if (isset($_POST['slide_id']) && !empty($_POST['slide_id'])) {
        $sql = "UPDATE slider_slides SET heading=?, subheading=?, image_url=?, product_id=?, btn_link=?, btn_text=? WHERE slide_id=?";
        $pdo->prepare($sql)->execute([$heading, $subheading, $image, $prod_id, $link, $btn_text, $_POST['slide_id']]);
    } else {
        $sql = "INSERT INTO slider_slides (heading, subheading, image_url, product_id, btn_link, btn_text, is_active) VALUES (?,?,?,?,?,?,1)";
        $pdo->prepare($sql)->execute([$heading, $subheading, $image, $prod_id, $link, $btn_text]);
    }
    echo "<script>window.location.href='slider.php';</script>";
}

// 3. FETCH DATA
$slides = $pdo->query("SELECT s.*, p.name as product_name FROM slider_slides s LEFT JOIN products p ON s.product_id = p.product_id ORDER BY s.slide_id DESC")->fetchAll();
$products = $pdo->query("SELECT product_id, name FROM products")->fetchAll();
?>

    <style>
        :root {
            --glass-bg: rgba(255, 255, 255, 0.95);
            --accent-gradient: linear-gradient(135deg, #fdfbfb 0%, #ebedee 100%);
            --primary-gradient: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            --shadow-floating: 0 20px 50px rgba(0,0,0,0.12), 0 5px 15px rgba(0,0,0,0.05);
            --shadow-card: 0 4px 20px rgba(0,0,0,0.05);
        }

        /* Page Layout */
        .slider-admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* --- THE FLOATING HEADER CARD (FORM) --- */
        .hero-form-card {
            background: #ffffff;
            /* Subtle Gradient Background */
            background-image: linear-gradient(120deg, #fdfbfb 0%, #ebedee 100%);
            border-radius: 20px;
            box-shadow: var(--shadow-floating);
            padding: 35px;
            position: relative;
            z-index: 10;
            margin-bottom: 50px;
            border: 1px solid rgba(255,255,255,0.5);
            transition: transform 0.3s ease;
            animation: slideDown 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
        }

        @keyframes slideDown { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }

        .hero-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .hero-title { font-size: 1.5rem; font-weight: 700; color: #2c3e50; letter-spacing: -0.5px; }

        /* Grid Layout for Form Inputs to save space */
        .form-grid-layout {
            display: grid; grid-template-columns: 1fr 1fr; gap: 25px;
        }
        .full-width { grid-column: 1 / -1; }

        /* Modern Inputs */
        .modern-label {
            font-size: 0.85rem; font-weight: 600; text-transform: uppercase; color: #6c757d; margin-bottom: 8px; display: block; letter-spacing: 0.5px;
        }
        .modern-input, .modern-select, .modern-textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            background: #fff;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }
        .modern-input:focus, .modern-select:focus, .modern-textarea:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.1);
            outline: none;
            transform: translateY(-2px);
        }

        /* Action Buttons */
        .btn-gradient {
            background: var(--primary-gradient);
            color: white; border: none;
            padding: 14px 30px; border-radius: 12px;
            font-weight: 600; font-size: 1rem;
            cursor: pointer; width: 100%;
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
            transition: all 0.2s ease;
        }
        .btn-gradient:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0, 123, 255, 0.4); }
        .btn-gradient:active { transform: scale(0.98); }

        .btn-cancel {
            background: #f1f3f5; color: #495057; padding: 8px 16px; border-radius: 8px; font-weight: 600; text-decoration: none; transition: 0.2s;
        }
        .btn-cancel:hover { background: #e9ecef; color: #212529; }

        /* --- THE TABLE CARD --- */
        .list-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: var(--shadow-card);
            padding: 30px;
            animation: fadeIn 0.8s ease forwards;
            opacity: 0; animation-delay: 0.2s;
        }
        @keyframes fadeIn { to { opacity: 1; } }

        .styled-table { width: 100%; border-collapse: separate; border-spacing: 0 10px; }
        .styled-table th { color: #adb5bd; font-weight: 600; text-transform: uppercase; font-size: 0.8rem; padding: 10px; text-align: left; }
        .styled-table tr { transition: transform 0.2s, background 0.2s; }
        .styled-table tbody tr:hover { transform: scale(1.01); background: #f8f9fa; box-shadow: 0 2px 10px rgba(0,0,0,0.03); }

        .styled-table td {
            padding: 15px; background: #fff;
            border-top: 1px solid #f8f9fa; border-bottom: 1px solid #f8f9fa;
        }
        .styled-table td:first-child { border-left: 1px solid #f8f9fa; border-top-left-radius: 10px; border-bottom-left-radius: 10px; }
        .styled-table td:last-child { border-right: 1px solid #f8f9fa; border-top-right-radius: 10px; border-bottom-right-radius: 10px; }

        /* Table Actions */
        .action-btn {
            width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; color: #495057; background: #f1f3f5; margin-left: 5px;
        }
        .action-btn:hover { transform: translateY(-2px); }
        .action-btn.edit:hover { background: #007bff; color: white; }
        .action-btn.delete:hover { background: #dc3545; color: white; }

        /* Status Badge */
        .status-pill {
            padding: 6px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .status-active { background: #d4edda; color: #155724; }
        .status-hidden { background: #f8d7da; color: #721c24; }
    </style>

    <div class="slider-admin-container">

        <div class="hero-form-card">
            <form method="POST" id="sliderForm">

                <div class="hero-header">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <div style="width:40px; height:40px; background:var(--primary-gradient); border-radius:10px; display:flex; align-items:center; justify-content:center; color:white; font-size:1.2rem;">
                            <i class="fas fa-sliders-h"></i>
                        </div>
                        <div>
                            <h2 class="hero-title"><?= $editMode ? 'Edit Slider' : 'Create New Slide' ?></h2>
                            <div style="font-size:0.85rem; color:#6c757d;">Manage your homepage carousel</div>
                        </div>
                    </div>

                    <?php if($editMode): ?>
                        <a href="slider.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel Edit</a>
                    <?php endif; ?>
                </div>

                <input type="hidden" name="slide_id" value="<?= $editData['slide_id'] ?? '' ?>">

                <div class="form-grid-layout">

                    <div class="full-width">
                        <label class="modern-label">Select Product (Auto-Fill)</label>
                        <select name="product_id" id="productSelector" class="modern-select" onchange="fetchProductData(this.value)">
                            <option value="">-- Custom / Manual Entry --</option>
                            <?php foreach($products as $p): ?>
                                <option value="<?= $p['product_id'] ?>" <?= ($editMode && $editData['product_id'] == $p['product_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <div style="margin-bottom: 20px;">
                            <label class="modern-label">Heading</label>
                            <input name="heading" id="heading" class="modern-input" required placeholder="e.g. Summer Collection" value="<?= htmlspecialchars($editData['heading'] ?? '') ?>">
                        </div>

                        <div>
                            <label class="modern-label">Subheading</label>
                            <textarea name="subheading" id="subheading" class="modern-textarea" rows="3" placeholder="Short description..."><?= htmlspecialchars($editData['subheading'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div>
                        <div style="margin-bottom: 20px;">
                            <label class="modern-label">Image URL</label>
                            <div style="display:flex; gap:10px;">
                                <input name="image" id="image" class="modern-input" required placeholder="https://..." value="<?= $editData['image_url'] ?? '' ?>">
                                <button type="button" onclick="previewImg()" class="modern-input" style="width:auto; cursor:pointer;" title="Preview"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-bottom:20px;">
                            <div>
                                <label class="modern-label">Button Label</label>
                                <input name="btn_text" class="modern-input" value="<?= $editData['btn_text'] ?? 'Shop Now' ?>">
                            </div>
                            <div>
                                <label class="modern-label">Link Destination</label>
                                <input name="link" id="link" class="modern-input" value="<?= $editData['btn_link'] ?? '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="full-width">
                        <button class="btn-gradient">
                            <?= $editMode ? '<i class="fas fa-save"></i> Update Slide' : '<i class="fas fa-plus-circle"></i> Add New Slide' ?>
                        </button>
                    </div>

                </div>
            </form>
        </div>

        <div class="list-card">
            <h3 style="margin-bottom:20px; color:#343a40; font-weight:700;">Active Slides <span style="font-weight:400; color:#adb5bd; font-size:1rem;">(<?= count($slides) ?>)</span></h3>

            <?php if(empty($slides)): ?>
                <div style="text-align:center; padding:50px; color:#adb5bd; border: 2px dashed #dee2e6; border-radius:15px;">
                    <i class="fas fa-layer-group" style="font-size:3rem; margin-bottom:15px; opacity:0.5;"></i>
                    <p>No slides active. The homepage will default to random products.</p>
                </div>
            <?php else: ?>
                <table class="styled-table">
                    <thead>
                    <tr>
                        <th style="width:100px;">Preview</th>
                        <th>Slide Details</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($slides as $s): ?>
                        <tr style="opacity: <?= $s['is_active'] ? '1' : '0.6' ?>;">
                            <td>
                                <div style="width:80px; height:50px; border-radius:8px; overflow:hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                                    <img src="<?= $s['image_url'] ?>" style="width:100%; height:100%; object-fit:cover;">
                                </div>
                            </td>

                            <td>
                                <div style="font-weight:700; color:#343a40; font-size:1rem; margin-bottom:3px;"><?= htmlspecialchars($s['heading']) ?></div>
                                <div style="font-size:0.85rem; color:#868e96;">
                                    <?= $s['product_id'] ? '<i class="fas fa-cube"></i> ' . htmlspecialchars($s['product_name']) : '<i class="fas fa-link"></i> Custom Link' ?>
                                </div>
                            </td>

                            <td>
                                <a href="#"
                                   onclick="if(confirm('Toggle visibility?')) window.location.href='slider.php?toggle=<?= $s['slide_id'] ?>'; return false;"
                                   class="status-pill <?= $s['is_active'] ? 'status-active' : 'status-hidden' ?>"
                                   style="text-decoration:none;">
                                    <?= $s['is_active'] ? 'Visible' : 'Hidden' ?>
                                </a>
                            </td>

                            <td style="text-align:right;">
                                <a href="slider.php?edit=<?= $s['slide_id'] ?>" class="action-btn edit" title="Edit">
                                    <i class="fas fa-pen-alt"></i>
                                </a>
                                <a href="#" onclick="if(confirm('Delete this slide?')) window.location.href='slider.php?delete=<?= $s['slide_id'] ?>'; return false;" class="action-btn delete" title="Delete">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>

    <script>
        async function fetchProductData(productId) {
            if (!productId) {
                document.getElementById('heading').value = "";
                document.getElementById('subheading').value = "";
                document.getElementById('image').value = "";
                document.getElementById('link').value = "";
                document.getElementById('heading').placeholder = "e.g. Summer Collection";
                return;
            }

            document.getElementById('heading').placeholder = "Fetching data...";

            try {
                const res = await fetch(`../api/get_product_details.php?id=${productId}`);
                const result = await res.json();

                if (result.success) {
                    const p = result.data;
                    document.getElementById('heading').value = p.name;
                    let cleanDesc = p.description || "";
                    if(cleanDesc.length > 100) cleanDesc = cleanDesc.substring(0, 100) + "...";
                    document.getElementById('subheading').value = cleanDesc;
                    document.getElementById('image').value = p.image_url;
                    document.getElementById('link').value = "product.php?id=" + productId;
                }
            } catch (e) {
                console.error("Error fetching product:", e);
            }
        }

        function previewImg() {
            const url = document.getElementById('image').value;
            if(url) window.open(url, '_blank');
            else alert('Please enter an image URL first.');
        }
    </script>

<?php include 'footer.php'; ?>