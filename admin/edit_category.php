<?php
session_start();
require_once '../db.php';
include 'header.php';

if($_SESSION['role']!='admin') die;

$id=$_GET['id'];
$c=$pdo->prepare("SELECT * FROM categories WHERE category_id=?");
$c->execute([$id]);
$cat=$c->fetch();

if(!$cat) die("Category not found");

if($_POST){
    $cat_name = trim($_POST['name']);
    $icon_class = !empty($_POST['icon_class']) ? $_POST['icon_class'] : $cat['icon_class'];

    if (empty($cat_name)) {
        echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','Category name cannot be empty.','error'));</script>";
    } else {
        $checkStmt = $pdo->prepare("SELECT category_id FROM categories WHERE name = ? AND category_id != ?");
        $checkStmt->execute([$cat_name, $id]);

        if ($checkStmt->fetch()) {
            echo "<script>document.addEventListener('DOMContentLoaded',()=>modal.show('Error','A category with this name already exists.','error'));</script>";
        } else {
            // Обновляем имя И иконку
            $pdo->prepare("UPDATE categories SET name=?, icon_class=? WHERE category_id=?")->execute([$cat_name, $icon_class, $id]);
            echo "<script>window.location.href='categories.php';</script>";
            exit;
        }
    }
}
?>

<div style="max-width: 95%">
    <div style="max-width:600px; margin:0 auto; margin-top:40px; margin-bottom: 60px;">
        <div style="margin-bottom:15px;">
            <a href="categories.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Categories</a>
        </div>
        <div class="admin-card">
            <h2>Edit Category</h2>
            <form method="post">
                <div class="form-group mb-3">
                    <label style="font-weight:600; margin-bottom:5px; display:block;">Category Name</label>
                    <input name="name" value="<?=htmlspecialchars($cat['name'])?>" class="form-control" required>
                </div>

                <div class="form-group mb-4">
                    <label style="font-weight:600; margin-bottom:5px; display:block;">Select Icon</label>
                    <div class="icon-picker-wrapper">
                        <div class="selected-preview">
                            <div class="preview-box">
                                <i id="previewIcon" class="<?= htmlspecialchars($cat['icon_class']) ?>"></i>
                            </div>
                            <div>
                                <div style="font-size: 0.85rem; color: #64748b;">Selected Icon:</div>
                                <div id="previewText" style="font-weight: 600; color: #334155;"><?= htmlspecialchars($cat['icon_class']) ?></div>
                            </div>
                        </div>
                        <input type="hidden" name="icon_class" id="selectedIconInput" value="<?= htmlspecialchars($cat['icon_class']) ?>">
                        <div class="icon-grid" id="iconGrid"></div>
                    </div>
                </div>

                <button class="btn btn-primary w-100" style="margin-top: 20px;">Update Category</button>
            </form>
        </div>
    </div>
</div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Тот же список иконок для согласованности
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
                // Логика выделения текущей иконки при загрузке
                if (iconClass === input.value) div.classList.add('active');

                div.innerHTML = `<i class="${iconClass}"></i>`;

                div.addEventListener('click', function() {
                    document.querySelectorAll('.icon-option').forEach(el => el.classList.remove('active'));
                    div.classList.add('active');
                    input.value = iconClass;
                    previewIcon.className = iconClass;
                    previewText.textContent = iconClass;
                });

                grid.appendChild(div);
            });
        });
    </script>

<?php include 'footer.php'; ?>