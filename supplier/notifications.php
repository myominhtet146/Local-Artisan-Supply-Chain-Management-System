<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Supplier') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id AND is_read = 0");

// Fetch Notifications
$notifs = mysqli_query($conn, "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY notification_id DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications | Supplier Portal</title>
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
        <h3 class="fw-bold mb-4">Notifications</h3>

        <div class="dashboard-card" style="max-width:700px;">
            <ul class="list-group list-group-flush">
                <?php if($notifs && mysqli_num_rows($notifs) > 0): ?>
                    <?php while($n = mysqli_fetch_assoc($notifs)): ?>
                        <li class="list-group-item d-flex align-items-center gap-3 py-3">
                            <i class="bi bi-bell-fill fs-4 text-warning"></i>
                            <div>
                                <div><?= htmlspecialchars($n['message']) ?></div>
                                <small class="text-muted"><?= $n['created_at'] ?></small>
                            </div>
                        </li>
                    <?php endwhile; ?>
                <?php else: ?>
                    <!-- Demo visual notifications matching module spec -->
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <i class="bi bi-bell-fill fs-4 text-warning"></i>
                        <div>🔔 New material request from Mg Mg</div>
                    </li>
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <i class="bi bi-bell-fill fs-4 text-warning"></i>
                        <div>🔔 Ma Ma requested 10L Lacquer</div>
                    </li>
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                        <div>🔔 Request #1001 approved</div>
                    </li>
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <i class="bi bi-truck fs-4 text-info"></i>
                        <div>🔔 Delivery #1002 marked as delivered</div>
                    </li>
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <i class="bi bi-exclamation-triangle-fill fs-4 text-danger"></i>
                        <div>⚠ Bamboo stock is low</div>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</body>
</html>