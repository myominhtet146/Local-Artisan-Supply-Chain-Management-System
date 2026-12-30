<?php
session_start();
// Database connection ပါဝင်သော file ကို include လုပ်ပါ
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if (
    !isset($_SESSION['role_name']) ||
    strtolower($_SESSION['role_name']) !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// Success/Error Messages Handle လုပ်ရန်
$message = '';
$message_type = '';

// notification
function getCount(mysqli $conn, string $sql): int
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? 0);
}

$pendingArtisans = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM artisan_profiles WHERE verification_status = 'Pending'"
);

$pendingSuppliers = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM supplier_profiles WHERE verification_status = 'Pending'"
);
$pendingVerification = $pendingArtisans + $pendingSuppliers;


// Update Order Status & Payment Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {

    $order_id       = intval($_POST['order_id']);

    $new_status     = mysqli_real_escape_string($conn, $_POST['order_status']);

    $payment_status = mysqli_real_escape_string($conn, $_POST['payment_status']);



    // Order Status 'Completed' ဖြစ်ပါက Payment Status ကိုပါ Auto 'Paid' ပြောင်းပေးခြင်း (အကယ်၍ Manual မရွေးခဲ့ပါက)

    if ($new_status === 'Completed' && empty($payment_status)) {

        $payment_status = 'Paid';

    }



    // 1. ယခင် Order ၏ လက်ရှိ Status ကို DB မှ ဆွဲထုတ် စစ်ဆေးခြင်း

    $status_check_query = "SELECT order_status FROM orders WHERE order_id = $order_id";

    $status_result = mysqli_query($conn, $status_check_query);

    $order_data = mysqli_fetch_assoc($status_result);



    if ($order_data) {

        $old_status = $order_data['order_status'];



        // Database Transaction စတင်ခြင်း (Error ဖြစ်ပါက Data မလွဲအောင်ထိန်းရန်)

        mysqli_begin_transaction($conn);



        try {

            // 2. Status က Cancelled ဖြစ်သွားပြီး ယခင်က Cancelled မဟုတ်ခဲ့လျှင် -> Stock ပြန်တိုးမည်

            if ($new_status === 'Cancelled' && $old_status !== 'Cancelled') {

                $items_query = "SELECT product_id, quantity FROM order_details WHERE order_id = $order_id";

                $items_result = mysqli_query($conn, $items_query);

               

                while ($item = mysqli_fetch_assoc($items_result)) {

                    $p_id = intval($item['product_id']);

                    $qty = intval($item['quantity']);

                    $stock_update = "UPDATE products SET stock = stock + $qty WHERE product_id = $p_id";

                    mysqli_query($conn, $stock_update);

                }

            }

            // 3. ယခင်က Cancelled ဖြစ်နေပြီး အခြား Status သို့ ပြန်ပြောင်းလိုက်လျှင် -> Stock ပြန်လျှော့မည်

            elseif ($old_status === 'Cancelled' && $new_status !== 'Cancelled') {

                $items_query = "SELECT product_id, quantity FROM order_details WHERE order_id = $order_id";

                $items_result = mysqli_query($conn, $items_query);

               

                while ($item = mysqli_fetch_assoc($items_result)) {

                    $p_id = intval($item['product_id']);

                    $qty = intval($item['quantity']);

                    $stock_update = "UPDATE products SET stock = stock - $qty WHERE product_id = $p_id";

                    mysqli_query($conn, $stock_update);

                }

            }



            // 4. Order Table ရှိ order_status ကို Update လုပ်ခြင်း

            $update_query = "UPDATE orders SET order_status = '$new_status' WHERE order_id = $order_id";

            if (!mysqli_query($conn, $update_query)) {

                throw new Exception("Order update failed: " . mysqli_error($conn));

            }



            // 5. Payments Table တွင် Payment Status ကို Update သို့မဟုတ် Insert ပြုလုပ်ခြင်း

            $check_pay = mysqli_query($conn, "SELECT payment_id FROM payments WHERE order_id = $order_id");

            if (mysqli_num_rows($check_pay) > 0) {

                $pay_update = "UPDATE payments SET payment_status = '$payment_status' WHERE order_id = $order_id";

                mysqli_query($conn, $pay_update);

            } else {

                $pay_insert = "INSERT INTO payments (order_id, payment_method, payment_status) VALUES ($order_id, 'Cash on Delivery', '$payment_status')";

                mysqli_query($conn, $pay_insert);

            }



            // အားလုံးအဆင်ပြေမှ Transaction ကို အတည်ပြုခြင်း

            mysqli_commit($conn);



            $message = "Order and Payment status updated successfully!";

            $message_type = "success";



        } catch (Exception $e) {

            // Error ဖြစ်ပါက Data ပြန်လည် Rollback လုပ်ခြင်း

            mysqli_rollback($conn);

           

            $message = "Error updating status: " . $e->getMessage();

            $message_type = "danger";

        }

    } else {

        $message = "Order not found!";

        $message_type = "danger";

    }

}

