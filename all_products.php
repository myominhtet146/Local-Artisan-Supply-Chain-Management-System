<?php
session_start();
require_once 'config/database.php';

// ၁။ Login & Session Status စစ်ဆေးခြင်း
$is_logged_in = (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) 
                && (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Customer');
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// ၂။ Filter / Search Inputs ရယူခြင်း
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

$category_name = '';
if ($category_id > 0) {
    $cat_stmt = mysqli_prepare($conn, "SELECT category_name FROM craft_categories WHERE category_id = ?");
    mysqli_stmt_bind_param($cat_stmt, "i", $category_id);
    mysqli_stmt_execute($cat_stmt);
    $cat_res = mysqli_stmt_get_result($cat_stmt);
    if ($cat_row = mysqli_fetch_assoc($cat_res)) {
        $category_name = $cat_row['category_name'];
    }
}

// ၃။ Category Name ရရှိစေရန် LEFT JOIN သုံး၍ Query ထုတ်ခြင်း
if ($category_id > 0 && !empty($search_query)) {
    $sql = "SELECT p.*, c.category_name 
            FROM products p 
            LEFT JOIN craft_categories c ON p.category_id = c.category_id 
            WHERE p.status = 'Available' AND p.category_id = ? AND (p.product_name LIKE ? OR p.description LIKE ?) 
            ORDER BY p.product_id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    $like_q = "%{$search_query}%";
    mysqli_stmt_bind_param($stmt, "iss", $category_id, $like_q, $like_q);

} elseif ($category_id > 0) {
    $sql = "SELECT p.*, c.category_name 
            FROM products p 
            LEFT JOIN craft_categories c ON p.category_id = c.category_id 
            WHERE p.status = 'Available' AND p.category_id = ? 
            ORDER BY p.product_id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $category_id);

} elseif (!empty($search_query)) {
    $sql = "SELECT p.*, c.category_name 
            FROM products p 
            LEFT JOIN craft_categories c ON p.category_id = c.category_id 
            WHERE p.status = 'Available' AND p.product_name LIKE ? OR p.description LIKE ? 
            ORDER BY p.product_id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    $like_q = "%{$search_query}%";
    mysqli_stmt_bind_param($stmt, "ss", $like_q, $like_q);

} else {
    $sql = "SELECT p.*, c.category_name 
            FROM products p 
            LEFT JOIN craft_categories c ON p.category_id = c.category_id 
            WHERE p.status = 'Available'
            ORDER BY p.product_id DESC";
    $stmt = mysqli_prepare($conn, $sql);
}

