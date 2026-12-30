<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || ($_SESSION['role_name'] ?? '') !== 'Supplier') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$supplier_q = mysqli_query($conn, "SELECT supplier_id FROM supplier_profiles WHERE user_id = $user_id LIMIT 1");
$supplier_id = (int)(mysqli_fetch_assoc($supplier_q)['supplier_id'] ?? 0);

$msg = "";

if (isset($_POST['save'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['material_name']));
    $category_id = (int)$_POST['category_id'];
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $unit = mysqli_real_escape_string($conn, trim($_POST['unit']));
    $price = (float)$_POST['price'];
    $quantity = (float)$_POST['quantity'];

    // Status logic based on quantity
    $status = ($quantity > 0) ? 'Available' : 'Out of Stock';

    // File Upload Handling
    $image_name = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array(strtolower($ext), $allowed_exts)) {
            $image_name = 'mat_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            
            // Upload directory check
            $upload_dir = __DIR__ . '/../uploads/materials/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
        }
    }

    // Corrected Query matching Schema: 'quantity' column and 'Available' status
    $insert = "INSERT INTO raw_materials (supplier_id, category_id, material_name, description, quantity, unit, price, image, status) 
               VALUES ($supplier_id, $category_id, '$name', '$description', $quantity, '$unit', $price, '$image_name', '$status')";

    if (mysqli_query($conn, $insert)) {
        $msg = "<div class='alert alert-success'>New material added Successfully!";
        header("Location: materials.php?success=1");
        exit();
    } else {
        $msg = "<div class='alert alert-danger'>Failed to add material: " . mysqli_error($conn) . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Material | Supplier Portal</title>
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
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 24px; max-width: 700px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h3 class="fw-bold mb-4">Add New Material</h3>
        <?= $msg ?>

        <div class="dashboard-card">
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label fw-bold">Material Name</label>
                    <input type="text" name="material_name" class="form-control" placeholder="e.g. Silk Thread" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php 
                                $sql = "SELECT * FROM craft_categories ORDER BY category_name ASC";
                                $res = mysqli_query($conn, $sql);
                                while($data = mysqli_fetch_assoc($res)):
                            ?>
                            <option value="<?= $data['category_id'] ?>"><?= htmlspecialchars($data['category_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Unit</label>
                        <input type="text" name="unit" class="form-control" placeholder="kg, pcs, liter" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Price (MMK)</label>
                        <input type="number" step="0.01" name="price" class="form-control" placeholder="25000" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Initial Quantity (Stock)</label>
                        <input type="number" step="0.01" name="quantity" class="form-control" placeholder="100" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Material Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
                <button type="submit" name="save" class="btn btn-primary border-0" style="background:#6f4e37;">+ Add Material</button>
                <a href="materials.php" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>