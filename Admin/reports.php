<?php
session_start();

// Database connection ချိတ်ဆက်ခြင်း
require_once __DIR__ . '/../config/database.php';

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

// Enable Error Reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Notification count helper
function getCount(mysqli $conn, string $sql): int
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? 0);
}

$pendingArtisans = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM artisan_profiles WHERE verification_status = 'Pending'"
);

$pendingSuppliers = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM supplier_profiles WHERE verification_status = 'Pending'"
);
$pendingVerification = $pendingArtisans + $pendingSuppliers;


/* =========================================================
   1. DATE FILTERING HANDLER
========================================================= */
$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate   = $_GET['to_date'] ?? date('Y-m-d');

/* =========================================================
   2. OVERVIEW STATS COUNTS (EXACT TABLE SCHEMA)
========================================================= */
// 1. Total Users
$userRes = $conn->query("SELECT COUNT(*) AS total FROM users");
$totalUsers = $userRes->fetch_assoc()['total'] ?? 0;

// 2. Total Artisans
$artisanRes = $conn->query("SELECT COUNT(*) AS total FROM artisan_profiles");
$totalArtisans = $artisanRes->fetch_assoc()['total'] ?? 0;

// 3. Total Suppliers
$supplierRes = $conn->query("SELECT COUNT(*) AS total FROM supplier_profiles");
$totalSuppliers = $supplierRes->fetch_assoc()['total'] ?? 0;

// 4. Total Products
$productRes = $conn->query("SELECT COUNT(*) AS total FROM products");
$totalProducts = $productRes->fetch_assoc()['total'] ?? 0;

// 5. Total Raw Materials
$materialRes = $conn->query("SELECT COUNT(*) AS total FROM raw_materials");
$totalMaterials = $materialRes->fetch_assoc()['total'] ?? 0;

// 6. Total Orders (Filtered by order_date)
$orderStmt = $conn->prepare("SELECT COUNT(*) AS total FROM orders WHERE DATE(order_date) BETWEEN ? AND ?");
$orderStmt->bind_param("ss", $fromDate, $toDate);
$orderStmt->execute();
$totalOrders = $orderStmt->get_result()->fetch_assoc()['total'] ?? 0;
$orderStmt->close();


/* =========================================================
   3. SUPPLY CHAIN REPORT (MATERIAL REQUESTS STATUS)
========================================================= */
$matStatusCounts = [
    'Pending'   => 0,
    'Approved'  => 0,
    'Delivered' => 0,
    'Rejected'  => 0
];

