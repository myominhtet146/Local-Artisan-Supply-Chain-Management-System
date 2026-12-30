<?php
session_start();

// ၁။ Login မဝင်ထားပါက Login Page သို့ ပြန်ပို့မည်
if (!isset($_SESSION['user_id']) && !isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';

// Session မှ User ID ဖမ်းယူခြင်း (စနစ်အပေါ်မူတည်၍ user_id သို့မဟုတ် customer_id သုံးပါ)
$user_id = $_SESSION['user_id'] ?? $_SESSION['customer_id'];

$success_msg = '';
$error_msg = '';

// ၂။ Profile Information Update လုပ်ခြင်း
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    // $address = trim($_POST['address']);

    if (!empty($full_name)) {
        $update_stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($update_stmt, "ssi", $full_name, $phone, $user_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $_SESSION['full_name'] = $full_name; // Session update
            $success_msg = "Profile updated successfully!";
        } else {
            $error_msg = "Failed to update profile. Please try again.";
        }
    } else {
        $error_msg = "Full Name cannot be empty.";
    }
}

// ၃။ Password Change လုပ်ခြင်း
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_msg = "All password fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $error_msg = "New password and Confirm password do not match.";
    } else {
        // DB မှ လက်ရှိ Password ကို စစ်ဆေးခြင်း
        $pass_stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($pass_stmt, "i", $user_id);
        mysqli_stmt_execute($pass_stmt);
        $pass_res = mysqli_stmt_get_result($pass_stmt);
        $user_data = mysqli_fetch_assoc($pass_res);

        if ($user_data && password_verify($current_password, $user_data['password'])) {
            // Password အသစ်ကို Hash လုပ်၍ DB တွင် သိမ်းခြင်း
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $up_pass_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($up_pass_stmt, "si", $hashed_password, $user_id);
            mysqli_stmt_execute($up_pass_stmt);

            $success_msg = "Password changed successfully!";
        } else {
            $error_msg = "Incorrect current password.";
        }
    }
}

// ၄။ Customer Profile အချက်အလက်များ DB မှ ဆွဲထုတ်ခြင်း
$user_stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_info = mysqli_fetch_assoc(mysqli_stmt_get_result($user_stmt));

// ၅။ Customer ၏ Order History များကို DB မှ ဆွဲထုတ်ခြင်း
$orders = [];
$order_stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE user_id = ? ORDER BY order_id DESC");
if ($order_stmt) {
    mysqli_stmt_bind_param($order_stmt, "i", $user_id);
    mysqli_stmt_execute($order_stmt);
    $order_res = mysqli_stmt_get_result($order_stmt);
    while ($row = mysqli_fetch_assoc($order_res)) {
        $orders[] = $row;
    }
}

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// Setting Fetch လုပ်ပေးမည့် Helper Function (မရှိသေးပါက)
if (!function_exists('getSetting')) {
    function getSetting($conn, $key, $default = '') {
        $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
        if ($stmt) {
            $stmt->bind_param("s", $key);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                return $row['setting_value'];
            }
        }
        return $default;
    }
}

