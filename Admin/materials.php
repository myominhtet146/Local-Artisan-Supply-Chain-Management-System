<?php

session_start();
// Database connection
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

// Success/Error Messages Handle
$message = '';
$message_type = '';

// Notification counts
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


// Supplier Filter ID ကို GET Parameter မှ ဖမ်းယူခြင်း
$selected_supplier_id = isset($_GET['supplier_id']) ? intval($_GET['supplier_id']) : 0;

// Dropdown အတွက် Suppliers စာရင်း ရယူခြင်း
$suppliers_list_query = "SELECT supplier_id, company_name FROM supplier_profiles ORDER BY company_name ASC";
$suppliers_list_result = mysqli_query($conn, $suppliers_list_query);


// Toggle Status (Available <-> Out of Stock)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $material_id = intval($_POST['material_id']);
    $current_status = mysqli_real_escape_string($conn, $_POST['current_status']);
    $new_status = ($current_status === 'Available') ? 'Out of Stock' : 'Available';

    $update_query = "UPDATE raw_materials SET status = '$new_status' WHERE material_id = $material_id";
    if (mysqli_query($conn, $update_query)) {
        $message = "Status updated successfully!";
        $message_type = "success";
    } else {
        $message = "Error updating status: " . mysqli_error($conn);
        $message_type = "danger";
    }
}

// Delete Method
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_material'])) {
    $material_id = intval($_POST['material_id']);
    
    $delete_query = "DELETE FROM raw_materials WHERE material_id = $material_id";
    if (mysqli_query($conn, $delete_query)) {
        $message = "Raw material deleted successfully!";
        $message_type = "success";
    } else {
        $message = "Error deleting material: " . mysqli_error($conn);
        $message_type = "danger";
    }
}

// Data Fetching with Joins (Supplier & Craft Category)
$query = "SELECT rm.*, 
                 cc.category_name, 
                 COALESCE(sp.company_name, 'Unknown Supplier') AS supplier_name
          FROM raw_materials rm
          LEFT JOIN craft_categories cc ON rm.category_id = cc.category_id
          LEFT JOIN supplier_profiles sp ON rm.supplier_id = sp.supplier_id";

// supplier_id ပါဝင်ပါက Query တွင် WHERE Condition ထည့်ပေးခြင်း
if ($selected_supplier_id > 0) {
    $query .= " WHERE rm.supplier_id = " . $selected_supplier_id;
}

$query .= " ORDER BY rm.material_id DESC";

$result = mysqli_query($conn, $query);
?>

