<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

// Session နှင့် Artisan Role စစ်ဆေးခြင်း
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_SESSION['role_name']) || strtolower($_SESSION['role_name']) !== 'artisan') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$msg = "";

// Password ပြောင်းလဲခြင်း Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_pw = $_POST['current_password'] ?? '';
    $new_pw     = $_POST['new_password'] ?? '';
    $confirm_pw = $_POST['confirm_password'] ?? '';

    // Field ဖြည့်သွင်းထားခြင်း ရှိမရှိ စစ်ဆေးခြင်း
    if (empty($current_pw) || empty($new_pw) || empty($confirm_pw)) {
        $msg = "<div class='alert alert-danger alert-dismissible fade show'><i class='bi bi-exclamation-triangle-fill me-2'></i>Please fill in all password fields.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } 
    // New Password နှင့် Confirm Password တူညီမှု ရှိမရှိ စစ်ဆေးခြင်း
    elseif ($new_pw !== $confirm_pw) {
        $msg = "<div class='alert alert-danger alert-dismissible fade show'><i class='bi bi-exclamation-triangle-fill me-2'></i>New password and Confirm password do not match.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } 
    // Password အရှည် စစ်ဆေးခြင်း (အနည်းဆုံး ၆ လုံး)
    elseif (strlen($new_pw) < 6) {
        $msg = "<div class='alert alert-warning alert-dismissible fade show'><i class='bi bi-exclamation-triangle-fill me-2'></i>New password must be at least 6 characters long.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } 
    else {
        // Prepared Statement ဖြင့် လက်ရှိ Password ကို Database မှ စစ်ဆေးခြင်း
        $stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE user_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && (password_verify($current_pw, $user['password']) || $current_pw === $user['password'])) {
            // Password အသစ်ကို Hash လုပ်၍ Update ပြုလုပ်ခြင်း
            $hash = password_hash($new_pw, PASSWORD_DEFAULT);
            $update_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($update_stmt, "si", $hash, $user_id);

            if (mysqli_stmt_execute($update_stmt)) {
                $msg = "<div class='alert alert-success alert-dismissible fade show'><i class='bi bi-check-circle-fill me-2'></i>Password changed successfully!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } else {
                $msg = "<div class='alert alert-danger alert-dismissible fade show'><i class='bi bi-exclamation-triangle-fill me-2'></i>Failed to update password. Please try again.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        } else {
            $msg = "<div class='alert alert-danger alert-dismissible fade show'><i class='bi bi-exclamation-triangle-fill me-2'></i>Incorrect current password.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings | Artisan Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f5f6fa; }
        .sidebar { position: fixed; top: 0; left: 0; width: 250px; height: 100vh; background: #6f4e37; color: white; z-index: 1000; overflow-y: auto; }
        .sidebar-brand { height: 70px; display: flex; align-items: center; padding: 0 22px; border-bottom: 1px solid rgba(255,255,255,.15); text-decoration: none; color: white; }
        .sidebar-brand h4 { margin: 0; font-size: 20px; font-weight: 700; }
        .sidebar-brand small { display: block; font-size: 10px; opacity: .75; }
        .sidebar-menu { padding: 20px 12px; }
        .menu-title { font-size: 11px; text-transform: uppercase; color: rgba(255,255,255,.55); margin: 15px 10px 8px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; padding: 11px 14px; margin-bottom: 4px; color: rgba(255,255,255,.85); text-decoration: none; border-radius: 8px; font-size: 14px; transition: .2s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: #d4a017; color: white; }
        .main-content { margin-left: 250px; padding: 28px; }
        .card-box { background: white; border-radius: 12px; padding: 25px; border: 1px solid #e5e5e5; max-width: 500px; }
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 28px; max-width: 600px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        .btn-theme { background: #6f4e37; color: white; border: none; padding: 10px 24px; border-radius: 8px; font-weight: 500; transition: 0.2s; }
        .btn-theme:hover { background: #5a3e2b; color: white; }
        .form-control:focus { border-color: #6f4e37; box-shadow: 0 0 0 0.25rem rgba(111, 78, 55, 0.15); }
        .input-group-text { background: #f8f9fa; cursor: pointer; }
        @media (max-width: 768px) {
            .main-content { margin-left: 0; padding: 16px; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h3 class="fw-bold mb-1">Account Settings</h3>
        <p class="text-muted small mb-4">Update your account password and security preferences</p>

        <?= $msg ?>

        <div class="dashboard-card">
            <h5 class="fw-bold mb-4"><i class="bi bi-shield-lock me-2"></i>Change Password</h5>

            <form method="POST" action="">
                <!-- 1. Current Password -->
                <div class="mb-3">
                    <label class="form-label fw-medium small">Current Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="current_password" id="current_password" class="form-control" placeholder="Enter current password" required>
                        <span class="input-group-text" onclick="togglePassword('current_password', 'icon1')">
                            <i class="bi bi-eye-slash" id="icon1"></i>
                        </span>
                    </div>
                </div>

                <!-- 2. New Password -->
                <div class="mb-3">
                    <label class="form-label fw-medium small">New Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Enter new password (min. 6 chars)" required minlength="6">
                        <span class="input-group-text" onclick="togglePassword('new_password', 'icon2')">
                            <i class="bi bi-eye-slash" id="icon2"></i>
                        </span>
                    </div>
                </div>

                <!-- 3. Confirm Password -->
                <div class="mb-4">
                    <label class="form-label fw-medium small">Confirm New Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter new password" required minlength="6">
                        <span class="input-group-text" onclick="togglePassword('confirm_password', 'icon3')">
                            <i class="bi bi-eye-slash" id="icon3"></i>
                        </span>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-theme">
                        <i class="bi bi-key me-1"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password Show/Hide Toggle Function
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            }
        }
    </script>
</body>
</html>