// Database မှ dynamic data များကို ယူခြင်း
$siteName = getSetting($conn, 'site_name', 'Artisan Hub');
$contactAddress = getSetting($conn, 'site_address', 'Computer University Campus, Yangon, Myanmar');
$contactPhone   = getSetting($conn, 'site_phone', '+95 9 123 456 789');
$contactEmail   = getSetting($conn, 'site_email', 'support@artisanhub.com');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Artisan Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f9;
        }
        .btn-logout{
            background-color: #D4A017;
            color: #ffffff;
            border-radius: 20px;
            padding: 10px 30px;
            font-weight: 500;
            font-size: 0.9rem;
            border: none;
            transition: 0.3s;
            text-decoration: none;
        }

        .navbar-custom {
            background-color: #4A3525;
        }

        .profile-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .nav-pills .nav-link {
            color: #4A3525;
            font-weight: 500;
            border-radius: 10px;
            padding: 12px 20px;
            margin-bottom: 8px;
        }

        .nav-pills .nav-link.active {
            background-color: #4A3525;
            color: #ffffff;
        }

        .btn-custom {
            background-color:#8b4615;
            color: white;
            border-radius: 8px;
        }

        .btn-custom:hover {
            background-color:  #4A3525;
            color: white;
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container px-lg-5">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <i class="bi bi-shop me-2 fs-3 text-warning"></i>
            <span class="fw-bold fs-4"><?php echo htmlspecialchars($siteName)?></span>
        </a>
        <div class="d-flex align-items-center gap-3 ms-auto">
            <a href="cart.php" class="text-white position-relative fs-5 me-2">
                <i class="bi bi-cart3"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;"><?= $cart_count ?></span>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="btn-logout btn-outline-light btn-sm rounded-pill px-3">Logout</a>
        </div>
    </div>
</nav>

<!-- MAIN CONTAINER -->
<div class="container py-5">
    
    <!-- Success & Error Messages -->
    <?php if (!empty($success_msg)): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success_msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error_msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        
        <!-- SIDEBAR NAVIGATION -->
        <div class="col-lg-4">
            <div class="profile-card p-4 text-center mb-4">
                <div class="mb-3">
                    <i class="bi bi-person-circle display-1 text-secondary"></i>
                </div>
                <h5 class="fw-bold mb-1"><?= htmlspecialchars($user_info['full_name'] ?? 'Customer') ?></h5>
                <p class="text-muted small mb-3"><?= htmlspecialchars($user_info['email'] ?? '') ?></p>
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Customer Account</span>
            </div>

            <div class="profile-card p-3">
                <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist">
                    <button class="nav-link active text-start" id="v-pills-profile-tab" data-bs-toggle="pill" data-bs-target="#v-pills-profile" type="button">
                        <i class="bi bi-person-gear me-2"></i> Edit Profile
                    </button>
                    <!-- <button type="button" class="nav-link text-start" id="v-pills-orders-tab" data-bs-toggle="pill" data-bs-target="#v-pills-orders">
                        <i class="bi bi-bag-check me-2"></i> Order History
                    </button> -->
                    <button class="nav-link text-start" id="v-pills-password-tab" data-bs-toggle="pill" data-bs-target="#v-pills-password" type="button">
                        <i class="bi bi-shield-lock me-2"></i> Change Password
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB CONTENT AREA -->
        <div class="col-lg-8">
            <div class="tab-content" id="v-pills-tabContent">
                
                <!-- TAB 1: EDIT PROFILE -->
                <div class="tab-pane fade show active" id="v-pills-profile">
                    <div class="profile-card p-4">
                        <h4 class="fw-bold mb-4" style="color: #4A3525;">Profile Details</h4>
                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email Address</label>
                                <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user_info['email'] ?? '') ?>" readonly>
                                <small class="text-muted">Email cannot be changed.</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Full Name</label>
                                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user_info['full_name'] ?? '') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Phone Number</label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user_info['phone'] ?? '') ?>" placeholder="09xxxxxxxxx">
                            </div>

                            <!-- <div class="mb-4">
                                <label class="form-label fw-semibold">Default Shipping Address</label>
                                <textarea name="address" class="form-control" rows="3" placeholder="Enter your full address"><?= htmlspecialchars($user_info['address'] ?? '') ?></textarea>
                            </div> -->

                            <button type="submit" class="btn btn-custom px-4">Save Changes</button>
                        </form>
                    </div>
                </div>


                <!-- TAB 3: CHANGE PASSWORD -->
                <div class="tab-pane fade" id="v-pills-password">
                    <div class="profile-card p-4">
                        <h4 class="fw-bold mb-4" style="color: #4A3525;">Change Password</h4>
                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="change_password">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">New Password</label>
                                <input type="password" name="new_password" class="form-control" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>

                            <button type="submit" class="btn btn-custom px-4">Update Password</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>