<?php require_once("head.php"); ?>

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
            <a href="raw_materials.php" class="active"><i class="bi bi-layers"></i> Raw Materials</a>
            <a href="orders.php"><i class="bi bi-cart3"></i> Orders</a>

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
        
        <!-- Header Page Title & Supplier Filter -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="bi bi-layers me-2 text-primary"></i>Raw Materials</h3>
                <p class="text-muted mb-0">Monitor and manage raw materials supplied by registered suppliers.</p>
            </div>

            <!-- Supplier Filter Dropdown -->
            <div class="d-flex align-items-center gap-2">
                <form method="GET" action="" class="d-flex align-items-center gap-2">
                    <label for="supplier_id" class="form-label mb-0 fw-semibold text-nowrap"><i class="bi bi-filter me-1"></i>Filter by Supplier:</label>
                    <select name="supplier_id" id="supplier_id" class="form-select form-select-sm" style="min-width: 200px;" onchange="this.form.submit()">
                        <option value="0">All Suppliers</option>
                        <?php if ($suppliers_list_result && mysqli_num_rows($suppliers_list_result) > 0): ?>
                            <?php while ($sup = mysqli_fetch_assoc($suppliers_list_result)): ?>
                                <option value="<?= $sup['supplier_id'] ?>" <?= $selected_supplier_id == $sup['supplier_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sup['company_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                    <?php if ($selected_supplier_id > 0): ?>
                        <a href="material.php" class="btn btn-sm btn-outline-secondary" title="Clear Filter">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Alert Message -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Table Card -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="rawMaterialsTable" class="table table-hover align-middle mb-0 table-v-align table-bordered" style="font-size: 14px; ">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 60px;">ID</th>
                                <th class="text-center" style="width: 70px;">Image</th>
                                <th>Material</th>
                                <th>Category</th>
                                <th>Supplier</th>
                                <th>Stock</th>
                                <th>Unit</th>
                                <th>Price</th>
                                <th class="text-center">Status</th>
                                <th class="text-end pe-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <!-- ID -->
                                        <td class="ps-3 fw-bold text-secondary">
                                            #<?= str_pad($row['material_id'], 2, '0', STR_PAD_LEFT) ?>
                                        </td>

                                        <!-- Image -->
                                        <td class="text-center">
                                            <?php 
                                                $img_path = !empty($row['image']) && file_exists("../uploads/materials/" . $row['image']) 
                                                    ? "../uploads/materials/" . $row['image'] 
                                                    : "https://via.placeholder.com/50?text=No+Img";
                                            ?>
                                            <img src="<?= htmlspecialchars($img_path) ?>" alt="Material Image" class="rounded border d-block mx-auto" style="width: 45px; height: 45px; object-fit: cover;">
                                        </td>

                                        <!-- Material Name -->
                                        <td>
                                            <span class="fw-semibold text-dark d-block"><?= htmlspecialchars($row['material_name']) ?></span>
                                        </td>

                                        <!-- Category -->
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($row['category_name'] ?? 'N/A') ?></span>
                                        </td>

                                        <!-- Supplier -->
                                        <td>
                                            <i class="bi bi-building text-muted me-1"></i>
                                            <strong><?= htmlspecialchars($row['supplier_name']) ?></strong>
                                        </td>

                                        <!-- Stock / Quantity -->
                                        <td>
                                            <?php 
                                                $qty = floatval($row['quantity']);
                                            ?>
                                            <?php if ($qty <= 5 && $row['status'] === 'Available'): ?>
                                                <span class="fw-bold text-dark" title="Low Stock Warning">
                                                    <?= $qty ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="fw-bold text-dark"><?= $qty ?></span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Unit -->
                                        <td>
                                            <?= htmlspecialchars($row['unit'] ?? '-') ?>
                                        </td>

                                        <!-- Price -->
                                        <td class="text-end fw-bold text-success pe-2">
                                            <?= number_format($row['price'], 2) ?> MMK
                                        </td>

                                        <!-- Status -->
                                        <td class="text-center">
                                            <?php if ($row['status'] === 'Available' && $qty > 0): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">Available</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3">Out of Stock</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Actions -->
                                        <td class="text-end pe-3">
                                            <div class="btn-group gap-1">
                                                <!-- Quick View Button -->
                                                <button type="button" class="btn btn-sm btn-outline-info btn-view-material"
                                                        data-id="<?= $row['material_id'] ?>"
                                                        data-name="<?= htmlspecialchars($row['material_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-supplier="<?= htmlspecialchars($row['supplier_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-category="<?= htmlspecialchars($row['category_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-qty="<?= $row['quantity'] . ' ' . htmlspecialchars($row['unit'] ?? '') ?>"
                                                        data-price="<?= number_format($row['price'], 2) ?> MMK"
                                                        data-status="<?= $row['status'] ?>"
                                                        data-image="<?= htmlspecialchars($img_path, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-desc="<?= htmlspecialchars(preg_replace("/\r|\n/", " ", $row['description'] ?? 'No description available.'), ENT_QUOTES, 'UTF-8') ?>"
                                                        data-date="<?= isset($row['created_at']) ? date('M d, Y', strtotime($row['created_at'])) : '-' ?>"
                                                        title="View Details">
                                                    <i class="bi bi-eye"></i>
                                                </button>

                                                <!-- Status Toggle Form -->
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="material_id" value="<?= $row['material_id'] ?>">
                                                    <input type="hidden" name="current_status" value="<?= $row['status'] ?>">
                                                    <button type="submit" name="toggle_status" class="btn btn-sm <?= $row['status'] === 'Available' ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="Toggle Status">
                                                        <i class="bi <?= $row['status'] === 'Available' ? 'bi-arrow-repeat' : 'bi-check-circle' ?>"></i>
                                                    </button>
                                                </form>

                                                <!-- Delete Form -->
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-danger btn-delete-material" 
                                                        data-id="<?= $row['material_id'] ?>" 
                                                        data-name="<?= htmlspecialchars($row['material_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                        title="Delete Material">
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

    <!-- Quick View Material Modal -->
    <div class="modal fade" id="viewMaterialModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalMaterialName">Material Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="text-center mb-3">
                        <img id="modalMaterialImg" src="" alt="Material Image" class="img-fluid rounded border mb-2" style="max-height: 180px; width: 100%; object-fit: cover;">
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <small class="text-muted d-block">Supplier</small>
                            <span id="modalSupplier" class="fw-bold text-dark"></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Category</small>
                            <span id="modalCategory" class="badge bg-light text-dark border"></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Stock / Qty</small>
                            <span id="modalQty" class="fw-bold text-primary"></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Price</small>
                            <span id="modalPrice" class="fw-bold text-success"></span>
                        </div>
                        <div class="col-12">
                            <small class="text-muted d-block">Status</small>
                            <span id="modalStatus"></span>
                        </div>
                        <div class="col-12">
                            <small class="text-muted d-block">Description</small>
                            <p id="modalDesc" class="text-secondary small bg-light p-2 rounded mb-0"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Material Modal -->
    <div class="modal fade" id="deleteMaterialModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-exclamation-circle text-danger display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Delete Raw Material?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to delete <strong id="delete_material_name"></strong>? Action cannot be undone.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="material_id" id="delete_material_id">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete_material" class="btn btn-sm btn-danger px-3">Delete</button>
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
        $('#rawMaterialsTable').DataTable({
            pageLength: 10,
            responsive: true,
            autoWidth: false,
            order: [[0, 'asc']],
            columnDefs: [
                { targets: [1, 8], className: 'text-center' }, // Image, Status
                { targets: [5, 7, 9], className: 'text-end' }    // Stock, Price, Actions
            ]
        });

        // View Material Details Modal Trigger
        $('.btn-view-material').on('click', function() {
            var name = $(this).data('name');
            var supplier = $(this).data('supplier');
            var category = $(this).data('category');
            var qty = $(this).data('qty');
            var price = $(this).data('price');
            var status = $(this).data('status');
            var image = $(this).data('image');
            var desc = $(this).data('desc');

            $('#modalMaterialName').text(name);
            $('#modalSupplier').text(supplier);
            $('#modalCategory').text(category);
            $('#modalQty').text(qty);
            $('#modalPrice').text(price);
            $('#modalDesc').text(desc);
            $('#modalMaterialImg').attr('src', image);

            var statusBadge = (status === 'Available') 
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">Available</span>'
                : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3">Out of Stock</span>';
            
            $('#modalStatus').html(statusBadge);

            $('#viewMaterialModal').modal('show');
        });

        // Raw Material Delete Modal Trigger
        $('.btn-delete-material').on('click', function() {
            var materialId = $(this).data('id');
            var materialName = $(this).data('name');

            $('#delete_material_id').val(materialId);
            $('#delete_material_name').text(materialName);

            $('#deleteMaterialModal').modal('show');
        });
    });
    </script>

</body>
</html>