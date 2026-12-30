<?php
require_once __DIR__ . '/../config/database.php';
// Active page detection helper
$current_page = basename($_SERVER['PHP_SELF']);

$unread_count = 0;

if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $unread_q = mysqli_query($conn, "SELECT COUNT(*) AS unread FROM notifications WHERE user_id = $user_id AND is_read = 0");
    if ($unread_q && $row = mysqli_fetch_assoc($unread_q)) {
        $unread_count = (int)$row['unread'];
    }
}

?>
<div class="sidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <i class="fa-solid fa-scroll me-2" style="color: #d4a017;"></i>
        <div>
            <h4>ARTISAN HUB</h4>
            <small>Supplier Panel</small>
        </div>
    </a>

    <div class="sidebar-menu">
        <div class="menu-title">Main</div>
        <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
        </a>
        <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-building"></i> <span>My Profile</span>
        </a>

        <div class="menu-title">Inventory & Stock</div>
        <a href="materials.php" class="<?= in_array($current_page, ['materials.php', 'add_material.php', 'edit_material.php']) ? 'active' : '' ?>">
            <i class="bi bi-box-seam"></i> <span>My Materials</span>
        </a>
        <a href="stock.php" class="<?= $current_page == 'stock.php' ? 'active' : '' ?>">
            <i class="bi bi-card-checklist"></i> <span>Stock Management</span>
        </a>

        <div class="menu-title">Orders & Fulfillment</div>
        <a href="material_requests.php" class="<?= in_array($current_page, ['material_requests.php', 'request_details.php']) ? 'active' : '' ?>">
            <i class="bi bi-inbox"></i> <span>Material Requests</span>
        </a>
        <a href="deliveries.php" class="<?= in_array($current_page, ['deliveries.php', 'delivery_details.php']) ? 'active' : '' ?>">
            <i class="bi bi-truck"></i> <span>Deliveries</span>
        </a>

        <div class="menu-title">Analytics & Account</div>
        <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line"></i> <span>Supply Reports</span>
        </a>
        <!-- Unread Badge ပါဝင်သော Notifications Link -->
        <a href="notifications.php" class="<?= $current_page == 'notifications.php' ? 'active' : '' ?> d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-bell"></i> <span>Notifications</span>
            </div>
            <?php if ($unread_count > 0): ?>
                <span class="badge bg-danger rounded-pill">
                    <?= $unread_count > 99 ? '99+' : $unread_count ?>
                </span>
            <?php endif; ?>
        </a>
        <a href="settings.php" class="<?= $current_page == 'settings.php' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i> <span>Settings</span>
        </a>
        <a href="../logout.php" class="text-danger mt-3">
            <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
        </a>
    </div>
</div>