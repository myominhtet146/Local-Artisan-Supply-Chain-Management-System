<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

// 1. Session & Role Check (Artisan Only)
if (!isset($_SESSION['user_id']) || ($_SESSION['role_name'] ?? '') !== 'Artisan') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Fetch Artisan ID from artisan_profiles
$artisan_q = mysqli_query($conn, "
    SELECT ap.artisan_id, u.full_name 
    FROM artisan_profiles ap 
    JOIN users u ON ap.user_id = u.user_id 
    WHERE ap.user_id = $user_id 
    LIMIT 1
");
$artisan_data = mysqli_fetch_assoc($artisan_q);
$artisan_id = (int)($artisan_data['artisan_id'] ?? 0);
$artisan_name = $artisan_data['full_name'] ?? 'An Artisan';

$message = '';
$error = '';

// 2. Handle New Material Request Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $material_id = (int)($_POST['material_id'] ?? 0);
    $quantity = (float)($_POST['quantity'] ?? 0);
    $notes = mysqli_real_escape_string($conn, trim($_POST['notes'] ?? ''));

    if ($material_id <= 0 || $quantity <= 0) {
        $error = "Please select a valid material and enter a positive quantity.";
    } else {
        // A. raw_materials Table ထဲမှ လက်ကျန် Quantity ကို စစ်ဆေးခြင်း
        $stock_check_q = mysqli_query($conn, "SELECT quantity, material_name, unit FROM raw_materials WHERE material_id = $material_id LIMIT 1");
        $stock_data = mysqli_fetch_assoc($stock_check_q);

        if (!$stock_data) {
            $error = "Selected material does not exist.";
        } else {
            $available_stock = (float)$stock_data['quantity'];
            $mat_name = $stock_data['material_name'];
            $unit = $stock_data['unit'];

            // B. တောင်းဆိုသည့် Quantity က လက်ကျန်ထက် များနေပါက Error ပြမည်
            if ($quantity > $available_stock) {
                $error = "Requested quantity ({$quantity} {$unit}) exceeds available stock ({$available_stock} {$unit}) for {$mat_name}.";
            } else {
                // C. လက်ကျန် လုံလောက်ပါက Request ထည့်သွင်းမည်
                $insert_sql = "
                    INSERT INTO material_requests (artisan_id, material_id, quantity, message, status, request_date) 
                    VALUES ($artisan_id, $material_id, $quantity, '$notes', 'Pending', NOW())
                ";

                if (mysqli_query($conn, $insert_sql)) {
                    $request_id = mysqli_insert_id($conn);

                    // Fetch Supplier ID to send Notification
                    $supp_q = mysqli_query($conn, "
                        SELECT sp.user_id 
                        FROM raw_materials rm
                        JOIN supplier_profiles sp ON rm.supplier_id = sp.supplier_id
                        WHERE rm.material_id = $material_id
                        LIMIT 1
                    ");

                    if ($supp_data = mysqli_fetch_assoc($supp_q)) {
                        $supplier_user_id = (int)$supp_data['user_id'];
                        $noti_msg = mysqli_real_escape_string($conn, "New material request #{$request_id} received for {$mat_name}.");
                        
                        mysqli_query($conn, "
                            INSERT INTO notifications (user_id, message, is_read, created_at) 
                            VALUES ($supplier_user_id, '$noti_msg', FALSE, NOW())
                        ");
                    }

                    $message = "Material request #{$request_id} submitted successfully!";
                } else {
                    $error = "Failed to submit request: " . mysqli_error($conn);
                }
            }
        }
    }
}

// 3. Fetch Available Materials for Request Form Dropdown
$materials = mysqli_query($conn, "
    SELECT rm.material_id, rm.material_name, rm.quantity AS stock_qty, rm.unit, u.full_name AS supplier_name 
    FROM raw_materials rm
    JOIN supplier_profiles sp ON rm.supplier_id = sp.supplier_id
    JOIN users u ON sp.user_id = u.user_id
    ORDER BY rm.material_name ASC
");

// 4. Fetch Existing Material Requests submitted by this Artisan
$requests = mysqli_query($conn, "
    SELECT mr.*, 
           rm.material_name, 
           rm.unit,
           u.full_name AS supplier_name
    FROM material_requests mr
    JOIN raw_materials rm ON mr.material_id = rm.material_id
    JOIN supplier_profiles sp ON rm.supplier_id = sp.supplier_id
    JOIN users u ON sp.user_id = u.user_id
    WHERE mr.artisan_id = $artisan_id
    ORDER BY mr.request_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Material Requests | Artisan Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- DataTables Bootstrap 5 CSS (head ထဲတွင် ထည့်ပါ) -->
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
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h3 class="fw-bold mb-4">Request Raw Materials</h3>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- New Request Form -->
        <div class="dashboard-card">
            <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle me-2"></i>New Material Request</h5>
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Select Material</label>
                        <select name="material_id" class="form-select" required>
                            <option value="">-- Choose Material --</option>
                            <?php if ($materials && mysqli_num_rows($materials) > 0): ?>
                                <?php while ($m = mysqli_fetch_assoc($materials)): ?>
                                    <option value="<?= $m['material_id'] ?>">
                                        <?= htmlspecialchars($m['material_name']) ?> - Available Stock: <?= (float)$m['stock_qty'] ?> <?= htmlspecialchars($m['unit']) ?> (Supplier: <?= htmlspecialchars($m['supplier_name']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Quantity</label>
                        <input type="number" step="0.01" name="quantity" class="form-control" placeholder="e.g. 10.5" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Notes / Remarks (Optional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Specify any details or urgency..."></textarea>
                    </div>

                    <div class="col-12 text-end">
                        <button type="submit" name="submit_request" class="btn btn-primary px-4">
                            <i class="bi bi-send me-1"></i> Submit Request
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Material Requests History Table -->
        <div class="dashboard-card mt-2">
            <h5 class="fw-bold mb-3"><i class="bi bi-clock-history me-2"></i>My Requests History</h5>
            <div class="table-responsive">
                <!-- DataTables အတွက် id="requestsTable" ထည့်သွင်းထားပါသည် -->
                <table id="requestsTable" class="table align-middle mb-0 display table-bordered" style="width:100%">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Material Name</th>
                            <th class="text-start">Quantity</th>
                            <th>Unit</th>
                            <th>Supplier</th>
                            <th>Status</th>
                            <th>Date Requested</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($requests && mysqli_num_rows($requests) > 0): ?>
                            <?php while ($r = mysqli_fetch_assoc($requests)): ?>
                                <tr>
                                    <td>#<?= $r['request_id'] ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($r['material_name']) ?></td>
                                    <td class="text-start"><?= (float)$r['quantity'] ?></td>
                                    <td><?= htmlspecialchars($r['unit'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($r['supplier_name']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= match($r['status']) {
                                            'Pending'   => 'warning text-dark',
                                            'Approved'  => 'info text-dark',
                                            'Delivered' => 'success',
                                            'Rejected'  => 'danger',
                                            default     => 'secondary'
                                        } ?>">
                                            <?= htmlspecialchars($r['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small">
                                        <?= date('M d, Y - h:i A', strtotime($r['created_at'] ?? 'now')) ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <!-- Column ၇ ခုဖြစ်သွားသည့်အတွက် colspan="7" သို့ ပြောင်းထားသည် -->
                                <td colspan="7" class="text-center text-muted py-4">No material requests found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Scripts (jQuery, Bootstrap JS, DataTables) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <!-- DataTables Initialization Script -->
    <script>
        $(document).ready(function() {
            $('#requestsTable').DataTable({
                "order": [[ 0, "desc" ]], // ID အလိုက် အသစ်ဆုံးကို အပေါ်မှာပြရန်
                "pageLength": 10,
                "language": {
                    "emptyTable": "No material requests found."
                }
            });
        });
    </script>
</body>
</html>