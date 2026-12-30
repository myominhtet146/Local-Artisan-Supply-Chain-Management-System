<?php
session_start();
// Database connection ချိတ်ဆက်ခြင်း
require_once __DIR__ . '/../config/database.php';

// Auth Check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if (!isset($_SESSION['role_name']) || strtolower($_SESSION['role_name']) !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Artisan ID ပါမပါ စစ်ဆေးခြင်း (Optional Filter)
$artisan_id = isset($_GET['artisan_id']) && !empty($_GET['artisan_id']) ? (int)$_GET['artisan_id'] : null;

// Alert Messages မူလသတ်မှတ်ခြင်း
$message = '';
$error = '';

// Notification Count Function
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

// Redirect URL helper function
function getRedirectUrl($artisan_id, $msg) {
    if ($artisan_id) {
        return "products.php?artisan_id=" . $artisan_id . "&msg=" . $msg;
    }
    return "products.php?msg=" . $msg;
}

// ================= =================
// 1. ACTION HANDLERS (POST REQUESTS)
// ================= =================

// Status ပြောင်းလဲခြင်း (Available / Unavailable)
if (isset($_POST['toggle_status'])) {
    $product_id     = intval($_POST['product_id']);
    $current_status = trim($_POST['current_status']);
    $new_status     = ($current_status === 'Available') ? 'Unavailable' : 'Available';

    $stmt = mysqli_prepare($conn, "UPDATE products SET status = ? WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, "si", $new_status, $product_id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: " . getRedirectUrl($artisan_id, 'status_updated'));
        exit();
    } else {
        $error = "Failed to update status: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// Product ဖျက်ခြင်း (Delete)
if (isset($_POST['delete_product'])) {
    $product_id = intval($_POST['product_id']);

    // ပုံပါရှိပါက Server ပေါ်မှ အပြီးဖျက်ရန် ပုံလမ်းကြောင်းကို အရင်ဆွဲထုတ်ခြင်း
    $img_stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE product_id = ?");
    mysqli_stmt_bind_param($img_stmt, "i", $product_id);
    mysqli_stmt_execute($img_stmt);
    $img_result = mysqli_stmt_get_result($img_stmt);
    if ($img_row = mysqli_fetch_assoc($img_result)) {
        if (!empty($img_row['image']) && file_exists("../uploads/products/" . $img_row['image'])) {
            unlink("../uploads/products/" . $img_row['image']);
        }
    }
    mysqli_stmt_close($img_stmt);

    // Database မှ ဖျက်ခြင်း
    $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: " . getRedirectUrl($artisan_id, 'deleted'));
        exit();
    } else {
        $error = "Failed to delete product: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// Messages handling from URL
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'status_updated') $message = "Product status updated successfully!";
    if ($_GET['msg'] === 'deleted') $message = "Product deleted successfully!";
}

// ================= =================
// 2. DATA FETCHING (GET REQUESTS)
// ================= =================

