<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

// Session Check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if (!isset($_SESSION['role_name']) || strtolower($_SESSION['role_name']) !== 'artisan') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$artisan_q = mysqli_query($conn, "SELECT artisan_id FROM artisan_profiles WHERE user_id = $user_id LIMIT 1");
$artisan_id = mysqli_fetch_assoc($artisan_q)['artisan_id'] ?? 0;

$supplier_filter = isset($_GET['supplier_id']) ? intval($_GET['supplier_id']) : 0;

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $material_id = intval($_POST['material_id']);
    $quantity    = floatval($_POST['quantity']);
    $message     = mysqli_real_escape_string($conn, trim($_POST['message']));

    if ($material_id > 0 && $quantity > 0) {
        // ၁။ Raw Material Table ထဲမှ လက်ရှိ Stock ပမာဏကို စစ်ဆေးခြင်း
        $stock_q = mysqli_query($conn, "SELECT quantity, material_name, unit FROM raw_materials WHERE material_id = $material_id LIMIT 1");
        $stock_row = mysqli_fetch_assoc($stock_q);

        if (!$stock_row) {
            $err = "Invalid raw material selected.";
        } else {
            $available_stock = floatval($stock_row['quantity']);
            $material_name   = $stock_row['material_name'];
            $unit            = $stock_row['unit'];

            // ၂။ တောင်းဆိုသော Quantity က လက်ကျန် Stock ထက် များနေပါက တားဆီးခြင်း
            if ($quantity > $available_stock) {
                $err = "Requested quantity ({$quantity} {$unit}) exceeds available stock ({$available_stock} {$unit}) for " . htmlspecialchars($material_name) . ".";
            } else {
                // ၃။ Stock လုံလောက်ပါက Request ထည့်သွင်းခြင်း
                $stmt = $conn->prepare("INSERT INTO material_requests (artisan_id, material_id, quantity, message, status) VALUES (?, ?, ?, ?, 'Pending')");
                $stmt->bind_param("iids", $artisan_id, $material_id, $quantity, $message);
                
                if ($stmt->execute()) {
                    // Get supplier user_id to notify supplier
                    $sup_q = mysqli_query($conn, "SELECT sp.user_id FROM raw_materials rm JOIN supplier_profiles sp ON rm.supplier_id = sp.supplier_id WHERE rm.material_id = $material_id");
                    if ($sup_row = mysqli_fetch_assoc($sup_q)) {
                        $sup_user_id = $sup_row['user_id'];
                        $notif_msg = "You received a new material request for quantity: $quantity.";
                        mysqli_query($conn, "INSERT INTO notifications (user_id, title, message) VALUES ($sup_user_id, 'New Material Request', '$notif_msg')");
                    }

                    header("Location: material_requests.php?success=1");
                    exit();
                } else {
                    $err = "Failed to submit material request.";
                }
            }
        }
    } else {
        $err = "Please select a valid material and quantity.";
    }
}

// Fetch Materials (Filter by supplier if selected)
$where_clause = $supplier_filter > 0 ? "WHERE rm.supplier_id = $supplier_filter AND rm.status = 'Available'" : "WHERE rm.status = 'Available'";
$materials_query = "SELECT rm.*, sp.company_name FROM raw_materials rm JOIN supplier_profiles sp ON rm.supplier_id = sp.supplier_id $where_clause ORDER BY rm.material_name ASC";
$materials = mysqli_query($conn, $materials_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Material Request | Artisan Hub</title>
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
        .profile-card { background: white; border-radius: 12px; padding: 25px; border: 1px solid #e5e5e5; }
        .card-box { background: white; border-radius: 12px; padding: 25px; border: 1px solid #e5e5e5; max-width: 700px; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h4 class="fw-bold mb-4">Request Raw Materials</h4>

        <?php if($err): ?><div class="alert alert-danger"><?= $err; ?></div><?php endif; ?>

        <div class="card-box">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Select Raw Material</label>
                    <select name="material_id" class="form-select" required>
                        <option value="">-- Select Material --</option>
                        <?php while($m = mysqli_fetch_assoc($materials)): ?>
                            <option value="<?= $m['material_id']; ?>">
                                <?= htmlspecialchars($m['material_name']); ?> (Supplier: <?= htmlspecialchars($m['company_name']); ?>) - <?= number_format($m['price']); ?> MMK / <?= $m['unit']; ?> [Stock: <?= (float)$m['quantity']; ?> <?= $m['unit']; ?>]
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Requested Quantity</label>
                    <input type="number" step="0.01" name="quantity" class="form-control" placeholder="e.g. 10.5" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Message / Special Instructions for Supplier</label>
                    <textarea name="message" class="form-control" rows="4" placeholder="Mention urgency, delivery details or custom requests..."></textarea>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <a href="material_requests.php" class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn text-white px-4" style="background: #6f4e37;">Send Request</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>