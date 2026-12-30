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

$req_id = (int)($_GET['id'] ?? 0);

// Status Action Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $status = match($action) {
        'approve' => 'Approved',
        'reject'  => 'Rejected',
        'deliver' => 'Delivered',
        default   => ''
    };

    if ($status) {
        // Update status by joining raw_materials to check supplier_id
        $update_sql = "
            UPDATE material_requests mr
            JOIN raw_materials rm ON mr.material_id = rm.material_id
            SET mr.status = '$status'
            WHERE mr.request_id = $req_id AND rm.supplier_id = $supplier_id
        ";
        mysqli_query($conn, $update_sql);

        if ($status === 'Approved' || $status === 'Delivered') {
            mysqli_query($conn, "INSERT INTO deliveries (request_id, status, delivery_date) VALUES ($req_id, '$status', NOW()) ON DUPLICATE KEY UPDATE status='$status'");
        }
    }

    header("Location: request_details.php?id=$req_id");
    exit();
}

// Fetch Request details with raw_materials and artisan details
$req_q = mysqli_query($conn, "
    SELECT mr.*, 
           rm.material_name, 
           rm.unit, 
           u.full_name AS artisan_name 
    FROM material_requests mr 
    JOIN raw_materials rm ON mr.material_id = rm.material_id 
    JOIN artisan_profiles ap ON mr.artisan_id = ap.artisan_id 
    JOIN users u ON ap.user_id = u.user_id 
    WHERE mr.request_id = $req_id AND rm.supplier_id = $supplier_id 
    LIMIT 1
");

$req = mysqli_fetch_assoc($req_q);

if (!$req) {
    header("Location: material_requests.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Request Details | Supplier Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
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
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 24px; max-width: 600px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h3 class="fw-bold mb-4">Material Request #<?= $req['request_id'] ?></h3>

        <div class="dashboard-card">
            <div class="mb-3">
                <span class="text-muted d-block small">Artisan</span>
                <span class="fw-bold fs-5"><?= htmlspecialchars($req['artisan_name']) ?></span>
            </div>
            <hr>
            <div class="row mb-3">
                <div class="col-6">
                    <span class="text-muted d-block small">Material</span>
                    <span class="fw-bold"><?= htmlspecialchars($req['material_name']) ?></span>
                </div>
                <div class="col-6">
                    <span class="text-muted d-block small">Quantity</span>
                    <span class="fw-bold"><?= (float)$req['quantity'] ?> <?= htmlspecialchars($req['unit'] ?? '') ?></span>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-6">
                    <span class="text-muted d-block small">Request Date</span>
                    <span class="fw-bold"><?= date('Y-m-d H:i', strtotime($req['request_date'])) ?></span>
                </div>
                <div class="col-6">
                    <span class="text-muted d-block small">Status</span>
                    <span class="badge bg-<?= match($req['status']) {
                        'Pending'   => 'warning',
                        'Approved'  => 'info',
                        'Delivered' => 'success',
                        'Rejected'  => 'danger',
                        default     => 'secondary'
                    } ?>">
                        <?= $req['status'] ?>
                    </span>
                </div>
            </div>
            <div class="mb-4">
                <span class="text-muted d-block small">Message / Note</span>
                <p class="mb-0 text-secondary"><?= nl2br(htmlspecialchars($req['message'] ?? 'No message attached.')) ?></p>
            </div>

            <?php if ($req['status'] === 'Pending'): ?>
                <form method="POST" class="d-flex gap-2">
                    <button type="submit" name="action" value="approve" class="btn btn-success flex-grow-1">Approve Request</button>
                    <button type="submit" name="action" value="reject" class="btn btn-danger flex-grow-1">Reject Request</button>
                </form>
            <?php elseif ($req['status'] === 'Approved'): ?>
                <form method="POST" class="d-flex gap-2">
                    <button type="submit" name="action" value="deliver" class="btn btn-primary w-100">Mark as Delivered</button>
                </form>
            <?php endif; ?>

            <a href="material_requests.php" class="btn btn-outline-secondary w-100 mt-2">Back to Requests</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>