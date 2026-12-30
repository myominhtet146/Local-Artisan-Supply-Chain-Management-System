<?php
session_start();

require_once __DIR__ . '/../config/database.php';


// |--------------------------------------------------------------------------
// | Admin Access Protection
// |--------------------------------------------------------------------------
if (!isset($_SESSION['user_id'])) {

    header("Location: ../login.php");
    exit();
}

if (
    !isset($_SESSION['role_name']) ||
    strtolower($_SESSION['role_name']) !== 'admin'
) {

    header("Location: ../login.php");
    exit();
}


$adminName = $_SESSION['full_name'] ?? 'System Admin';

/*
|--------------------------------------------------------------------------
| Helper
|--------------------------------------------------------------------------
*/
function getCount(mysqli $conn, string $sql): int
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Dashboard Statistics
|--------------------------------------------------------------------------
*/
$totalUsers = getCount($conn, "SELECT COUNT(*) AS total FROM users");
$totalArtisans = getCount($conn, "SELECT COUNT(*) AS total FROM artisan_profiles");
$totalSuppliers = getCount($conn, "SELECT COUNT(*) AS total FROM supplier_profiles");
$totalProducts = getCount($conn, "SELECT COUNT(*) AS total FROM products");
$totalMaterials = getCount($conn, "SELECT COUNT(*) AS total FROM raw_materials");
$totalOrders = getCount($conn, "SELECT COUNT(*) AS total FROM orders");

$pendingArtisans = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM artisan_profiles WHERE verification_status = 'Pending'"
);

$pendingSuppliers = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM supplier_profiles WHERE verification_status = 'Pending'"
);

$pendingVerification = $pendingArtisans + $pendingSuppliers;

$lowStockProducts = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM products WHERE stock <= 5"
);

$lowStock = $lowStockProducts;

/*
|--------------------------------------------------------------------------
| Revenue
|--------------------------------------------------------------------------
*/
$totalRevenue = 0;

$revenueResult = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total_amount), 0) AS revenue
     FROM orders
     WHERE order_status = 'Completed'"
);

