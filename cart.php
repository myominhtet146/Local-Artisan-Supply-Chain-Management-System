<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Customer Session Check
$is_logged_in = (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) 
                && (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Customer');

if (!$is_logged_in) {
    header("Location: login.php");
    exit();
}

// 2. Database Connection Include
require_once 'config/database.php'; // $conn variable ပါဝင်ရပါမည်

$cart_items = [];
$grand_total = 0;

// 3. MySQLi ဖြင့် Session Cart ထဲရှိ ပစ္စည်းများကို Database မှ Fetch လုပ်ခြင်း
if (!empty($_SESSION['cart'])) {
    $product_ids = array_map('intval', array_keys($_SESSION['cart']));

    if (!empty($product_ids)) {
        $ids_string = implode(',', $product_ids);

        $query = "
            SELECT p.product_id, p.product_name, p.price, p.image, p.stock, c.category_name 
            FROM products p 
            LEFT JOIN craft_categories c ON p.category_id = c.category_id 
            WHERE p.product_id IN ($ids_string)
        ";

        $result = mysqli_query($conn, $query);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($product = mysqli_fetch_assoc($result)) {
                $id = $product['product_id'];
                $qty = $_SESSION['cart'][$id];
                $subtotal = $product['price'] * $qty;
                $grand_total += $subtotal;

                $cart_items[] = [
                    'product_id'    => $id,
                    'product_name'  => $product['product_name'],
                    'category_name' => $product['category_name'] ?? 'Craft',
                    'price'         => $product['price'],
                    'image'         => $product['image'],
                    'stock'         => $product['stock'],
                    'quantity'      => $qty,
                    'subtotal'      => $subtotal
                ];
            }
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
    <title>Shopping Cart - Artisan Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .product-img-thumb {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
        }
    </style>
</head>
<body class="bg-light">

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

    <div class="container py-4">
        <h2 class="fw-bold mb-4">
            <i class="bi bi-cart3 text-warning me-2"></i>Your Shopping Cart
        </h2>

        <?php if (!empty($cart_items)): ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm p-3">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <style> .qty-input { width: 90px; } </style>
                                        <th style="width: 140px;">Quantity</th>
                                        <th>Subtotal</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cart_items as $item): ?>
                                        <?php 
                                            $img_src = !empty($item['image']) ? 'uploads/products/' . htmlspecialchars($item['image']) : 'back.jpg';
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?= $img_src ?>" 
                                                         alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                                         class="product-img-thumb me-3"
                                                         onerror="this.src='back.jpg';">
                                                    <div>
                                                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($item['product_name']) ?></h6>
                                                        <small class="badge text-white mt-1" style="background-color: #D4A017;">
                                                            <?= htmlspecialchars($item['category_name']) ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>

                                            <td class="fw-semibold text-nowrap">
                                                <?= number_format($item['price']) ?> MMK
                                            </td>

                                            <td>
                                                <form action="cart_action.php" method="POST" class="d-flex align-items-center">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                                    <input type="number" 
                                                           name="quantity" 
                                                           value="<?= $item['quantity'] ?>" 
                                                           min="1" 
                                                           max="<?= $item['stock'] ?>" 
                                                           class="form-control form-control-sm me-2 text-center qty-input" 
                                                           onchange="this.form.submit()">
                                                </form>
                                            </td>

                                            <td class="fw-bold text-nowrap" style="color: #8B4513;">
                                                <?= number_format($item['subtotal']) ?> MMK
                                            </td>

                                            <!-- Table Cell ထဲက Button -->
                                            <td class="text-center">
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-danger border-0" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#deleteModal<?= $item['product_id'] ?>">
                                                    <i class="bi bi-trash fs-5"></i>
                                                </button>

                                                <!-- Delete Confirmation Modal -->
                                                <div class="modal fade" id="deleteModal<?= $item['product_id'] ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered modal-sm">
                                                        <div class="modal-content rounded-4 border-0 shadow">
                                                            <div class="modal-body text-center p-4">
                                                                <i class="bi bi-exclamation-circle text-danger display-4 mb-3 d-block"></i>
                                                                <h5 class="fw-bold mb-2">Remove Item?</h5>
                                                                <p class="text-muted small mb-4">Are you sure you want to remove this item from your cart?</p>
                                                                
                                                                <div class="d-flex justify-content-center gap-2">
                                                                    <button type="button" class="btn btn-light rounded-pill px-3 w-50" data-bs-dismiss="modal">Cancel</button>
                                                                    <a href="cart_action.php?action=remove&id=<?= $item['product_id'] ?>" class="btn btn-danger rounded-pill px-3 w-50">Remove</a>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                            <a href="products.php" class="text-decoration-none text-muted small">
                                <i class="bi bi-plus-circle me-1"></i> Add more products
                            </a>
                            <!-- ၁။ Trigger Button (မိုဒယ်ကို လှမ်းဖွင့်ပေးမည့် ခလုပ်) -->
                            <button type="button" 
                                    class="btn btn-sm btn-outline-secondary" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#clearCartModal">
                                <i class="bi bi-cart-x me-1"></i> Clear Cart
                            </button>

                            <!-- ၂။ Clear Cart Confirmation Modal -->
                            <div class="modal fade" id="clearCartModal" tabindex="-1" aria-labelledby="clearCartModalLabel" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-sm">
                                    <div class="modal-content rounded-4 border-0 shadow">
                                        <div class="modal-body text-center p-4">
                                            <!-- Warning Icon -->
                                            <i class="bi bi-exclamation-triangle text-warning display-4 mb-3 d-block"></i>
                                            
                                            <h5 class="fw-bold mb-2" id="clearCartModalLabel">Clear All Items?</h5>
                                            <p class="text-muted small mb-4">Are you sure you want to remove all items from your cart?</p>
                                            
                                            <!-- Action Buttons -->
                                            <div class="d-flex justify-content-center gap-2">
                                                <button type="button" class="btn btn-light rounded-pill px-3 w-50" data-bs-dismiss="modal">Cancel</button>
                                                <a href="cart_action.php?action=clear" class="btn btn-danger rounded-pill px-3 w-50">Clear All</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm p-4">
                        <h5 class="fw-bold mb-3 border-bottom pb-2">Order Summary</h5>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total Items</span>
                            <span class="fw-semibold"><?= count($cart_items) ?> items</span>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold"><?= number_format($grand_total) ?> MMK</span>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold fs-5">Grand Total</span>
                            <span class="fw-bold fs-5" style="color: #8B4513;">
                                <?= number_format($grand_total) ?> MMK
                            </span>
                        </div>

                        <a href="checkout.php" 
                           class="btn text-white w-100 py-2 fw-bold shadow-sm"
                           style="background-color: #8B4513; border: none;">
                            <i class="bi bi-credit-card me-2"></i> Proceed to Checkout
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="card border-0 shadow-sm p-5 text-center my-5">
                <div class="mb-3">
                    <i class="bi bi-cart-x text-muted" style="font-size: 4rem;"></i>
                </div>
                <h4 class="fw-bold text-dark mb-2">Your Cart is Empty</h4>
                <p class="text-muted mb-4">Looks like you haven't added any handcrafted products yet.</p>
                <div>
                    <a href="all_products.php" 
                       class="btn text-white px-4 py-2 fw-semibold" 
                       style="background-color: #8B4513;">
                        Explore Products
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>