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

$user_id = (int)$_SESSION['user_id'];

// Get Artisan ID
$artisan_q = mysqli_query($conn, "SELECT artisan_id FROM artisan_profiles WHERE user_id = $user_id LIMIT 1");
$artisan_data = mysqli_fetch_assoc($artisan_q);
$artisan_id = $artisan_data['artisan_id'] ?? 0;

// Fetch Orders that contain products belonging to this Artisan
$query = "SELECT DISTINCT o.order_id, o.order_status, o.order_date, o.total_amount, u.full_name as customer_name, u.phone
          FROM orders o
          JOIN order_details od ON o.order_id = od.order_id
          JOIN products p ON od.product_id = p.product_id
          JOIN users u ON o.customer_id = u.user_id
          WHERE p.artisan_id = $artisan_id
          ORDER BY o.order_id DESC";
$orders = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Customer Orders | Artisan Hub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- DataTables v2 Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">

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
        .dashboard-card { background: white; border-radius: 12px; padding: 25px; border: 1px solid #e5e5e5; }
        
        /* DataTables Custom Pagination Theme */
        .page-item.active .page-link {
            background-color: #6f4e37 !important;
            border-color: #6f4e37 !important;
            color: white !important;
        }
        .page-link {
            color: #6f4e37;
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h4 class="fw-bold mb-4">Customer Orders</h4>

        <div class="dashboard-card">
            <div class="table-responsive">
                <table id="ordersTable" class="table table-hover align-middle table-bordered" style="font-size: 14px; width: 100%;">
                    <thead class="table-light">
                        <tr>
                            <th>Order ID</th>
                            <th>Customer Name</th>
                            <th class="text-start">Phone</th>
                            <th>Order Date</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($orders) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($orders)): 
                                $status = $row['order_status'];
                                $badge = 'bg-warning text-dark';
                                if ($status === 'Confirmed') $badge = 'bg-info text-white';
                                if ($status === 'Shipping') $badge = 'bg-primary';
                                if ($status === 'Completed') $badge = 'bg-success';
                                if ($status === 'Cancelled') $badge = 'bg-danger';
                            ?>
                            <tr>
                                <td class="fw-bold">#ORD-<?= $row['order_id']; ?></td>
                                <td><?= htmlspecialchars($row['customer_name']); ?></td>
                                <td class="text-start"><?= htmlspecialchars($row['phone'] ?: 'N/A'); ?></td>
                                <td><?= date('d M Y, h:i A', strtotime($row['order_date'])); ?></td>
                                <td><span class="badge <?= $badge; ?>"><?= htmlspecialchars($status); ?></span></td>
                                <td class="text-end">
                                    <a href="order_details.php?id=<?= $row['order_id']; ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-eye"></i> View Details
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Core Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- DataTables JS (v2.0.8) -->
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <!-- DataTables Initialization -->
    <script>
        $(document).ready(function() {
            $('#ordersTable').DataTable({
                "pageLength": 10,
                "order": [[ 0, "desc" ]], // Default order by Order ID descending
                "responsive": true,
                "language": {
                    "search": "Search Orders:",
                    "lengthMenu": "Show _MENU_ entries"
                }
            });
        });
    </script>
</body>
</html>