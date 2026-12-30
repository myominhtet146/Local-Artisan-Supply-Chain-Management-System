<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Supplier') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Get Supplier Profile & User Info (LEFT JOIN အသုံးပြုထားပါသည်)
$supplier_q = mysqli_query($conn, "
    SELECT sp.supplier_id, sp.company_name, u.full_name 
    FROM users u 
    LEFT JOIN supplier_profiles sp ON u.user_id = sp.user_id 
    WHERE u.user_id = $user_id 
    LIMIT 1
");

$supplier_row = mysqli_fetch_assoc($supplier_q);

$supplier_id = (int)($supplier_row['supplier_id'] ?? 0);

// company_name ကို Space များကို ဖယ်ထုတ်ပြီး တိကျစွာ စစ်ဆေးခြင်း
$company_name = trim($supplier_row['company_name'] ?? '');
$full_name    = trim($supplier_row['full_name'] ?? '');

if ($company_name !== '') {
    $supplier_name = htmlspecialchars($company_name);
} elseif ($full_name !== '') {
    $supplier_name = htmlspecialchars($full_name);
} else {
    $supplier_name = 'Supplier';
}

// 1. Total Raw Materials Count
$total_materials = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total 
    FROM raw_materials 
    WHERE supplier_id = $supplier_id
"))['total'] ?? 0;

// 2. Pending Material Requests
$pending_reqs = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total 
    FROM material_requests mr 
    JOIN raw_materials rm ON mr.material_id = rm.material_id 
    WHERE rm.supplier_id = $supplier_id AND mr.status = 'Pending'
"))['total'] ?? 0;

// 3. Approved Material Requests
$approved_reqs = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total 
    FROM material_requests mr 
    JOIN raw_materials rm ON mr.material_id = rm.material_id 
    WHERE rm.supplier_id = $supplier_id AND mr.status = 'Approved'
"))['total'] ?? 0;

// 4. Deliveries Count (Requests marked as Delivered)
$deliveries_count = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total 
    FROM material_requests mr 
    JOIN raw_materials rm ON mr.material_id = rm.material_id 
    WHERE rm.supplier_id = $supplier_id AND mr.status = 'Delivered'
"))['total'] ?? 0;

// 5. Total Supply Value (Quantity * Price for Delivered Requests)
$supply_value = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(mr.quantity * rm.price) AS total 
    FROM material_requests mr 
    JOIN raw_materials rm ON mr.material_id = rm.material_id 
    WHERE rm.supplier_id = $supplier_id AND mr.status = 'Delivered'
"))['total'] ?? 0.00;

// ==========================================
// DATA TABLES
// ==========================================

// Recent Material Requests
$recent_requests = mysqli_query($conn, "
    SELECT 
        mr.request_id,
        mr.quantity,
        mr.message,
        mr.status,
        mr.request_date,
        rm.material_name,
        rm.price,
        (mr.quantity * rm.price) AS total_price,
        u.full_name AS artisan_name 
    FROM material_requests mr 
    JOIN raw_materials rm ON mr.material_id = rm.material_id 
    JOIN artisan_profiles ap ON mr.artisan_id = ap.artisan_id 
    JOIN users u ON ap.user_id = u.user_id 
    WHERE rm.supplier_id = $supplier_id 
    ORDER BY mr.request_id DESC 
    LIMIT 5
");

// Low Stock Alert (quantity <= 10)
$low_stock = mysqli_query($conn, "
    SELECT * 
    FROM raw_materials 
    WHERE supplier_id = $supplier_id AND quantity <= 5
    ORDER BY quantity ASC 
    LIMIT 5
");

// Recent Delivered Requests
$recent_deliveries = mysqli_query($conn, "
    SELECT 
        mr.request_id,
        mr.status,
        mr.quantity,
        mr.request_date,
        rm.material_name,
        rm.unit,
        u.full_name AS artisan_name
    FROM material_requests mr
    JOIN raw_materials rm ON mr.material_id = rm.material_id
    JOIN artisan_profiles ap ON mr.artisan_id = ap.artisan_id
    JOIN users u ON ap.user_id = u.user_id
    WHERE rm.supplier_id = $supplier_id AND mr.status = 'Delivered'
    ORDER BY mr.request_id DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Dashboard | Artisan Hub</title>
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
        .topbar { background: white; border-radius: 12px; padding: 16px 24px; border: 1px solid #e8e8e8; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; border: 1px solid #e8e8e8; }
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 20px; margin-bottom: 24px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <!-- Topbar Component -->
        <div class="topbar d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0 text-dark">Welcome back, <?= $full_name ?> 👋</h4>
                <small class="text-muted">Here is an overview of your supply inventory and material requests.</small>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <!-- Notification Bell -->
                <!-- <div class="dropdown">
                    <button class="btn btn-light position-relative rounded-circle p-2 d-flex align-items-center justify-content-center" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 42px; height: 42px;">
                        <i class="bi bi-bell fs-5"></i>
                        <?php if ($pending_reqs > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 10px;">
                                <?= $pending_reqs ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="width: 280px;">
                        <li class="dropdown-header fw-bold text-dark">Notifications</li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <?php if ($pending_reqs > 0): ?>
                            <li><a class="dropdown-item py-2 small" href="material_requests.php"><i class="bi bi-clock-history text-warning me-2"></i>You have <?= $pending_reqs ?> pending material requests.</a></li>
                        <?php else: ?>
                            <li><span class="dropdown-item py-2 small text-muted">No new notifications.</span></li>
                        <?php endif; ?>
                    </ul>
                </div> -->

                <!-- Supplier Profile -->
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 42px; height: 42px; background-color: #d4a017 !important;">
                            <?= strtoupper(substr($full_name, 0, 1)) ?>
                        </div>
                        <div class="d-none d-md-block text-start">
                            <div class="fw-semibold small leading-tight"><?= $full_name ?></div>
                            <small class="text-muted" style="font-size: 11px;">Supplier</small>
                        </div>
                    </a>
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
        </div>

        <!-- Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4 col-xl">
                <div class="stat-card">
                    <div class="text-muted small">Total Materials</div>
                    <div class="fs-3 fw-bold text-dark"><?= number_format($total_materials) ?></div>
                </div>
            </div>
            <div class="col-md-4 col-xl">
                <div class="stat-card">
                    <div class="text-muted small">Pending Requests</div>
                    <div class="fs-3 fw-bold text-warning"><?= number_format($pending_reqs) ?></div>
                </div>
            </div>
            <div class="col-md-4 col-xl">
                <div class="stat-card">
                    <div class="text-muted small">Approved Requests</div>
                    <div class="fs-3 fw-bold text-info"><?= number_format($approved_reqs) ?></div>
                </div>
            </div>
            <div class="col-md-6 col-xl">
                <div class="stat-card">
                    <div class="text-muted small">Deliveries</div>
                    <div class="fs-3 fw-bold text-primary"><?= number_format($deliveries_count) ?></div>
                </div>
            </div>
            <div class="col-md-6 col-xl">
                <div class="stat-card">
                    <div class="text-muted small">Supply Value</div>
                    <div class="fs-3 fw-bold text-success"><?= number_format((float)$supply_value) ?> MMK</div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <!-- Recent Material Requests -->
            <div class="col-lg-6">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold m-0">Recent Material Requests</h6>
                        <a href="material_requests.php" class="btn btn-sm btn-link p-0 text-decoration-none">View All</a>
                    </div>
                    <table class="table table-sm align-middle table-bordered" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th>ID</th><th>Artisan</th><th>Material</th><th>Qty</th><th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($recent_requests) > 0): ?>
                                <?php while($r = mysqli_fetch_assoc($recent_requests)): ?>
                                    <?php 
                                        // Status badge colors logic
                                        $status_bg = match($r['status']) {
                                            'Pending'   => 'warning text-dark',
                                            'Approved'  => 'info text-dark',
                                            'Delivered' => 'success',
                                            'Rejected'  => 'danger',
                                            default     => 'secondary'
                                        };
                                    ?>
                                    <tr>
                                        <td>#<?= $r['request_id'] ?></td>
                                        <td><?= htmlspecialchars($r['artisan_name']) ?></td>
                                        <td><?= htmlspecialchars($r['material_name']) ?></td>
                                        <td><?= $r['quantity'] ?></td>
                                        <td><span class="badge bg-<?= $status_bg ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No requests found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Low Stock Materials -->
            <div class="col-lg-6">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold m-0">Low Stock Materials</h6>
                        <a href="stock.php" class="btn btn-sm btn-link p-0 text-decoration-none">Manage Stock</a>
                    </div>
                    <table class="table table-sm align-middle table-bordered" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Stock</th>
                                <th>Unit</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($low_stock && mysqli_num_rows($low_stock) > 0): ?>
                                <?php while ($s = mysqli_fetch_assoc($low_stock)): ?>
                                    <?php $qty = (float)($s['quantity'] ?? 0); ?>
                                    <tr>
                                        <td><?= htmlspecialchars($s['material_name'] ?? '') ?></td>
                                        <td><?= $qty ?></td>
                                        <td><?= htmlspecialchars($s['unit'] ?? '') ?></td>
                                        <td>
                                            <span class="badge bg-<?= $qty <= 0 ? 'danger' : 'warning text-dark' ?>">
                                                <?= $qty <= 0 ? 'Out of Stock' : 'Low Stock' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="edit_material.php?id=<?= (int)$s['material_id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Restock</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">All stock levels adequate.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Deliveries -->
            <div class="col-lg-6">
                <div class="dashboard-card">
                    <h6 class="fw-bold mb-3">Recent Deliveries</h6>
                    <table class="table table-sm align-middle table-bordered" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Artisan</th>
                                <th>Material</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_deliveries && mysqli_num_rows($recent_deliveries) > 0): ?>
                                <?php while ($d = mysqli_fetch_assoc($recent_deliveries)): ?>
                                    <tr>
                                        <td>#<?= sprintf('%03d', $d['request_id']) ?></td>
                                        <td><?= htmlspecialchars($d['artisan_name'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($d['material_name'] ?? '') ?></td>
                                        <td>
                                            <span class="badge bg-success">
                                                <?= htmlspecialchars($d['status'] ?? 'Delivered') ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No recent deliveries.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle for Dropdowns -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>