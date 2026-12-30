<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Customer Login အခြေအနေ စစ်ဆေးခြင်း
$is_logged_in = (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) 
                && (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Customer');

if (!$is_logged_in) {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['user_id'] ?? $_SESSION['customer_id'];
$order_id = intval($_GET['order_id'] ?? 0);

if ($order_id <= 0) {
    header("Location: index.php");
    exit();
}

// 2. Database Connection Include
require_once 'config/database.php'; // $conn variable ပါဝင်ရပါမည်

// 3. Orders, Customer Details နှင့် Payments Info ကို Fetch လုပ်ခြင်း
$order = null;
$order_query = "
    SELECT o.order_id, o.total_amount, o.order_status, o.order_date, 
           u.full_name, u.phone, u.email,
           p.payment_method, p.payment_status, p.transaction_id, p.card_type, p.card_last4, p.payment_screenshot
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    LEFT JOIN payments p ON o.order_id = p.order_id
    WHERE o.order_id = ? AND o.customer_id = ?
";

$stmt = mysqli_prepare($conn, $order_query);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $customer_id);
mysqli_stmt_execute($stmt);
$order_res = mysqli_stmt_get_result($stmt);

if ($order_res && mysqli_num_rows($order_res) > 0) {
    $order = mysqli_fetch_assoc($order_res);
} else {
    // မိမိ Order မဟုတ်ပါက သို့မဟုတ် ရှာမတွေ့ပါက Home သို့ ပြန်ပို့မည်
    header("Location: index.php");
    exit();
}

// 4. Order Details နှင့် Products ကို Fetch လုပ်ခြင်း
$order_items = [];
$items_query = "
    SELECT od.quantity, od.price, p.product_name, p.image 
    FROM order_details od
    JOIN products p ON od.product_id = p.product_id
    WHERE od.order_id = ?
";

$details_stmt = mysqli_prepare($conn, $items_query);
mysqli_stmt_bind_param($details_stmt, "i", $order_id);
mysqli_stmt_execute($details_stmt);
$details_res = mysqli_stmt_get_result($details_stmt);

if ($details_res) {
    while ($item = mysqli_fetch_assoc($details_res)) {
        $order_items[] = $item;
    }
}

$status_classes = [
    'Pending'   => 'bg-warning text-dark',
    'Confirmed' => 'bg-info text-white',
    'Shipping'  => 'bg-primary text-white',
    'Completed' => 'bg-success text-white',
    'Cancelled' => 'bg-danger text-white'
];

$current_status = $order['order_status'] ?? 'Pending';
$badge_class = $status_classes[$current_status] ?? 'bg-secondary text-white';

// Setting Fetch လုပ်ပေးမည့် Helper Function (မရှိသေးပါက)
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
    <title>Order Confirmation #<?= htmlspecialchars($order['order_id']) ?> - Artisan Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .success-icon {
            font-size: 4.5rem;
            color: #198754;
        }
        .product-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #fff !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="bg-light">

    <!-- Header Navigation -->
    <div class="py-3 shadow-sm mb-4 no-print sticky-top" style="background-color: #4A3525; z-index: 1030;">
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
        <div class="row justify-content-center">
            <div class="col-lg-8">
                
                <!-- Success Card -->
                <div class="card border-0 shadow-sm p-4 p-md-5">
                    
                    <!-- Top Status Header -->
                    <div class="text-center mb-4">
                        <i class="bi bi-check-circle-fill success-icon"></i>
                        <h2 class="fw-bold mt-3 text-dark">Thank You for Your Order!</h2>
                        <p class="text-muted fs-6">Your order has been placed successfully and is currently being processed.</p>
                        <div class="badge <?= $badge_class ?> px-3 py-2 fs-6 mt-1">
                            Order Status: <?= htmlspecialchars($current_status) ?>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Order Meta Info -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Order Number:</span>
                            <strong class="fs-5 text-dark">#<?= htmlspecialchars($order['order_id']) ?></strong>
                        </div>
                        <div class="col-sm-6 text-sm-end">
                            <span class="text-muted small d-block">Order Date:</span>
                            <strong class="text-dark"><?= date('M d, Y - h:i A', strtotime($order['order_date'])) ?></strong>
                        </div>
                    </div>

                    <!-- Customer & Payment Info -->
                    <div class="bg-light p-3 rounded mb-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-person me-2"></i>Customer & Payment Details</h6>
                        <div class="row small text-muted g-2">
                            <div class="col-md-6">
                                <div><strong>Name:</strong> <?= htmlspecialchars($order['full_name']) ?></div>
                                <div><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></div>
                                <div><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?? 'N/A') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div><strong>Payment Method:</strong> <?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?></div>
                                <div><strong>Payment Status:</strong> 
                                    <span class="badge <?= ($order['payment_status'] ?? '') === 'Paid' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                        <?= htmlspecialchars($order['payment_status'] ?? 'Pending') ?>
                                    </span>
                                </div>
                                <?php if (!empty($order['transaction_id'])): ?>
                                    <div><strong>Transaction ID:</strong> <?= htmlspecialchars($order['transaction_id']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($order['card_last4'])): ?>
                                    <div><strong>Card Info:</strong> <?= htmlspecialchars($order['card_type'] ?? 'Card') ?> (**** **** **** <?= htmlspecialchars($order['card_last4']) ?>)</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Ordered Items List -->
                    <h6 class="fw-bold mb-3"><i class="bi bi-bag me-2"></i>Order Summary</h6>
                    <div class="table-responsive mb-4">
                        <table class="table align-middle">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-center">Price</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): ?>
                                    <?php 
                                        $subtotal = $item['price'] * $item['quantity'];
                                        $img_src = !empty($item['image']) ? 'uploads/products/' . htmlspecialchars($item['image']) : 'back.jpg';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= $img_src ?>" 
                                                     alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                                     class="product-thumb me-3" 
                                                     onerror="this.src='back.jpg';">
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($item['product_name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center"><?= number_format($item['price']) ?> MMK</td>
                                        <td class="text-center fw-bold"><?= $item['quantity'] ?></td>
                                        <td class="text-end fw-bold" style="color: #8B4513;">
                                            <?= number_format($subtotal) ?> MMK
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end fw-bold fs-5 pt-3">Grand Total:</td>
                                    <td class="text-end fw-bold fs-5 pt-3" style="color: #8B4513;">
                                        <?= number_format($order['total_amount']) ?> MMK
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 no-print mt-3">
                        <button onclick="window.print()" class="btn btn-outline-secondary py-2 fw-semibold">
                            <i class="bi bi-printer me-2"></i> Print Receipt
                        </button>
                        <a href="my_orders.php" class="btn text-white py-2 px-4 fw-semibold" style="background-color: #8B4513;">
                            <i class="bi bi-arrow-left me-1"></i> View My Orders
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>