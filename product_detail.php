<?php
session_start();
require_once 'config/database.php';

// ၁။ Product ID စစ်ဆေးခြင်း
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header("Location: products.php");
    exit();
}

// ၂။ Product details နှင့် Category Image ရယူရန် Query
$sql = "SELECT p.*, c.category_name, c.image AS category_image 
        FROM products p 
        LEFT JOIN craft_categories c ON p.category_id = c.category_id 
        WHERE p.product_id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("SQL Error: " . mysqli_error($conn));
}

// Parameter Bind လုပ်ရန်
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Product တစ်ခုတည်းကို ရယူခြင်း
$product = mysqli_fetch_assoc($result);

if (!$product) {
    header("Location: products.php");
    exit();
}

// Session & Cart count
$is_logged_in = (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) 
                && (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Customer');
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// Stock Status
$is_out_of_stock = $product['stock'] <= 5;

// Image Paths စစ်ဆေးခြင်း
$prod_img = !empty($product['image']) ? $product['image'] : 'back.jpg';

if (!empty($product['category_image'])) {
    $cat_bg_img = 'uploads/categories/' . $product['category_image'];
} elseif (!empty($product['image'])) {
    $cat_bg_img = 'uploads/products/' . $product['image'];
} else {
    $cat_bg_img = 'back.jpg';
}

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
    <title><?= htmlspecialchars($product['product_name']) ?> | Details</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #3b3a3a;
            color: #ffffff;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        /* Navbar Styling */
        .navbar-custom {
            background-color: #4A3525;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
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
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-login:hover {
            background-color: #b88a10;
            color: #ffffff;
            transform: translateY(-2px);
        }

        /* Hero Wrapper */
        .product-hero-section {
            position: relative;
            min-height: calc(100vh - 70px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 15px;
            overflow: hidden;
        }

        /* Background Image (အပေါ်တစ်ဝက် ~55% မှာပဲ ပေါ်မည်) */
        .hero-bg-top {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 50vh;
            background-image: url('<?= htmlspecialchars($cat_bg_img) ?>');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            z-index: 1;
        }

        /* Light Blur & Gradient Overlay */
        .hero-bg-top::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
        }

        /* Center Glassmorphism Card Layout */
        .hero-glass-card {
            position: relative;
            margin-top: 200px;
            z-index: 2;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            backdrop-filter: blur(5px);
            max-width: 950px;
            width: 100%;
            padding: 35px;
        }

        /* Flex Container for Image + Details */
        .details-flex-container {
            display: flex;
            flex-direction: row;
            gap: 35px;
            align-items: center;
        }

        /* Product Poster Image (Left Side) */
        .product-poster-wrapper {
            flex: 0 0 280px;
            max-width: 280px;
            position: relative;
        }

        .product-poster {
            width: 100%;
            height: 380px;
            object-fit: cover;
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Details Info (Right Side) */
        .product-info-wrapper {
            flex: 1;
        }

        .product-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 8px;
        }

        .meta-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
        }

        .badge-tag {
            background-color: #e50914;
            color: white;
            font-weight: 500;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            display: inline-block;
        }

        .product-description {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.95rem;
            line-height: 1.7;
            margin-top: 15px;
            margin-bottom: 25px;
        }

        /* CTA Button */
        .btn-action-red {
            background-color: #e50914;
            color: white;
            font-weight: 600;
            padding: 12px 35px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(229, 9, 20, 0.4);
        }

        .btn-action-red:hover {
            background-color: #f6121d;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(229, 9, 20, 0.6);
        }

        .dark-ov {
            background-color: rgba(0, 0, 0, 0.2);
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            position: absolute;
            z-index: 10;
            border-radius: 15px;
            pointer-events: none;
        }

        .btn-action {
            background-color: #8B4513;
            color: white;
            font-weight: 600;
            padding: 12px 35px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(229, 9, 20, 0.4);
        }

        .btn-action:hover {
            background-color: #814012;
            color: white;
            transform: translateY(-2px);
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .details-flex-container {
                flex-direction: column;
                text-align: center;
            }

            .product-poster-wrapper {
                flex: 0 0 100%;
                max-width: 220px;
                margin: 0 auto;
            }

            .product-poster {
                height: 300px;
            }

            .product-title {
                font-size: 1.7rem;
            }

            .hero-bg-top {
                height: 45%;
            }
        }
        @media (max-width: 850px) {
            .details-flex-container {
                flex-direction: column;
                gap: 1.5rem;
            }

            .product-poster-wrapper {
                flex: 0 0 100%;
                max-width: 100%;
                width: 100%;
            }

            .product-poster {
                height: 280px;
            }

            .hero-glass-card {
                padding: 1.5rem;
                margin: 0 0.5rem;
            }

            .product-title {
                font-size: 1.6rem;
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
                <span class="fw-bold fs-4"><?php echo htmlspecialchars($siteName); ?></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto ms-lg-4 px-5">
                    <li class="nav-item px-2"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#categories">Categories</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#workflow">System Work</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#products">Products</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#about">About</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="#contact">Contact</a></li>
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
                                    <!-- My Orders Link -->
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

    <!-- HERO SECTION -->
    <div class="product-hero-section">
        
    <!-- Top Half Background Image -->
    <div class="hero-bg-top"></div>

    <!-- CENTER FROSTED GLASS CARD -->
    <div class="hero-glass-card">
        
        <!-- FLEX CONTAINER FOR IMAGE + DETAILS -->
        <div class="details-flex-container">
            
            <!-- 1. LEFT SIDE: PRODUCT POSTER/IMAGE -->
            <div class="product-poster-wrapper">
                <img src="uploads/products/<?= htmlspecialchars($prod_img) ?>" 
                     class="product-poster" 
                     alt="<?= htmlspecialchars($product['product_name']) ?>"
                     onerror="this.src='back.jpg';"
                >
            </div>

            <!-- 2. RIGHT SIDE: PRODUCT DETAILS -->
            <div class="product-info-wrapper">
                
                <!-- Product Title -->
                <h1 class="product-title mb-2"><?= htmlspecialchars($product['product_name']) ?></h1>
                
                <!-- Meta Subtitle (Price & Stock) -->
                <div class="meta-text mb-3 d-flex flex-wrap align-items-center gap-2">
                    <span class="text-warning fw-semibold">Price :</span> 
                    <span class="text-white fw-bold me-2"><?= number_format($product['price']) ?> MMK</span>
                    <span class="text-white-50 d-none d-sm-inline">|</span>
                    <span class="text-warning fw-semibold">Stock :</span> 
                    <span class="text-white-50"><?= $product['stock'] ?> available</span>
                </div>

                <!-- Category & Tags (Badges) -->
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge-tag" style="background-color: #D4A017;">
                        <?= htmlspecialchars($product['category_name'] ?? 'Craft Category') ?>
                    </span>
                    <?php if ($is_out_of_stock): ?>
                        <span class="badge-tag bg-danger">
                            Low Stock
                        </span>
                    <?php else: ?>
                        <span class="badge-tag bg-success">
                            In Stock
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Description Text -->
                <p class="product-description">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </p>

                <!-- Order / Add to Cart CTA Button -->
                <div class="d-flex">
                    <?php if ($is_out_of_stock): ?>
                        <button class="btn btn-action btn-secondary btn-sm opacity-50 w-100 w-sm-auto" disabled>
                            <i class="bi bi-dash-circle me-1"></i> Unavailable
                        </button>
                    <?php else: ?>
                        <button type="button" 
                                class="btn btn-action btn-sm text-white add-to-cart-btn d-inline-flex align-items-center justify-content-center w-30 w-sm-auto"
                                data-id="<?= $product['product_id'] ?>">
                            <i class="bi bi-cart-plus me-2"></i> Order Now
                        </button>
                    <?php endif; ?>
                </div>

            </div>

        </div>

    </div>

</div>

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

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- AJAX Add to Cart Script -->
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
    </script>
</body>
</html>