// ၄။ Query ရလဒ်များ ထုတ်ယူခြင်း
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$products = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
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
    <title>All Products | Artisan Hub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }

        .navbar-custom {
            background-color: #4A3525;
        }

        .text-brown {
            color: #8B4513;
        }

        /* Modern Search Bar */
        .search-group {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 2px 5px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .search-input {
            background: transparent;
            border: none;
            color: #fff;
            box-shadow: none !important;
            padding-left: 12px;
            font-size: 0.9rem;
        }

        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }

        .search-input:focus {
            background: transparent;
            color: #fff;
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
            background-color: #b88a10;
            color: #ffffff;
        }

        /* ---------------------------------------------------------
        PRODUCT CARD & HOVER STYLES
        --------------------------------------------------------- */
        .text-brown {
            color: #8B4513;
        }

        .product-card {
            transition: transform 0.3s cubic-bezier(0.165, 0.84, 0.44, 1), box-shadow 0.3s ease;
            border-radius: 12px;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1) !important;
        }

        /* Image Aspect Ratio Container */
        .product-img-wrapper {
            position: relative;
            width: 100%;
            padding-top: 75%; /* 4:3 Aspect Ratio */
            overflow: hidden;
            background-color: #f8f9fa;
        }

        .product-img-wrapper img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .product-card:hover .product-img-wrapper img {
            transform: scale(1.05);
        }

        /* Button Custom Styles */
        .btn-order {
            background-color: #8B4513;
            border: none;
            transition: background-color 0.2s ease, transform 0.1s ease;
        }

        .btn-order:hover {
            background-color: #6a340e;
            color: #fff;
        }

        .btn-order:active {
            transform: scale(0.98);
        }

        /* Mobile Responsiveness */
        @media (max-width: 576px) {
            .product-card .card-body {
                padding: 1rem;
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
                <ul class="navbar-nav me-auto ms-lg-4 px-5">
                    <li class="nav-item px-2"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="index.php#categories">Categories</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="index.php#workflow">System Work</a></li>
                    <li class="nav-item px-2"><a class="nav-link" href="products.php">Products</a></li>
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
                            <input class="form-control search-input" type="search" name="q" value="<?= htmlspecialchars($search_query) ?>" placeholder="Search products..." aria-label="Search">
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
                                    <a class="dropdown-item fw-semibold" href="profile.php#v-pills-orders">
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

    <!-- MAIN CONTENT CONTAINER -->
    <div class="container py-5">
        
        <!-- PAGE HEADER / FILTER TITLE -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-2 border-bottom">
            <div>
                <h2 class="fw-bold mb-1" style="color: #4A3525;">
                    <?php if ($category_id > 0 && !empty($category_name)): ?>
                        Category: <span class="text-warning"><?= htmlspecialchars($category_name) ?></span>
                    <?php elseif (!empty($search_query)): ?>
                        Search Results for "<span class="text-warning"><?= htmlspecialchars($search_query) ?></span>"
                    <?php else: ?>
                        All Products
                    <?php endif; ?>
                </h2>
                <p class="text-muted small mb-0">Discover authentic handcrafted treasures</p>
            </div>

            <!-- Filter Reset Button (If Filter is Active) -->
            <?php if ($category_id > 0 || !empty($search_query)): ?>
                <a href="all_products.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 mt-2 mt-md-0">
                    <i class="bi bi-x-circle me-1"></i> Clear Filter
                </a>
            <?php endif; ?>
        </div>

        <!-- PRODUCTS GRID -->
        <div class="row g-4">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $product): ?>
                    <?php 
                        // Image Path setup
                        $prod_img = !empty($product['image']) ? htmlspecialchars($product['image']) : 'back.jpg';
                        
                        // Stock Logic: Stock 5 သို့မဟုတ် 5 ထက်နည်းပါက Out of stock ဟု သတ်မှတ်မည်
                        $stock_qty = isset($product['stock']) ? intval($product['stock']) : 0;
                        $is_out_of_stock = ($stock_qty <= 5);
                    ?>
                    
                    <!-- START PRODUCT CARD -->
                    <div class="col-lg-3 col-md-6 col-sm-6">
                        <div class="card product-card h-100 border-0 shadow-sm">
                            
                            <!-- Image Container (Unified Aspect Ratio) -->
                            <div class="product-img-wrapper">
                                <img src="uploads/products/<?= $prod_img ?>" 
                                    class="card-img-top" 
                                    alt="<?= htmlspecialchars($product['product_name']) ?>"
                                    onerror="this.src='back.jpg';">
                            </div>
                                
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <!-- Category Name -->
                                    <span class="badge px-2 py-1 text-white fw-semibold" style="background-color: #D4A017;">
                                        <?= htmlspecialchars($product['category_name'] ?? 'Craft') ?>
                                    </span>
                                    
                                    <!-- Stock Status -->
                                    <?php if ($is_out_of_stock): ?>
                                        <small class="text-danger fw-semibold">
                                            <i class="bi bi-x-circle-fill me-1"></i> Out of Stock
                                        </small>
                                    <?php else: ?>
                                        <small class="text-success fw-semibold">
                                            <i class="bi bi-check-circle-fill me-1"></i> Available
                                        </small>
                                    <?php endif; ?>
                                </div>

                                <!-- Product Name -->
                                <h5 class="card-title fw-bold text-dark fs-6 mb-2"><?= htmlspecialchars($product['product_name']) ?></h5>
                                
                                <!-- Description -->
                                <p class="card-text text-muted small flex-grow-1 mb-3">
                                    <?= htmlspecialchars(mb_strlen($product['description']) > 30 ? mb_strimwidth($product['description'], 0, 30, "...") : $product['description']) ?>
                                </p>
                                        
                                <div class="mb-3">
                                    <!-- Price -->
                                    <span class="fs-6 fw-bold text-brown">
                                        <?= number_format($product['price']) ?> MMK
                                    </span>
                                </div>
                                    
                                <!-- Buttons Layout (Detail & Order Buttons) -->
                                <div class="d-flex gap-2 mt-auto">
                                    <!-- Details Button -->
                                    <a href="product_detail.php?id=<?= $product['product_id'] ?>" 
                                    class="btn btn-outline-secondary btn-sm flex-fill d-flex align-items-center justify-content-center">
                                        <i class="bi bi-eye me-1"></i> Details
                                    </a>

                                    <!-- Order Button Logic -->
                                    <?php if ($is_out_of_stock): ?>
                                        <button class="btn btn-secondary btn-sm flex-fill opacity-50 d-flex align-items-center justify-content-center" disabled>
                                            <i class="bi bi-dash-circle me-1"></i> Unavailable
                                        </button>
                                    <?php else: ?>
                                        <button type="button" 
                                                class="btn btn-sm text-white flex-fill btn-order add-to-cart-btn d-flex align-items-center justify-content-center"
                                                data-id="<?= $product['product_id'] ?>">
                                            <i class="bi bi-cart-plus me-1"></i> Order
                                        </button>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>
                    </div>
                    <!-- END PRODUCT CARD -->

                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 py-5 text-center">
                    <i class="bi bi-box-seam display-1 text-muted"></i>
                    <h4 class="fw-bold text-secondary mt-3">No products found</h4>
                    <p class="text-muted">There are no products matching your criteria.</p>
                </div>
            <?php endif; ?>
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

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- AJAX Add To Cart Script -->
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