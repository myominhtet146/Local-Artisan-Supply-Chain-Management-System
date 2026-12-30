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

$message = '';
$error = '';

// Create uploads directory if it doesn't exist
$upload_dir = __DIR__ . '/../uploads/categories/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Function to handle Image Upload
function uploadCategoryImage($file, $target_dir) {
    if (isset($file) && $file['error'] === UPLOAD_ERR_OK) {
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (in_array($file_ext, $allowed_ext)) {
            if ($file['size'] <= 2 * 1024 * 1024) { // 2MB Limit
                $new_filename = uniqid('cat_', true) . '.' . $file_ext;
                $target_file = $target_dir . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    return $new_filename;
                }
            }
        }
    }
    return null;
}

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

// ---------------------- ADD CATEGORY ----------------------
if (isset($_POST['save'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['category_name']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $image_name = NULL;

    // Check duplicate category name
    $check = mysqli_query($conn, "SELECT category_id FROM craft_categories WHERE category_name = '$name'");
    if ($check && mysqli_num_rows($check) > 0) {
        $error = "Category name already exists!";
    } elseif (!$check) {
        $error = "Database Query Error: " . mysqli_error($conn);
    } else {
        // Upload Image if selected
        if (!empty($_FILES['category_image']['name'])) {
            $uploaded = uploadCategoryImage($_FILES['category_image'], $upload_dir);
            if ($uploaded) {
                $image_name = $uploaded;
            } else {
                $error = "Failed to upload image. Allowed formats: JPG, JPEG, PNG, WEBP, GIF (Max 2MB).";
            }
        }

        if (empty($error)) {
            $sql = "INSERT INTO craft_categories (category_name, description, image, created_at) 
                    VALUES ('$name', '$description', " . ($image_name ? "'$image_name'" : "NULL") . ", NOW())";
            if (mysqli_query($conn, $sql)) {
                $message = "New category added successfully!";
            } else {
                $error = "Error adding category: " . mysqli_error($conn);
            }
        }
    }
}

// ---------------------- UPDATE CATEGORY ----------------------
if (isset($_POST['update'])) {
    $id = intval($_POST['category_id']);
    $name = mysqli_real_escape_string($conn, trim($_POST['category_name']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $old_image = mysqli_real_escape_string($conn, trim($_POST['old_image']));
    $image_name = $old_image;

    // Check duplicate name excluding current record
    $check = mysqli_query($conn, "SELECT category_id FROM craft_categories WHERE category_name = '$name' AND category_id != $id");
    if ($check && mysqli_num_rows($check) > 0) {
        $error = "Category name already exists!";
    } elseif (!$check) {
        $error = "Database Query Error: " . mysqli_error($conn);
    } else {
        // Upload new image if provided
        if (!empty($_FILES['category_image']['name'])) {
            $uploaded = uploadCategoryImage($_FILES['category_image'], $upload_dir);
            if ($uploaded) {
                $image_name = $uploaded;
                // Delete old image file if exists
                if (!empty($old_image) && file_exists($upload_dir . $old_image)) {
                    unlink($upload_dir . $old_image);
                }
            } else {
                $error = "Failed to upload image. Allowed formats: JPG, JPEG, PNG, WEBP, GIF (Max 2MB).";
            }
        }

        if (empty($error)) {
            $image_value = $image_name ? "'$image_name'" : "NULL";
            $sql = "UPDATE craft_categories 
                    SET category_name = '$name', description = '$description', image = $image_value 
                    WHERE category_id = $id";
            if (mysqli_query($conn, $sql)) {
                $message = "Category updated successfully!";
            } else {
                $error = "Error updating category: " . mysqli_error($conn);
            }
        }
    }
}

// ---------------------- DELETE CATEGORY ----------------------
if (isset($_POST['delete'])) {
    $category_id = intval($_POST['category_id']);

    // Get image name before deleting record
    $res = mysqli_query($conn, "SELECT image FROM craft_categories WHERE category_id = $category_id");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        if (!empty($row['image']) && file_exists($upload_dir . $row['image'])) {
            unlink($upload_dir . $row['image']);
        }
    }

    $sql = "DELETE FROM craft_categories WHERE category_id = $category_id";
    if (mysqli_query($conn, $sql)) {
        $message = "Category deleted successfully!";
    } else {
        $error = "Error deleting category: " . mysqli_error($conn);
    }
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
            <a href="categories.php" class="active"><i class="bi bi-tags"></i> Craft Categories</a>
            <a href="products.php"><i class="bi bi-box-seam"></i> Products</a>
            <a href="materials.php"><i class="bi bi-layers"></i>Raw Materials</a>
            <a href="orders.php"><i class="bi bi-cart3"></i> Orders</a>

            <div class="menu-title">Requests</div>
            <a href="requests.php"><i class="bi bi-clipboard-check"></i>Material Requests</a>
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

    <!-- Main Content Layout -->
    <div class="main-content" style="margin-left: 250px; padding: 28px;">
        
        <!-- Topbar Header -->
        <!-- <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-list mobile-menu" id="toggleSidebar"></i>
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="globalSearchInput" placeholder="Search categories...">
                </div>
            </div>

            <div class="topbar-right">
                <div class="notification">
                    <i class="bi bi-bell"></i>
                    <span class="notification-badge">3</span>
                </div>
                <div class="admin-profile">
                    <div class="admin-avatar">A</div>
                    <div class="admin-name d-none d-sm-block">System Admin</div>
                </div>
            </div>
        </header> -->
            
            <!-- Alert Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Title & Top Add Button -->
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h1 class="page-title fw-bold">Craft Categories Management</h1>
                    <div class="page-subtitle">Organize, edit, and create craft product categories.</div>
                </div>
                <button class="btn text-white px-3 fw-medium" style="background: #6f4e37;" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                    <i class="bi bi-folder-plus me-1"></i> Add New Category
                </button>
            </div>

            <!-- Quick Stats Row -->
            <div class="row g-3 mb-4">
                <div class="col-xl-4 col-sm-6">
                    <?php
                        $res = mysqli_query($conn, "SELECT COUNT(*) as cat_count FROM craft_categories");
                        $catCount = ($res && $row = mysqli_fetch_assoc($res)) ? $row['cat_count'] : 0;
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon icon-brown"><i class="bi bi-tags-fill"></i></div>
                        <div class="stat-title">Total Categories</div>
                        <div class="stat-value"><?php echo $catCount; ?></div>
                    </div>
                </div>
                <!-- <div class="col-xl-4 col-sm-6">
                    <?php
                        $res = mysqli_query($conn, "SELECT COUNT(*) as prod_count FROM products");
                        $prodCount = ($res && $row = mysqli_fetch_assoc($res)) ? $row['prod_count'] : 0;
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon icon-gold"><i class="bi bi-box-seam-fill"></i></div>
                        <div class="stat-title">Total Craft Products</div>
                        <div class="stat-value"><?php echo $prodCount; ?></div>
                    </div>
                </div> -->
                <div class="col-xl-4 col-sm-6">
                    <?php
                        $res = mysqli_query($conn, "SELECT COUNT(DISTINCT category_id) as active_cat FROM products");
                        $activeCatCount = ($res && $row = mysqli_fetch_assoc($res)) ? $row['active_cat'] : 0;
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon icon-green"><i class="bi bi-check-circle-fill"></i></div>
                        <div class="stat-title">Active In-Use Categories</div>
                        <div class="stat-value"><?php echo $activeCatCount; ?></div>
                    </div>
                </div>
            </div>

            <!-- Main DataTable Card -->
            <div class="dashboard-card">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                    <h5 class="fw-bold mb-0" style="font-size: 16px;">Category List</h5>
                </div>

                <div class="table-responsive">
                    <table id="categoriesTable" class="table table-hover align-middle w-100 table-bordered" style="font-size: 14px;">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th style="width: 70px;">Image</th>
                                <th style="width: 200px;">Category Name</th>
                                <th>Description</th>
                                <th class="text-start" style="width: 150px;">Created At</th>
                                <th style="width: 100px;" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                                $sql = "SELECT * FROM craft_categories ORDER BY category_id DESC";
                                $res = mysqli_query($conn, $sql);
                                $no = 1;
                                if ($res && mysqli_num_rows($res) > 0):
                                    while($data = mysqli_fetch_assoc($res)):
                                        $img_path = (!empty($data['image']) && file_exists('../uploads/categories/' . $data['image'])) 
                                                    ? '../uploads/categories/' . $data['image'] 
                                                    : null;
                            ?> 
                            <tr>
                                <td class="fw-bold text-muted"># <?php echo $no++; ?></td>
                                <td class="text-center">
                                    <?php if ($img_path): ?>
                                        <img src="<?php echo htmlspecialchars($img_path); ?>" alt="Category Image" class="rounded border shadow-sm" style="width: 42px; height: 42px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="rounded bg-light text-secondary d-flex align-items-center justify-content-center mx-auto border" style="width: 42px; height: 42px;">
                                            <i class="bi bi-image text-muted fs-5"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($data['category_name']); ?></span>
                                </td>
                                <td class="text-secondary">
                                    <?php echo htmlspecialchars($data['description'] ?: 'No description provided.'); ?>
                                </td>
                                <td class="text-muted text-start"><?php echo $data['created_at']; ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button class="btn-action btn-action-edit btn-edit-category" 
                                                data-id="<?php echo $data['category_id']; ?>"
                                                data-name="<?php echo htmlspecialchars($data['category_name']); ?>"
                                                data-description="<?php echo htmlspecialchars($data['description'] ?? ''); ?>"
                                                data-image="<?php echo htmlspecialchars($data['image'] ?? ''); ?>"
                                                data-image-path="<?php echo $img_path ? htmlspecialchars($img_path) : ''; ?>"
                                                title="Edit Category">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn-action btn-action-delete btn-delete-category" 
                                                data-id="<?php echo $data['category_id']; ?>" 
                                                data-name="<?php echo htmlspecialchars($data['category_name']); ?>" 
                                                title="Delete Category">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                    endwhile;
                                endif; 
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
    </div>

    <!-- ================= MODALS ================= -->

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header text-white" style="background: #6f4e37;">
                    <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-folder-plus me-2"></i>Add New Craft Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Category Name</label>
                            <input type="text" name="category_name" class="form-control" required placeholder="e.g., Woodworking, Pottery, Weaving">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Enter brief category description..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Category Image</label>
                            <input type="file" name="category_image" class="form-control" accept="image/*">
                            <div class="form-text text-muted">Supported formats: JPG, PNG, WEBP (Max 2MB).</div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save" class="btn btn-sm text-white px-3" style="background: #6f4e37;">Save Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header text-white" style="background: #6f4e37;">
                    <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Craft Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <input type="hidden" name="category_id" id="edit_category_id">
                        <input type="hidden" name="old_image" id="edit_old_image">
                        
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Category Name</label>
                            <input type="text" name="category_name" id="edit_category_name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Change Image (Optional)</label>
                            <input type="file" name="category_image" class="form-control" accept="image/*">
                            <div class="form-text text-muted">Leave empty to keep existing image.</div>
                        </div>

                        <!-- Current Image Preview -->
                        <div class="mb-2" id="edit_image_preview_container" style="display: none;">
                            <label class="form-label small fw-semibold text-muted d-block">Current Image</label>
                            <img id="edit_image_preview" src="" alt="Current Category Image" class="rounded border shadow-sm" style="max-height: 80px; object-fit: cover;">
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update" class="btn btn-sm text-white px-3" style="background: #6f4e37;">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-exclamation-circle text-danger display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Delete Category?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to delete <strong id="delete_category_name"></strong>? Action cannot be undone.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="category_id" id="delete_category_id">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete" class="btn btn-sm btn-danger px-3">Delete</button>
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
            // Sidebar Toggle for Mobile
            $('#toggleSidebar').on('click', function () {
                $('#sidebar').toggleClass('show');
            });

            // Initialize DataTables
            const table = $('#categoriesTable').DataTable({
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                ordering: true,
                responsive: true,
                columnDefs: [
                    { orderable: false, targets: [1, 5] } // Disable sorting on Image and Actions
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search categories...",
                    lengthMenu: "Show _MENU_ entries"
                }
            });

            // Global Header Search Sync
            $('#globalSearchInput').on('keyup', function () {
                table.search(this.value).draw();
            });

            // Open Edit Modal with Data & Image Preview
            $(document).on('click', '.btn-edit-category', function () {
                let id = $(this).data('id');
                let name = $(this).data('name');
                let description = $(this).data('description');
                let image = $(this).data('image');
                let imagePath = $(this).data('image-path');

                $('#edit_category_id').val(id);
                $('#edit_category_name').val(name);
                $('#edit_description').val(description);
                $('#edit_old_image').val(image);

                if (imagePath && imagePath !== '') {
                    $('#edit_image_preview').attr('src', imagePath);
                    $('#edit_image_preview_container').show();
                } else {
                    $('#edit_image_preview_container').hide();
                }

                $('#editCategoryModal').modal('show');
            });

            // Open Delete Modal with Data Populate
            $(document).on('click', '.btn-delete-category', function () {
                let id = $(this).data('id');
                let name = $(this).data('name');

                $('#delete_category_id').val(id);
                $('#delete_category_name').text(name);

                $('#deleteCategoryModal').modal('show');
            });
        });
    </script>
</body>
</html>