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

// Status Change Handler
if (isset($_GET['action']) && isset($_GET['id'])) {
    $req_id = (int)$_GET['id'];
    $act = $_GET['action'];
    
    // Status mapped according to DB ENUM: 'Pending', 'Approved', 'Rejected', 'Delivered'
    $new_status = match($act) {
        'approve' => 'Approved',
        'reject'  => 'Rejected',
        'deliver' => 'Delivered',
        default   => ''
    };

    if ($new_status) {
        // 1. Fetch Request Details and Current Raw Material Stock
        $check_q = mysqli_query($conn, "
            SELECT mr.material_id, mr.quantity AS req_qty, mr.status AS current_status, 
                   rm.quantity AS stock_qty, rm.material_name 
            FROM material_requests mr
            JOIN raw_materials rm ON mr.material_id = rm.material_id
            WHERE mr.request_id = $req_id AND rm.supplier_id = $supplier_id
            LIMIT 1
        ");
        $req_data = mysqli_fetch_assoc($check_q);

        if ($req_data) {
            $material_id   = (int)$req_data['material_id'];
            $req_qty       = (float)$req_data['req_qty'];
            $stock_qty     = (float)$req_data['stock_qty'];
            $current_status = $req_data['current_status'];
            $material_name  = $req_data['material_name'];

            // Approve လုပ်သည့်အခါ Stock စစ်ဆေးပြီး နှုတ်ပေးမည်
            if ($new_status === 'Approved') {
                if ($current_status === 'Approved') {
                    $_SESSION['error'] = "This request has already been approved.";
                } elseif ($stock_qty < $req_qty) {
                    // Stock မလုံလောက်ပါက အမှားပြမည်
                    $_SESSION['error'] = "Cannot approve: Requested quantity ({$req_qty}) exceeds available stock ({$stock_qty}) for {$material_name}.";
                } else {
                    // Transaction စတင်မည်
                    mysqli_begin_transaction($conn);
                    try {
                        // A. raw_materials Table ထဲမှ Stock Quantity နှုတ်ခြင်း
                        mysqli_query($conn, "UPDATE raw_materials SET quantity = quantity - $req_qty WHERE material_id = $material_id");

                        // B. Stock မကျန်တော့ပါက Material Status ကို 'Out of Stock' ဟု ပြောင်းလဲခြင်း
                        mysqli_query($conn, "UPDATE raw_materials SET status = 'Out of Stock' WHERE material_id = $material_id AND quantity <= 0");

                        // C. material_requests Status ကို Update လုပ်ခြင်း
                        mysqli_query($conn, "UPDATE material_requests SET status = 'Approved' WHERE request_id = $req_id");

                        // D. Deliveries Table ထဲ သို့ ထည့်သွင်းခြင်း
                        mysqli_query($conn, "INSERT INTO deliveries (request_id, status, delivery_date) VALUES ($req_id, 'Approved', NOW()) ON DUPLICATE KEY UPDATE status='Approved'");

                        mysqli_commit($conn);
                        $_SESSION['success'] = "Request #{$req_id} approved and stock updated successfully!";
                    } catch (Exception $e) {
                        mysqli_rollback($conn);
                        $_SESSION['error'] = "Database error during approval: " . $e->getMessage();
                    }
                }
            } else {
                // Reject သို့မဟုတ် Deliver ပြုလုပ်သည့်အခါ Update လုပ်ခြင်း
                $update_sql = "
                    UPDATE material_requests mr
                    JOIN raw_materials rm ON mr.material_id = rm.material_id
                    SET mr.status = '$new_status'
                    WHERE mr.request_id = $req_id AND rm.supplier_id = $supplier_id
                ";
                mysqli_query($conn, $update_sql);

                if ($new_status === 'Delivered') {
                    mysqli_query($conn, "INSERT INTO deliveries (request_id, status, delivery_date) VALUES ($req_id, '$new_status', NOW()) ON DUPLICATE KEY UPDATE status='$new_status'");
                }
            }

            // 2. Send Notification to Artisan (Approval / Reject / Deliver တခုခုဖြစ်လျှင်)
            if (!isset($_SESSION['error'])) {
                $artisan_q = mysqli_query($conn, "
                    SELECT ap.user_id 
                    FROM material_requests mr
                    JOIN artisan_profiles ap ON mr.artisan_id = ap.artisan_id
                    WHERE mr.request_id = $req_id
                    LIMIT 1
                ");

                if ($artisan_data = mysqli_fetch_assoc($artisan_q)) {
                    $artisan_user_id = (int)$artisan_data['user_id'];

                    if ($new_status === 'Delivered') {
                        $noti_msg = "Your Material Request #{$req_id} ({$material_name}) has been delivered by the supplier.";
                    } else {
                        $noti_msg = "Your Material Request #{$req_id} ({$material_name}) status has been updated to '{$new_status}'.";
                    }

                    $noti_msg_escaped = mysqli_real_escape_string($conn, $noti_msg);

                    mysqli_query($conn, "
                        INSERT INTO notifications (user_id, message, is_read, created_at) 
                        VALUES ($artisan_user_id, '$noti_msg_escaped', FALSE, NOW())
                    ");
                }
            }
        }
    }
    header("Location: material_requests.php");
    exit();
}

// Fetch requests by joining raw_materials to get material_name and check supplier_id
$requests = mysqli_query($conn, "
    SELECT mr.*, 
           rm.material_name, 
           rm.unit, 
           u.full_name AS artisan_name 
    FROM material_requests mr 
    JOIN raw_materials rm ON mr.material_id = rm.material_id
    JOIN artisan_profiles ap ON mr.artisan_id = ap.artisan_id 
    JOIN users u ON ap.user_id = u.user_id 
    WHERE rm.supplier_id = $supplier_id 
    ORDER BY mr.request_id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Material Requests | Supplier Portal</title>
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
        <h3 class="fw-bold mb-4">Artisan Material Requests</h3>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="dashboard-card">
            <div class="table-responsive">
                <table id="requestsTable" class="table align-middle mb-0 w-100 table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Artisan</th>
                            <th>Material</th>
                            <th class="text-center">Quantity</th>
                            <th>Unit</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($requests && mysqli_num_rows($requests) > 0): ?>
                            <?php while ($r = mysqli_fetch_assoc($requests)): ?>
                                <tr>
                                    <td>#<?= $r['request_id'] ?></td>
                                    <td><?= htmlspecialchars($r['artisan_name']) ?></td>
                                    <td><?= htmlspecialchars($r['material_name']) ?></td>
                                    <td class="text-center"><?= (float)$r['quantity'] ?></td>
                                    <td><?= htmlspecialchars($r['unit'] ?? '') ?></td>
                                    <td>
                                        <span class="badge bg-<?= match($r['status']) {
                                            'Pending'   => 'warning text-dark',
                                            'Approved'  => 'info text-dark',
                                            'Delivered' => 'success',
                                            'Rejected'  => 'danger',
                                            default     => 'secondary'
                                        } ?>">
                                            <?= htmlspecialchars($r['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="request_details.php?id=<?= $r['request_id'] ?>" class="btn btn-sm btn-outline-secondary">View</a>
                                        
                                        <?php if ($r['status'] === 'Pending'): ?>
                                            <a href="material_requests.php?action=approve&id=<?= $r['request_id'] ?>" class="btn btn-sm btn-success">Approve</a>
                                            <a href="material_requests.php?action=reject&id=<?= $r['request_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to reject this request?')">Reject</a>
                                        <?php elseif ($r['status'] === 'Approved'): ?>
                                            <a href="material_requests.php?action=deliver&id=<?= $r['request_id'] ?>" class="btn btn-sm btn-primary">Mark Delivered</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.js"></script>

    <script>
        $(document).ready(function() {
            new DataTable('#requestsTable', {
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50, 100],
                order: [[0, 'desc']],
                columnDefs: [
                    { orderable: false, searchable: false, targets: [6] }
                ],
                language: {
                    zeroRecords: "No material requests found.",
                    emptyTable: "No material requests found."
                }
            });
        });
    </script>
</body>
</html>