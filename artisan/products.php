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
$msg = '';
$err = '';

// Get Artisan ID
$artisan_q = mysqli_query($conn, "SELECT artisan_id FROM artisan_profiles WHERE user_id = $user_id LIMIT 1");
$artisan_data = mysqli_fetch_assoc($artisan_q);
$artisan_id = $artisan_data['artisan_id'] ?? 0;

// Handle Actions (Add / Edit / Toggle / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. ADD PRODUCT
    if (isset($_POST['action']) && $_POST['action'] === 'add_product') {
        $p_name = mysqli_real_escape_string($conn, trim($_POST['product_name']));
        $cat_id = intval($_POST['category_id']);
        $price  = floatval($_POST['price']);
        $qty    = intval($_POST['quantity']);
        $desc   = mysqli_real_escape_string($conn, trim($_POST['description']));

        $img = 'default.jpg';
        if (!empty($_FILES['image']['name'])) {
            $upload_dir = "../uploads/products/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $img = time() . '_' . basename($_FILES['image']['name']);
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $img)) {
                $err = "Failed to upload product image.";
            }
        }

        if (empty($err)) {
            $insert_sql = "INSERT INTO products (artisan_id, category_id, product_name, description, price, stock, image, status) 
                           VALUES ($artisan_id, $cat_id, '$p_name', '$desc', $price, $qty, '$img', 'Available')";
            
            if (mysqli_query($conn, $insert_sql)) {
                $msg = "Product added successfully!";
            } else {
                $err = "Failed to add product: " . mysqli_error($conn);
            }
        }
    }

    // 2. EDIT PRODUCT
    if (isset($_POST['action']) && $_POST['action'] === 'edit_product') {
        $p_id   = intval($_POST['product_id']);
        $p_name = mysqli_real_escape_string($conn, trim($_POST['product_name']));
        $cat_id = intval($_POST['category_id']);
        $price  = floatval($_POST['price']);
        $qty    = intval($_POST['quantity']);
        $desc   = mysqli_real_escape_string($conn, trim($_POST['description']));

        $img_update = "";
        if (!empty($_FILES['image']['name'])) {
            $upload_dir = "../uploads/products/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $img = time() . '_' . basename($_FILES['image']['name']);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $img)) {
                $img_update = ", image = '$img'";
            } else {
                $err = "Failed to upload new product image.";
            }
        }

        if (empty($err)) {
            $update_sql = "UPDATE products 
                           SET product_name = '$p_name', category_id = $cat_id, price = $price, stock = $qty, description = '$desc' $img_update 
                           WHERE product_id = $p_id AND artisan_id = $artisan_id";
            
            if (mysqli_query($conn, $update_sql)) {
                $msg = "Product updated successfully!";
            } else {
                $err = "Failed to update product: " . mysqli_error($conn);
            }
        }
    }

    // 3. TOGGLE STATUS (Fixed status comparison logic)
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
        $p_id = intval($_POST['product_id']);
        $curr = $_POST['current_status'];
        
        // Toggle between Available & Unavailable
        $new_st = (strtolower($curr) === 'available') ? 'Unavailable' : 'Available';
        
        if (mysqli_query($conn, "UPDATE products SET status = '$new_st' WHERE product_id = $p_id AND artisan_id = $artisan_id")) {
            $msg = "Product status updated successfully!";
        } else {
            $err = "Failed to update status: " . mysqli_error($conn);
        }
    }

    // 4. DELETE PRODUCT
    if (isset($_POST['action']) && $_POST['action'] === 'delete_product') {
        $p_id = intval($_POST['product_id']);
        if (mysqli_query($conn, "DELETE FROM products WHERE product_id = $p_id AND artisan_id = $artisan_id")) {
            $msg = "Product deleted successfully!";
        } else {
            $err = "Failed to delete product.";
        }
    }
}

