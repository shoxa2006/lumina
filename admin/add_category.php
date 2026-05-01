<?php
session_start();
require_once '../db.php';
include 'header.php';

if($_SESSION['role']!='admin') die;

if($_POST){
    $cat_name = trim($_POST['name']);
    // Получаем иконку, если пустая - ставим дефолтную
    $icon_class = !empty($_POST['icon_class']) ? $_POST['icon_class'] : 'fas fa-layer-group';

    if (empty($cat_name)) {
        echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','Category name cannot be empty.','error'));</script>";
    } else {
        $checkStmt = $pdo->prepare("SELECT category_id FROM categories WHERE name = ?");
        $checkStmt->execute([$cat_name]);

        if ($checkStmt->fetch()) {
            echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','A category with this name already exists.','error'));</script>";
        } else {
            // Сохраняем имя И иконку
            $pdo->prepare("INSERT INTO categories (name, icon_class) VALUES (?, ?)")->execute([$cat_name, $icon_class]);
            echo "<script>window.location.href='categories.php';</script>";
            exit;
        }
    }
}
?>
<div style="max-width: 95%">


    <div style="max-width:600px; margin:0 auto; margin-top:40px; margin-bottom: 60px;">
        <div style="margin-bottom:15px; margin-top:40px">
            <a href="categories.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Categories</a>
        </div>
        <div class="admin-card">
            <h2>Add Category</h2>
            <form method="post">

                <div class="form-group mb-3">
                    <label style="font-weight:600; margin-bottom:5px; display:block;">Category Name</label>
                    <input name="name" class="form-control" placeholder="e.g. Smart Watches" required>
                </div>

                <div class="form-group mb-4">
                    <label style="font-weight:600; margin-bottom:5px; display:block;">Select Icon</label>

                    <div class="icon-picker-wrapper">
                        <div class="selected-preview">
                            <div class="preview-box">
                                <i id="previewIcon" class="fas fa-layer-group"></i>
                            </div>
                            <div>
                                <div style="font-size: 0.85rem; color: #64748b;">Selected Icon:</div>
                                <div id="previewText" style="font-weight: 600; color: #334155;">fas fa-layer-group</div>
                            </div>
                        </div>

                        <input type="hidden" name="icon_class" id="selectedIconInput" value="fas fa-layer-group">

                        <div class="icon-grid" id="iconGrid"></div>
                    </div>
                </div>

                <button class="btn btn-primary w-100" style="margin-top: 20px;">Create Category</button>
            </form>
        </div>
    </div>
</div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // 1. Curated List of Icons for Shopping
            const icons = [
                "fas fa-layer-group", "fas fa-box", "fas fa-star", "fas fa-heart", "fas fa-fire", "fas fa-gift",
                "fas fa-laptop", "fas fa-mobile-alt", "fas fa-desktop", "fas fa-headphones", "fas fa-camera", "fas fa-gamepad",
                "fas fa-tshirt", "fas fa-user-tie", "fas fa-hat-cowboy", "fas fa-glasses", "fas fa-shoe-prints", "fas fa-gem",
                "fas fa-couch", "fas fa-bed", "fas fa-chair", "fas fa-lightbulb", "fas fa-home", "fas fa-door-open",
                "fas fa-utensils", "fas fa-pizza-slice", "fas fa-hamburger", "fas fa-coffee", "fas fa-wine-glass",
                "fas fa-futbol", "fas fa-basketball-ball", "fas fa-dumbbell", "fas fa-bicycle", "fas fa-running",
                "fas fa-baby", "fas fa-shapes", "fas fa-paw", "fas fa-car", "fas fa-tools", "fas fa-plane"
            ];

            const grid = document.getElementById('iconGrid');
            const input = document.getElementById('selectedIconInput');
            const previewIcon = document.getElementById('previewIcon');
            const previewText = document.getElementById('previewText');

            icons.forEach(iconClass => {
                const div = document.createElement('div');
                div.className = 'icon-option';
                if (iconClass === input.value) div.classList.add('active');

                div.innerHTML = `<i class="${iconClass}"></i>`;

                div.addEventListener('click', function() {
                    // Remove active class from all
                    document.querySelectorAll('.icon-option').forEach(el => el.classList.remove('active'));
                    // Add active to clicked
                    div.classList.add('active');

                    // Update inputs
                    input.value = iconClass;
                    previewIcon.className = iconClass;
                    previewText.textContent = iconClass;
                });

                grid.appendChild(div);
            });
        });
    </script>

<?php include 'footer.php'; ?>