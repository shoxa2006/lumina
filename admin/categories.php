<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Access Denied');
}

// Fetch categories + product counts
$sql = "SELECT c.*, 
        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) as p_count 
        FROM categories c 
        ORDER BY category_id ASC";
$cats = $pdo->query($sql)->fetchAll();

include 'header.php';
?>

    <style>
        /* Table Container */
        .table-container {
            background: white; border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid #e2e8f0; overflow: hidden; margin-bottom: 60px;
        }
        .admin-table { width: 100%; border-collapse: collapse; margin: 0; }
        .admin-table th {
            background: #f8fafc; color: #64748b; font-weight: 700; text-transform: uppercase;
            font-size: 0.75rem; letter-spacing: 0.5px; padding: 18px 30px; border-bottom: 1px solid #e2e8f0;
        }
        .admin-table td {
            padding: 16px 30px; vertical-align: middle; border-bottom: 1px solid #f1f5f9;
            color: #334155; font-size: 0.95rem;
        }
        .admin-table tbody tr { transition: transform 0.2s ease, background-color 0.2s; }
        .admin-table tbody tr:hover { background-color: #f8fafc; transform: scale(1.002); }

        /* Category Pill */
        .category-pill {
            display: inline-flex; align-items: center; gap: 12px; padding: 8px 16px;
            border: 2px solid #e2e8f0; border-radius: 12px; background: white;
            color: #1e293b; font-weight: 600; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); cursor: default;
        }
        .category-pill:hover {
            border-color: #3b82f6; background: #eff6ff; color: #0D6EFD; transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
        }
        .cat-icon-box {
            width: 32px; height: 32px; background: #f1f5f9; color: #64748b;
            border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1rem; transition: all 0.3s;
        }
        .category-pill:hover .cat-icon-box { background: #3b82f6; color: white; }

        /* Count Badge */
        .count-badge {
            background: #f1f5f9; padding: 6px 14px; border-radius: 20px;
            font-size: 0.85rem; font-weight: 600; color: #64748b; border: 1px solid #e2e8f0;
        }

        /* --- SHARED STYLES --- */
        .action-btn {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 1.1rem;
            transition: all 0.2s cubic-bezier(0.25, 0.8, 0.25, 1);
            }

        /* --- CLASSIC COLORS (Normal State) --- */
        .view-btn { background-color: #f3e8ff; color: #9333ea; }
        .edit-btn { background-color: #e0f2fe; color: #0284c7; }
        .delete-btn { background-color: #fee2e2; color: #dc2626; }


        /* --- HOVER STATE (Solid Color + White Icon) --- */

        /* 1. View (Purple Hover) */
        .view-btn:hover {
            background-color: #9333ea; /* Vibrant Purple */
            color: white;              /* White Icon */
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(147, 51, 234, 0.3); /* Purple Shadow */
        }

        /* 2. Edit (Blue Hover) */
        .edit-btn:hover {
            background-color: #0284c7; /* Vibrant Blue */
            color: white;              /* White Icon */
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3); /* Blue Shadow */
        }

        /* 3. Delete (Red Hover) */
        .delete-btn:hover {
            background-color: #dc2626; /* Vibrant Red */
            color: white;              /* White Icon */
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3); /* Red Shadow */
        }


        /* --- ACTIVE STATE (The "Click" Transition) --- */
        .action-btn:active {
            /* 1. Physical Press Effect */
            transform: scale(0.8) translateY(0);

            /* 2. Darken slightly */
            filter: brightness(0.65);

            /* 3. The Transition You Asked For */
            /* fast (0.1s) so it feels responsive, but not instant */
            transition: transform 0.1s ease-out, filter 0.1s;

            box-shadow: none;
        }

    </style>

    <div class="container" style="margin-top:40px; padding-bottom: 60px;">

        <div class="admin-header" style="margin-bottom: 25px; display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h2 style="margin:0; font-weight: 800; font-size: 1.8rem; color:#1e293b;">Categories</h2>
                <p style="margin:5px 0 0; color:#64748b;">Organize your <?= count($cats) ?> product collections</p>
            </div>
            <a href="add_category.php" class="btn btn-primary btn-sm" style="padding: 12px 24px; border-radius: 10px; font-weight:700; box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2);">
                <i class="fas fa-plus" style="margin-right:8px;"></i> Add Category
            </a>
        </div>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                <tr>
                    <th style="width: 50%;">Category Name</th>
                    <th>Products Count</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach($cats as $cat): ?>
                    <?php $icon = !empty($cat['icon_class']) ? $cat['icon_class'] : 'fas fa-layer-group'; ?>
                    <tr>
                        <td>
                            <div class="category-pill">
                                <div class="cat-icon-box"><i class="<?= htmlspecialchars($icon) ?>"></i></div>
                                <span><?= htmlspecialchars($cat['name']) ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="count-badge"><?= $cat['p_count'] ?> products</span>
                        </td>
                        <td style="text-align: right;">
                            <div style="display:inline-flex; gap:10px; align-items:center;">

                                <a href="category_products.php?id=<?= $cat['category_id'] ?>"
                                   class="action-btn view-btn"
                                   title="View">
                                    <i class="fas fa-eye"></i>
                                </a>

                                <a href="edit_category.php?id=<?= $cat['category_id'] ?>"
                                   class="action-btn edit-btn"
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>

                                <button onclick="confirmDelete('delete_category.php?id=<?=$cat['category_id']?>')"
                                        class="action-btn delete-btn"
                                        title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>

                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="../js/app.js"></script>
<?php include 'footer.php'; ?>