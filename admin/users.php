<?php
session_start();
require_once '../db.php';

// 1. Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// 2. Fetch Users
$stmt = $pdo->query("SELECT * FROM users ORDER BY user_id ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

    <style>
        /* --- 1. ROW HOVER EFFECT --- */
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

        /* --- 2. ACTION BUTTONS --- */
        .action-btn {
            width: 40px; height: 40px;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 12px; border: none; cursor: pointer; text-decoration: none;
            font-size: 1.1rem;
            transition: all 0.2s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        /* Colors */
        .edit-btn { background-color: #e0f2fe; color: #0284c7; } /* Blue for User Edit */
        .delete-btn { background-color: #fee2e2; color: #dc2626; } /* Red for Delete */

        /* Hover (Solid) */
        .edit-btn:hover { background-color: #0284c7; color: white; transform: translateY(-3px); box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3); }
        .delete-btn:hover { background-color: #dc2626; color: white; transform: translateY(-3px); box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3); }

        /* Active (Click Effect) */
        .action-btn:active {
            transform: scale(0.8) translateY(0);
            filter: brightness(0.65);
            transition: transform 0.1s ease-out, filter 0.1s;
            box-shadow: none;
        }

        /* --- 3. TABLE STYLING --- */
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

        /* --- 4. USER SPECIFIC STYLES --- */

        /* ID Badge */
        .id-badge {
            font-family: 'Consolas', monospace; font-weight: 700; color: #64748b;
            border: 1px solid #e2e8f0; background: #fff;
            padding: 6px 10px; border-radius: 8px;
            min-width: 40px; text-align: center;
        }

        /* User Profile Cell */
        .user-cell { display: flex; align-items: center; gap: 15px; }

        /* Avatar */
        .user-avatar {
            width: 42px; height: 42px;
            background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
            color: #0284c7;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 1rem;
            border: 2px solid white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .user-info { display: flex; flex-direction: column; }
        .user-name { font-weight: 700; color: #1e293b; font-size: 0.95rem; }
        .user-email { font-size: 0.8rem; color: #94a3b8; }

        /* Role Badges */
        .role-badge {
            display: inline-block; padding: 6px 12px; border-radius: 6px;
            font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;
        }
        .role-admin {
            background-color: #f3e8ff; color: #9333ea; border: 1px solid #e9d5ff;
        }
        .role-customer {
            background-color: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0;
        }

        /* Header */
        .page-header {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;
        }
        .page-title { margin: 0; font-weight: 800; font-size: 1.8rem; color: #1e293b; }
        .page-subtitle { margin: 5px 0 0; color: #64748b; font-size: 0.9rem; }
    </style>

    <div class="container" style="margin-top:40px;">

        <div class="page-header">
            <div>
                <h2 class="page-title">Users</h2>
                <p class="page-subtitle">Managing <?= count($users) ?> registered accounts</p>
            </div>
        </div>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                <tr>
                    <th style="width: 10%;">ID</th>
                    <th style="width: 40%;">User Profile</th>
                    <th style="width: 20%;">Role</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="4" style="text-align:center; padding:60px; color:#94a3b8;">
                            <i class="fas fa-users" style="font-size:3rem; margin-bottom:15px; opacity:0.3;"></i>
                            <p>No users found.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="id-badge">#<?= $user['user_id'] ?></div>
                            </td>

                            <td>
                                <div class="user-cell">
                                    <div class="user-avatar">
                                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                                    </div>
                                    <div class="user-info">
                                        <span class="user-name"><?= htmlspecialchars($user['full_name']) ?></span>
                                        <span class="user-email"><?= htmlspecialchars($user['email']) ?></span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <?php if($user['role'] === 'admin'): ?>
                                    <span class="role-badge role-admin">Admin</span>
                                <?php else: ?>
                                    <span class="role-badge role-customer">Customer</span>
                                <?php endif; ?>
                            </td>

                            <td style="text-align: right;">
                                <div style="display:inline-flex; gap:10px; justify-content:flex-end;">

                                    <a href="edit_user.php?id=<?= $user['user_id'] ?>"
                                       class="action-btn edit-btn"
                                       title="Edit User">
                                        <i class="fas fa-user-cog"></i>
                                    </a>

                                    <button onclick="confirmDeleteUser('delete_user.php?id=<?= $user['user_id'] ?>')"
                                            class="action-btn delete-btn"
                                            title="Delete User">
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
    <script>
        // Ensure this matches your existing function or use standard confirmDelete
        function confirmDeleteUser(url) {
            if(confirm("Are you sure you want to delete this user? This action cannot be undone.")) {
                window.location.href = url;
            }
        }
    </script>

<?php include 'footer.php'; ?>