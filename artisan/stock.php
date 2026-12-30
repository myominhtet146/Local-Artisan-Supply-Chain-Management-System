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

// Get Artisan ID safely
$artisan_id = 0;
$artisan_q = mysqli_query($conn, "SELECT artisan_id FROM artisan_profiles WHERE user_id = $user_id LIMIT 1");
if ($artisan_q && $artisan_row = mysqli_fetch_assoc($artisan_q)) {
    $artisan_id = (int)$artisan_row['artisan_id'];
}

// NOTE: If your database column is named 'stock_quantity' or 'qty', change 'stock' below:
$stock_col = 'stock'; // <-- CHANGE THIS to 'stock_quantity' or 'qty' if needed

// Update Quantity Inline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $p_id = intval($_POST['product_id']);
    $new_qty = max(0, intval($_POST['quantity']));

    if ($artisan_id > 0) {
        $update_q = "UPDATE products SET {$stock_col} = $new_qty WHERE product_id = $p_id AND artisan_id = $artisan_id";
        if (mysqli_query($conn, $update_q)) {
            $msg = "Stock quantity updated successfully!";
        } else {
            $err = "Failed to update stock: " . mysqli_error($conn);
        }
    } else {
        $err = "Artisan profile not found.";
    }
}

// Stock Summary Counters
$summary = ['total_items' => 0, 'out_of_stock' => 0, 'low_stock' => 0];
$summary_q = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total_items,
        SUM(CASE WHEN {$stock_col} = 0 THEN 1 ELSE 0 END) as out_of_stock,
        SUM(CASE WHEN {$stock_col} > 0 AND {$stock_col} < 5 THEN 1 ELSE 0 END) as low_stock
    FROM products 
    WHERE artisan_id = $artisan_id
");

if ($summary_q && $fetch_summary = mysqli_fetch_assoc($summary_q)) {
    $summary = $fetch_summary;
}

// Fetch Products
$stocks = mysqli_query($conn, "
    SELECT p.*, c.category_name 
    FROM products p 
    LEFT JOIN craft_categories c ON p.category_id = c.category_id 
    WHERE p.artisan_id = $artisan_id 
    ORDER BY p.{$stock_col} ASC, p.product_name ASC
");

if (!$stocks) {
    // Fallback if category JOIN fails
    $stocks = mysqli_query($conn, "
        SELECT p.*, 'General' as category_name 
        FROM products p 
        WHERE p.artisan_id = $artisan_id 
        ORDER BY p.{$stock_col} ASC, p.product_name ASC
    ");
    if (!$stocks) {
        $err = "Database error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Management | Artisan Hub</title>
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
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 22px; }
        .summary-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 18px; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h4 class="fw-bold mb-4">Stock Management</h4>

        <?php if($msg): ?><div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($msg); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
        <?php if($err): ?><div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($err); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

        <!-- Inventory Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="summary-card d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Total Products</small>
                        <h5 class="fw-bold mb-0"><?= (int)($summary['total_items'] ?? 0); ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-card d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Low Stock (&lt; 5)</small>
                        <h5 class="fw-bold mb-0"><?= (int)($summary['low_stock'] ?? 0); ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-card d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-x-circle fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Out of Stock</small>
                        <h5 class="fw-bold mb-0"><?= (int)($summary['out_of_stock'] ?? 0); ?></h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-bordered" style="font-size: 15px;">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th style="width: 130px;">Stock Qty</th>
                            <th>Status Badge</th>
                            <th class="text-end" style="width: 220px;">Quick Restock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($stocks && mysqli_num_rows($stocks) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($stocks)): 
                                $qty = (int)($row[$stock_col] ?? 0);
                                if ($qty == 0) {
                                    $badge = '<span class="badge bg-danger px-2 py-1">Out of Stock</span>';
                                } elseif ($qty < 5) {
                                    $badge = '<span class="badge bg-warning text-dark px-2 py-1">Low Stock</span>';
                                } else {
                                    $badge = '<span class="badge bg-success px-2 py-1">In Stock</span>';
                                }
                                $img_src = !empty($row['image']) ? '../uploads/products/' . htmlspecialchars($row['image']) : 'https://via.placeholder.com/40?text=Img';
                            ?>
                            <tr>
                                <td>
                                    <img src="<?= $img_src; ?>" width="40" height="40" class="rounded object-fit-cover" alt="Product Image" onerror="this.src='https://via.placeholder.com/40?text=Img'">
                                </td>
                                <td class="fw-bold"><?= htmlspecialchars($row['product_name']); ?></td>
                                <td class="text-muted"><?= htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?= $qty; ?></td>
                                <td><?= $badge; ?></td>
                                <td class="text-end">
                                    <form method="POST" class="d-inline-flex gap-2 justify-content-end align-items-center">
                                        <input type="hidden" name="product_id" value="<?= $row['product_id']; ?>">
                                        <input type="number" name="quantity" value="<?= $qty; ?>" min="0" class="form-control form-control-sm text-center" style="width: 90px;" required>
                                        <button type="submit" name="update_stock" class="btn btn-sm text-white px-3" style="background: #6f4e37;">Update</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No products found in inventory. Add products first to manage stock.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>