// Fetch All Craft Categories for Modal Dropdowns
$categories_res = mysqli_query($conn, "SELECT category_id, category_name FROM craft_categories ORDER BY category_name ASC");
$categories = [];
while ($cat = mysqli_fetch_assoc($categories_res)) {
    $categories[] = $cat;
}

// Fetch Only Current Artisan's Products
$products = mysqli_query($conn, "
    SELECT p.*, c.category_name 
    FROM products p 
    LEFT JOIN craft_categories c ON p.category_id = c.category_id 
    WHERE p.artisan_id = $artisan_id 
    ORDER BY p.product_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Products | Artisan Hub</title>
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
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 22px; }
        /* DataTables Custom Styling */
        .dataTables_wrapper .dataTables_paginate .paginate_button.active .page-link {
            background-color: #6f4e37 !important;
            border-color: #6f4e37 !important;
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold m-0">Product List</h4>
            <button class="btn text-white" style="background: #6f4e37;" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="bi bi-plus-lg me-1"></i> Add Product
            </button>
        </div>

        <?php if($msg): ?><div class="alert alert-success alert-dismissible fade show"><?= $msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
        <?php if($err): ?><div class="alert alert-danger alert-dismissible fade show"><?= $err; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

        <div class="dashboard-card">
            <div class="table-responsive">
                <table id="productsTable" class="table table-hover align-middle mb-0 table-bordered" style="font-size: 15px; width:100%;">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th class="text-start">Image</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th class="text-start">Stock</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($products) > 0): ?>
                            <?php $i = 1; while($row = mysqli_fetch_assoc($products)): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td  class="text-start">
                                    <img src="../uploads/products/<?= htmlspecialchars($row['image']); ?>" width="45" height="45" class="rounded object-fit-cover" alt="Product Image" onerror="this.src='https://via.placeholder.com/45?text=No+Img'">
                                </td>
                                <td class="fw-semibold"><?= htmlspecialchars($row['product_name']); ?></td>
                                <td><?= htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?= number_format($row['price']); ?> MMK</td>
                                <td class="text-start"><?= $row['stock']; ?></td>
                                <td>
                                    <span class="badge bg-<?= strtolower($row['status']) === 'available' ? 'success' : 'secondary'; ?>">
                                        <?= ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <!-- Toggle Status Form -->
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="product_id" value="<?= $row['product_id']; ?>">
                                        <input type="hidden" name="current_status" value="<?= $row['status']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Status">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    </form>

                                    <!-- Edit Button -->
                                    <button class="btn btn-sm btn-outline-primary" title="Edit Product" onclick='openEditModal(<?= json_encode($row); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <!-- Delete Button (Trigger Custom Modal) -->
                                    <button class="btn btn-sm btn-outline-danger" title="Delete Product" onclick="openDeleteModal(<?= $row['product_id']; ?>, '<?= htmlspecialchars(addslashes($row['product_name'])); ?>')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" enctype="multipart/form-data" class="modal-content">
                <div class="modal-header text-white" style="background: #6f4e37;">
                    <h5 class="modal-title fs-6 fw-bold">Add New Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_product">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Product Name</label>
                        <input type="text" name="product_name" id="add_product_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category_id" id="edit_category_id" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['category_id']; ?>">
                                    <?= htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Price (MMK)</label>
                            <input type="number" name="price" step="0.01" class="form-control" min="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Stock Quantity</label>
                            <input type="number" name="quantity" class="form-control" min="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" id="add_description" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Product Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white" style="background: #6f4e37;">Save Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal fade" id="editProductModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" enctype="multipart/form-data" class="modal-content">
                <div class="modal-header text-white" style="background: #6f4e37;">
                    <h5 class="modal-title fs-6 fw-bold">Edit Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_product">
                    <input type="hidden" name="product_id" id="edit_product_id">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Product Name</label>
                        <input type="text" name="product_name" id="edit_product_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category_id" id="edit_category_id" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['category_id']; ?>">
                                    <?= htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Price (MMK)</label>
                            <input type="number" name="price" id="edit_price" step="0.01" class="form-control" min="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Stock Quantity</label>
                            <input type="number" name="quantity" id="edit_quantity" class="form-control" min="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Product Image <small class="text-muted">(Leave empty to keep current image)</small></label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white" style="background: #6f4e37;">Update Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Custom Delete Product Modal -->
    <div class="modal fade" id="deleteProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-exclamation-circle text-danger display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Delete Product?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to delete <strong id="delete_product_name"></strong>? Action cannot be undone.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="delete_product">
                        <input type="hidden" name="product_id" id="delete_product_id">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-sm btn-danger px-3">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
        // Generic function for AI Generation
        function generateAIDescription(nameInputId, categorySelectId, textareaId, btnId) {
    let productNameEl = document.getElementById(nameInputId);
    let categorySelectEl = document.getElementById(categorySelectId);
    let textareaEl = document.getElementById(textareaId);
    let btnEl = document.getElementById(btnId);

    // 1. Input Element များ တကယ်ရှိမရှိ အရင်စစ်ဆေးခြင်း
    if (!productNameEl || !textareaEl || !btnEl) {
        console.error("One or more HTML elements were not found.");
        return;
    }

    let productName = productNameEl.value.trim();
    if (!productName) {
        alert('Please enter a Product Name first!');
        return;
    }

    // 2. Category Select Null ဖြစ်မဖြစ် အရင်စစ်ပြီးမှ Text ယူခြင်း
    let categoryName = '';
    if (categorySelectEl && categorySelectEl.selectedIndex !== -1) {
        categoryName = categorySelectEl.options[categorySelectEl.selectedIndex]?.text || '';
    }

    // Button UI state change
    let originalBtnText = btnEl.innerHTML;
    btnEl.innerHTML = '⏳ Generating...';
    btnEl.disabled = true;

    let formData = new FormData();
    formData.append('product_name', productName);
    formData.append('category_name', categoryName);

    fetch('generate_description.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            textareaEl.value = data.description;
        } else {
            alert(data.error || 'Failed to generate description.');
        }
    })
    .catch(err => {
        console.error(err);
        alert('Error connecting to AI service.');
    })
    .finally(() => {
        btnEl.innerHTML = originalBtnText;
        btnEl.disabled = false;
    });
}

        // 1. Add Product AI Button Event
        document.getElementById('btn-generate-add').addEventListener('click', function() {
            generateAIDescription('add_product_name', 'add_category_id', 'add_description', 'btn-generate-add');
        });

        // 2. Edit Product AI Button Event
        document.getElementById('btn-generate-edit').addEventListener('click', function() {
            generateAIDescription('edit_product_name', 'edit_category_id', 'edit_description', 'btn-generate-edit');
        });

        $(document).ready(function() {
            // DataTables Initialization
            $('#productsTable').DataTable({
                "pageLength": 10,
                "ordering": true,
                "responsive": true
            });
        });

        // Open Edit Modal & Populate Data
        function openEditModal(data) {
            document.getElementById('edit_product_id').value = data.product_id;
            document.getElementById('edit_product_name').value = data.product_name;
            document.getElementById('edit_category_id').value = data.category_id;
            document.getElementById('edit_price').value = data.price;
            document.getElementById('edit_quantity').value = data.stock;
            document.getElementById('edit_description').value = data.description || '';

            var editModal = new bootstrap.Modal(document.getElementById('editProductModal'));
            editModal.show();
        }

        // Open Delete Modal & Populate Product Name/ID
        function openDeleteModal(productId, productName) {
            document.getElementById('delete_product_id').value = productId;
            document.getElementById('delete_product_name').innerText = productName;

            var deleteModal = new bootstrap.Modal(document.getElementById('deleteProductModal'));
            deleteModal.show();
        }
    </script>
</body>
</html>