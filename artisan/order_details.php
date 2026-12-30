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
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$artisan_q = mysqli_query($conn, "SELECT artisan_id FROM artisan_profiles WHERE user_id = $user_id LIMIT 1");
$artisan_data = mysqli_fetch_assoc($artisan_q);
$artisan_id = $artisan_data['artisan_id'] ?? 0;

// Order Header Query
$order_query = "SELECT o.*, u.full_name as customer_name, u.email, u.phone 
                FROM orders o 
                JOIN users u ON o.customer_id = u.user_id 
                WHERE o.order_id = $order_id LIMIT 1";
$order_res = mysqli_query($conn, $order_query);
$order = mysqli_fetch_assoc($order_res);

if (!$order) {
    echo "<div style='padding: 20px; font-family: sans-serif;'>Order not found or invalid access. <a href='orders.php'>Back to Orders</a></div>";
    exit();
}

// Order Items (Filtering items belonging ONLY to this artisan)
$items_query = "SELECT od.*, p.product_name, p.image 
                FROM order_details od 
                JOIN products p ON od.product_id = p.product_id 
                WHERE od.order_id = $order_id AND p.artisan_id = $artisan_id";
$items = mysqli_query($conn, $items_query);

// Dynamic Order Status Badge
$status = $order['order_status'] ?? 'Pending';
$badge_class = 'bg-warning text-dark';
if ($status === 'Confirmed') $badge_class = 'bg-info text-white';
if ($status === 'Shipping') $badge_class = 'bg-primary';
if ($status === 'Completed') $badge_class = 'bg-success';
if ($status === 'Cancelled') $badge_class = 'bg-danger';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Details #<?= $order_id; ?> | Artisan Hub</title>
    <!-- Bootstrap 5 CSS -->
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
        .card-box { background: white; border-radius: 12px; padding: 25px; border: 1px solid #e5e5e5; width: 100%; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold m-0">Order Details #ORD-<?= $order_id; ?></h4>
            <a href="orders.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Orders</a>
        </div>

        <div class="row g-3">
            <!-- Left Column: Order Items Table -->
            <div class="col-md-8">
                <div class="card-box mb-3">
                    <h6 class="fw-bold mb-3">Ordered Products (Your Shop)</h6>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" style="font-size: 14px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $subtotal_sum = 0;
                                while($item = mysqli_fetch_assoc($items)): 
                                    $subtotal = $item['price'] * $item['quantity'];
                                    $subtotal_sum += $subtotal;
                                    $img_src = !empty($item['image']) ? "../uploads/products/" . $item['image'] : "../uploads/products/default.jpg";
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= htmlspecialchars($img_src); ?>" width="40" height="40" class="rounded object-fit-cover" alt="Product Image">
                                            <span class="fw-semibold"><?= htmlspecialchars($item['product_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?= number_format($item['price']); ?> MMK</td>
                                    <td><?= (int)$item['quantity']; ?></td>
                                    <td class="text-end fw-bold"><?= number_format($subtotal); ?> MMK</td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Total for Your Items:</th>
                                    <th class="text-end text-success fs-6"><?= number_format($subtotal_sum); ?> MMK</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column: Customer Info & Order Status -->
            <div class="col-md-4">
                <div class="card-box">
                    <h6 class="fw-bold mb-3">Customer Information</h6>
                    <p class="small mb-1"><strong>Name:</strong> <?= htmlspecialchars($order['customer_name']); ?></p>
                    <p class="small mb-1"><strong>Email:</strong> <?= htmlspecialchars($order['email']); ?></p>
                    <p class="small mb-3"><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?: 'N/A'); ?></p>

                    <hr>
                    <h6 class="fw-bold mb-2">Order Status</h6>
                    <span class="badge <?= $badge_class; ?> p-2 w-100 fs-6"><?= htmlspecialchars($status); ?></span>
                    <small class="text-muted d-block mt-2">Ordered Date: <?= date('d M Y, h:i A', strtotime($order['order_date'])); ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Core Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>