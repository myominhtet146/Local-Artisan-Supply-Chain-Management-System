<?php session_start(); 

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
    <title>Multi-Role Registration | Artisan Hub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <!-- <link rel="stylesheet" href="./assets/css/style.css"> -->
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
                        url('hub.png');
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
            padding: 45px 50px;
        }

        /* Custom Input Styling matching Image */
        .custom-input-group {
            position: relative;
            margin-bottom: 18px;
        }

        .custom-input-group label {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: #2b2b2b;
            margin-bottom: 6px;
            display: block;
        }

        .custom-input-group .form-control,
        .custom-input-group .form-select {
            border-radius: 30px;
            padding-left: 20px;
            padding-right: 45px;
            height: 48px;
            border: 1px solid #717171;
            background-color: transparent;
            font-size: 0.95rem;
            color: #333;
        }

        .custom-input-group textarea.form-control {
            height: auto;
            border-radius: 20px;
        }

        .custom-input-group .form-control:focus,
        .custom-input-group .form-select:focus {
            box-shadow: 0 0 0 0.25rem rgba(59, 76, 202, 0.25);
            border-color: #3b4cca;
        }

        .custom-input-group .input-icon {
            position: absolute;
            right: 18px;
            bottom: 12px;
            font-size: 1.1rem;
            color: #2b2b2b;
            pointer-events: none;
        }

        /* Role Cards */
        .role-card {
            cursor: pointer;
            border: 2px solid #b0b0b0;
            border-radius: 20px;
            transition: all 0.25s ease;
            background-color: rgba(255, 255, 255, 0.5);
        }

        .role-card:hover, .role-card.selected {
            border-color: #3b4cca;
            background-color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 76, 202, 0.15);
        }

        /* Custom Button */
        .btn-custom-blue {
            background-color: #3b4cca;
            color: white;
            border-radius: 12px;
            padding: 10px 35px;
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

        .step-section { display: none; }
        .step-section.active { display: block; }

        /* File input element တစ်ခုလုံး */
        input[type="file"] {
            border: 1px solid #999;
            border-radius: 20px;
            background-color: transparent; /* သို့မဟုတ် သင်လိုချင်သော Color */
            overflow: hidden; /* Rounded border အပြင်မထွက်စေရန် */
        } 

        /* အတွင်းမှ Choose File Button ကို သီးသန့် Style ပေးခြင်း */
        input[type="file"]::file-selector-button {
            background-color: transparent; /* အဖြူရောင် bg ကို ဖျောက်မည် */
            border: none;
            border-right: 1px solid #999;
            padding: 8px 16px;
            margin-right: 10px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        /* Hover ဖြစ်ချိန် အရောင်ပြောင်းရန် */
        input[type="file"]::file-selector-button:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }

        /* Password Checklist Floating Box Style */
        .password-popover {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            z-index: 20;
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            padding: 10px 14px;
            margin-top: 6px;
            transition: all 0.2s ease-in-out;
        }

        /* Show Box on Focus */
        .password-popover.show {
            display: block;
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
                <li class="nav-item px-2"><a class="nav-link" href="index.php#products">Products</a></li>
                <li class="nav-item px-2"><a class="nav-link" href="index.php#about">About</a></li>
                <li class="nav-item px-2"><a class="nav-link" href="index.php#contact">Contact</a></li>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <!-- Cart Icon -->
                <a href="cart.php" class="text-white position-relative fs-5 me-1">
                    <i class="bi bi-cart3"></i>
                    <?php if ($cart_count > 0): ?>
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


<div class="login-wrapper">
    <div class="container d-flex justify-content-center">
        <div class="card main-card">
            <div class="row g-0">
                
                <!-- LEFT PANEL (BLUE CURVED CONTAINER) -->
                <div class="col-md-5 left-panel text-center">
                    <h1 class="serif-heading mb-3 fw-bold">Hello, Friend!</h1>
                    <p class="px-3 mb-4 opacity-90">Login with your personal details to use all site features</p>
                    <a href="login.php" class="btn btn-login fw-semibold">Login</a>
                </div>

                <!-- RIGHT PANEL (REGISTRATION FORM) -->
                <div class="col-md-7 right-panel">
                    
                    <h2 class="serif-heading fw-bold text-center mb-1" style="font-size: 2.2rem; color: #222;">Create Account</h2>
                    <p class="text-center text-muted small mb-4" id="step-indicator">Step 1 of 2: Basic Credentials & Role</p>

                    <!-- Alert Messages -->
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show rounded-4">
                            <?= $_SESSION['error']; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <form action="register_process.php" method="POST" enctype="multipart/form-data" id="regForm">
                        
                        <!-- ==================== STEP 1 ==================== -->
                        <div class="step-section active" id="step-1">
                            
                            <div class="custom-input-group">
                                <label>Name</label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Enter your name" required>
                                <i class="bi bi-person input-icon"></i>
                            </div>

                            <div class="custom-input-group">
                                <label>Email</label>
                                <input type="email" name="email" id="email" class="form-control" placeholder="Enter your email" required>
                                <i class="bi bi-envelope input-icon"></i>
                            </div>

                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="custom-input-group">
                                        <label>Phone</label>
                                        <input type="tel" name="phone" id="phone" class="form-control" placeholder="09xxxxxxxxx" required>
                                        <i class="bi bi-telephone input-icon"></i>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="custom-input-group position-relative">
                                        <label>Password</label>
                                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" minlength="6" required>
                                        <i class="bi bi-lock input-icon"></i>

                                        <!-- Floating Box Checklist -->
                                        <div id="password-checklist" class="password-popover">
                                            <div class="fw-semibold text-muted small mb-1">Password Requirements:</div>
                                            <div class="d-flex flex-column gap-1 small">
                                                <span id="chk-letter" class="text-danger"><i class="bi bi-x-circle me-1"></i> Letter</span>
                                                <span id="chk-number" class="text-danger"><i class="bi bi-x-circle me-1"></i> Number</span>
                                                <span id="chk-symbol" class="text-danger"><i class="bi bi-x-circle me-1"></i> Symbol</span>
                                                <span id="chk-length" class="text-danger"><i class="bi bi-x-circle me-1"></i> Min 6 Chars</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <label class="serif-heading fw-bold text-dark mb-2 mt-2 d-block" style="font-size: 1.05rem;">Register As</label>
                            <div class="row g-2 mb-4">
                                <div class="col-4">
                                    <div class="card p-2 text-center role-card" onclick="selectRole('Artisan', this)">
                                        <i class="bi bi-tools fs-4 text-primary"></i>
                                        <div class="fw-bold small text-dark mt-1">Artisan</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="card p-2 text-center role-card" onclick="selectRole('Supplier', this)">
                                        <i class="bi bi-truck fs-4 text-primary"></i>
                                        <div class="fw-bold small text-dark mt-1">Supplier</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="card p-2 text-center role-card" onclick="selectRole('Customer', this)">
                                        <i class="bi bi-bag-check fs-4 text-primary"></i>
                                        <div class="fw-bold small text-dark mt-1">Customer</div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="role" id="selectedRole" required>

                            <div class="text-end">
                                <button type="button" class="btn btn-custom-blue fs-6" onclick="goToStep2()">Continue <i class="bi bi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        <!-- ==================== STEP 2 ==================== -->
                        <div class="step-section" id="step-2">
                            
                            <!-- ARTISAN FIELDS -->
                            <div id="artisan-fields" class="role-fields d-none">
                                <h6 class="fw-bold text-primary mb-3">Artisan Details</h6>
                                <div class="custom-input-group">
                                    <label>Craft Category</label>
                                    <select name="category_id" class="form-select">
                                        <option value="">Choose Categories</option>
                                        <?php 
                                            $sql = "SELECT * FROM craft_categories";
                                            $res = mysqli_query($conn, $sql);
                                            while($data = mysqli_fetch_assoc($res)):
                                        ?>
                                        <option value="<?php echo $data['category_id'] ?>"><?php echo $data['category_name'] ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <div class="custom-input-group">
                                            <label>Experience (Years)</label>
                                            <input type="number" name="experience_year" class="form-control" min="0" placeholder="e.g. 5">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="custom-input-group">
                                            <label>Location</label>
                                            <input type="text" name="location" class="form-control" placeholder="e.g. Taunggyi">
                                        </div>
                                    </div>
                                </div>
                                <div class="custom-input-group">
                                    <label>Address</label>
                                    <input type="text" name="address" class="form-control" rows="2">
                                </div>
                                <div class="custom-input-group">
                                    <label>Profile Photo</label>
                                    <input type="file" name="profile_photo" class="form-control rounded-pill" accept="image/*" style="background-color: transparent;">
                                </div>
                            </div>  

                            <!-- SUPPLIER FIELDS -->
                            <div id="supplier-fields" class="role-fields d-none">
                                <h6 class="fw-bold text-primary mb-3">Supplier Details</h6>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <div class="custom-input-group">
                                            <label>Company Name</label>
                                            <input type="text" name="company_name" class="form-control" placeholder="Company Ltd.">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="custom-input-group">
                                            <label>Owner Name</label>
                                            <!-- name="name" မှ name="owner_name" သို့ ပြောင်းလဲလိုက်ပါပြီ -->
                                            <input type="text" name="owner_name" class="form-control">
                                        </div>
                                    </div>
                                </div>
                                <div class="custom-input-group">
                                    <label>Material Categories</label>
                                    <input type="text" name="material_categories" class="form-control" placeholder="e.g. Thread, Wood">
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-12">
                                        <div class="custom-input-group">
                                            <label>Location</label>
                                            <input type="text" name="supplier_location" class="form-control">
                                        </div>
                                    </div>
                                </div>
                                <div class="custom-input-group">
                                    <label>Business Address</label>
                                    <!-- input ကို textarea သို့ ပြောင်းလဲထားပါသည် -->
                                    <textarea name="business_address" class="form-control" rows="2"></textarea>
                                </div>
                            </div>

                            <div class="custom-input-group mb-3">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" class="form-control" rows="2" placeholder="e.g. Description"></textarea>
                            </div>

                            <!-- CUSTOMER FIELDS -->
                            <!-- <div id="customer-fields" class="role-fields d-none">
                                <h6 class="fw-bold text-primary mb-3">Shipping Address</h6>
                                <div class="custom-input-group">
                                    <label>Delivery Address</label>
                                    <textarea name="customer_address" class="form-control" rows="3" placeholder="Enter full address"></textarea>
                                </div>
                            </div> -->

                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <button type="button" class="btn btn-outline-dark rounded-pill px-4" onclick="goToStep1()"><i class="bi bi-arrow-left"></i> Back</button>
                                <button type="submit" class="btn btn-custom-blue">Register</button>
                            </div>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </div>
</div>


<script>
    let selectedRole = '';

    // Real-time Password Validation Check
    const passwordInput = document.getElementById('password');
    const checklistBox = document.getElementById('password-checklist');

    const chkLetter = document.getElementById('chk-letter');
    const chkNumber = document.getElementById('chk-number');
    const chkSymbol = document.getElementById('chk-symbol');
    const chkLength = document.getElementById('chk-length');

    // 1. Show Box when Clicked / Focused
    passwordInput.addEventListener('focus', function() {
        checklistBox.classList.add('show');
    });

    // 2. Hide Box when Clicked Outside (Blur)
    passwordInput.addEventListener('blur', function() {
        checklistBox.classList.remove('show');
    });

    passwordInput.addEventListener('input', function() {
        const val = this.value;

        const hasLetter = /[a-zA-Z]/.test(val);
        const hasNumber = /[0-9]/.test(val);
        const hasSymbol = /[^a-zA-Z0-9]/.test(val);
        const hasMinLen = val.length >= 6;

        updateIndicator(chkLetter, hasLetter, 'Letter');
        updateIndicator(chkNumber, hasNumber, 'Number');
        updateIndicator(chkSymbol, hasSymbol, 'Symbol');
        updateIndicator(chkLength, hasMinLen, 'Min 6 Chars');
    });

    function updateIndicator(el, isValid, labelText) {
        if (isValid) {
            el.className = 'text-success me-2 fw-semibold';
            el.innerHTML = `<i class="bi bi-check-circle-fill"></i> ${labelText}`;
        } else {
            el.className = 'text-danger me-2';
            el.innerHTML = `<i class="bi bi-x-circle"></i> ${labelText}`;
        }
    }

    function selectRole(role, card) {
        selectedRole = role;
        document.getElementById('selectedRole').value = role;
        document.querySelectorAll('.role-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
    }

    function goToStep2() {
        const name = document.getElementById('name').value.trim();
        const email = document.getElementById('email').value.trim();
        const phone = document.getElementById('phone').value.trim();
        const password = document.getElementById('password').value.trim();

        if (!name || !email || !phone || !password) {
            alert('ကျေးဇူးပြု၍ Basic Details များကို အပြည့်အစုံ ဖြည့်စွက်ပါ။');
            return;
        }

        // Password Validation Rules Check
        const hasLetter = /[a-zA-Z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        const hasSymbol = /[^a-zA-Z0-9]/.test(password);

        if (password.length < 6 || !hasLetter || !hasNumber || !hasSymbol) {
            alert('Password တွင် အနည်းဆုံး Letter, Number, Symbol နှင့် Characters ၆ လုံး ပါဝင်ရပါမည်။');
            return;
        }

        if (!selectedRole) {
            alert('ကျေးဇူးပြု၍ Role တစ်ခု ရွေးချယ်ပေးပါ။');
            return;
        }

        // Toggle step
        document.getElementById('step-1').classList.remove('active');
        document.getElementById('step-2').classList.add('active');
        document.getElementById('step-indicator').innerText = 'Step 2 of 2: ' + selectedRole + ' Information';

        // Toggle specific fields
        document.querySelectorAll('.role-fields').forEach(el => el.classList.add('d-none'));
        if (selectedRole === 'Artisan') document.getElementById('artisan-fields').classList.remove('d-none');
        if (selectedRole === 'Supplier') document.getElementById('supplier-fields').classList.remove('d-none');
        if (selectedRole === 'Customer') document.getElementById('customer-fields').classList.remove('d-none');
    }

    function goToStep1() {
        document.getElementById('step-2').classList.remove('active');
        document.getElementById('step-1').classList.add('active');
        document.getElementById('step-indicator').innerText = 'Step 1 of 2: Basic Credentials & Role';
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>