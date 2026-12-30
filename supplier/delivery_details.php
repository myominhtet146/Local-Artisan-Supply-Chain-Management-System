<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Supplier') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$supplier_q = mysqli_query($conn, "SELECT supplier_id FROM supplier_profiles WHERE user_id = $user_id LIMIT 1");
$supplier_id = (int)(mysqli_fetch_assoc($supplier_q)['supplier_id'] ?? 0);

$del_id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "UPDATE deliveries SET status = '$new_status' WHERE delivery_id = $del_id");
    // Sync request status as well
    $request_id = (int)$_POST['request_id'];
    mysqli_query($conn, "UPDATE material_requests SET status = '$new_status' WHERE request_id = $request_id");
    header("Location: delivery_details.php?id=$del_id");
    exit();
}

$del_q = mysqli_query($conn, "
    SELECT d.*, mr.material_name, mr.quantity, mr.created_at AS request_date, u.full_name AS artisan_name 
    FROM deliveries d 
    JOIN material_requests mr ON d.request_id = mr.request_id 
    JOIN artisan_profiles ap ON mr.artisan_id = ap.artisan_id 
    JOIN users u ON ap.user_id = u.user_id 
    WHERE d.delivery_id = $del_id AND mr.supplier_id = $supplier_id 
    LIMIT 1
");
$del = mysqli_fetch_assoc($del_q);

if(!$del) {
    header("Location: deliveries.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delivery Details | Supplier Portal</title>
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
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 24px; max-width: 600px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h3 class="fw-bold mb-4">Delivery #<?= sprintf('%03d', $del['delivery_id']) ?></h3>

        <div class="dashboard-card">
            <table class="table table-borderless">
                <tr><td class="text-muted">Artisan:</td><td class="fw-bold"><?= htmlspecialchars($del['artisan_name']) ?></td></tr>
                <tr><td class="text-muted">Material:</td><td class="fw-bold"><?= htmlspecialchars($del['material_name']) ?></td></tr>
                <tr><td class="text-muted">Quantity:</td><td class="fw-bold"><?= $del['quantity'] ?></td></tr>
                <tr><td class="text-muted">Request Date:</td><td><?= $del['request_date'] ?></td></tr>
                <tr><td class="text-muted">Delivery Date:</td><td><?= $del['delivery_date'] ?></td></tr>
                <tr><td class="text-muted">Current Status:</td><td><span class="badge bg-primary"><?= $del['status'] ?></span></td></tr>
            </table>

            <hr>

            <form method="POST">
                <input type="hidden" name="request_id" value="<?= $del['request_id'] ?>">
                <label class="form-label fw-bold">Update Status Flow:</label>
                <div class="d-flex gap-2">
                    <select name="status" class="form-select">
                        <option value="Processing" <?= $del['status'] == 'Processing' ? 'selected' : '' ?>>Processing</option>
                        <option value="Shipped" <?= $del['status'] == 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                        <option value="Delivered" <?= $del['status'] == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                    </select>
                    <button type="submit" class="btn btn-primary border-0" style="background:#6f4e37;">Update</button>
                </div>
            </form>
            <a href="deliveries.php" class="btn btn-outline-secondary w-100 mt-3">Back to Deliveries</a>
        </div>
    </div>
</body>
</html>