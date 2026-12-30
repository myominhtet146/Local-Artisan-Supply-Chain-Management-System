<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || ($_SESSION['role_name'] ?? '') !== 'Supplier') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$supplier_q = mysqli_query($conn, "SELECT supplier_id FROM supplier_profiles WHERE user_id = $user_id LIMIT 1");
$supplier_id = (int)(mysqli_fetch_assoc($supplier_q)['supplier_id'] ?? 0);

// Total raw materials owned by the supplier
$total_materials_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM raw_materials WHERE supplier_id = $supplier_id");
$total_materials = (int)(mysqli_fetch_assoc($total_materials_q)['total'] ?? 0);

// Single combined query for request breakdown & total supply value calculation
$stats_sql = "
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN mr.status = 'Approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN mr.status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN mr.status = 'Delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN mr.status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN mr.status IN ('Completed', 'Delivered') THEN (mr.quantity * rm.price) ELSE 0 END) as supply_value
    FROM material_requests mr
    JOIN raw_materials rm ON mr.material_id = rm.material_id
    WHERE rm.supplier_id = $supplier_id
";
$stats_res = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_res) ?? [];

$total_requests = (int)($stats['total_requests'] ?? 0);
$approved       = (int)($stats['approved'] ?? 0);
$rejected       = (int)($stats['rejected'] ?? 0);
$delivered      = (int)($stats['delivered'] ?? 0);
$pending        = (int)($stats['pending'] ?? 0);
$supply_value   = (float)($stats['supply_value'] ?? 0);

// Fetch monthly analytics data for Chart
$monthly_sql = "
    SELECT 
        DATE_FORMAT(mr.request_date, '%b') as month_name,
        SUM(mr.quantity) as total_units
    FROM material_requests mr
    JOIN raw_materials rm ON mr.material_id = rm.material_id
    WHERE rm.supplier_id = $supplier_id AND mr.status IN ('Delivered', 'Completed')
    GROUP BY YEAR(mr.request_date), MONTH(mr.request_date), DATE_FORMAT(mr.request_date, '%b')
    ORDER BY MIN(mr.request_date) ASC
    LIMIT 6
";
$monthly_res = mysqli_query($conn, $monthly_sql);

$chart_labels = [];
$chart_data   = [];

if ($monthly_res && mysqli_num_rows($monthly_res) > 0) {
    while ($row = mysqli_fetch_assoc($monthly_res)) {
        $chart_labels[] = $row['month_name'];
        $chart_data[]   = (float)$row['total_units'];
    }
} else {
    $chart_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
    $chart_data   = [0, 0, 0, 0, 0, 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Supply Reports | Supplier Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 24px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h3 class="fw-bold mb-4">Supply Reports</h3>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="dashboard-card">
                    <h5 class="fw-bold mb-3">Request Breakdown</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between"><span>Total Materials</span> <strong><?= $total_materials ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Total Requests</span> <strong><?= $total_requests ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Approved Requests</span> <strong class="text-info"><?= $approved ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Rejected Requests</span> <strong class="text-danger"><?= $rejected ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Delivered</span> <strong class="text-success"><?= $delivered ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Pending</span> <strong class="text-warning"><?= $pending ?></strong></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="dashboard-card text-center py-5">
                    <span class="text-muted text-uppercase fw-bold">Total Supply Value</span>
                    <h1 class="display-5 fw-bold text-success my-2"><?= number_format($supply_value) ?> MMK</h1>
                    <p class="text-muted small">Generated from delivered raw material orders</p>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <h5 class="fw-bold mb-3">Monthly Supply Analytics</h5>
            <canvas id="monthlySupplyChart" height="100"></canvas>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('monthlySupplyChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    label: 'Supplied Units',
                    data: <?= json_encode($chart_data) ?>,
                    backgroundColor: '#d4a017'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>