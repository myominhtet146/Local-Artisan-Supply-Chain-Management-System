<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Customer Session Check
$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['customer_id']);
$customer_name = $_SESSION['full_name'] ?? $_SESSION['full_name'] ?? 'Customer';
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

?>

<?php require_once 'header.php'; ?>

<!-- <nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container-fluid px-lg-5">
        <!-- Brand / Logo -->
        <a class="navbar-brand d-flex align-items-center me-3" href="index.php">
            <span class="me-2 fs-3">🏺</span>
            <span>Artisan Hub</span>
        </a>

        <!-- Mobile Toggle Button -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar Links & Right Elements -->
        <div class="collapse navbar-collapse" id="navbarContent">
            <!-- Navigation Links -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item"><a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#categories">Categories</a></li>
                <li class="nav-item"><a class="nav-link" href="products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#about">About</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#contact">Contact</a></li>
            </ul>

            <!-- Right Side Components (Cart, Search, Profile/Login) -->
            <div class="d-flex align-items-center gap-3 flex-wrap flex-lg-nowrap">
                
                <!-- Shopping Cart Icon -->
                <a href="cart.php" class="text-dark position-relative fs-5 me-1">
                    <i class="bi bi-cart3"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                            <?= $cart_count ?>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- Search Bar -->
                <form class="d-flex" action="products.php" method="GET">
                    <div class="input-group input-group-sm" style="max-width: 200px;">
                        <input class="form-control search-input" type="search" name="q" placeholder="Search..." aria-label="Search">
                        <button class="btn search-btn px-3" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>

                <!-- User Auth Section (Dynamic State) -->
                <?php if ($is_logged_in): ?>
                    <!-- Logged In User Dropdown -->
                    <div class="dropdown">
                        <a class="btn btn-outline-secondary btn-sm dropdown-toggle rounded-pill px-3 fw-medium d-flex align-items-center gap-1" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle fs-6"></i>
                            <span><?= htmlspecialchars($customer_name) ?></span>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                            <li><a class="dropdown-item py-2" href="profile.php"><i class="bi bi-person me-2 text-muted"></i>My Profile</a></li>
                            <li><a class="dropdown-item py-2" href="my-orders.php"><i class="bi bi-bag-check me-2 text-muted"></i>My Orders</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Guest User Login Button -->
                    <a href="login.php" class="btn btn-theme btn-sm px-4">Login</a>
                <?php endif; ?>

            </div>
        </div>
    </div>
</nav> -->