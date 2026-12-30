<?php 
session_start(); 

require_once 'config/database.php'; 


$is_logged_in = (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) 
                && (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Customer');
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
    <title>Login | Artisan Hub</title>
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap');

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #dbe0e6;
            min-height: 100vh;
            display: flex;
            flex-direction: column; /* Navbar နှင့် Login Box ကို အထက်အောက် စီရန် */
            margin: 0;
            padding: 0;
        }

        /* ----- Navbar Custom Styles ----- */
        .navbar-custom {
            background-color: #4A3525;
            padding: 12px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        }

        .search-group {
            background: rgba(255, 255, 255, 0.12);
            border-radius: 25px;
            padding: 2px 8px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .search-input {
            background: transparent !important;
            border: none !important;
            color: #fff !important;
            box-shadow: none !important;
            font-size: 0.88rem;
        }

        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .search-btn {
            background: transparent;
            border: none;
            color: #fff;
            padding: 4px 10px;
        }

        .btn-login {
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

        .btn-login:hover {
            background-color: #ae8210;
            color: white;
        }

        /* ----- Login Container Wrapper ----- */
        .login-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 15px;
        }

        .main-card {
            background-color: #e5e7eb;
            border-radius: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
            overflow: hidden;
            width: 100%;
            max-width: 900px;
            border: none;
        }

        /* left panel */
        .left-panel {
            background: linear-gradient(rgba(30, 20, 10, 0.65), rgba(30, 20, 10, 0.65)), 
                        url('background.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: #ffffff;
            padding: 40px;
            text-align: center;
            border-top-left-radius: 20px;
            border-bottom-left-radius: 20px;
            border-bottom-right-radius: 120px; /* Curve design */
        }

        .left-panel .btn-login {
            border: 2px solid #ffffff;
            color: #ffffff;
            background: transparent;
            padding: 8px 35px;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .left-panel .btn-login:hover {
            background: #ffffff;
            color: #4a2c11; 
        }

        .serif-heading {
            font-family: 'Playfair Display', Georgia, serif;
        }

        /* Right Form Panel */
        .right-panel {
            padding: 50px;
        }

        /* Custom Inputs */
        .custom-input-group {
            position: relative;
            margin-bottom: 22px;
        }

        .custom-input-group label {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: #2b2b2b;
            margin-bottom: 6px;
            display: block;
        }

        .custom-input-group .form-control {
            border-radius: 30px;
            padding-left: 20px;
            padding-right: 45px;
            height: 50px;
            border: 1px solid #717171;
            background-color: transparent;
            font-size: 0.95rem;
            color: #333;
        }

        .custom-input-group .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(59, 76, 202, 0.25);
            border-color: #3b4cca;
        }

        .custom-input-group .input-icon {
            position: absolute;
            right: 18px;
            bottom: 13px;
            font-size: 1.2rem;
            color: #2b2b2b;
            pointer-events: none;
        }

        .btn-custom-blue {
            background-color: #3b4cca;
            color: white;
            border-radius: 12px;
            padding: 10px 40px;
            font-weight: 500;
            border: none;
            transition: all 0.2s ease;
        }

        .btn-custom-blue:hover {
            background-color: #2e3db3;
            color: white;
        }

        .btn-outline-custom {
            border: 1px solid #ffffff;
            color: #ffffff;
            border-radius: 12px;
            padding: 8px 30px;
        }

        .btn-outline-custom:hover {
            background-color: #ffffff;
            color: #3b4cca;
        }

        /* Mobile Responsive Adjustments */
        @media (max-width: 767.98px) {
            .left-panel {
                border-radius: 25px 25px 0 0;
            }
            .right-panel {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container-fluid px-lg-5">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <i class="bi bi-shop me-2 fs-3 text-warning"></i>
            <span class="fw-bold fs-4"><?php echo htmlspecialchars($siteName)?></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto ms-lg-4 px-lg-5">
                <li class="nav-item px-2"><a class="nav-link active" href="index.php">Home</a></li>
                <li class="nav-item px-2"><a class="nav-link" href="index.php#categories">Categories</a></li>
                <li class="nav-item px-2"><a class="nav-link" href="index.php#workflow">System Work</a></li>
                <li class="nav-item px-2"><a class="nav-link" href="indexe.php#products">Products</a></li>
                <li class="nav-item px-2"><a class="nav-link" href="index.php#about">About</a></li>
                <li class="nav-item px-2"><a class="nav-link" href="index.php#contact">Contact</a></li>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <!-- Cart Icon -->
                <a href="cart.php" class="text-white position-relative fs-5 me-1">
                    <i class="bi bi-cart3"></i>
                    <?php if ($is_logged_in && $cart_count > 0): ?>
                        <span id="cart-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                            <?= $cart_count ?>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- Modern Search Bar -->
                <form action="products.php" method="GET" class="m-0">
                    <div class="search-group d-flex align-items-center" style="overflow: hidden;">
                        <input class="form-control search-input" type="search" name="q" placeholder="Search crafts..." aria-label="Search">
                        <button class="search-btn" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>

                <!-- Dynamic User Auth Section -->
                <?php if ($is_logged_in): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['full_name'] ?? 'Account') ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li>
                                <a class="dropdown-item fw-semibold" href="profile.php">
                                    <i class="bi bi-person me-2 text-primary"></i>Profile
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item fw-semibold" href="my_orders.php">
                                    <i class="bi bi-bag-check me-2 text-primary"></i>My Orders
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger fw-semibold" href="logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-login">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- MAIN LOGIN WRAPPER -->
<div class="login-wrapper">
    <div class="container d-flex justify-content-center">
        <div class="card main-card">
            <div class="row g-0">
                
                <!-- LEFT PANEL -->
                <div class="col-md-5 left-panel">
                    <h1 class="serif-heading mb-3 fw-bold">Welcome Back!</h1>
                    <p class="px-3 mb-4 opacity-90">To stay connected with us please login with your personal info</p>
                    <a href="register.php" class="btn btn-login fw-semibold">Register</a>
                </div>

                <!-- RIGHT PANEL (LOGIN FORM) -->
                <div class="col-md-7 right-panel">
                    
                    <h2 class="serif-heading fw-bold text-center mb-4" style="font-size: 2.2rem; color: #222;">Sign In</h2>

                    <!-- Alert Messages -->
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show rounded-4 py-2">
                            <?= $_SESSION['error']; ?>
                            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show rounded-4 py-2">
                            <?= $_SESSION['success']; ?>
                            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <form action="login_process.php" method="POST">
                        
                        <div class="custom-input-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                            <i class="bi bi-envelope input-icon"></i>
                        </div>

                        <div class="custom-input-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                            <i class="bi bi-lock input-icon"></i>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                <label class="form-check-label small text-muted" for="remember">Remember Me</label>
                            </div>
                            <a href="forgot_password.php" class="small text-decoration-none" style="color: #3b4cca;">Forgot Password?</a>
                        </div>

                        <div class="text-center">
                            <button type="submit" class="btn btn-custom-blue fs-6 px-5">Login</button>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>