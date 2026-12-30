<!-- artisan/sidebar.php -->
<?php
$current_page = basename($_SERVER['PHP_SELF']);

$unread_count = 0;
if (isset($_SESSION['user_id']) && isset($conn)) {
    $artisan_user_id = (int)$_SESSION['user_id'];
    $unread_q = mysqli_query($conn, "SELECT COUNT(*) AS unread FROM notifications WHERE user_id = $artisan_user_id AND is_read = FALSE");
    if ($unread_q && $unread_row = mysqli_fetch_assoc($unread_q)) {
        $unread_count = (int)$unread_row['unread'];
    }
}

?>
<aside class="sidebar" id="sidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <i class="fa-solid fa-scroll me-2" style="color: #d4a017;"></i>
        <div>
            <h4>ARTISAN HUB</h4>
            <small>Artisan Panel</small>
        </div>
    </a>

    <div class="sidebar-menu">
        <div class="menu-title">MAIN</div>
        <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <div class="menu-title">MY BUSINESS</div>
        <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person"></i> My Profile
        </a>
        <a href="products.php" class="<?= ($current_page == 'products.php' || $current_page == 'add_product.php' || $current_page == 'edit_product.php') ? 'active' : '' ?>">
            <i class="bi bi-palette"></i> My Products
        </a>
        <a href="stock.php" class="<?= $current_page == 'stock.php' ? 'active' : '' ?>">
            <i class="bi bi-box-seam"></i> Stock Management
        </a>

        <div class="menu-title">SUPPLY CHAIN</div>
        <a href="suppliers.php" class="<?= $current_page == 'suppliers.php' ? 'active' : '' ?>">
            <i class="bi bi-shop"></i> Suppliers
        </a>
        <a href="material_requests.php" class="<?= ($current_page == 'material_requests.php' || $current_page == 'create_material_request.php') ? 'active' : '' ?>">
            <i class="bi bi-bricks"></i> Material Requests
        </a>

        <div class="menu-title">ORDERS</div>
        <a href="orders.php" class="<?= ($current_page == 'orders.php' || $current_page == 'orders.php') ? 'active' : '' ?>">
            <i class="bi bi-cart-check"></i> My Orders
        </a>
        <a href="order_details.php" class="<?= ($current_page == 'order_details.php' || $current_page == 'order_details.php') ? 'active' : '' ?>">
            <i class="bi bi-cart-check"></i> Order Details
        </a>
        <a href="sales.php" class="<?= $current_page == 'sales.php' ? 'active' : '' ?>">
            <i class="bi bi-currency-dollar"></i> Sales
        </a>

        <div class="menu-title">REPORTS</div>
        <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart"></i> Reports
        </a>

        <div class="menu-title">SYSTEM</div>
        <a href="notifications.php" class="<?= $current_page == 'notifications.php' ? 'active' : '' ?>">
            <i class="bi bi-bell"></i> Notifications
            <?php if ($unread_count > 0): ?>
                <span class="badge bg-danger rounded-pill ms-auto"><?= $unread_count ?></span>
            <?php endif; ?>
        </a>
        <a href="settings.php" class="<?= $current_page == 'settings.php' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i> Settings
        </a>

        <hr style="border-color: rgba(255,255,255,.15); margin: 15px 0;">
        <a href="../logout.php" class="text-danger">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</aside>