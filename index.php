<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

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

// 1. Customer Session & Role Check (Role သည် 'customer' ဖြစ်ရမည်)
$is_logged_in = (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) 
                && (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Customer');

$customer_name = $_SESSION['full_name'] ?? 'Customer';
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// 3. Categories Data များကို Fetch လုပ်ခြင်း
$categories = [];
try {
    $sql = "SELECT category_id, category_name, image FROM craft_categories ORDER BY category_name ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $categories = $stmt->get_result();
} catch (PDOException $e) {
    // Database Error ဖြစ်ပါက Catch လုပ်ရန်
    error_log("Query Failed: " . $e->getMessage());
}

// Products နှင့် Category Name များကို JOIN ဖြင့် Fetch လုပ်ခြင်း
$products = [];
try {
    $sql = "
        SELECT p.*, c.category_name 
        FROM products p 
        LEFT JOIN craft_categories c ON p.category_id = c.category_id 
        WHERE p.status = 'Available'
        ORDER BY p.product_id DESC LIMIT 4
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $products = $stmt->get_result();
} catch (PDOException $e) {
    error_log("Query Failed: " . $e->getMessage());
}


$artisan_count  = 0;
$supplier_count = 0;
$category_count = 0;
$product_count  = 0;

// 1. Artisans Count (role = 'artisan' သို့မဟုတ် သက်ဆိုင်ရာ table)
$res1 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users left join roles on users.role_id = roles.role_id WHERE role_name = 'artisan'");
if ($res1 && $row = mysqli_fetch_assoc($res1)) {
    $artisan_count = $row['total'];
}

// 2. Material Suppliers Count (role = 'supplier' သို့မဟုတ် သက်ဆိုင်ရာ table)
$res2 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users left join roles on users.role_id = roles.role_id WHERE role_name = 'supplier'");
if ($res2 && $row = mysqli_fetch_assoc($res2)) {
    $supplier_count = $row['total'];
}

// 3. Craft Categories Count
$res3 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM craft_categories");
if ($res3 && $row = mysqli_fetch_assoc($res3)) {
    $category_count = $row['total'];
}

// 4. Available Products Count
$res4 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
if ($res4 && $row = mysqli_fetch_assoc($res4)) {
    $product_count = $row['total'];
}


$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $phone     = trim($_POST['phone']);
    $message   = trim($_POST['message']);

    if (!empty($full_name) && !empty($email) && !empty($phone) && !empty($message)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO contact_messages (full_name, email, phone, message) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $full_name, $email, $phone, $message);

        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "Your message has been sent successfully!";
        } else {
            $error_msg = "Failed to send message. Please try again.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $error_msg = "Please fill in all required fields.";
    }
}

?>

<?php require_once './includes/header.php'; ?>
<style>
    @keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Hero Section Base Animation */
.hero-section h1 {
    animation: fadeInUp 0.8s ease-out forwards;
}

.hero-section p {
    animation: fadeInUp 0.8s ease-out 0.2s forwards;
    opacity: 0; /* Initial state for delay */
}

.hero-section .btn-hero {
    animation: fadeInUp 0.8s ease-out 0.4s forwards;
    opacity: 0; /* Initial state for delay */
    transition: all 0.3s ease;
}

.hero-section .btn-hero:hover {
    transform: translateY(-3px) scale(1.03);
    box-shadow: 0 8px 20px rgba(179, 132, 16, 0.4);
}

@media (max-width: 576px) {
    /* Hero Banner Mobile Spacing & Typography */
    .hero-section {
        padding: 60px 15px !important;
    }

    .hero-section h1 {
        font-size: 1.8rem !important;
    }

    .hero-section p {
        font-size: 0.95rem !important;
        margin-bottom: 1.8rem !important;
    }

    .hero-section .btn-hero {
        width: 100%;
        font-size: 1rem !important;
    }
}

/* ---------------------------------------------------------
   1. SLIDER & CARD ANIMATIONS
--------------------------------------------------------- */
/* Horizontal Scrollbar ကို ဖျောက်ထားပြီး Smooth Scroll ရရှိစေရန် */
.movie-slider {
    display: flex;
    gap: 20px;
    overflow-x: auto;
    scroll-behavior: smooth;
    padding: 15px 5px;
    -ms-overflow-style: none;  /* IE and Edge */
    scrollbar-width: none;  /* Firefox */
}

.movie-slider::-webkit-scrollbar {
    display: none; /* Chrome, Safari, Opera */
}