// Fetch Specific Artisan Details if filtered
$artisan_info = null;
if ($artisan_id) {
    $artisan_stmt = mysqli_prepare($conn, "
        SELECT u.full_name 
        FROM artisan_profiles a 
        JOIN users u ON a.user_id = u.user_id 
        WHERE a.artisan_id = ?
    ");
    mysqli_stmt_bind_param($artisan_stmt, "i", $artisan_id);
    mysqli_stmt_execute($artisan_stmt);
    $artisan_info = mysqli_stmt_get_result($artisan_stmt)->fetch_assoc();
    mysqli_stmt_close($artisan_stmt);
}

// Fetch Products Query (Filter by artisan_id if provided)
if ($artisan_id) {
    $products_query = "
        SELECT 
            p.product_id,
            p.product_name,
            p.description,
            p.price,
            p.stock,
            p.image,
            p.status,
            p.created_at,
            c.category_name,
            u.full_name AS artisan_name
        FROM products p
        JOIN craft_categories c ON p.category_id = c.category_id
        JOIN artisan_profiles a ON p.artisan_id = a.artisan_id
        JOIN users u ON a.user_id = u.user_id
        WHERE p.artisan_id = ?
        ORDER BY p.product_id DESC
    ";
    $stmt = mysqli_prepare($conn, $products_query);
    mysqli_stmt_bind_param($stmt, "i", $artisan_id);
    mysqli_stmt_execute($stmt);
    $products_result = mysqli_stmt_get_result($stmt);
} else {
    $products_query = "
        SELECT 
            p.product_id,
            p.product_name,
            p.description,
            p.price,
            p.stock,
            p.image,
            p.status,
            p.created_at,
            c.category_name,
            u.full_name AS artisan_name
        FROM products p
        JOIN craft_categories c ON p.category_id = c.category_id
        JOIN artisan_profiles a ON p.artisan_id = a.artisan_id
        JOIN users u ON a.user_id = u.user_id
        ORDER BY p.product_id DESC
    ";
    $products_result = mysqli_query($conn, $products_query);
}

if (!$products_result) {
    die("Products Query Failed: " . mysqli_error($conn));
}
?>

<?php require_once 'head.php' ?>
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
            <a href="products.php" class="active"><i class="bi bi-box-seam"></i> Products</a>
            <a href="materials.php"><i class="bi bi-layers"></i> Raw Materials</a>
            <a href="orders.php"><i class="bi bi-cart3"></i> Orders</a>

            <div class="menu-title">Requests</div>
            <a href="requests.php"><i class="bi bi-clipboard-check"></i> Material Requests</a>
            <a href="verify.php"><i class="bi bi-shield-check"></i> 
                Verification
                <?php if ($pendingVerification > 0): ?>
                    <span class="badge bg-danger ms-auto"><?= $pendingVerification ?></span>
                <?php endif; ?>
            </a>

            <div class="menu-title">Reports & System</div>
            <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
            <a href="message.php"><i class="bi bi-envelope-paper-fill"></i> Messages</a>
            <a href="settings.php"><i class="bi bi-gear"></i> Settings</a>

            <hr style="border-color: rgba(255,255,255,.15); margin: 15px 0;">
            <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </aside>

    <!-- Main Content Layout -->
    <div class="main-content" style="margin-left: 250px; padding: 28px;">

        <!-- Alert Notifications -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Title Section -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h1 class="page-title fw-bold">
                    <?= $artisan_info ? 'Products by ' . htmlspecialchars($artisan_info['full_name']) : 'Products Management' ?>
                </h1>
                <div class="page-subtitle">
                    <?= $artisan_info ? 'Viewing product listings for selected artisan.' : 'Manage and monitor all artisan product listings.' ?>
                </div>
            </div>
            <?php if ($artisan_id): ?>
                <a href="artisans.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> Back to Artisans
                </a>
            <?php endif; ?>
        </div>

        <!-- Main DataTable Card -->
        <div class="dashboard-card">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <h5 class="fw-bold mb-0" style="font-size: 16px;">Product List</h5>
            </div>

            <div class="table-responsive">
                <table id="productsTable" class="table table-hover align-middle w-100 table-bordered" style="font-size: 14px;">
                    <thead>
                        <tr class="text-start">
                            <th>#</th>
                            <th>Image</th>
                            <th>Product Name</th>
                            <th>Artisan</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($products_result) > 0): ?>
                            <?php $i = 1; while ($row = mysqli_fetch_assoc($products_result)): ?>
                                <tr class="text-start">
                                    <td class="ps-3 fw-bold"><?= $i++ ?></td>
                                    <td>
                                        <?php if (!empty($row['image']) && file_exists("../uploads/products/" . $row['image'])): ?>
                                            <img src="../uploads/products/<?= htmlspecialchars($row['image']) ?>" alt="Product Image" class="rounded border" style="width: 45px; height: 45px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted" style="width: 45px; height: 45px;">
                                                <i class="bi bi-image fs-5"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row['product_name']) ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-person me-1"></i><?= htmlspecialchars($row['artisan_name']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($row['category_name']) ?></td>
                                    <td class="fw-bold text-success">$<?= number_format($row['price'], 2) ?></td>
                                    <td>
                                        <?php if ($row['stock'] > 0): ?>
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><?= $row['stock'] ?> pcs</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Out of stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['status'] === 'Available'): ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Unavailable</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <!-- Status Toggle Button -->
                                            <button class="btn btn-sm <?= $row['status'] === 'Available' ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-toggle-status"
                                                    data-id="<?= $row['product_id'] ?>"
                                                    data-status="<?= $row['status'] ?>"
                                                    data-name="<?= htmlspecialchars($row['product_name']) ?>"
                                                    title="Toggle Status">
                                                <i class="bi <?= $row['status'] === 'Available' ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                                            </button>

                                            <!-- Delete Button -->
                                            <button class="btn btn-sm btn-outline-danger btn-delete-product"
                                                    data-id="<?= $row['product_id'] ?>"
                                                    data-name="<?= htmlspecialchars($row['product_name']) ?>"
                                                    title="Delete Product">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-box-seam fs-2 d-block mb-2 text-secondary"></i>
                                    No products found for this artisan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Status Change Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-arrow-repeat text-warning display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Change Status?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to change status for <strong id="status_product_name"></strong>?</p>
                    
                    <form method="POST">
                        <input type="hidden" name="product_id" id="status_product_id">
                        <input type="hidden" name="current_status" id="status_current">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="toggle_status" class="btn btn-sm btn-warning px-3">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-exclamation-circle text-danger display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Delete Product?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to delete <strong id="delete_product_name"></strong>? This cannot be undone.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="product_id" id="delete_product_id">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete_product" class="btn btn-sm btn-danger px-3">Delete</button>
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
        $(document).ready(function () {
            // DataTables Initialization
            const table = $('#productsTable').DataTable({
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                ordering: true,
                responsive: true,
                columnDefs: [
                    { orderable: false, targets: [1, 8] } // Image နဲ့ Action columns ကို Sort ပိတ်ထားပါသည်
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search products...",
                    lengthMenu: "Show _MENU_ entries"
                }
            });

            // Toggle Status Modal Handler
            $(document).on('click', '.btn-toggle-status', function () {
                let id = $(this).data('id');
                let status = $(this).data('status');
                let name = $(this).data('name');

                $('#status_product_id').val(id);
                $('#status_current').val(status);
                $('#status_product_name').text(name);

                $('#statusModal').modal('show');
            });

            // Delete Product Modal Handler
            $(document).on('click', '.btn-delete-product', function () {
                let id = $(this).data('id');
                let name = $(this).data('name');

                $('#delete_product_id').val(id);
                $('#delete_product_name').text(name);

                $('#deleteProductModal').modal('show');
            });
        });
    </script>
</body>
</html>