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

// Cart ထဲတွင် ပစ္စည်းမရှိပါက cart.php သို့ ပြန်ပို့မည်
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

// 2. Database Connection Include
require_once 'config/database.php'; // $conn variable ပါဝင်ရပါမည်

$cart_items = [];
$grand_total = 0;
$error_message = '';

// 3. Session Cart ထဲရှိ ပစ္စည်းများ၏ အချက်အလက်များကို DB မှ ဆွဲယူခြင်း
$product_ids = array_map('intval', array_keys($_SESSION['cart']));
if (!empty($product_ids)) {
    $ids_string = implode(',', $product_ids);
    $query = "SELECT product_id, product_name, price, image, stock FROM products WHERE product_id IN ($ids_string)";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($product = mysqli_fetch_assoc($result)) {
            $id = $product['product_id'];
            $qty = $_SESSION['cart'][$id];

            // Stock ထက် ပိုဝယ်ထားပါက Stock ပမာဏအတိုင်း ညှိပေးခြင်း
            if ($qty > $product['stock']) {
                $qty = $product['stock'];
                $_SESSION['cart'][$id] = $qty;
            }

            if ($qty > 0) {
                $subtotal = $product['price'] * $qty;
                $grand_total += $subtotal;

                $cart_items[] = [
                    'product_id'   => $id,
                    'product_name' => $product['product_name'],
                    'price'        => $product['price'],
                    'image'        => $product['image'],
                    'stock'        => $product['stock'],
                    'quantity'     => $qty,
                    'subtotal'     => $subtotal
                ];
            }
        }
    }
}

if (empty($cart_items)) {
    header("Location: cart.php");
    exit();
}

// 4. Logged-in Customer မူလ အချက်အလက်ယူခြင်း (full_name နှင့် phone ကို DB မှ ယူမည်)
$user_name = '';
$user_phone = '';

$user_stmt = mysqli_prepare($conn, "SELECT full_name, phone FROM users WHERE user_id = ?");
if ($user_stmt) {
    mysqli_stmt_bind_param($user_stmt, "i", $customer_id);
    mysqli_stmt_execute($user_stmt);
    $user_res = mysqli_stmt_get_result($user_stmt);
    if ($user_row = mysqli_fetch_assoc($user_res)) {
        $user_name = $user_row['full_name'] ?? ''; // Schema ထဲမှ full_name သို့ ပြောင်းထားပါသည်
        $user_phone = $user_row['phone'] ?? '';
    }
}

// 5. ORDER PLACEMENT (FORM POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    
    $shipping_address = trim($_POST['shipping_address'] ?? '');

    if (empty($shipping_address)) {
        $error_message = "Please enter your shipping address.";
    } else {
        // Database Transaction စတင်ခြင်း
        mysqli_begin_transaction($conn);

        try {
            // A. Insert into `orders` table (Schema: order_id, customer_id, total_amount, order_status, order_date)
            $order_query = "INSERT INTO orders (customer_id, total_amount, order_status) VALUES (?, ?, 'Pending')";
            $order_stmt = mysqli_prepare($conn, $order_query);
            
            mysqli_stmt_bind_param($order_stmt, "id", $customer_id, $grand_total);
            
            if (!mysqli_stmt_execute($order_stmt)) {
                throw new Exception("Failed to insert order into database.");
            }

            $order_id = mysqli_insert_id($conn);

            // B. Insert into `order_details` table (Schema: detail_id, order_id, product_id, quantity, price)
            $detail_query = "INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $detail_stmt = mysqli_prepare($conn, $detail_query);

            // C. Update Product Stock
            $stock_query = "UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?";
            $stock_stmt = mysqli_prepare($conn, $stock_query);

            foreach ($cart_items as $item) {
                // Insert Order Detail
                mysqli_stmt_bind_param($detail_stmt, "iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                if (!mysqli_stmt_execute($detail_stmt)) {
                    throw new Exception("Failed to insert order details.");
                }

                // Deduct Stock from Products Table
                mysqli_stmt_bind_param($stock_stmt, "iii", $item['quantity'], $item['product_id'], $item['quantity']);
                mysqli_stmt_execute($stock_stmt);

                if (mysqli_stmt_affected_rows($stock_stmt) <= 0) {
                    throw new Exception("Stock limitation exceeded for product: " . $item['product_name']);
                }
            }

            // Transaction အောင်မြင်စွာ ပြီးဆုံးခြင်း
            mysqli_commit($conn);

            // Session Cart ကို ရှင်းထုတ်ခြင်း
            unset($_SESSION['cart']);

            // Order Success Page သို့ ပို့ဆောင်ခြင်း
            header("Location: order_success.php?order_id=" . $order_id);
            exit();

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = "Order process failed: " . $e->getMessage();
        }
    }
}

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
$siteName = getSetting($conn, 'site_name', 'Artisan Hub');
$contactAddress = getSetting($conn, 'site_address', 'Computer University Campus, Yangon, Myanmar');
$contactPhone   = getSetting($conn, 'site_phone', '+95 9 123 456 789');
$contactEmail   = getSetting($conn, 'site_email', 'support@artisanhub.com');

