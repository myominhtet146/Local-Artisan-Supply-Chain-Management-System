<?php
session_start();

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

// Enable error reporting for debugging
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$adminId = $_SESSION['user_id'] ?? 1;

$successMsg = '';
$errorMsg   = '';

// Notification count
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

/* =========================================================
   1. FORM SUBMISSION HANDLERS
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- A. ADMIN PROFILE UPDATE ---
    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');

        // Fetch current profile image
        $stmtImg = $conn->prepare("SELECT profile_image FROM users WHERE user_id = ?");
        $stmtImg->bind_param("i", $adminId);
        $stmtImg->execute();
        $currentImg = $stmtImg->get_result()->fetch_assoc()['profile_image'] ?? 'default.png';
        $stmtImg->close();

        // Handle File Upload
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $imgTmp    = $_FILES['profile_image']['tmp_name'];
            $imgName   = time() . '_' . basename($_FILES['profile_image']['name']);
            $targetDir = "../uploads/";
            
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            if (move_uploaded_file($imgTmp, $targetDir . $imgName)) {
                $currentImg = $imgName;
            }
        }

        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, profile_image = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $fullName, $email, $phone, $currentImg, $adminId);
        if ($stmt->execute()) {
            $successMsg = "Admin profile updated successfully!";
        } else {
            $errorMsg = "Failed to update profile.";
        }
        $stmt->close();
    }

    // --- B. CHANGE PASSWORD ---
    elseif ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if ($newPass !== $confirmPass) {
            $errorMsg = "New password and Confirm password do not match!";
        } else {
            $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $adminId);
            $stmt->execute();
            $userRow = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($userRow && password_verify($currentPass, $userRow['password'])) {
                $hashedNewPass = password_hash($newPass, PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $updateStmt->bind_param("si", $hashedNewPass, $adminId);
                $updateStmt->execute();
                $updateStmt->close();

                $successMsg = "Password changed successfully!";
            } else {
                $errorMsg = "Current password is incorrect!";
            }
        }
    }
}

/* =========================================================
   2. FETCH CURRENT ADMIN DATA
========================================================= */
$adminStmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$adminStmt->bind_param("i", $adminId);
$adminStmt->execute();
$adminUser = $adminStmt->get_result()->fetch_assoc();
$adminStmt->close();
?>

<?php require_once 'head.php'; ?>
<body>

    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div>
                <h4>🧵 Artisan Hub</h4>
                <small>Reports & System Portal</small>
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
            <a href="materials.php"><i class="bi bi-layers"></i> Raw Materials</a>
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
            <a href="settings.php"><i class="bi bi-gear"></i> Settings</a>

            <hr style="border-color: rgba(255,255,255,.15); margin: 15px 0;">
            <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="main-content">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="bi bi-person-gear me-2"></i>My Profile & Security</h3>
                <small class="text-muted">Manage your account credentials and password.</small>
            </div>
        </div>

        <!-- Alert Notifications -->
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($successMsg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($errorMsg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- ADMIN PROFILE SETTINGS -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header-custom">
                        <i class="bi bi-person-gear me-1"></i> ADMIN PROFILE
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="profile.php" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="text-center mb-3">
                                <img src="../uploads/<?php echo htmlspecialchars($adminUser['profile_image'] ?? 'default.png'); ?>" 
                                     alt="Profile Image" 
                                     class="profile-img-preview mb-2"
                                     style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%;"
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Full Name</label>
                                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($adminUser['full_name'] ?? ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($adminUser['email'] ?? ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($adminUser['phone'] ?? ''); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Profile Image</label>
                                <input type="file" name="profile_image" class="form-control" accept="image/*">
                            </div>

                            <div class="text-end pt-2">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bi bi-check-circle me-1"></i> Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- CHANGE PASSWORD -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header-custom">
                        <i class="bi bi-shield-lock me-1"></i> CHANGE PASSWORD
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="profile.php">
                            <input type="hidden" name="action" value="change_password">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="••••••••" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                            </div>

                            <div class="text-end pt-4">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bi bi-key me-1"></i> Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>