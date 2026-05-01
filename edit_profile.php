<?php
session_start();
require 'db.php'; // Adjust path as needed

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// 2. Fetch User Data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// 3. Handle Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $new_pass = trim($_POST['password']);
    $confirm_pass = trim($_POST['confirm_password']);

    // Validation: Check Passwords
    if ($new_pass !== $confirm_pass) {
        $error = "Passwords do not match!";
    } else {
        // Prepare Update
        $sql = "UPDATE users SET full_name = ?, email = ? WHERE user_id = ?";
        $params = [$name, $email, $user_id];

        // If Password provided, update it too
        if (!empty($new_pass)) {
            $sql = "UPDATE users SET full_name = ?, email = ?, password_hash = ? WHERE user_id = ?";
            $params = [$name, $email, password_hash($new_pass, PASSWORD_DEFAULT), $user_id];
        }

        try {
            if ($pdo->prepare($sql)->execute($params)) {
                $success = "Profile updated successfully!";
                // Refresh user data
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $error = "Update failed: " . $e->getMessage();
        }
    }
}
?>
<?php include 'header.php'; ?>


<div class="container" style="max-width: 800px; margin: 50px auto; padding: 0 20px;">

    <a class="btn-back" href="profile.php" style="display:inline-block; margin-bottom: 20px; color: #64748b; text-decoration: none;">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <div class="admin-card" style="padding: 40px; border-radius: 16px; background: white; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">

        <h2 style="margin-top:0; margin-bottom: 25px; font-weight: 800; color: #1e293b;">Edit Profile</h2>

        <?php if($error): ?>
            <div style="background: #fef2f2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fecaca;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if($success): ?>
            <div id="successAlert" style="
        /* BASE STYLES */
        background: #f0fdf4;
        color: #166534;
        border-radius: 8px;
        border: 1px solid #bbf7d0;
        overflow: hidden; /* Vital for sliding */

        /* INITIAL HIDDEN STATE (Collapsed) */
        opacity: 0;
        max-height: 0;
        padding-top: 0;
        padding-bottom: 0;
        margin-bottom: 0;
        transform: translateY(-20px); /* Start slightly above */
        border-color: transparent; /* Hide border initially */
        padding-left: 10px;
        /* SMOOTH ANIMATION CONFIG */
        transition: all 0.25s cubic-bezier(0.25, 0.8, 0.25, 1);
    ">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="ph-edit-form">

            <div class="ph-form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="ph-form-group">
                    <label style="display:block; font-weight:600; margin-bottom:8px; color:#475569;">Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>

                <div class="ph-form-group">
                    <label style="display:block; font-weight:600; margin-bottom:8px; color:#475569;">Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="ph-form-group">
                    <label style="display:block; font-weight:600; margin-bottom:8px; color:#475569;">New Password (Optional)</label>
                    <input type="password" name="password" id="newPass" class="form-control" placeholder="Leave blank to keep current">
                    <small id="error-pass1" class="input-error-text"></small>
                </div>

                <div class="ph-form-group">
                    <label style="display:block; font-weight:600; margin-bottom:8px; color:#475569;">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirmPass" class="form-control" placeholder="Re-type new password">
                    <small id="error-pass2" class="input-error-text"></small>
                </div>
            </div>

            <div style="margin-top: 30px; display: flex; gap: 15px; justify-content: flex-end;">
                <a href="profile.php" class="ph-btn-cancel" style="text-decoration:none; display:inline-block; text-align:center;">Cancel</a>
                <button type="submit" class="ph-btn-save" style="margin-bottom: 0px !important; padding: 12px 20px !important;">Save Changes</button>
            </div>

        </form>
    </div>
</div>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const form = document.querySelector('.ph-edit-form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const pass1 = document.getElementById('newPass');
                const pass2 = document.getElementById('confirmPass');
                const err1 = document.getElementById('error-pass1');
                const err2 = document.getElementById('error-pass2');

                // Helper Reset
                const resetUI = () => {
                    [pass1, pass2].forEach(el => el.classList.remove('shake'));
                    [err1, err2].forEach(el => { el.classList.remove('show'); el.innerText = ''; });
                };

                // Helper Error
                const showError = (input, errorEl, msg) => {
                    input.classList.add('shake');
                    errorEl.innerText = msg;
                    errorEl.classList.add('show');
                    setTimeout(() => input.classList.remove('shake'), 400);
                };

                const val1 = pass1.value.trim();
                const val2 = pass2.value.trim();

                resetUI();

                if (val1 === "" && val2 === "") return; // Allow submit

                if (val1 === "" && val2 !== "") {
                    e.preventDefault();
                    showError(pass1, err1, "Please enter new password first.");
                } else if (val1 !== "" && val2 === "") {
                    e.preventDefault();
                    showError(pass2, err2, "Please confirm your password.");
                } else if (val1 !== val2) {
                    e.preventDefault();
                    showError(pass1, err1, "Mismatch");
                    showError(pass2, err2, "Mismatch");
                }
            });

            // Clear errors on input
            ['newPass', 'confirmPass'].forEach(id => {
                document.getElementById(id).addEventListener('input', function() {
                    this.classList.remove('shake');
                    const errId = id === 'newPass' ? 'error-pass1' : 'error-pass2';
                    document.getElementById(errId).classList.remove('show');
                });
            });
        }

            const successMsg = document.getElementById('successAlert');

            if (successMsg) {
                // --- 1. ENTER ANIMATION (Slide Down) ---
                // Use a tiny timeout to ensure the browser registers the initial 'hidden' state first
                setTimeout(() => {
                    successMsg.style.opacity = '1';
                    successMsg.style.maxHeight = '150px'; // Expand height
                    successMsg.style.paddingTop = '15px'; // Restore padding
                    successMsg.style.paddingBottom = '15px';
                    successMsg.style.marginBottom = '20px'; // Restore margin
                    successMsg.style.transform = 'translateY(0)'; // Slide to position
                    successMsg.style.borderColor = '#bbf7d0'; // Restore border color
                }, 100);

                // 2. REDIRECT to Profile Page (After 1.5 seconds)
                // ... inside the successful update block ...
                setTimeout(() => {
                    // REDIRECT with a "signal" in the URL
                    window.location.href = 'profile.php';
                }, 1500);
            }
    });
</script>

</body>
</html>