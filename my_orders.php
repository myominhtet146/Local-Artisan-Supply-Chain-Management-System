<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Customer Login စစ်ဆေးခြင်း
$is_logged_in = (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) 
                && (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Customer');

if (!$is_logged_in) {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['user_id'] ?? $_SESSION['customer_id'];

// 2. Database Connection Include
require_once 'config/database.php';

// 3. ဤ Customer ဝယ်ယူထားသော Orders နှင့် Payments Info ကို LEFT JOIN ဖြင့် Fetch လုပ်ခြင်း
$orders_query = "
    SELECT o.order_id, o.total_amount, o.order_status, o.order_date,
           p.payment_method, p.payment_status
    FROM orders o
    LEFT JOIN payments p ON o.order_id = p.order_id
    WHERE o.customer_id = ? 
    ORDER BY o.order_date DESC
";

$stmt = mysqli_prepare($conn, $orders_query);
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$orders = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = $row;
    }
}

// Setting Fetch လုပ်ပေးမည့် Helper Function
if (!function_exists('getSetting')) {
    function getSetting($conn, $key, $default = '') {
        $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
        if ($stmt) {
            $stmt->bind_param("s", $key);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                return $row['setting_value'];
            }
        }
        return $default;
    }
}

// Database မှ dynamic data များကို ယူခြင်း
$siteName       = getSetting($conn, 'site_name', 'Artisan Hub');
$contactAddress = getSetting($conn, 'site_address', 'Computer University Campus, Yangon, Myanmar');
$contactPhone   = getSetting($conn, 'site_phone', '+95 9 123 456 789');
$contactEmail   = getSetting($conn, 'site_email', 'support@artisanhub.com');

?>

<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Artisan Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-confirmed { background-color: #0dcaf0; color: #000; }
        .badge-shipping { background-color: #0d6efd; color: #fff; }
        .badge-completed { background-color: #198754; color: #fff; }
        .badge-cancelled { background-color: #dc3545; color: #fff; }
    </style>
</head>
<body class="bg-light">

    <!-- Header Navigation -->
    <div class="py-3 text-white shadow-sm mb-4 sticky-top" style="background-color: #4A3525; z-index: 1030;">
        <div class="container d-flex justify-content-between align-items-center">
            <a href="index.php" class="text-decoration-none text-white fw-bold fs-4">
                <i class="bi bi-shop me-2 fs-3 text-warning"></i> 
                <?php echo htmlspecialchars($siteName)?>
            </a>
            <a href="products.php" class="btn btn-light text-dark btn-sm fw-semibold">
                <i class="bi bi-shop me-1"></i> Continue Shopping
            </a>
        </div>
    </div>

    <div class="container py-3 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold m-0"><i class="bi bi-bag-check-fill me-2" style="color: #8B4513;"></i>My Orders History</h3>
        </div>

        <?php if (empty($orders)): ?>
            <!-- Order မရှိသေးပါက ပြသမည့် Card -->
            <div class="card border-0 shadow-sm text-center p-5">
                <div class="mb-3">
                    <i class="bi bi-basket3 text-muted display-1"></i>
                </div>
                <h4 class="fw-bold">No Orders Found</h4>
                <p class="text-muted">You haven't placed any orders yet.</p>
                <div>
                    <a href="products.php" class="btn text-white px-4 py-2 mt-2 fw-semibold" style="background-color: #8B4513;">
                        Start Shopping Now
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Order ရှိပါက Table ဖြင့် ပြသမည် -->
            <div class="card border-0 shadow-sm p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table align-middle table-hover table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Total Amount</th>
                                <th>Payment Method</th>
                                <th class="text-center">Payment Status</th>
                                <th class="text-center">Order Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                    // Order Status Badge Color
                                    $status = strtolower($order['order_status']);
                                    $badge_class = 'bg-secondary';
                                    if ($status === 'pending') $badge_class = 'badge-pending';
                                    elseif ($status === 'confirmed') $badge_class = 'badge-confirmed';
                                    elseif ($status === 'shipping') $badge_class = 'badge-shipping';
                                    elseif ($status === 'completed' || $status === 'delivered') $badge_class = 'badge-completed';
                                    elseif ($status === 'cancelled') $badge_class = 'badge-cancelled';

                                    // Payment Status Badge Color
                                    $pay_status = $order['payment_status'] ?? 'Pending';
                                    $pay_badge = ($pay_status === 'Paid') ? 'bg-success' : 'bg-warning text-dark';
                                ?>
                                <tr>
                                    <td class="fw-bold">#<?= htmlspecialchars($order['order_id']) ?></td>
                                    <td class="text-muted small">
                                        <?= date('M d, Y - h:i A', strtotime($order['order_date'])) ?>
                                    </td>
                                    <td class="fw-bold" style="color: #8B4513;">
                                        <?= number_format($order['total_amount']) ?> MMK
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">
                                            <?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill px-2 py-1 small <?= $pay_badge ?>">
                                            <?= htmlspecialchars($pay_status) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill px-3 py-2 <?= $badge_class ?>">
                                            <?= ucfirst(htmlspecialchars($order['order_status'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="order_success.php?order_id=<?= $order['order_id'] ?>" 
                                           class="btn btn-outline-secondary btn-sm fw-semibold">
                                            <i class="bi bi-eye-fill me-1"></i> View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>