/* Category Card Animation & Glassmorphism Hover */
.movie-card {
    flex: 0 0 calc(17% - 15px); /* Desktop တွင် ၄ ခု ပြသမည် */
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    background: #ffffff;
}

.movie-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 12px 25px rgba(212, 160, 23, 0.25);
}

.movie-card img {
    width: 100%;
    height: 220px;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.movie-card:hover img {
    transform: scale(1.08);
}

/* Category Info & Overlay Transition */
.movie-info {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 15px;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.85), transparent);
    color: #ffffff;
    text-align: center;
    transition: background 0.3s ease;
}

.movie-info h5 {
    font-size: 1.1rem;
    margin: 0;
    transition: transform 0.3s ease;
}

.overlay {
    opacity: 0;
    transform: translateY(10px);
    transition: all 0.3s ease;
    margin-top: 8px;
}

.movie-card:hover .overlay {
    opacity: 1;
    transform: translateY(0);
}

.movie-card:hover .movie-info h5 {
    transform: translateY(-5px);
}

/* Scroll Buttons Styling */
.slider-wrapper {
    position: relative;
}

.scroll-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #ffffff;
    border: 1px solid #eee;
    color: #333;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
    z-index: 10;
    cursor: pointer;
    transition: all 0.3s ease;
}

.scroll-btn:hover {
    background: #D4A017;
    color: #ffffff;
    box-shadow: 0 6px 15px rgba(212, 160, 23, 0.4);
}

.scroll-left { left: -15px; }
.scroll-right { right: -15px; }

/* ---------------------------------------------------------
   2. MOBILE & TABLET RESPONSIVE ADJUSTMENTS
--------------------------------------------------------- */
@media (max-width: 991.98px) {
    .movie-card {
        flex: 0 0 calc(33.333% - 15px); /* Tablet တွင် ၃ ခု ပြသမည် */
    }
}

@media (max-width: 768px) {
    .movie-card {
        flex: 0 0 calc(45% - 10px); /* Mobile တွင် 2 ခုခွဲ ပြသမည် */
    }
    
    .movie-card img {
        height: 180px;
    }
    
    /* Phone screen တွင် Touch Swipe ပိုမိုလွယ်ကူစေရန် Arrow Buttons ဖျောက်ထားမည် */
    .scroll-btn {
        display: none;
    }

    /* Mobile တွင် Explore Button ကို အမြဲ မြင်နေစေရန် */
    .overlay {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 480px) {
    .movie-card {
        flex: 0 0 70%; /* Phone သေးသေးတွင် Card တစ်ခုကို Focus ပိုရစေရန် ၇၀% ယူမည် */
    }
}

/* ---------------------------------------------------------
   1. WORKFLOW CARD ANIMATIONS & HOVER EFFECTS
--------------------------------------------------------- */
/* Fade & Slide Up Keyframe */
@keyframes workflowFadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.workflow-card {
    border-radius: 16px;
    background: #ffffff;
    transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1);
    animation: workflowFadeIn 0.6s ease-out forwards;
}

/* Hover Effect: Soft Lift & Gold Accent Shadow */
.workflow-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 24px rgba(212, 160, 23, 0.18) !important;
}

/* Icon Pulse & Scale on Card Hover */
.feature-icon {
    width: 70px;
    height: 70px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.03);
    transition: transform 0.3s ease, background 0.3s ease;
}

.workflow-card:hover .feature-icon {
    transform: scale(1.1);
    background: rgba(212, 160, 23, 0.1);
}

/* Icon Color Theme */
.feature-icon-gold {
    color: #D4A017;
}

/* ---------------------------------------------------------
   2. RESPONSIVE ADJUSTMENTS (Tablet & Mobile)
--------------------------------------------------------- */
@media (max-width: 991.98px) {
    /* Tablet screen (2 cards per row) */
    #workflow .col-md-3 {
        flex: 0 0 50%;
        max-width: 50%;
    }
}

@media (max-width: 576px) {
    /* Mobile screen (1 card per row) */
    #workflow .col-md-3 {
        flex: 0 0 100%;
        max-width: 100%;
    }

    .workflow-card {
        padding: 1.5rem !important;
    }

    #workflow h2 {
        font-size: 1.75rem;
    }
}

/* ---------------------------------------------------------
   1. PRODUCT CARD ANIMATIONS & HOVER EFFECTS
--------------------------------------------------------- */
.product-card {
    border-radius: 16px;
    overflow: hidden;
    background: #ffffff;
    transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.product-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 24px rgba(139, 69, 19, 0.15) !important;
}

