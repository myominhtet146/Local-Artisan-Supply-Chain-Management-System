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

$user_id = $_SESSION['user_id'];

$artisan_q = mysqli_query($conn, "SELECT artisan_id FROM artisan_profiles WHERE user_id = $user_id LIMIT 1");
$artisan_id = mysqli_fetch_assoc($artisan_q)['artisan_id'] ?? 0;

// Analytics Data
$total_prod = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM products WHERE artisan_id = $artisan_id"))['c'];
$out_of_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM products WHERE artisan_id = $artisan_id AND stock = 0"))['c'];
$mat_req_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM material_requests WHERE artisan_id = $artisan_id"))['c'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports & Analytics | Artisan Hub</title>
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
        .main-content { margin-left: 250px; padding: 28px; }
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 22px; }
        .card-box { background: white; border-radius: 12px; padding: 22px; border: 1px solid #e5e5e5; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h4 class="fw-bold mb-4">Business Analytics & Reports</h4>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="card-box text-center">
                    <i class="bi bi-box-seam fs-1 text-primary"></i>
                    <h3 class="fw-bold mt-2"><?= $total_prod; ?></h3>
                    <p class="text-muted small">Total Managed Products</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-box text-center">
                    <i class="bi bi-exclamation-triangle fs-1 text-danger"></i>
                    <h3 class="fw-bold mt-2"><?= $out_of_stock; ?></h3>
                    <p class="text-muted small">Out of Stock Products</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-box text-center">
                    <i class="bi bi-truck fs-1 text-info"></i>
                    <h3 class="fw-bold mt-2"><?= $mat_req_count; ?></h3>
                    <p class="text-muted small">Material Requests Sent</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>