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

// Fetch deliveries/requests via material_requests and raw_materials
$deliveries = mysqli_query($conn, "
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
    WHERE rm.supplier_id = $supplier_id 
      AND mr.status IN ('Approved', 'Delivered', 'Shipped', 'Processing')
    ORDER BY mr.request_id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Deliveries | Supplier Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.css">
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
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 20px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h3 class="fw-bold mb-4">Delivery Management</h3>

        <div class="dashboard-card">
            <div class="table-responsive">
                <table id="deliveriesTable" class="table align-middle mb-0 w-100 table-bordered">
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Artisan</th>
                            <th>Material</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($deliveries && mysqli_num_rows($deliveries) > 0): ?>
                            <?php while($d = mysqli_fetch_assoc($deliveries)): ?>
                                <tr>
                                    <td>#<?= sprintf('%03d', $d['request_id']) ?></td>
                                    <td><?= htmlspecialchars($d['artisan_name'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($d['material_name'] ?? '') ?></td>
                                    <td>
                                        <span class="badge bg-<?= match($d['status']){ 
                                            'Approved' => 'info text-dark', 
                                            'Processing' => 'warning text-dark', 
                                            'Shipped' => 'primary', 
                                            'Delivered' => 'success', 
                                            default => 'secondary' 
                                        } ?>">
                                            <?= htmlspecialchars($d['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="request_details.php?id=<?= $d['request_id'] ?>" class="btn btn-sm btn-outline-primary">Manage</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.js"></script>

    <script>
        $(document).ready(function() {
            new DataTable('#deliveriesTable', {
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50, 100],
                order: [[0, 'desc']], // Request ID အလိုက် နောက်ဆုံးဝင်ထားသော Data ကို အပေါ်ဆုံးတွင် ပြသမည်
                columnDefs: [
                    { orderable: false, searchable: false, targets: [4] } // Action Column (Index 4) ကို Sort / Search မလုပ်အောင် ပိတ်ထားသည်
                ],
                language: {
                    zeroRecords: "No active deliveries.",
                    emptyTable: "No active deliveries."
                }
            });
        });
    </script>
</body>
</html>