?>

<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Artisan Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .checkout-img-thumb {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 6px;
        }
        .form-control:focus {
            border-color: #8B4513;
            box-shadow: 0 0 0 0.25rem rgba(139, 69, 19, 0.25);
        }
    </style>
</head>
<body class="bg-light">

    <!-- Header Navigation -->
    <div class="py-3 shadow-sm mb-4 sticky-top"  style="background-color: #4A3525;">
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
            <h2 class="fw-bold m-0">
                <i class="bi bi-shield-check text-success me-2"></i>Checkout
            </h2>
            <a href="cart.php" class="text-decoration-none text-secondary">
                <i class="bi bi-arrow-left me-1"></i> Edit Cart Items
            </a>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form action="checkout.php" method="POST">
            <div class="row g-4">
                
                <!-- Left Column: Delivery Details -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm p-4 mb-4">
                        <h5 class="fw-bold mb-3 text-dark">
                            <i class="bi bi-person-lines-fill me-2" style="color: #8B4513;"></i>Delivery Details
                        </h5>
                        <hr class="mt-0 mb-3">

                        <!-- Full Name (Prefilled from DB) -->
                        <div class="mb-3">
                            <label for="fullname" class="form-label fw-semibold">Customer Name</label>
                            <input type="text" class="form-control" id="fullname" name="fullname" 
                                   value="<?= htmlspecialchars($_POST['fullname'] ?? $user_name) ?>" placeholder="Enter your full name" readonly>
                        </div>

                        <!-- Phone Number (Prefilled from DB) -->
                        <div class="mb-3">
                            <label for="phone" class="form-label fw-semibold">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?= htmlspecialchars($_POST['phone'] ?? $user_phone) ?>" placeholder="e.g. 09123456789" readonly>
                        </div>

                        <!-- Shipping Address (Input required) -->
                        <div class="mb-3">
                            <label for="shipping_address" class="form-label fw-semibold">Shipping Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="shipping_address" name="shipping_address" rows="3" 
                                      required placeholder="Enter full address for delivery"><?= htmlspecialchars($_POST['shipping_address'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-4">
                        <h5 class="fw-bold mb-3 text-dark">
                            <i class="bi bi-cash-stack me-2" style="color: #8B4513;"></i>Payment Method
                        </h5>
                        <hr class="mt-0 mb-3">
                        <div class="p-3 bg-light rounded border">
                            <div class="fw-bold text-dark"><i class="bi bi-check-circle-fill text-success me-2"></i>Cash on Delivery (COD)</div>
                            <small class="text-muted">Pay with cash when your items are delivered to your address.</small>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Order Summary -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm p-4 sticky-top" style="top: 20px;">
                        <h5 class="fw-bold mb-3">Order Summary</h5>
                        <hr class="mt-0 mb-3">

                        <!-- Item List -->
                        <div class="mb-3" style="max-height: 280px; overflow-y: auto;">
                            <?php foreach ($cart_items as $item): ?>
                                <?php 
                                    $img_src = !empty($item['image']) ? 'uploads/products/' . htmlspecialchars($item['image']) : 'back.jpg';
                                ?>
                                <div class="d-flex align-items-center justify-content-between mb-3 pe-2">
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                             class="checkout-img-thumb me-3" onerror="this.src='back.jpg';">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-truncate" style="max-width: 170px;">
                                                <?= htmlspecialchars($item['product_name']) ?>
                                            </h6>
                                            <small class="text-muted">Qty: <?= $item['quantity'] ?> × <?= number_format($item['price']) ?> MMK</small>
                                        </div>
                                    </div>
                                    <span class="fw-bold small text-nowrap" style="color: #8B4513;">
                                        <?= number_format($item['subtotal']) ?> MMK
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold fs-5">Grand Total</span>
                            <span class="fw-bold fs-4" style="color: #8B4513;">
                                <?= number_format($grand_total) ?> MMK
                            </span>
                        </div>

                        <button type="submit" name="place_order" 
                                class="btn text-white w-100 py-3 fw-bold shadow-sm fs-6 mb-2"
                                style="background-color: #8B4513; border: none;">
                            <i class="bi bi-check-circle-fill me-2"></i> Confirm & Place Order
                        </button>

                        <a href="cart.php" class="btn btn-outline-secondary w-100 py-2 small fw-semibold">
                            <i class="bi bi-cart me-1"></i> Return to Cart
                        </a>
                    </div>
                </div>

            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>