/* Image Hover Scale Animation */
.product-img {
    height: 220px;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.product-card:hover .product-img {
    transform: scale(1.05);
}

/* Custom Text Color */
.text-brown {
    color: #8B4513;
}

/* Button Micro-Interactions */
.add-to-cart-btn {
    transition: all 0.25s ease;
}

.add-to-cart-btn:hover {
    background-color: #6a340e !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(139, 69, 19, 0.3);
}

/* ---------------------------------------------------------
   2. MOBILE & TABLET RESPONSIVE ADJUSTMENTS
--------------------------------------------------------- */
@media (max-width: 767.98px) {
    .product-img {
        height: 180px; /* Phone screens အတွက် Image အမြင့် လျှော့ပေးထားသည် */
    }
    
    .product-card .card-body {
        padding: 1rem;
    }

    .product-card .card-title {
        font-size: 1rem;
    }

    /* Phone များပေါ်တွင် Button များ သပ်ရပ်စေရန် */
    .product-card .btn-sm {
        padding: 0.4rem 0.5rem;
        font-size: 0.8rem;
    }
}

/* ---------------------------------------------------------
   1. ABOUT SECTION ANIMATIONS & EFFECTS
--------------------------------------------------------- */
/* Image Hover Container Smooth Transition */
.about-img-wrapper {
    overflow: hidden;
    border-radius: 1.5rem;
    position: relative;
}

.about-img-wrapper img {
    transition: transform 0.5s ease-out;
}

.about-img-wrapper:hover img {
    transform: scale(1.03);
}

/* Floating Badge Pulse Animation */
@keyframes floatBadge {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-8px); }
}

.experience-badge {
    animation: floatBadge 4s ease-in-out infinite;
    background: linear-gradient(135deg, #D4A017, #f39c12) !important;
    border: 2px solid #ffffff;
    z-index: 2;
}

/* Check Items Hover Micro-interaction */
.feature-item {
    padding: 10px;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.feature-item:hover {
    background: #ffffff;
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.05);
    transform: translateX(5px);
}

.feature-item i {
    transition: transform 0.3s ease;
}

.feature-item:hover i {
    transform: scale(1.2);
}

/* ---------------------------------------------------------
   2. MOBILE & TABLET RESPONSIVE ADJUSTMENTS
--------------------------------------------------------- */
@media (max-width: 991.98px) {
    #about {
        padding-top: 3rem !important;
        padding-bottom: 3rem !important;
    }

    #about h2 {
        font-size: 1.8rem;
    }

    #about h5 {
        font-size: 1.1rem;
    }
}

@media (max-width: 576px) {
    /* Mobile screen များတွင် Floating badge အရွယ်အစား ပိုကျစ်လစ်စေရန် */
    .experience-badge {
        margin: 1rem !important;
        padding: 0.75rem 1rem !important;
    }

    .experience-badge h4 {
        font-size: 1.25rem;
    }

    .experience-badge small {
        font-size: 0.75rem;
    }
}

