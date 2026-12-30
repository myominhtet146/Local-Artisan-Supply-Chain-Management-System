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

// Get supplier_id
$supplier_q = mysqli_query($conn, "SELECT supplier_id FROM supplier_profiles WHERE user_id = $user_id LIMIT 1");
$supplier_id = (int)(mysqli_fetch_assoc($supplier_q)['supplier_id'] ?? 0);

// Delete Logic (raw_materials table)
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    mysqli_query($conn, "DELETE FROM raw_materials WHERE material_id = $del_id AND supplier_id = $supplier_id");
    header("Location: materials.php");
    exit();
}

// Fetch Raw Materials with Craft Category Name
$query_sql = "
    SELECT rm.*, c.category_name 
    FROM raw_materials rm
    LEFT JOIN craft_categories c ON rm.category_id = c.category_id
    WHERE rm.supplier_id = $supplier_id 
    ORDER BY rm.material_id DESC
";
$materials = mysqli_query($conn, $query_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Materials | Supplier Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.css">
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
        .material-img { width: 45px; height: 45px; object-fit: cover; border-radius: 6px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold m-0">My Raw Materials</h3>
            <a href="add_material.php" class="btn btn-primary border-0" style="background:#6f4e37;"><i class="bi bi-plus-lg"></i> Add Material</a>
        </div>

        <div class="dashboard-card">
            <div class="table-responsive">
                <table id="materialsTable" class="table align-middle mb-0 w-100 table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Material Name</th>
                            <th>Category</th>
                            <th class="text-start">Unit</th>
                            <th class="text-start">Price</th>
                            <th class="text-start">Quantity</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                <tbody>
                        <?php if($materials && mysqli_num_rows($materials) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($materials)): ?>
                                <tr>
                                    <td><?= sprintf('#%02d', $row['material_id']) ?></td>
                                    <td>
                                        <?php 
                                            $img_path = !empty($row['image']) ? "../uploads/materials/" . htmlspecialchars($row['image']) : "../uploads/materials/default.png";
                                        ?>
                                        <img src="<?= $img_path; ?>" alt="Material" class="material-img" onerror="this.src='https://via.placeholder.com/45?text=Mat'">
                                    </td>
                                    <td class="fw-bold"><?= htmlspecialchars($row['material_name']) ?></td>
                                    <td><?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?></td>
                                    <td><?= htmlspecialchars($row['unit'] ?? '-') ?></td>
                                    <td class="text-start"><?= number_format((float)$row['price']) ?> MMK</td>
                                    <td class="text-start"><?= htmlspecialchars($row['quantity']) ?></td>
                                    <td>
                                        <?php 
                                            $status_badge = ($row['status'] === 'Available') ? 'bg-success' : 'bg-danger';
                                        ?>
                                        <span class="badge <?= $status_badge; ?>"><?= htmlspecialchars($row['status']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <a href="edit_material.php?id=<?= $row['material_id'] ?>" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
                                        <a href="materials.php?delete_id=<?= $row['material_id'] ?>" onclick="return confirm('Are you sure you want to delete this material?')" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.js"></script>

    <script>
        $(document).ready(function() {
            new DataTable('#materialsTable', {
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50, 100],
                order: [[0, 'asc']], // Default ID အလိုက် အစဉ်လိုက်စီမည်
                columnDefs: [
                    { orderable: false, targets: [1, 8] }, // Image (Index 1) နှင့် Actions (Index 8) ကို Sort လုပ်၍မရအောင် ပိတ်ထားသည်
                    { searchable: false, targets: [1, 8] }  // Image နှင့် Actions ကို Search ရလဒ်တွင် မပါအောင် ပိတ်ထားသည်
                ],
                language: {
                    zeroRecords: "No materials added yet.",
                    emptyTable: "No materials added yet."
                }
            });
        });
    </script>
</body>
</html>