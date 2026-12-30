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

$artisan_q = mysqli_query($conn, "SELECT artisan_id FROM artisan_profiles WHERE user_id = $user_id LIMIT 1");
$artisan_data = mysqli_fetch_assoc($artisan_q);
$artisan_id = (int)($artisan_data['artisan_id'] ?? 0);

// Sales Details Query
$sales_query = "SELECT od.price, od.quantity, (od.price * od.quantity) as item_total, o.order_date, p.product_name 
                FROM order_details od 
                JOIN orders o ON od.order_id = o.order_id 
                JOIN products p ON od.product_id = p.product_id 
                WHERE p.artisan_id = $artisan_id AND o.order_status = 'Completed' 
                ORDER BY o.order_date DESC";
$sales_res = mysqli_query($conn, $sales_query);

$total_revenue = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales Overview | Artisan Hub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- DataTables Bootstrap 5 CSS -->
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
        .card-box { background: white; border-radius: 12px; padding: 25px; border: 1px solid #e5e5e5; width: 100%; }

        /* Custom DataTables Pagination Styling */
        .dataTables_wrapper .dataTables_paginate .page-item.active .page-link {
            background-color: #6f4e37;
            border-color: #6f4e37;
            color: white;
        }
        .dataTables_wrapper .dataTables_paginate .page-link {
            color: #6f4e37;
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h4 class="fw-bold mb-4">Sales Report & Revenue</h4>

        <div class="card-box mb-4">
            <h6 class="fw-bold text-muted mb-3">Completed Sales History</h6>
            
            <div class="table-responsive">
                <table id="salesTable" class="table table-hover align-middle table-bordered" style="font-size: 14px; width:100%;">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">Date</th>
                            <th class="text-center">Product</th>
                            <th class="text-center">Unit Price</th>
                            <th class="text-center">Qty Sold</th>
                            <th class="text-center">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($sales_res) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($sales_res)): 
                                $total_revenue += $row['item_total'];
                            ?>
                            <tr>
                                <!-- Sortable Raw Timestamp for DataTables -->
                                <td class="text-center" data-order="<?= strtotime($row['order_date']); ?>">
                                    <?= date('d M Y', strtotime($row['order_date'])); ?>
                                </td>
                                <td class="fw-bold text-center"><?= htmlspecialchars($row['product_name']); ?></td>
                                <td class="text-center"><?= number_format($row['price']); ?> MMK</td>
                                <td class="text-center"><?= (int)$row['quantity']; ?></td>
                                <td class="text-center text-success fw-bold"><?= number_format($row['item_total']); ?> MMK</td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="border-top pt-3 mt-3 text-end">
                    <span class="fs-6 fw-bold">Total Sales Revenue: </span>
                    <span class="fs-4 fw-bold text-success me-2"><?= number_format($total_revenue); ?> MMK</span>
                </div>
            </div>
        </div>
    </div>

    <!-- JS Libraries (jQuery, Bootstrap, DataTables) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#salesTable').DataTable({
                "pageLength": 10,
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
                "order": [[0, "desc"]], // Default sort by Date column descending
                "language": {
                    "search": "_INPUT_",
                    "searchPlaceholder": "Search sales...",
                    "emptyTable": "No completed sales recorded yet."
                }
            });
        });
    </script>
</body>
</html>