// Delete Order

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {

    $order_id = intval($_POST['order_id']);

    $delete_query = "DELETE FROM orders WHERE order_id = $order_id";

    if (mysqli_query($conn, $delete_query)) {

        $message = "Order deleted successfully!";

        $message_type = "success";

    } else {

        $message = "Error deleting order: " . mysqli_error($conn);

        $message_type = "danger";

    }

}


// Filters Handling (Search, Status, Date Sorting)
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$search_query  = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_order    = (isset($_GET['sort']) && $_GET['sort'] === 'ASC') ? 'ASC' : 'DESC';

$where_clauses = [];

if (!empty($status_filter)) {
    $escaped_status = mysqli_real_escape_string($conn, $status_filter);
    $where_clauses[] = "o.order_status = '$escaped_status'";
}

if (!empty($search_query)) {
    $escaped_search = mysqli_real_escape_string($conn, $search_query);
    $where_clauses[] = "(o.order_id LIKE '%$escaped_search%' 
                        OR u.full_name LIKE '%$escaped_search%' 
                        OR u.email LIKE '%$escaped_search%' 
                        OR p.product_name LIKE '%$escaped_search%')";
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// -------------------------------------------------------------
// MAIN SQL QUERY (Includes Payments Table)
// -------------------------------------------------------------
$query = "SELECT

            o.order_id,

            o.order_date,

            o.order_status,

            o.total_amount,

            COALESCE(pay.payment_status, 'Pending') AS payment_status,

            COALESCE(pay.payment_method, 'COD') AS payment_method,

            COALESCE(u.full_name, 'Guest Customer') AS customer_name,

            u.email AS customer_email,

            u.phone AS customer_phone,

            GROUP_CONCAT(DISTINCT p.product_name SEPARATOR ', ') AS products_list,

            GROUP_CONCAT(DISTINCT COALESCE(a.full_name, 'Unknown Artisan') SEPARATOR ', ') AS artisans_list,

            COUNT(od.detail_id) AS total_items

          FROM orders o

          LEFT JOIN users u ON o.customer_id = u.user_id

          LEFT JOIN order_details od ON o.order_id = od.order_id

          LEFT JOIN products p ON od.product_id = p.product_id

          LEFT JOIN artisan_profiles ap ON p.artisan_id = ap.artisan_id

          LEFT JOIN users a ON ap.user_id = a.user_id

          LEFT JOIN payments pay ON o.order_id = pay.order_id

          $where_sql

          GROUP BY o.order_id, o.order_date, o.order_status, o.total_amount, pay.payment_status, pay.payment_method, u.full_name, u.email, u.phone

          ORDER BY o.order_date $sort_order";



$result = mysqli_query($conn, $query);

if (!$result) {
    die("<div class='alert alert-danger m-3'>SQL Execution Error: " . mysqli_error($conn) . "</div>");
}
?>

<?php require_once 'head.php'; ?>