if ($revenueResult) {
    $revenueRow = mysqli_fetch_assoc($revenueResult);
    $totalRevenue = (float)($revenueRow['revenue'] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Product Category Chart
|--------------------------------------------------------------------------
*/
$categoryLabels = [];
$categoryValues = [];

$categoryQuery = mysqli_query(
    $conn,
    "SELECT c.category_name, COUNT(p.product_id) AS total_products
     FROM craft_categories c
     LEFT JOIN products p ON c.category_id = p.category_id
     GROUP BY c.category_id, c.category_name
     ORDER BY total_products DESC"
);

if ($categoryQuery) {
    while ($row = mysqli_fetch_assoc($categoryQuery)) {
        $categoryLabels[] = $row['category_name'];
        $categoryValues[] = (int)$row['total_products'];
    }
}

/*
|--------------------------------------------------------------------------
| Monthly Orders - Last 6 Months
|--------------------------------------------------------------------------
*/
$monthLabels = [];
$monthValues = [];
$monthMap = [];

for ($i = 5; $i >= 0; $i--) {
    $date = new DateTime();
    $date->modify("-{$i} months");

    $key = $date->format('Y-m');
    $monthLabels[] = $date->format('M');
    $monthMap[$key] = 0;
}

$monthlyQuery = mysqli_query(
    $conn,
    "SELECT DATE_FORMAT(order_date, '%Y-%m') AS order_month,
            COUNT(order_id) AS total_orders
     FROM orders
     WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY DATE_FORMAT(order_date, '%Y-%m')
     ORDER BY order_month"
);

if ($monthlyQuery) {
    while ($row = mysqli_fetch_assoc($monthlyQuery)) {
        if (isset($monthMap[$row['order_month']])) {
            $monthMap[$row['order_month']] = (int)$row['total_orders'];
        }
    }
}

$monthValues = array_values($monthMap);

/*
|--------------------------------------------------------------------------
| Recent Orders
|--------------------------------------------------------------------------
*/
$recentOrders = [];

$orderQuery = mysqli_query(
    $conn,
    "SELECT
        o.order_id,
        o.total_amount,
        o.order_status,
        o.order_date,
        u.full_name AS customer_name,
        GROUP_CONCAT(
            DISTINCT p.product_name
            ORDER BY p.product_name
            SEPARATOR ', '
        ) AS product_names
     FROM orders o
     LEFT JOIN users u ON o.customer_id = u.user_id
     LEFT JOIN order_details od ON o.order_id = od.order_id
     LEFT JOIN products p ON od.product_id = p.product_id
     GROUP BY
        o.order_id,
        o.total_amount,
        o.order_status,
        o.order_date,
        u.full_name
     ORDER BY o.order_date DESC
     LIMIT 25"
);

if ($orderQuery) {
    while ($row = mysqli_fetch_assoc($orderQuery)) {
        $recentOrders[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Pending Verification
|--------------------------------------------------------------------------
*/
$pendingUsers = [];

$pendingQuery = mysqli_query(
    $conn,
    "SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.created_at,
        'Artisan' AS user_type,
        ap.location,
        ap.verification_status
     FROM users u
     INNER JOIN artisan_profiles ap ON u.user_id = ap.user_id
     WHERE ap.verification_status = 'Pending'

     UNION ALL

     SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.created_at,
        'Supplier' AS user_type,
        sp.location,
        sp.verification_status
     FROM users u
     INNER JOIN supplier_profiles sp ON u.user_id = sp.user_id
     WHERE sp.verification_status = 'Pending'

     ORDER BY created_at DESC
     LIMIT 5"
);

if ($pendingQuery) {
    while ($row = mysqli_fetch_assoc($pendingQuery)) {
        $pendingUsers[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Low Stock Products
|--------------------------------------------------------------------------
*/
$lowStockItems = [];

$lowStockQuery = mysqli_query(
    $conn,
    "SELECT product_id, product_name, stock
     FROM products
     WHERE stock <= 5
     ORDER BY stock ASC
     LIMIT 5"
);

if ($lowStockQuery) {
    while ($row = mysqli_fetch_assoc($lowStockQuery)) {
        $lowStockItems[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Recent Activities
|--------------------------------------------------------------------------
*/
$activities = [];

$activityOrderQuery = mysqli_query(
    $conn,
    "SELECT o.order_id, o.order_date, u.full_name
     FROM orders o
     LEFT JOIN users u ON o.customer_id = u.user_id
     ORDER BY o.order_date DESC
     LIMIT 3"
);

if ($activityOrderQuery) {
    while ($row = mysqli_fetch_assoc($activityOrderQuery)) {
        $activities[] = [
            'icon' => 'bi-cart-check',
            'title' => 'New order received',
            'description' => '#' . $row['order_id'] . ' by ' . ($row['full_name'] ?? 'Unknown'),
            'date' => date('d M Y, h:i A', strtotime($row['order_date']))
        ];
    }
}

$activityRequestQuery = mysqli_query(
    $conn,
    "SELECT mr.request_id, mr.request_date, u.full_name
     FROM material_requests mr
     INNER JOIN artisan_profiles ap ON mr.artisan_id = ap.artisan_id
     INNER JOIN users u ON ap.user_id = u.user_id
     ORDER BY mr.request_date DESC
     LIMIT 3"
);

if ($activityRequestQuery) {
    while ($row = mysqli_fetch_assoc($activityRequestQuery)) {
        $activities[] = [
            'icon' => 'bi-box-seam',
            'title' => 'New material request',
            'description' => 'Request #' . $row['request_id'] . ' by ' . ($row['full_name'] ?? 'Unknown'),
            'date' => date('d M Y, h:i A', strtotime($row['request_date']))
        ];
    }
}

usort($activities, function ($a, $b) {
    return strtotime($b['date']) <=> strtotime($a['date']);
});

$activities = array_slice($activities, 0, 5);
?>
<!-- <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Artisan Hub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.css">

    <link rel="stylesheet"
          href="./css/styles.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: #f5f6fa;
            color: #212529;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background: #6f4e37;
            color: white;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-brand {
            height: 70px;
            display: flex;
            align-items: center;
            padding: 0 22px;
            border-bottom: 1px solid rgba(255,255,255,.15);
        }

        .sidebar-brand h4 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
        }

        .sidebar-brand small {
            display: block;
            font-size: 10px;
            opacity: .75;
        }

        .sidebar-menu {
            padding: 20px 12px;
        }

        .menu-title {
            font-size: 11px;
            text-transform: uppercase;
            color: rgba(255,255,255,.55);
            margin: 15px 10px 8px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            margin-bottom: 4px;
            color: rgba(255,255,255,.85);
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: .2s;
        }

        .sidebar-menu a i {
            font-size: 17px;
            width: 22px;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #d4a017;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .topbar {
            height: 70px;
            background: white;
            border-bottom: 1px solid #e5e5e5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
        }

        .search-box {
            width: 300px;
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 11px;
            color: #999;
        }

        .search-box input {
            width: 100%;
            height: 38px;
            padding-left: 38px;
            border: 1px solid #ddd;
            border-radius: 8px;
            outline: none;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification {
            position: relative;
            font-size: 21px;
            color: #555;
        }

        .notification-badge {
            position: absolute;
            top: -6px;
            right: -8px;
            background: #dc3545;
            color: white;
            font-size: 9px;
            min-width: 17px;
            height: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #d4a017;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .admin-name {
            font-size: 13px;
            font-weight: 600;
        }

        .page-content {
            padding: 28px;
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .page-subtitle {
            color: #777;
            font-size: 13px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e8e8e8;
            height: 100%;
            transition: .2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,.07);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .icon-brown {
            background: #f1e7df;
            color: #6f4e37;
        }

        .icon-gold {
            background: #fff4d6;
            color: #c58d00;
        }

        .icon-blue {
            background: #e4efff;
            color: #0d6efd;
        }

        .stat-title {
            font-size: 12px;
            color: #777;
            margin-top: 15px;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 700;
            margin: 2px 0;
        }

        .stat-note {
            font-size: 11px;
            color: #198754;
        }

        .dashboard-card {
            background: white;
            border: 1px solid #e5e5e5;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
        }

        .card-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .verify-item,
        .stock-item,
        .activity-item {
            border-bottom: 1px solid #eee;
        }

        .verify-item:last-child,
        .stock-item:last-child,
        .activity-item:last-child {
            border-bottom: none;
        }

        .verify-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            background: #f1e7df;
            color: #6f4e37;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .user-info {
            flex: 1;
            margin-left: 12px;
        }

        .user-info h6 {
            margin: 0;
            font-size: 13px;
        }

        .user-info small {
            color: #888;
            font-size: 10px;
        }

        .stock-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
        }

        .stock-name {
            font-size: 13px;
            font-weight: 500;
        }

        .stock-count {
            font-size: 12px;
            color: #dc3545;
            font-weight: 600;
        }

        .activity-item {
            display: flex;
            gap: 12px;
            padding: 12px 0;
        }

        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f1e7df;
            color: #6f4e37;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .activity-text h6 {
            margin: 0;
            font-size: 12px;
        }

        .activity-text p {
            margin: 2px 0;
            font-size: 11px;
            color: #777;
        }

        .activity-text small {
            font-size: 9px;
            color: #aaa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 6px;
            color: white;
            font-size: 11px;
            font-weight: 600;
        }

        .status-completed { background: #198754; }
        .status-shipping { background: #0d6efd; }
        .status-pending {
            background: #ffc107;
            color: #212529;
        }
        .status-cancelled { background: #dc3545; }
        .status-confirmed { background: #6f42c1; }

        .view-btn {
            border: 1px solid #0d6efd;
            color: #0d6efd;
            background: white;
            padding: 4px 10px;
            border-radius: 5px;
            font-size: 11px;
            text-decoration: none;
        }

        .view-btn:hover {
            background: #0d6efd;
            color: white;
        }

        #recentOrdersTable {
            font-size: 13px;
        }

        #recentOrdersTable tbody td {
            vertical-align: middle;
        }

        .mobile-menu {
            display: none;
            font-size: 22px;
            cursor: pointer;
        }

        @media (max-width: 991px) {
            .sidebar {
                margin-left: -250px;
                transition: .3s;
            }

            .sidebar.show {
                margin-left: 0;
            }

            .main-content {
                margin-left: 0;
            }

            .mobile-menu {
                display: block;
            }

            .search-box {
                display: none;
            }
        }
    </style>
</head> -->
<?php require_once("head.php"); ?>

<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">
        <div>
            <h4>🧵 Artisan Hub</h4>
            <small>Supply Chain Management</small>
        </div>
    </div>

    <div class="sidebar-menu">

        <div class="menu-title">Main</div>

        <a href="index.php" class="active">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>

        <div class="menu-title">Management</div>

        <a href="users.php">
            <i class="bi bi-people"></i>
            Users
        </a>

        <a href="artisans.php">
            <i class="bi bi-palette"></i>
            Artisans
        </a>

        <a href="suppliers.php">
            <i class="bi bi-shop"></i>
            Suppliers
        </a>

        <a href="categories.php">
            <i class="bi bi-tags"></i>
            Craft Categories
        </a>

        <a href="products.php">
            <i class="bi bi-box-seam"></i>
            Products
        </a>

        <a href="materials.php">
            <i class="bi bi-layers"></i>
            Raw Materials
        </a>

        <a href="orders.php">
            <i class="bi bi-cart3"></i>
            Orders
        </a>

        <div class="menu-title">Requests</div>

        <a href="requests.php">
            <i class="bi bi-clipboard-check"></i>
            Material Requests
        </a>

        <a href="verify.php">
            <i class="bi bi-shield-check"></i>
            Verification

            <?php if ($pendingVerification > 0): ?>
                <span class="badge bg-danger ms-auto">
                    <?= $pendingVerification ?>
                </span>
            <?php endif; ?>
        </a>

        <div class="menu-title">Reports & System</div>

        <a href="reports.php">
            <i class="bi bi-bar-chart"></i>
            Reports
        </a>
        
        <a href="message.php">
            <i class="bi bi-envelope-paper-fill"></i>
            Messages
        </a>

        <a href="settings.php">
            <i class="bi bi-gear"></i>
            Settings
        </a>

        <hr style="border-color: rgba(255,255,255,.15); margin: 15px 0;">
        <a href="../logout.php" class="text-danger">
            <i class="bi bi-box-arrow-right "></i>
            Logout
        </a>

    </div>
</aside>

<!-- MAIN -->
<main class="main-content">

    <!-- TOPBAR -->
    <header class="topbar">

        <div class="d-flex align-items-center gap-3">

            <i class="bi bi-list mobile-menu" id="mobileMenu"></i>

            <div class="search-box">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Search...">
            </div>

        </div>

        <div class="topbar-right">

            <div class="notification">
                <a href="verify.php"><i class="bi bi-bell"></i></a>

                <?php if ($pendingVerification > 0): ?>
                    <span class="notification-badge">
                        <?= $pendingVerification ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="dropdown admin-profile">
                <!-- Dropdown Trigger Element -->
                <div class="d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
                    <div class="admin-avatar">
                        <?= strtoupper(substr($adminName, 0, 1)) ?>
                    </div>

                    <div class="admin-name">
                        <?= htmlspecialchars($adminName) ?>
                    </div>

                    <i class="bi bi-chevron-down ms-1"></i>
                </div>

                <!-- Dropdown Menu Options -->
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

    <!-- PAGE CONTENT -->
    <div class="page-content">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>
                <h1 class="page-title">Dashboard</h1>

                <p class="page-subtitle">
                    Welcome back,
                    <strong><?= htmlspecialchars($adminName) ?></strong>!
                    Here's what's happening with your artisan supply chain today.
                </p>
            </div>

            <div class="text-muted small">
                <i class="bi bi-calendar3"></i>
                <?= date('d M Y') ?>
            </div>

        </div>

        <!-- STATISTICS -->
        <div class="row g-3 mb-4">

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="stat-title">Total Artisans</div>
                            <div class="stat-value">
                                <?= number_format($totalArtisans) ?>
                            </div>
                            <div class="stat-note">Registered artisans</div>
                        </div>

                        <div class="stat-icon icon-brown">
                            <i class="bi bi-palette"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="stat-title">Total Suppliers</div>
                            <div class="stat-value">
                                <?= number_format($totalSuppliers) ?>
                            </div>
                            <div class="stat-note">Registered suppliers</div>
                        </div>

                        <div class="stat-icon icon-gold">
                            <i class="bi bi-shop"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="stat-title">Pending Verification</div>
                            <div class="stat-value">
                                <?= number_format($pendingVerification) ?>
                            </div>
                            <div class="stat-note text-warning">
                                Needs attention
                            </div>
                        </div>

                        <div class="stat-icon icon-gold">
                            <i class="bi bi-shield-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="stat-title">Total Products</div>
                            <div class="stat-value">
                                <?= number_format($totalProducts) ?>
                            </div>
                            <div class="stat-note">Listed products</div>
                        </div>

                        <div class="stat-icon icon-blue">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- SECOND STATISTICS -->
        <div class="row g-3 mb-4">

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-title">Total Orders</div>
                    <div class="stat-value">
                        <?= number_format($totalOrders) ?>
                    </div>
                    <div class="stat-note">Customer orders</div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-title">Completed Revenue</div>
                    <div class="stat-value" style="font-size:21px;">
                        <?= number_format($totalRevenue) ?>
                        <small>MMK</small>
                    </div>
                    <div class="stat-note">Completed orders</div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-title">Raw Materials</div>
                    <div class="stat-value">
                        <?= number_format($totalMaterials) ?>
                    </div>
                    <div class="stat-note">Supplier materials</div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-title">Low Stock</div>
                    <div class="stat-value text-danger">
                        <?= number_format($lowStock) ?>
                    </div>
                    <div class="stat-note text-danger">Needs restocking</div>
                </div>
            </div>

        </div>

        <!-- CHARTS -->
        <div class="row g-3 mb-4">

            <div class="col-xl-5">
                <div class="dashboard-card">

                    <div class="card-title">
                        Product Categories
                    </div>

                    <div style="height:300px;">
                        <canvas id="categoryChart"></canvas>
                    </div>

                </div>
            </div>

            <div class="col-xl-7">
                <div class="dashboard-card">

                    <div class="card-title">
                        Monthly Orders
                    </div>

                    <div style="height:300px;">
                        <canvas id="ordersChart"></canvas>
                    </div>

                </div>
            </div>

        </div>

        <!-- RECENT ORDERS -->
        <div class="dashboard-card mb-4">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <div class="card-title mb-0">
                    Recent Orders Table
                </div>

                <a href="orders.php"
                   class="btn btn-sm btn-outline-primary">
                    View All
                </a>

            </div>

            <div class="table-responsive">

                <table id="recentOrdersTable"
                       class="table table-hover align-middle table-bordered"
                       style="width:100%;">

                    <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Product</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($recentOrders as $order): ?>

                        <?php
                        $status = $order['order_status'];
                        $statusClass = 'status-pending';

                        if ($status === 'Completed') {
                            $statusClass = 'status-completed';
                        } elseif ($status === 'Shipping') {
                            $statusClass = 'status-shipping';
                        } elseif ($status === 'Cancelled') {
                            $statusClass = 'status-cancelled';
                        } elseif ($status === 'Confirmed') {
                            $statusClass = 'status-confirmed';
                        }
                        ?>

                        <tr>

                            <td>
                                <strong>
                                    #ORD<?= htmlspecialchars($order['order_id']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($order['customer_name'] ?? 'Unknown') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($order['product_names'] ?? 'No product') ?>
                            </td>

                            <td>
                                <?= number_format((float)$order['total_amount']) ?> MMK
                            </td>

                            <td>
                                <span class="status-badge <?= $statusClass ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            </td>

                            <td>
                                <?= date('d M Y', strtotime($order['order_date'])) ?>
                            </td>

                            <td>
                                <a href="orders.php?id=<?= $order['order_id'] ?>"
                                   class="view-btn">
                                    View
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- VERIFICATION + LOW STOCK -->
        <div class="row g-3 mb-4">

            <!-- VERIFICATION -->
            <div class="col-xl-6">

                <div class="dashboard-card">

                    <div class="d-flex justify-content-between align-items-center mb-2">

                        <div class="card-title mb-0">
                            Pending Verification
                        </div>

                        <a href="verify.php" class="small">
                            View All
                        </a>

                    </div>

                    <?php if (count($pendingUsers) > 0): ?>

                        <?php foreach ($pendingUsers as $user): ?>

                            <div class="verify-item">

                                <div class="d-flex align-items-center">

                                    <div class="user-avatar">
                                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                                    </div>

                                    <div class="user-info">

                                        <h6>
                                            <?= htmlspecialchars($user['full_name']) ?>
                                        </h6>

                                        <small>
                                            <?= htmlspecialchars($user['user_type']) ?>
                                            ·
                                            <?= htmlspecialchars($user['location'] ?? 'Unknown') ?>
                                        </small>

                                    </div>

                                </div>

                                <a href="verify.php?id=<?= $user['user_id'] ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    View
                                </a>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="text-center text-muted py-4">
                            <i class="bi bi-check-circle fs-2"></i>
                            <p class="mb-0 mt-2">
                                No pending verification.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- LOW STOCK -->
            <div class="col-xl-6">

                <div class="dashboard-card">

                    <div class="d-flex justify-content-between align-items-center mb-2">

                        <div class="card-title mb-0">
                            Low Stock Alert
                        </div>

                        <a href="products.php?filter=low_stock" class="small">
                            View All
                        </a>

                    </div>

                    <?php if (count($lowStockItems) > 0): ?>

                        <?php foreach ($lowStockItems as $item): ?>

                            <div class="stock-item">

                                <div class="stock-name">
                                    <i class="bi bi-box-seam me-2"></i>
                                    <?= htmlspecialchars($item['product_name']) ?>
                                </div>

                                <div class="stock-count">
                                    <?= number_format($item['stock']) ?> left
                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="text-center text-muted py-4">
                            <i class="bi bi-check-circle fs-2"></i>
                            <p class="mb-0 mt-2">
                                All products have sufficient stock.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- RECENT ACTIVITY -->
        <div class="dashboard-card">

            <div class="card-title">
                Recent Activity
            </div>

            <?php if (count($activities) > 0): ?>

                <?php foreach ($activities as $activity): ?>

                    <div class="activity-item">

                        <div class="activity-icon">
                            <i class="bi <?= htmlspecialchars($activity['icon']) ?>"></i>
                        </div>

                        <div class="activity-text">

                            <h6>
                                <?= htmlspecialchars($activity['title']) ?>
                            </h6>

                            <p>
                                <?= htmlspecialchars($activity['description']) ?>
                            </p>

                            <small>
                                <?= htmlspecialchars($activity['date']) ?>
                            </small>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="text-center text-muted py-4">
                    No recent activity.
                </div>

            <?php endif; ?>

        </div>

    </div>

</main>

<!-- JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>

<script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.js"></script>

<script>
/* Product Category Chart */
const categoryLabels = <?= json_encode($categoryLabels) ?>;
const categoryValues = <?= json_encode($categoryValues) ?>;

new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',

    data: {
        labels: categoryLabels,

        datasets: [{
            data: categoryValues,
            borderWidth: 2
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});


/* Monthly Orders Chart */
const monthLabels = <?= json_encode($monthLabels) ?>;
const monthValues = <?= json_encode($monthValues) ?>;

new Chart(document.getElementById('ordersChart'), {
    type: 'bar',

    data: {
        labels: monthLabels,

        datasets: [{
            label: 'Orders',
            data: monthValues,
            borderWidth: 1,
            borderRadius: 5
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        },

        plugins: {
            legend: {
                display: false
            }
        }
    }
});


/* Recent Orders DataTable */
$(document).ready(function () {

    $('#recentOrdersTable').DataTable({

        pageLength: 10,

        lengthMenu: [
            [10, 25, 50],
            [10, 25, 50]
        ],

        order: [
            [5, 'desc']
        ],

        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",

            paginate: {
                previous: "Previous",
                next: "Next"
            }
        }

    });

});


/* Mobile Sidebar */
document.getElementById('mobileMenu').addEventListener('click', function () {
    document.getElementById('sidebar').classList.toggle('show');
});
</script>

</body>
</html>