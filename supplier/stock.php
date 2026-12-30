<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

// Session & Role Check
if (!isset($_SESSION['user_id']) || ($_SESSION['role_name'] ?? '') !== 'Supplier') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$supplier_q = mysqli_query($conn, "SELECT supplier_id FROM supplier_profiles WHERE user_id = $user_id LIMIT 1");
$supplier_id = (int)(mysqli_fetch_assoc($supplier_q)['supplier_id'] ?? 0);

$msg = "";

// Quick Stock/Quantity Adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $mat_id = (int)$_POST['material_id'];
    $new_quantity = (float)$_POST['quantity'];
    
    // Auto update status based on quantity
    $new_status = ($new_quantity > 0) ? 'Available' : 'Out of Stock';

    $update_sql = "UPDATE raw_materials 
                   SET quantity = $new_quantity, 
                       status = '$new_status' 
                   WHERE material_id = $mat_id AND supplier_id = $supplier_id";

    if (mysqli_query($conn, $update_sql)) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?updated=1");
        exit();
    } else {
        $msg = "<div class='alert alert-danger'>Failed to update stock: " . mysqli_error($conn) . "</div>";
    }
}

// Fetch materials ordered by quantity
$stocks = mysqli_query($conn, "SELECT * FROM raw_materials WHERE supplier_id = $supplier_id ORDER BY quantity ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Management | Supplier Portal</title>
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
        .main-content { margin-left: 250px; min-height: 100vh; padding: 28px; }
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 20px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h3 class="fw-bold mb-4">Stock Management</h3>

        <?= $msg ?>
        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Stock level updated successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="dashboard-card">
            <div class="table-responsive">
                <table class="table align-middle mb-0 table-bordered">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Current Stock</th>
                            <th>Unit</th>
                            <th>Status</th>
                            <th>Update Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($stocks && mysqli_num_rows($stocks) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($stocks)): 
                                $qty = (float)$row['quantity'];
                                
                                if ($qty <= 0) {
                                    $badge = '<span class="badge bg-danger"> Out of Stock</span>';
                                } elseif ($qty <= 5) {
                                    $badge = '<span class="badge bg-warning text-dark"> Low Stock</span>';
                                } else {
                                    $badge = '<span class="badge bg-success"> Available</span>';
                                }
                            ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($row['material_name']) ?></td>
                                    <td><?= $qty ?></td>
                                    <td><?= htmlspecialchars($row['unit'] ?? '') ?></td>
                                    <td><?= $badge ?></td>
                                    <td>
                                        <form method="POST" class="d-flex gap-2" style="max-width:220px;">
                                            <input type="hidden" name="material_id" value="<?= $row['material_id'] ?>">
                                            <input type="number" step="0.01" name="quantity" value="<?= $qty ?>" class="form-control form-control-sm" min="0" required>
                                            <button type="submit" name="update_stock" class="btn btn-sm btn-outline-primary">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No materials registered.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>