$matStmt = $conn->prepare("
    SELECT status, COUNT(*) AS count 
    FROM material_requests 
    WHERE DATE(request_date) BETWEEN ? AND ? 
    GROUP BY status
");
$matStmt->bind_param("ss", $fromDate, $toDate);
$matStmt->execute();
$matResult = $matStmt->get_result();
while ($row = $matResult->fetch_assoc()) {
    $st = ucfirst(strtolower($row['status']));
    if (array_key_exists($st, $matStatusCounts)) {
        $matStatusCounts[$st] = (int)$row['count'];
    }
}
$matStmt->close();


/* =========================================================
   4. ORDER REPORT STATUS BREAKDOWN (DYNAMIC ENUM FETCH)
========================================================= */
// Pre-fill default status values
$orderStatusCounts = [
    'Pending'   => 0,
    'Confirmed' => 0,
    'Shipping'  => 0,
    'Completed' => 0,
    'Cancelled' => 0
];

$ordStmt = $conn->prepare("
    SELECT order_status, COUNT(*) AS count 
    FROM orders 
    WHERE DATE(order_date) BETWEEN ? AND ? 
    GROUP BY order_status
");
$ordStmt->bind_param("ss", $fromDate, $toDate);
$ordStmt->execute();
$ordResult = $ordStmt->get_result();

while ($row = $ordResult->fetch_assoc()) {
    // Case-insensitive match & exact key assignment
    $rawStatus = $row['order_status'];
    $st = ucfirst(strtolower($rawStatus));
    
    if (array_key_exists($st, $orderStatusCounts)) {
        $orderStatusCounts[$st] = (int)$row['count'];
    } else {
        $orderStatusCounts[$rawStatus] = (int)$row['count'];
    }
}
$ordStmt->close();


/* =========================================================
   5. FETCH DATA FOR CHARTS (FIXED GROUP BY & ORDER BY)
========================================================= */
$monthlySalesData = [];
$monthlyLabelsData = [];

$chartStmt = $conn->prepare("
    SELECT DATE_FORMAT(order_date, '%b %Y') as month_name, 
           COUNT(*) as total_orders, 
           SUM(total_amount) as total_sales
    FROM orders 
    WHERE order_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(order_date, '%Y-%m'), DATE_FORMAT(order_date, '%b %Y')
    ORDER BY MIN(order_date) ASC
");
$chartStmt->execute();
$chartRes = $chartStmt->get_result();
while ($row = $chartRes->fetch_assoc()) {
    $monthlyLabelsData[] = $row['month_name'];
    $monthlySalesData[] = (float)($row['total_sales'] ?? 0);
}
$chartStmt->close();


// Category-wise Product Distribution
$catLabels = [];
$catCounts = [];
$catRes = $conn->query("
    SELECT c.category_id, c.category_name, COUNT(p.product_id) AS total_products 
    FROM craft_categories c 
    LEFT JOIN products p ON c.category_id = p.category_id 
    GROUP BY c.category_id, c.category_name
");
while ($row = $catRes->fetch_assoc()) {
    $catLabels[] = $row['category_name'];
    $catCounts[] = (int)$row['total_products'];
}
?>

<?php require_once 'head.php'; ?>
<body>

<!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div>
                <h4>🧵 Artisan Hub</h4>
                <small>Reports & System Portal</small>
            </div>
        </div>

        <div class="sidebar-menu">
            <div class="menu-title">Main</div>
            <a href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>

            <div class="menu-title">Management</div>
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="artisans.php"><i class="bi bi-palette"></i> Artisans</a>
            <a href="suppliers.php"><i class="bi bi-shop"></i> Suppliers</a>
            <a href="categories.php"><i class="bi bi-tags"></i> Craft Categories</a>
            <a href="products.php"><i class="bi bi-box-seam"></i> Products</a>
            <a href="materials.php"><i class="bi bi-layers"></i> Raw Materials</a>
            <a href="orders.php"><i class="bi bi-cart3"></i> Orders</a>

            <div class="menu-title">Requests</div>
            <a href="requests.php"><i class="bi bi-clipboard-check"></i> Material Requests</a>
            <a href="verify.php"><i class="bi bi-shield-check"></i> 
                Verification

                <?php if ($pendingVerification > 0): ?>
                    <span class="badge bg-danger ms-auto">
                        <?= $pendingVerification ?>
                    </span>
                <?php endif; ?>
            </a>

            <div class="menu-title">Reports & System</div>
            <a href="reports.php" class="active"><i class="bi bi-bar-chart"></i> Reports</a>
            <a href="message.php"><i class="bi bi-envelope-paper-fill"></i> Messages </a>
            <a href="settings.php"><i class="bi bi-gear"></i> Settings</a>

            <hr style="border-color: rgba(255,255,255,.15); margin: 15px 0;">
            <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </aside>

<div class="main-content">

    <!-- HEADER & EXPORT BUTTONS -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h3 class="fw-bold text-dark"><i class="fa-solid fa-chart-pie me-2"></i>System Overview & Reports</h3>
            <p class="text-muted mb-0">Real-time statistics across Artisans, Suppliers, Products & Orders</p>
        </div>
        <div>
            <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
            <button onclick="window.print()" class="btn btn-danger">
                <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
            </button>
        </div>
    </div>

    <!-- DATE RANGE FILTER FORM -->
    <div class="card shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="reports.php" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold"><i class="fa-regular fa-calendar-minus me-1"></i>From Date:</label>
                    <input type="date" name="from_date" class="form-control" value="<?php echo htmlspecialchars($fromDate); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold"><i class="fa-regular fa-calendar-plus me-1"></i>To Date:</label>
                    <input type="date" name="to_date" class="form-control" value="<?php echo htmlspecialchars($toDate); ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa-solid fa-filter me-1"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- PRINT HEADER -->
    <div class="d-none d-print-block mb-4 text-center">
        <h2>Admin Overview & System Activity Report</h2>
        <p>Filtered Date Range: <strong><?php echo htmlspecialchars($fromDate); ?></strong> to <strong><?php echo htmlspecialchars($toDate); ?></strong></p>
        <hr>
    </div>

    <!-- 1. OVERVIEW SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card stat-card users h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold mb-1 text-muted">Total Users</div>
                    <div class="h5 mb-0 fw-bold text-primary"><?php echo number_format($totalUsers); ?></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card stat-card artisans h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold mb-1 text-muted">Total Artisans</div>
                    <div class="h5 mb-0 fw-bold text-success"><?php echo number_format($totalArtisans); ?></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card stat-card suppliers h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold mb-1 text-muted">Total Suppliers</div>
                    <div class="h5 mb-0 fw-bold text-info"><?php echo number_format($totalSuppliers); ?></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card stat-card products h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold mb-1 text-muted">Total Products</div>
                    <div class="h5 mb-0 fw-bold text-warning"><?php echo number_format($totalProducts); ?></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card stat-card materials h-100 py-2">
                <div class="card-body">
                    <div class="font-weight-bold mb-1 text-muted" style="font-size: 15px;">Total Materials</div>
                    <div class="h5 mb-0 fw-bold text-secondary"><?php echo number_format($totalMaterials); ?></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card stat-card orders h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold mb-1 text-muted">Total Orders</div>
                    <div class="h5 mb-0 fw-bold text-danger"><?php echo number_format($totalOrders); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. STATUS BREAKDOWN -->
    <div class="row g-4 mb-4">
        <!-- Supply Chain Report -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header card-header-custom d-flex align-items-center">
                    <i class="bi bi-bricks me-2"></i> Supply Chain Report (Material Requests)
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush status-badge-list">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-clock text-warning me-2"></i>Pending</span>
                            <span class="badge bg-warning text-dark fs-6"><?php echo $matStatusCounts['Pending']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-circle-check text-success me-2"></i>Approved</span>
                            <span class="badge bg-success fs-6"><?php echo $matStatusCounts['Approved']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-box-open text-primary me-2"></i>Delivered</span>
                            <span class="badge bg-primary fs-6"><?php echo $matStatusCounts['Delivered']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-circle-xmark text-danger me-2"></i>Rejected</span>
                            <span class="badge bg-danger fs-6"><?php echo $matStatusCounts['Rejected']; ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Order Report -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header card-header-custom d-flex align-items-center">
                    <i class="fa-solid fa-cart-flatbed me-2"></i> Order Report (Customer Orders)
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush status-badge-list">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-hourglass-start text-warning me-2"></i>Pending</span>
                            <span class="badge bg-warning text-dark fs-6"><?php echo $orderStatusCounts['Pending'] ?? 0; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-check text-info me-2"></i>Confirmed</span>
                            <span class="badge bg-info text-dark fs-6"><?php echo $orderStatusCounts['Confirmed'] ?? 0; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-truck-fast text-primary me-2"></i>Shipping</span>
                            <span class="badge bg-primary fs-6"><?php echo $orderStatusCounts['Shipping'] ?? 0; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-circle-check text-success me-2"></i>Completed</span>
                            <span class="badge bg-success fs-6"><?php echo $orderStatusCounts['Completed'] ?? 0; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-ban text-danger me-2"></i>Cancelled</span>
                            <span class="badge bg-danger fs-6"><?php echo $orderStatusCounts['Cancelled'] ?? 0; ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. CHARTS SECTION -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header card-header-custom">
                    <i class="fa-solid fa-chart-line me-2"></i> Monthly Sales Trend
                </div>
                <div class="card-body">
                    <canvas id="salesChart" height="120"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header card-header-custom">
                    <i class="fa-solid fa-chart-pie me-2"></i> Products by Craft Category
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    const ctxSales = document.getElementById('salesChart').getContext('2d');
    new Chart(ctxSales, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($monthlyLabelsData); ?>,
            datasets: [{
                label: 'Monthly Sales ($)',
                data: <?php echo json_encode($monthlySalesData); ?>,
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.08)',
                fill: true,
                tension: 0.35,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: true }
            }
        }
    });

    const ctxCat = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctxCat, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($catLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($catCounts); ?>,
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
</script>

</body>
</html>