<body>

    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div>
                <h4>🧵 Artisan Hub</h4>
                <small>Management Portal</small>
            </div>
        </div>

        <div class="sidebar-menu">
            <div class="menu-title">Main</div>
            <a href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>

            <div class="menu-title">Management</div>
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="artisans.php"><i class="bi bi-palette"></i> Artisans</a>
            <a href="suppliers.php"><i class="bi bi-shop"></i> Suppliers</a>
            <a href="categories.php"><i class="bi bi-tags"></i> Craft Categories</a>
            <a href="products.php"><i class="bi bi-box-seam"></i> Products</a>
            <a href="materials.php"><i class="bi bi-layers"></i> Raw Materials</a>
            <a href="orders.php" class="active"><i class="bi bi-cart3"></i> Orders</a>

            <div class="menu-title">Requests</div>
            <a href="requests.php"><i class="bi bi-clipboard-check"></i> Material Requests</a>
            <a href="verify.php"><i class="bi bi-shield-check"></i> 
                Verification

                <?php if ($pendingVerification > 0): ?>
                    <span class="badge bg-danger ms-auto">
                        <?= $pendingVerification ?>
                    </span>
                <?php endif; ?>
            </a>

            <div class="menu-title">Reports & System</div>
            <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
            <a href="message.php"><i class="bi bi-envelope-paper-fill"></i> Messages </a>
            <a href="settings.php"><i class="bi bi-gear"></i> Settings</a>

            <hr style="border-color: rgba(255,255,255,.15); margin: 15px 0;">
            <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="main-content">
        
        <!-- Header Page Title -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="bi bi-cart3 me-2 text-primary"></i>Orders & Payments Management</h3>
                <p class="text-muted mb-0">Monitor customer orders, track payment statuses, and manage fulfillment.</p>
            </div>
        </div>

        <!-- Alert Message -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Search & Filter Controls -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-3">
                <form method="GET" action="orders.php" class="row g-2 align-items-center">
                    <!-- Search Input -->
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search Order ID, Customer Name..." value="<?= htmlspecialchars($search_query) ?>">
                        </div>
                    </div>

                    <!-- Order Status Filter -->
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">All Order Statuses</option>
                            <option value="Pending" <?php echo ($status_filter === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="Confirmed" <?php echo ($status_filter === 'Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="Shipping" <?php echo ($status_filter === 'Shipping') ? 'selected' : ''; ?>>Shipping</option>
                            <option value="Completed" <?php echo ($status_filter === 'Completed') ? 'selected' : ''; ?>>Completed</option>
                            <option value="Cancelled" <?php echo ($status_filter === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>

                    <!-- Date Sorting Filter -->
                    <div class="col-md-2">
                        <select name="sort" class="form-select">
                            <option value="DESC" <?php echo ($sort_order === 'DESC') ? 'selected' : ''; ?>>Newest First</option>
                            <option value="ASC" <?php echo ($sort_order === 'ASC') ? 'selected' : ''; ?>>Oldest First</option>
                        </select>
                    </div>

                    <!-- Submit & Reset Buttons -->
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter me-1"></i> Filter</button>
                        <a href="orders.php" class="btn btn-outline-secondary" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Table Card -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="ordersTable" class="table table-hover align-middle mb-0 table-v-align table-bordered" style="font-size: 14px;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 80px;">Order ID</th>
                                <th>Customer</th>
                                <th>Product(s)</th>
                                <th>Payment Method</th>
                                <th class="text-end">Total Amount</th>
                                <th class="text-center">Order Status</th>
                                <th class="text-center">Payment Status</th>
                                <th class="text-center">Order Date</th>
                                <th class="text-end pe-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <!-- Order ID -->
                                        <td class="ps-3 fw-bold text-primary">
                                            #<?= str_pad($row['order_id'], 3, '0', STR_PAD_LEFT) ?>
                                        </td>

                                        <!-- Customer -->
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($row['customer_name']) ?></div>
                                            <small class="text-muted"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($row['customer_email'] ?? 'N/A') ?></small>
                                        </td>

                                        <!-- Product(s) -->
                                        <td>
                                            <span class="text-dark fw-medium">
                                                <?= htmlspecialchars($row['products_list'] ? $row['products_list'] : 'No items listed') ?>
                                            </span>
                                        </td>

                                        <!-- Artisan(s) -->
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?= htmlspecialchars($row['payment_method'] ? $row['payment_method'] : 'N/A') ?>
                                            </span>
                                        </td>

                                        <!-- Total Amount -->
                                        <td class="text-end fw-bold text-success">
                                            <?= number_format($row['total_amount'], 2) ?> MMK
                                        </td>

                                        <!-- Order Status -->
                                        <td class="text-center">
                                            <?php 
                                                $status = $row['order_status'];
                                                $badge_class = 'bg-secondary';
                                                
                                                switch ($status) {
                                                    case 'Pending':
                                                        $badge_class = 'bg-warning-subtle text-warning border-warning';
                                                        break;
                                                    case 'Confirmed':
                                                        $badge_class = 'bg-info-subtle text-info border-info';
                                                        break;
                                                    case 'Shipping':
                                                        $badge_class = 'bg-primary-subtle text-primary border-primary';
                                                        break;
                                                    case 'Completed':
                                                        $badge_class = 'bg-success-subtle text-success border-success';
                                                        break;
                                                    case 'Cancelled':
                                                        $badge_class = 'bg-danger-subtle text-danger border-danger';
                                                        break;
                                                }
                                            ?>
                                            <span class="badge <?= $badge_class ?> border rounded-pill px-3">
                                                <?= htmlspecialchars($status) ?>
                                            </span>
                                        </td>

                                        <!-- Payment Status -->
                                        <td class="text-center">
                                            <?php 
                                                $pay_status = $row['payment_status'];
                                                $pay_badge = 'bg-secondary';
                                                
                                                switch ($pay_status) {
                                                    case 'Pending':
                                                    case 'Unpaid':
                                                        $pay_badge = 'bg-warning-subtle text-dark border-warning';
                                                        break;
                                                    case 'Paid':
                                                        $pay_badge = 'bg-success-subtle text-success border-success';
                                                        break;
                                                    case 'Failed':
                                                    case 'Refunded':
                                                        $pay_badge = 'bg-danger-subtle text-danger border-danger';
                                                        break;
                                                }
                                            ?>
                                            <span class="badge <?= $pay_badge ?> border rounded-pill px-2">
                                                <i class="bi bi-credit-card me-1"></i><?= htmlspecialchars($pay_status) ?>
                                            </span>
                                        </td>

                                        <!-- Date -->
                                        <td class="text-center text-muted small">
                                            <?= date('M d, Y h:i A', strtotime($row['order_date'])) ?>
                                        </td>

                                        <!-- Actions -->
                                        <td class="text-end pe-3">
                                            <div class="btn-group gap-1">
                                                <!-- View Order Button -->
                                                <button type="button" class="btn btn-sm btn-outline-info btn-view-order"
                                                        data-id="<?= $row['order_id'] ?>"
                                                        data-customer="<?= htmlspecialchars($row['customer_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-email="<?= htmlspecialchars($row['customer_email'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-phone="<?= htmlspecialchars($row['customer_phone'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-products="<?= htmlspecialchars($row['products_list'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-artisans="<?= htmlspecialchars($row['artisans_list'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-total="<?= number_format($row['total_amount'], 2) ?> MMK"
                                                        data-status="<?= $row['order_status'] ?>"
                                                        data-payment-status="<?= $row['payment_status'] ?>"
                                                        data-payment-method="<?= htmlspecialchars($row['payment_method'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-date="<?= date('M d, Y h:i A', strtotime($row['order_date'])) ?>"
                                                        title="View Order Details">
                                                    <i class="bi bi-eye"></i>
                                                </button>

                                                <!-- Edit Status Button -->
                                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-status"
                                                        data-id="<?= $row['order_id'] ?>"
                                                        data-status="<?= $row['order_status'] ?>"
                                                        data-payment-status="<?= $row['payment_status'] ?>"
                                                        title="Update Status">
                                                    <i class="bi bi-pencil"></i>
                                                </button>

                                                <!-- Delete Order Button -->
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete-order"
                                                        data-id="<?= $row['order_id'] ?>"
                                                        title="Delete Order">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- View Order Details Modal -->
    <div class="modal fade" id="viewOrderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Order Details <span id="modalOrderId" class="text-primary"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <small class="text-muted d-block"><i class="bi bi-person me-1"></i>Customer</small>
                            <span id="modalCustomer" class="fw-bold text-dark"></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block"><i class="bi bi-telephone me-1"></i>Phone</small>
                            <span id="modalPhone" class="fw-semibold text-dark"></span>
                        </div>
                        <div class="col-12">
                            <small class="text-muted d-block"><i class="bi bi-envelope me-1"></i>Email</small>
                            <span id="modalEmail" class="text-dark"></span>
                        </div>
                        <hr class="my-2">
                        <div class="col-12">
                            <small class="text-muted d-block"><i class="bi bi-box-seam me-1"></i>Ordered Product(s)</small>
                            <span id="modalProducts" class="fw-bold text-dark"></span>
                        </div>
                        <div class="col-12">
                            <small class="text-muted d-block"><i class="bi bi-palette me-1"></i>Artisan(s)</small>
                            <span id="modalArtisans" class="badge bg-light text-dark border"></span>
                        </div>
                        <hr class="my-2">
                        <div class="col-6">
                            <small class="text-muted d-block">Order Status</small>
                            <span id="modalStatus"></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Payment Status</small>
                            <span id="modalPaymentStatus"></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Payment Method</small>
                            <span id="modalPaymentMethod" class="fw-medium text-dark"></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Order Date</small>
                            <span id="modalDate" class="small text-dark"></span>
                        </div>
                        <div class="col-12 mt-3 p-3 bg-light rounded text-center">
                            <small class="text-muted d-block">Total Amount</small>
                            <h4 id="modalTotal" class="fw-bold text-success mb-0"></h4>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h6 class="modal-title fw-bold">Update Order & Payment Status</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="order_id" id="edit_status_order_id">
                        
                        <!-- Order Status -->
                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold">Order Status</label>
                            <select name="order_status" id="edit_order_status" class="form-select">
                                <option value="Pending">Pending</option>
                                <option value="Confirmed">Confirmed</option>
                                <option value="Shipping">Shipping</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>

                        <!-- Payment Status -->
                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold">Payment Status</label>
                            <select name="payment_status" id="edit_payment_status" class="form-select">
                                <option value="Pending">Pending</option>
                                <option value="Paid">Paid</option>
                                <option value="Failed">Failed</option>
                                <option value="Refunded">Refunded</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0 justify-content-end gap-2">
                        <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_order_status" class="btn btn-sm btn-primary px-3">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Order Modal -->
    <div class="modal fade" id="deleteOrderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-exclamation-circle text-danger display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Delete Order?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to delete Order <strong id="delete_order_id_text"></strong>? Action cannot be undone.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="order_id" id="delete_order_id">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete_order" class="btn btn-sm btn-danger px-3">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts (jQuery, Bootstrap JS, DataTables) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
    $(document).ready(function() {
        // DataTables Initialization
        $('#ordersTable').DataTable({
            pageLength: 10,
            responsive: true,
            autoWidth: false,
            searching: false,
            order: [],
            columnDefs: [
                { targets: [5, 6, 7], className: 'text-center' },
                { targets: [4, 8], className: 'text-end' }
            ]
        });

        // View Order Details Modal
        $('.btn-view-order').on('click', function() {
            var id = $(this).data('id');
            var customer = $(this).data('customer');
            var email = $(this).data('email');
            var phone = $(this).data('phone');
            var products = $(this).data('products');
            var artisans = $(this).data('artisans');
            var total = $(this).data('total');
            var status = $(this).data('status');
            var payStatus = $(this).data('payment-status');
            var payMethod = $(this).data('payment-method');
            var date = $(this).data('date');

            $('#modalOrderId').text('#' + String(id).padStart(3, '0'));
            $('#modalCustomer').text(customer);
            $('#modalEmail').text(email);
            $('#modalPhone').text(phone);
            $('#modalProducts').text(products);
            $('#modalArtisans').text(artisans);
            $('#modalTotal').text(total);
            $('#modalPaymentMethod').text(payMethod);
            $('#modalDate').text(date);

            // Order Status Badge
            var badgeClass = 'bg-secondary';
            if (status === 'Pending') badgeClass = 'bg-warning-subtle text-warning border-warning';
            else if (status === 'Confirmed') badgeClass = 'bg-info-subtle text-info border-info';
            else if (status === 'Shipping') badgeClass = 'bg-primary-subtle text-primary border-primary';
            else if (status === 'Completed') badgeClass = 'bg-success-subtle text-success border-success';
            else if (status === 'Cancelled') badgeClass = 'bg-danger-subtle text-danger border-danger';

            $('#modalStatus').html('<span class="badge ' + badgeClass + ' border rounded-pill px-3">' + status + '</span>');

            // Payment Status Badge
            var payBadgeClass = 'bg-secondary';
            if (payStatus === 'Pending' || payStatus === 'Unpaid') payBadgeClass = 'bg-warning-subtle text-dark border-warning';
            else if (payStatus === 'Paid') payBadgeClass = 'bg-success-subtle text-success border-success';
            else if (payStatus === 'Failed' || payStatus === 'Refunded') payBadgeClass = 'bg-danger-subtle text-danger border-danger';

            $('#modalPaymentStatus').html('<span class="badge ' + payBadgeClass + ' border rounded-pill px-2"><i class="bi bi-credit-card me-1"></i>' + payStatus + '</span>');

            $('#viewOrderModal').modal('show');
        });

        // Update Status Modal Trigger
        $('.btn-edit-status').on('click', function() {
            var id = $(this).data('id');
            var status = $(this).data('status');
            var payStatus = $(this).data('payment-status');

            $('#edit_status_order_id').val(id);
            $('#edit_order_status').val(status);
            $('#edit_payment_status').val(payStatus);

            $('#updateStatusModal').modal('show');
        });

        // Auto Select Paid when Order Status changes to Completed
        $('#edit_order_status').on('change', function() {
            if ($(this).val() === 'Completed') {
                $('#edit_payment_status').val('Paid');
            }
        });

        // Delete Order Modal Trigger
        $('.btn-delete-order').on('click', function() {
            var id = $(this).data('id');

            $('#delete_order_id').val(id);
            $('#delete_order_id_text').text('#' + String(id).padStart(3, '0'));

            $('#deleteOrderModal').modal('show');
        });
    });
</script>

</body>
</html>