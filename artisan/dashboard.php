<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

// Session Check
if (!isset($_SESSION['user_id'])) {

    header("Location: ../login.php");
    exit();
}
if (
    !isset($_SESSION['role_name']) ||
    strtolower($_SESSION['role_name']) !== 'artisan'
) {

    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Get Artisan Profile ID
$artisan_q = mysqli_query($conn, "SELECT artisan_id FROM artisan_profiles WHERE user_id = $user_id LIMIT 1");
$artisan_row = mysqli_fetch_assoc($artisan_q);
$artisan_id = (int)($artisan_row['artisan_id'] ?? 0);

// 1. Total Products Count
$product_count = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE artisan_id = $artisan_id")
)['total'] ?? 0;

// 2. Pending Orders Count (Joined via order_details and products)
$pending_orders_q = mysqli_query($conn, "
    SELECT COUNT(DISTINCT o.order_id) as total 
    FROM orders o 
    JOIN order_details od ON o.order_id = od.order_id 
    JOIN products p ON od.product_id = p.product_id 
    WHERE p.artisan_id = $artisan_id AND o.order_status = 'Pending'
");
$pending_orders = mysqli_fetch_assoc($pending_orders_q)['total'] ?? 0;

// 3. Pending Material Requests Count
$material_requests_q = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM material_requests 
    WHERE artisan_id = $artisan_id AND status = 'Pending'
");
$material_requests = mysqli_fetch_assoc($material_requests_q)['total'] ?? 0;

// 4. Total Sales (Completed Orders sum from order_details)
$total_sales_q = mysqli_query($conn, "
    SELECT SUM(od.quantity * od.price) as total 
    FROM order_details od 
    JOIN products p ON od.product_id = p.product_id 
    JOIN orders o ON od.order_id = o.order_id 
    WHERE p.artisan_id = $artisan_id AND o.order_status = 'Completed'
");
$total_sales = mysqli_fetch_assoc($total_sales_q)['total'] ?? 0;

// Recent Orders Fetch (Joined with users and order_details)
$recent_orders = mysqli_query($conn, "
    SELECT o.order_id, u.full_name AS customer_name, o.order_status, 
           SUM(od.quantity * od.price) AS total_amount
    FROM orders o 
    JOIN users u ON o.customer_id = u.user_id 
    JOIN order_details od ON o.order_id = od.order_id 
    JOIN products p ON od.product_id = p.product_id 
    WHERE p.artisan_id = $artisan_id 
    GROUP BY o.order_id, u.full_name, o.order_status 
    ORDER BY o.order_id DESC 
    LIMIT 5
");

// Low Stock Fetch (Uses 'stock' column from products table)
$low_stock = mysqli_query($conn, "
    SELECT product_id, product_name, stock 
    FROM products 
    WHERE artisan_id = $artisan_id AND stock < 10 
    ORDER BY stock ASC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Artisan Dashboard | Artisan Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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
        .main-content { margin-left: 250px; min-height: 100vh; padding: 28px; }
        
        /* Topbar Styling */
        .topbar { display: flex; justify-content: space-between; align-items: center; background: white; padding: 12px 24px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #e8e8e8; }
        .topbar-right { display: flex; align-items: center; gap: 20px; }
        .notification { position: relative; font-size: 20px; }
        .notification a { color: #555; text-decoration: none; }
        .notification .badge { position: absolute; top: -5px; right: -8px; font-size: 10px; padding: 3px 6px; }
        .admin-avatar img { width: 38px; height: 38px; object-fit: cover; border-radius: 50%; border: 2px solid #6f4e37; }
        .admin-avatar .avatar-placeholder { width: 38px; height: 38px; background: #6f4e37; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }

        .stat-card { background: white; border-radius: 12px; padding: 20px; border: 1px solid #e8e8e8; }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 20px; margin-bottom: 24px; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <!-- Topbar -->
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-list mobile-menu d-md-none" id="mobileMenu" style="font-size: 22px; cursor: pointer;"></i>
                
                <!-- Welcome Back Message -->
                <div>
                    <h5 class="fw-bold mb-0" style="color: #6f4e37;">Welcome back, <?= htmlspecialchars($artisan_name ?? $_SESSION['full_name'] ?? 'Artisan') ?>! 👋</h5>
                    <small class="text-muted" style="font-size: 12px;">Here's what's happening with your store today.</small>
                </div>
            </div>

            <div class="topbar-right">
                <!-- Notification Bell -->
                <!-- <div class="notification">
                    <a href="notifications.php" title="Notifications">
                        <i class="bi bi-bell"></i>
                        <?php if (isset($noti_count) && $noti_count > 0): ?>
                            <span class="badge bg-danger rounded-circle"><?= $noti_count ?></span>
                        <?php endif; ?>
                    </a>
                </div> -->

                <!-- Artisan Profile Dropdown -->
                <div class="dropdown admin-profile">
                    <div class="d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
                        <div class="admin-avatar">
                            <?php if (!empty($artisan_avatar)): ?>
                                <img src="<?= htmlspecialchars($artisan_avatar) ?>" alt="Profile">
                            <?php else: ?>
                                <div class="avatar-placeholder">
                                    <?= strtoupper(substr($artisan_name ?? $_SESSION['full_name'] ?? 'A', 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="admin-name d-none d-sm-block">
                            <span class="fw-semibold d-block" style="font-size: 14px; line-height: 1.2;">
                                <?= htmlspecialchars($artisan_name ?? $_SESSION['full_name'] ?? 'Artisan Name') ?>
                            </span>
                            <small class="text-muted" style="font-size: 11px;">Artisan</small>
                        </div>

                        <i class="bi bi-chevron-down ms-1 text-muted" style="font-size: 12px;"></i>
                    </div>

                    <!-- Dropdown Menu -->
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="profile.php">
                                <i class="bi bi-person me-2"></i> Profile
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="settings.php">
                                <i class="bi bi-gear me-2"></i> Settings
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center text-danger" href="../logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <h3 class="fw-bold mb-4">Artisan Dashboard</h3>

        <!-- 4 Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bg-light text-primary mb-2"><i class="bi bi-palette-fill"></i></div>
                    <div class="text-muted small">My Products</div>
                    <div class="fs-4 fw-bold"><?= number_format($product_count ?? 0) ?></div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bg-light text-warning mb-2"><i class="bi bi-clock-history"></i></div>
                    <div class="text-muted small">Pending Orders</div>
                    <div class="fs-4 fw-bold text-warning"><?= number_format($pending_orders ?? 0) ?></div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bg-light text-info mb-2"><i class="bi bi-bricks"></i></div>
                    <div class="text-muted small">Pending Material Requests</div>
                    <div class="fs-4 fw-bold text-info"><?= number_format($material_requests ?? 0) ?></div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bg-light text-success mb-2"><i class="bi bi-cash-stack"></i></div>
                    <div class="text-muted small">Total Sales</div>
                    <div class="fs-4 fw-bold text-success"><?= number_format((float)($total_sales ?? 0), 2) ?> MMK</div>
                </div>
            </div>
        </div>

        <!-- Tables Row -->
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="dashboard-card">
                    <h6 class="fw-bold mb-3">Recent Orders</h6>
                    <table class="table table-sm align-middle table-bordered" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($recent_orders) && mysqli_num_rows($recent_orders) > 0): ?>
                                <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                                    <tr>
                                        <td>#<?= $order['order_id'] ?></td>
                                        <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                        <td><?= number_format((float)$order['total_amount'], 2) ?> MMK</td>
                                        <td>
                                            <?php
                                            $status = $order['order_status'];
                                            $badge_class = match($status) {
                                                'Pending' => 'bg-warning text-dark',
                                                'Confirmed' => 'bg-info text-dark',
                                                'Shipping' => 'bg-primary',
                                                'Completed' => 'bg-success',
                                                'Cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?= $badge_class ?>"><?= $status ?></span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No recent orders found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="dashboard-card">
                    <h6 class="fw-bold mb-3">Low Stock Warning (&lt; 10)</h6>
                    <table class="table table-sm align-middle table-bordered" style="font-size: 13px;">
                        <thead class="text-center">
                            <tr>
                                <th>Product</th>
                                <th>Stock Left</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody class="text-center">
                            <?php if (isset($low_stock) && mysqli_num_rows($low_stock) > 0): ?>
                                <?php while ($product = mysqli_fetch_assoc($low_stock)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($product['product_name']) ?></td>
                                        <td>
                                            <span class="badge bg-danger"><?= $product['stock'] ?></span>
                                        </td>
                                        <td>
                                            <a href="stock.php?id=<?= $product['product_id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px;">Restock</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">No low stock items.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

</body>
</html>