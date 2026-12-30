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

// Fetch Approved Suppliers with their company & material details
$query = "SELECT sp.supplier_id, sp.company_name, sp.location, u.full_name, u.phone, u.email,
          COUNT(rm.material_id) as total_materials
          FROM supplier_profiles sp
          JOIN users u ON sp.user_id = u.user_id
          LEFT JOIN raw_materials rm ON sp.supplier_id = rm.supplier_id
          WHERE sp.verification_status = 'Approved'
          GROUP BY sp.supplier_id
          ORDER BY sp.company_name ASC";
$suppliers = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Suppliers List | Artisan Hub</title>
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
        .stat-card { background: white; border-radius: 12px; padding: 20px; border: 1px solid #e8e8e8; }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 20px; margin-bottom: 24px; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h4 class="fw-bold mb-4">Available Material Suppliers</h4>

        <div class="row g-3">
            <?php if(mysqli_num_rows($suppliers) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($suppliers)): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="supplier-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="bg-light p-2 rounded-circle text-primary fs-4"><i class="bi bi-shop"></i></div>
                                <div>
                                    <h6 class="fw-bold m-0"><?= htmlspecialchars($row['company_name'] ?: $row['full_name']); ?></h6>
                                    <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($row['location'] ?: 'Myanmar'); ?></small>
                                </div>
                            </div>
                            <hr class="my-2">
                            <p class="small text-muted mb-1"><i class="bi bi-person me-2"></i>Supplier: <?= htmlspecialchars($row['full_name']); ?></p>
                            <p class="small text-muted mb-1"><i class="bi bi-person me-2"></i>Contact: <?= htmlspecialchars($row['email']); ?></p>
                            <p class="small text-muted mb-1"><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($row['phone'] ?: 'N/A'); ?></p>
                            <p class="small text-muted mb-3"><i class="bi bi-box-seam me-2"></i>Available Raw Materials: <strong><?= $row['total_materials']; ?></strong> items</p>
                        </div>
                        <div>
                            <a href="create_material_request.php?supplier_id=<?= $row['supplier_id']; ?>" class="btn btn-sm w-100 text-white" style="background: #6f4e37;">
                                <i class="bi bi-cart-plus me-1"></i> Request Material
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12"><div class="alert alert-info">No approved suppliers found at the moment.</div></div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>