/* ---------------------------------------------------------
   1. STATS SECTION STYLES & ANIMATIONS
--------------------------------------------------------- */
.bg-dark-brown {
    background-color: #3e2723; /* Dark Brown Base */
    background: linear-gradient(135deg, #2c1b18 0%, #4a2c27 100%);
}

.stat-card {
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(212, 160, 23, 0.2);
    transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.stat-card:hover {
    transform: translateY(-6px);
    background: rgba(255, 255, 255, 0.1);
    border-color: #D4A017;
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
}

.stat-icon {
    color: #D4A017;
    transition: transform 0.3s ease;
}

.stat-card:hover .stat-icon {
    transform: scale(1.15) rotate(5deg);
}

/* ---------------------------------------------------------
   2. MOBILE RESPONSIVE ADJUSTMENTS
--------------------------------------------------------- */
@media (max-width: 576px) {
    .stat-card {
        padding: 1.25rem 0.75rem !important;
    }

    .stat-card h2 {
        font-size: 1.75rem !important;
    }

    .stat-card p {
        font-size: 0.85rem;
    }

    .stat-icon {
        font-size: 2rem !important;
    }
}

/* ---------------------------------------------------------
   1. CONTACT SECTION STYLES & ANIMATIONS
--------------------------------------------------------- */
.text-brown {
    color: #8B4513;
}

/* Form Control Focus Effect */
.form-control {
    border-radius: 8px;
    padding: 0.75rem 1rem;
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #D4A017;
    box-shadow: 0 0 0 0.25rem rgba(212, 160, 23, 0.25);
    border: none;
}

/* Contact Icon Box */
.contact-icon-box {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: rgba(212, 160, 23, 0.15) !important;
    color: #8B4513 !important;
    flex-shrink: 0;
    transition: transform 0.3s ease;
}

.d-flex:hover .contact-icon-box {
    transform: scale(1.1) rotate(5deg);
}

/* Social Buttons Hover Effect */
.social-btn {
    width: 38px;
    height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-color: #dee2e6;
    color: #555;
    transition: all 0.3s ease;
}

.social-btn:hover {
    background-color: #8B4513;
    border-color: #8B4513;
    color: #ffffff;
    transform: translateY(-3px);
    box-shadow: 0 4px 10px rgba(139, 69, 19, 0.25);
}

/* Send Button Style */
.btn-submit {
    background-color: #8B4513;
    color: #ffffff;
    border: none;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.btn-submit:hover {
    background-color: #6a340e;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(139, 69, 19, 0.3);
}

/* ---------------------------------------------------------
   2. MOBILE RESPONSIVE ADJUSTMENTS
--------------------------------------------------------- */
@media (max-width: 991.98px) {
    #contact .card {
        padding: 1.5rem !important;
    }
}

@media (max-width: 576px) {
    .btn-submit {
        width: 100%; /* Mobile တွင် Button အပြည့် ပြသမည် */
    }
}
</style>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container-fluid px-lg-5">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="bi bi-shop me-2 fs-3 text-warning"></i>
                <span class="fw-bold fs-4"><?php echo htmlspecialchars($siteName); ?></span>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Nav Links -->
                <ul class="navbar-nav me-auto ms-lg-4 px-lg-5">
                    <li class="nav-item px-2"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#categories">Categories</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#workflow">System Work</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#products">Products</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#about">About</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#contact">Contact</a></li>
                </ul>

                <!-- Nav Action Buttons -->
                <div class="d-flex align-items-center gap-3 nav-actions-container">
                    <!-- Cart Icon -->
                    <a href="cart.php" class="text-white position-relative fs-5 me-lg-1">
                        <i class="bi bi-cart3"></i>
                        <?php if ($is_logged_in && $cart_count > 0): ?>
                            <span id="cart-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                                <?= $cart_count ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- Modern Search Bar -->
                    <form action="products.php" method="GET" class="m-0 search-form-mobile">
                        <div class="search-group d-flex align-items-center style="overflow: hidden;">
                            <input class="form-control search-input" type="search" name="q" placeholder="Search products..." aria-label="Search">
                            <button class="search-btn" type="submit">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </form>

                    <!-- Dynamic User Auth Section -->
                    <?php if ($is_logged_in): ?>
                        <div class="dropdown w-100-mobile">
                            <button class="btn btn-outline-light dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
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
                        <a href="login.php" class="btn btn-login w-25">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- HERO BANNER -->
    <section class="hero-section text-white text-center d-flex align-items-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <h1 class="display-5 fw-bold mb-3">Discover Authentic Myanmar Crafts</h1>
                    <p class="lead fs-5 mb-4 mb-md-5">Explore handcrafted lacquerware, exquisite silk, wood carvings, and traditional artifacts directly from skilled local artisans.</p>
                    <a href="all_products.php" class="btn btn-hero btn-light text-white btn-lg px-4 fs-5" style="background: #b38410; border: none;">Explore Products</a>
                </div>
            </div>
        </div>
    </section>

    <!-- CRAFT CATEGORIES -->
    <section id="categories" class="py-5 bg-light">
        <div class="container">
            <h2 class="text-dark fw-bold mb-4 text-center">Craft <span style="color: #D4A017;">Categories</span></h2>

            <div class="slider-wrapper">
                <!-- Left Button -->
                <button class="scroll-btn scroll-left d-none d-md-flex align-items-center justify-content-center" onclick="scrollToLeft()">
                    <i class="bi bi-chevron-left"></i>
                </button>

                <div class="movie-slider" id="slider">

                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                            <div class="movie-card">
                                <?php 
                                    $cat_img = !empty($cat['image']) ? htmlspecialchars($cat['image']) : 'back.jpg';
                                ?>
                                <img src="uploads/categories/<?= $cat_img ?>" alt="<?= htmlspecialchars($cat['category_name']) ?>">
                                
                                <div class="movie-info">
                                    <h5 class="fw-bold py-1"><?= htmlspecialchars($cat['category_name']) ?></h5>
                                    <div class="overlay">
                                        <a href="products.php?category_id=<?= $cat['category_id'] ?>" class="btn btn-sm btn-warning text-white px-3 shadow-sm" style="background-color: #D4A017; border: none;">Explore</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center w-100 py-4 text-muted">
                            <i class="bi bi-folder-x fs-1 opacity-50 mb-2 d-block"></i>
                            <p>No categories found.</p>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- Right Button -->
                <button class="scroll-btn scroll-right d-none d-md-flex align-items-center justify-content-center" onclick="scrollToRight()">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>
    </section>


    <!-- FEATURES / WORKFLOW -->
    <section id="workflow" class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-4 mb-md-5">
                <h2 class="fw-bold text-dark">System <span style="color: #D4A017;">Features</span></h2>
                <p class="text-muted small fs-6">Seamlessly integrated with the Supply Chain Lifecycle</p>
            </div>
            
            <!-- Grid: 1 column on Mobile, 2 on Tablet, 4 on Desktop -->
            <div class="row g-4 text-center justify-content-center">
                
                <!-- Step 1 -->
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card workflow-card h-100 border-0 shadow-sm p-4">
                        <div class="feature-icon mb-3 text-primary">
                            <i class="bi bi-people-fill fs-1"></i>
                        </div>
                        <h5 class="fw-bold fs-5 text-dark">1. Artisan Portal</h5>
                        <p class="text-muted small mb-0">Artisans submit location details and request required raw materials.</p>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card workflow-card h-100 border-0 shadow-sm p-4">
                        <div class="feature-icon mb-3 text-success">
                            <i class="bi bi-box-seam-fill fs-1"></i>
                        </div>
                        <h5 class="fw-bold fs-5 text-dark">2. Raw Materials</h5>
                        <p class="text-muted small mb-0">Suppliers add and manage stock for raw materials like thread and wood.</p>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card workflow-card h-100 border-0 shadow-sm p-4">
                        <div class="feature-icon mb-3 feature-icon-gold">
                            <i class="bi bi-truck fs-1"></i>
                        </div>
                        <h5 class="fw-bold fs-5 text-dark">3. Supply Chain</h5>
                        <p class="text-muted small mb-0">Approve and dispatch raw material requests between Artisans and Suppliers.</p>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card workflow-card h-100 border-0 shadow-sm p-4">
                        <div class="feature-icon mb-3 text-danger">
                            <i class="bi bi-bag-check-fill fs-1"></i>
                        </div>
                        <h5 class="fw-bold fs-5 text-dark">4. Craft Market</h5>
                        <p class="text-muted small mb-0">Customers can browse and order finished traditional handcrafted items.</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- FEATURED PRODUCTS -->
    <section id="products" class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-4 mb-md-5">
                <h2 class="fw-bold mb-2">Traditional <span style="color: #D4A017;">Products</span></h2>
                <p class="text-muted m-0 small fs-6">Direct creations presented by master artisans</p>
            </div>

            <!-- Grid: Mobile = 1 or 2 per row | Tablet = 2 | Desktop = 4 -->
            <div class="row g-3 g-md-4">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $product): ?>
                        <?php 
                            $prod_img = !empty($product['image']) ? htmlspecialchars($product['image']) : 'back.jpg';
                            $is_out_of_stock = $product['stock'] <= 5;
                        ?>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="card product-card h-100 border-0 shadow-sm">
                                
                                <!-- Image Container with Overflow Hidden for Zoom Animation -->
                                <div class="overflow-hidden position-relative">
                                    <img src="uploads/products/<?= $prod_img ?>" 
                                        class="card-img-top product-img" 
                                        alt="<?= htmlspecialchars($product['product_name']) ?>"
                                        onerror="this.src='back.jpg';">
                                </div>
                                    
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <!-- Category Name -->
                                        <span class="badge px-2 py-1 text-white fw-semibold" 
                                            style="background-color: #D4A017;">
                                            <?= htmlspecialchars($product['category_name'] ?? 'Craft') ?>
                                        </span>
                                        
                                        <!-- Stock Status -->
                                        <?php if ($is_out_of_stock): ?>
                                            <small class="text-danger fw-semibold" style="font-size: 0.75rem;">
                                                <i class="bi bi-x-circle-fill me-1"></i> Out of Stock
                                            </small>
                                        <?php else: ?>
                                            <small class="text-success fw-semibold" style="font-size: 0.75rem;">
                                                <i class="bi bi-check-circle-fill me-1"></i> Available
                                            </small>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Product Name -->
                                    <h5 class="card-title fw-bold text-dark fs-6 mb-1"><?= htmlspecialchars($product['product_name']) ?></h5>
                                    
                                    <!-- Description -->
                                    <p class="card-text text-muted small flex-grow-1 mb-2">
                                        <?= htmlspecialchars(mb_strlen($product['description']) > 30 ? mb_strimwidth($product['description'], 0, 30, "...") : $product['description']) ?>
                                    </p>
                                    
                                    <div class="mb-3">
                                        <!-- Price -->
                                        <span class="fs-6 fw-bold text-brown">
                                            <?= number_format($product['price']) ?> MMK
                                        </span>
                                    </div>
                                        
                                    <!-- Buttons Layout -->
                                    <div class="d-flex gap-2 mt-auto">
                                        <!-- Details Button -->
                                        <a href="product_detail.php?id=<?= $product['product_id'] ?>" 
                                        class="btn btn-outline-secondary btn-sm flex-fill d-flex align-items-center justify-content-center">
                                            <i class="bi bi-eye me-1"></i> Details
                                        </a>

                                        <!-- Order Button -->
                                        <?php if ($is_out_of_stock): ?>
                                            <button class="btn btn-secondary btn-sm flex-fill opacity-50" disabled>
                                                <i class="bi bi-dash-circle me-1"></i> Unavailable
                                            </button>
                                        <?php else: ?>
                                            <button type="button" 
                                                    class="btn btn-sm text-white flex-fill add-to-cart-btn d-flex align-items-center justify-content-center"
                                                    data-id="<?= $product['product_id'] ?>"
                                                    style="background-color: #8B4513; border: none;">
                                                <i class="bi bi-cart-plus me-1"></i> Order
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 opacity-50 d-block mb-2"></i>
                        <p>No products available at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ABOUT US SECTION -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                
                <!-- Left Side: Image & Experience Badge -->
                <div class="col-lg-6">
                    <div class="position-relative about-img-wrapper shadow-lg">
                        <img src="hub.png" 
                            class="w-100 img-fluid d-block" 
                            alt="Myanmar Artisans"
                            onerror="this.src='back.jpg';">
                        
                        <!-- Floating Badge -->
                        <div class="experience-badge text-dark p-3 rounded-3 shadow position-absolute bottom-0 start-0 m-3 m-sm-4">
                            <h4 class="fw-bold mb-0 text-white">100%</h4>
                            <small class="fw-semibold text-white">Handmade & Authentic</small>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Content & Features Grid -->
                <div class="col-lg-6">
                    <h2 class="fw-bold mb-2">About <span style="color: #D4A017;">Us</span></h2>
                    <h5 class="fw-bold mb-3 text-dark">Bridging Myanmar's Traditional Craftsmanship with Modern Technology</h5>
                    
                    <p class="text-muted mb-4 fs-6">
                        The <strong>Local Artisan & Traditional Crafts Supply Chain System</strong> is a digital network that connects traditional weavers, blacksmiths, woodcarvers, and potters across Myanmar using modern technology to streamline their production and supply chain workflows.
                    </p>

                    <!-- Features Grid -->
                    <div class="row g-2 g-sm-3 mb-2">
                        <div class="col-12 col-sm-6">
                            <div class="d-flex align-items-center feature-item">
                                <i class="bi bi-check-circle-fill text-success fs-4 me-3"></i>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark">Direct Connection</h6>
                                    <small class="text-muted">Direct link between Suppliers & Artisans</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="d-flex align-items-center feature-item">
                                <i class="bi bi-check-circle-fill text-success fs-4 me-3"></i>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark">Quality Raw Materials</h6>
                                    <small class="text-muted">Reliable raw material sourcing</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="d-flex align-items-center feature-item">
                                <i class="bi bi-check-circle-fill text-success fs-4 me-3"></i>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark">Market Expansion</h6>
                                    <small class="text-muted">Direct reach to retail customers</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="d-flex align-items-center feature-item">
                                <i class="bi bi-check-circle-fill text-success fs-4 me-3"></i>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark">Cultural Preservation</h6>
                                    <small class="text-muted">Sustaining traditional craft heritage</small>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- STATS COUNTER SECTION -->
    <section class="py-5 bg-dark-brown text-white">
        <div class="container">
            <!-- 2 Columns on Mobile (col-6), 4 Columns on Desktop (col-md-3) -->
            <div class="row text-center g-3 g-md-4">
                
                <!-- Stat 1 -->
                <div class="col-6 col-md-3">
                    <div class="stat-card p-4 rounded-4 h-100 d-flex flex-column justify-content-center">
                        <i class="bi bi-people-fill fs-1 stat-icon mb-2 d-block"></i>
                        <h2 class="fw-bold display-6 mb-1 text-white counter" data-target="<?= $artisan_count ?>">0</h2>
                        <p class="text-white-50 m-0 small fw-medium">Artisans</p>
                    </div>
                </div>

                <!-- Stat 2 -->
                <div class="col-6 col-md-3">
                    <div class="stat-card p-4 rounded-4 h-100 d-flex flex-column justify-content-center">
                        <i class="bi bi-truck fs-1 stat-icon mb-2 d-block"></i>
                        <h2 class="fw-bold display-6 mb-1 text-white counter" data-target="<?= $supplier_count ?>">0</h2>
                        <p class="text-white-50 m-0 small fw-medium">Material Suppliers</p>
                    </div>
                </div>

                <!-- Stat 3 -->
                <div class="col-6 col-md-3">
                    <div class="stat-card p-4 rounded-4 h-100 d-flex flex-column justify-content-center">
                        <i class="bi bi-grid-fill fs-1 stat-icon mb-2 d-block"></i>
                        <h2 class="fw-bold display-6 mb-1 text-white counter" data-target="<?= $category_count ?>">0</h2>
                        <p class="text-white-50 m-0 small fw-medium">Craft Categories</p>
                    </div>
                </div>

                <!-- Stat 4 -->
                <div class="col-6 col-md-3">
                    <div class="stat-card p-4 rounded-4 h-100 d-flex flex-column justify-content-center">
                        <i class="bi bi-box-seam-fill fs-1 stat-icon mb-2 d-block"></i>
                        <h2 class="fw-bold display-6 mb-1 text-white counter" data-target="<?= $product_count ?>">0</h2>
                        <p class="text-white-50 m-0 small fw-medium">Available Products</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- CONTACT US SECTION -->
    <section id="contact" class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-4 mb-md-5">
                <h2 class="fw-bold mb-2">Contact <span style="color: #D4A017;">Us</span></h2>
                <p class="text-muted m-0 small fs-6">Feel free to send us your queries or suggestions.</p>
            </div>

            <div class="row g-4">
                <!-- Contact Info (Desktop: Left | Mobile: Bottom) -->
                <div class="col-lg-4 order-2 order-lg-1">
                    <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                        <h4 class="fw-bold text-brown mb-4 fs-5">Contact Information</h4>
                        
                        <!-- Address -->
                        <div class="d-flex align-items-start mb-4">
                            <div class="contact-icon-box me-3 rounded-circle">
                                <i class="bi bi-geo-alt-fill fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1 text-dark">Address</h6>
                                <p class="text-muted small m-0"><?php echo htmlspecialchars($contactAddress); ?></p>
                            </div>
                        </div>

                        <!-- Phone -->
                        <div class="d-flex align-items-start mb-4">
                            <div class="contact-icon-box me-3 rounded-circle">
                                <i class="bi bi-telephone-fill fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1 text-dark">Phone</h6>
                                <p class="text-muted small m-0"><?php echo htmlspecialchars($contactPhone); ?></p>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="d-flex align-items-start mb-4">
                            <div class="contact-icon-box me-3 rounded-circle">
                                <i class="bi bi-envelope-fill fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1 text-dark">Email</h6>
                                <p class="text-muted small m-0"><?php echo htmlspecialchars($contactEmail); ?></p>
                            </div>
                        </div>

                        <!-- Social Links -->
                        <div class="mt-auto pt-3">
                            <h6 class="fw-bold mb-3 text-dark fs-6">Connect on Social Media</h6>
                            <div class="d-flex gap-2">
                                <a href="#" class="btn social-btn rounded-circle"><i class="bi bi-facebook"></i></a>
                                <a href="#" class="btn social-btn rounded-circle"><i class="bi bi-telegram"></i></a>
                                <a href="#" class="btn social-btn rounded-circle"><i class="bi bi-instagram"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success_msg): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($success_msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error_msg): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($error_msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Contact Form -->
                <div class="col-lg-8 order-1 order-lg-2">
                    <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                        <h4 class="fw-bold mb-4 fs-5 text-dark">Send Us a Message</h4>
                        <form action="" method="POST">
                            <input type="hidden" name="send_message" value="1">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-dark">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" placeholder="Enter your full name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-dark">Email Address</label>
                                    <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small text-dark">Phone Number</label>
                                    <input type="text" name="phone" class="form-control" placeholder="Enter your phone number" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small text-dark">Message</label>
                                    <textarea name="message" class="form-control" rows="4" placeholder="Write your message here..." required></textarea>
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-submit fw-bold px-4 py-2 mt-2">
                                        <i class="bi bi-send me-1"></i> Send Message
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Bootstrap Toast Notification Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
        <div id="cartToast" class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body fs-6" id="toastMessage">
                    <i class="bi bi-check-circle-fill me-2"></i> Product added to cart!
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <?php require_once './includes/footer.php'; ?>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>

            document.addEventListener('DOMContentLoaded', function() {
                const toastEl = document.getElementById('cartToast');
                const toast = new bootstrap.Toast(toastEl, { delay: 2500 });
                const toastMsg = document.getElementById('toastMessage');

                document.querySelectorAll('.add-to-cart-btn').forEach(button => {
                    // e parameter ကို ထည့်သွင်းပေးထားပါသည်
                    button.addEventListener('click', function(e) {
                        e.preventDefault(); // Page Reload မဖြစ်အောင် တားဆီးခြင်း
                        
                        const productId = this.getAttribute('data-id');

                        // Backend သို့ AJAX request ပို့ခြင်း
                        fetch(`cart_action.php?action=add&id=${productId}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                // ၁. Cart Count ဂဏန်း ပြောင်းလဲခြင်း
                                const cartCountBadge = document.getElementById('cart-count');
                                if (cartCountBadge) {
                                    cartCountBadge.innerText = data.cart_count;
                                    
                                    // Cart Icon Animation တပ်ဆင်ခြင်း
                                    cartCountBadge.classList.add('cart-bounce');
                                    setTimeout(() => {
                                        cartCountBadge.classList.remove('cart-bounce');
                                    }, 400);
                                }else {
                                    // ပထမဆုံး Order ပြုလုပ်ချိန်: Badge မရှိသေးပါက dynamically အသစ်ဖန်တီးပေးမည်
                                    const cartIcon = document.querySelector('a[href="cart.php"]');
                                    if (cartIcon) {
                                        const badgeHTML = `
                                            <span id="cart-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-bounce" style="font-size: 0.65rem;">
                                                ${data.cart_count}
                                            </span>
                                        `;
                                        cartIcon.insertAdjacentHTML('beforeend', badgeHTML);
                                        
                                        setTimeout(() => {
                                            const newBadge = document.getElementById('cart-count');
                                            if (newBadge) newBadge.classList.remove('cart-bounce');
                                        }, 400);
                                    }
                                }

                                if (toast && toastMsg) {
                                    toastMsg.innerHTML = `<i class="bi bi-check-circle-fill me-2"></i> ${data.message || 'Added to cart!'}`;
                                    toast.show();
                                } else {
                                    // Toast Element မရှိပါက fallback အဖြစ် alert သုံးမည်
                                    alert(data.message || 'Added to cart!');
                                }

                            } else if (data.status === 'unauthorized') {
                                // Login မဝင်ထားပါက Login Page သို့ ပို့မည်
                                window.location.href = 'login.php';
                            }
                        })
                        .catch(error => console.error('Error:', error));
                    });
                });
            });

        // Close Bootstrap Mobile Nav Menu when a link is clicked
            document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
                link.addEventListener('click', () => {
                    const navbarCollapse = document.getElementById('navbarNav');
                    if (navbarCollapse.classList.contains('show')) {
                        const bsCollapse = new bootstrap.Collapse(navbarCollapse);
                        bsCollapse.hide();
                    }
                });
            });

            const slider = document.getElementById("slider");

            function scrollToRight() {
                slider.scrollBy({ left: 300, behavior: "smooth" });
            }

            function scrollToLeft() {
                slider.scrollBy({ left: -300, behavior: "smooth" });
            }


            document.addEventListener("DOMContentLoaded", () => {
                const counters = document.querySelectorAll('.counter');
                const speed = 100; // Animation Speed

                const startCounter = (entry) => {
                    if (entry.isIntersecting) {
                        const counter = entry.target;
                        const target = +counter.getAttribute('data-target');
                        
                        const updateCount = () => {
                            const count = +counter.innerText.replace(/[^0-9]/g, '');
                            const inc = target / speed;

                            if (count < target) {
                                counter.innerText = Math.ceil(count + inc).toLocaleString() + "+";
                                setTimeout(updateCount, 15);
                            } else {
                                counter.innerText = target.toLocaleString() + "+";
                            }
                        };
                        updateCount();
                        observer.unobserve(counter); // Run animation once
                    }
                };

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => startCounter(entry));
                }, { threshold: 0.5 });

                counters.forEach(counter => observer.observe(counter));
            });

        </script>
</body>
</html>