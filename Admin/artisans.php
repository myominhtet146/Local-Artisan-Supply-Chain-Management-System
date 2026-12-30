<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */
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

// Check Admin Access (Role ID 1 = Admin, or Adjust according to your session logic)
// if (!isset($_SESSION['user_id'])) {
//     header("Location: ../login.php");
//     exit();
// }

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


$msg = '';
$err = '';

// ==========================================
// 1. HANDLE ACTIONS (Approve, Reject, Suspend, Activate, Delete)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $artisan_id = intval($_POST['artisan_id']);
    $user_id = intval($_POST['user_id']);

    // Verification Status Update (Approved, Rejected, Pending)
    if ($_POST['action'] === 'update_verify_status') {
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $sql = "UPDATE artisan_profiles SET verification_status = '$status' WHERE artisan_id = $artisan_id";
        if (mysqli_query($conn, $sql)) {
            $msg = "Artisan verification status updated to '$status'!";
        } else {
            $err = "Failed to update status: " . mysqli_error($conn);
        }
    }

    // Account Status Toggle (Active / Suspended)
    if ($_POST['action'] === 'toggle_account_status') {
        $current_status = mysqli_real_escape_string($conn, $_POST['current_status']);
        $new_status = ($current_status === 'active') ? 'suspended' : 'active';
        $sql = "UPDATE users SET status = '$new_status' WHERE user_id = $user_id";
        if (mysqli_query($conn, $sql)) {
            $msg = "User account status changed to '$new_status'!";
        } else {
            $err = "Failed to update account status: " . mysqli_error($conn);
        }
    }

    // Delete Artisan
    if ($_POST['action'] === 'delete_artisan') {
        // Delete user row (CASCADE foreign key will delete artisan_profile, or delete profile first)
        $sql = "DELETE FROM users WHERE user_id = $user_id";
        if (mysqli_query($conn, $sql)) {
            $msg = "Artisan account and profile deleted successfully!";
        } else {
            $err = "Failed to delete artisan: " . mysqli_error($conn);
        }
    }
}

// ==========================================
// 2. FETCH DASHBOARD STATISTICS
// ==========================================
$stat_total = 0;
$stat_pending = 0;
$stat_approved = 0;
$stat_rejected = 0;

$stats_q = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN LOWER(verification_status) = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN LOWER(verification_status) = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN LOWER(verification_status) = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM artisan_profiles
");

if ($stats_q && $s_row = mysqli_fetch_assoc($stats_q)) {
    $stat_total = $s_row['total'] ?? 0;
    $stat_pending = $s_row['pending'] ?? 0;
    $stat_approved = $s_row['approved'] ?? 0;
    $stat_rejected = $s_row['rejected'] ?? 0;
}

// ==========================================
// 3. FETCH DROPDOWN OPTIONS FOR FILTERS
// ==========================================
$categories_res = mysqli_query($conn, "SELECT category_id, category_name FROM craft_categories ORDER BY category_name ASC");
$locations_res = mysqli_query($conn, "SELECT DISTINCT location FROM artisan_profiles WHERE location IS NOT NULL AND location != '' ORDER BY location ASC");


// ==========================================
// SEARCH & FILTER HANDLING
// ==========================================
$search = trim($_GET['search'] ?? '');
$filter_craft = intval($_GET['craft'] ?? 0);
$filter_status = trim($_GET['status'] ?? '');
$filter_location = trim($_GET['location'] ?? '');

$where_clauses = [];

if (!empty($search)) {
    $s = mysqli_real_escape_string($conn, $search);
    $where_clauses[] = "(u.full_name LIKE '%$s%' OR u.email LIKE '%$s%' OR u.phone LIKE '%$s%' OR ap.description LIKE '%$s%' OR ap.location LIKE '%$s%')";
}

if ($filter_craft > 0) {
    $where_clauses[] = "ap.category_id = $filter_craft";
}

if (!empty($filter_status)) {
    $fs = mysqli_real_escape_string($conn, $filter_status);
    $where_clauses[] = "LOWER(ap.verification_status) = LOWER('$fs')";
}

if (!empty($filter_location)) {
    $fl = mysqli_real_escape_string($conn, $filter_location);
    $where_clauses[] = "ap.location = '$fl'";
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

// ==========================================
// MAIN FETCH QUERY
// ==========================================
$query = "
    SELECT 
        ap.artisan_id,
        ap.user_id,
        ap.category_id,
        ap.address,
        ap.location,
        ap.experience_year,
        ap.description,
        ap.verification_status,
        ap.created_at AS artisan_created_at,
        u.full_name,
        u.email,
        u.phone,
        u.status AS account_status,
        c.category_name AS craft_name,
        COALESCE((SELECT COUNT(*) FROM products p WHERE p.artisan_id = ap.artisan_id), 0) AS total_products
    FROM artisan_profiles ap
    LEFT JOIN users u ON ap.user_id = u.user_id
    LEFT JOIN craft_categories c ON ap.category_id = c.category_id
    $where_sql
    ORDER BY ap.artisan_id DESC
";

$artisans_res = mysqli_query($conn, $query) or die("Database Query Failed: " . mysqli_error($conn));
?>

<?php require_once 'head.php'; ?>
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
            <a href="users.php" ><i class="bi bi-people"></i> Users</a>
            <a href="artisans.php" class="active"><i class="bi bi-palette"></i> Artisans</a>
            <a href="suppliers.php"><i class="bi bi-shop"></i> Suppliers</a>
            <a href="categories.php"><i class="bi bi-tags"></i>Craft Categories</a>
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

    <div class="main-content" style="margin-left: 250px; padding: 28px;">
        
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Artisans Management</h4>
                <p class="text-muted small mb-0">Verify, monitor, and manage all artisans registered on the platform.</p>
            </div>
        </div>

        <!-- Alert Notifications -->
        <?php if ($msg): ?>
            <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($msg); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($err): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($err); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- 1. STATISTIC CARDS -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-medium">Total Artisans</small>
                        <h4 class="fw-bold mb-0"><?= $stat_total; ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-medium">Pending Verification</small>
                        <h4 class="fw-bold mb-0 text-warning"><?= $stat_pending; ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 bg-success bg-opacity-10 text-success">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-medium">Approved</small>
                        <h4 class="fw-bold mb-0 text-success"><?= $stat_approved; ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-x-circle fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-medium">Rejected</small>
                        <h4 class="fw-bold mb-0 text-danger"><?= $stat_rejected; ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. SEARCH AND FILTERS CARD -->
        <div class="dashboard-card mb-4">
            <form method="GET" action="" class="row g-2 align-items-center">
                <!-- Search Input -->
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search name, email, or phone..." value="<?= htmlspecialchars($search); ?>">
                    </div>
                </div>

                <!-- Craft Category Filter -->
                <div class="col-md-2">
                    <select name="craft" class="form-select">
                        <option value="">All Craft Types</option>
                        <?php if ($categories_res): ?>
                            <?php while($cat = mysqli_fetch_assoc($categories_res)): ?>
                                <option value="<?= $cat['category_id']; ?>" <?= $filter_craft == $cat['category_id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Verification Status Filter -->
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Verification</option>
                        <option value="Pending" <?= $filter_status === 'Pending' ? 'selected' : ''; ?>>🟡 Pending</option>
                        <option value="Approved" <?= $filter_status === 'Approved' ? 'selected' : ''; ?>>🟢 Approved</option>
                        <option value="Rejected" <?= $filter_status === 'Rejected' ? 'selected' : ''; ?>>🔴 Rejected</option>
                    </select>
                </div>

                <!-- Location Filter -->
                <div class="col-md-2">
                    <select name="location" class="form-select">
                        <option value="">All Locations</option>
                        <?php if ($locations_res): ?>
                            <?php while($loc = mysqli_fetch_assoc($locations_res)): ?>
                                <option value="<?= htmlspecialchars($loc['location']); ?>" <?= $filter_location === $loc['location'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($loc['location']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter me-1"></i> Filter</button>
                    <a href="artisans.php" class="btn btn-outline-secondary" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>

        <!-- 3. ARTISANS LIST TABLE -->
        <div class="dashboard-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-bordered" style="font-size: 14px;">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Artisan</th>
                            <th>Contact Info</th>
                            <th>Craft Category</th>
                            <th>Location</th>
                            <th>Verification</th>
                            <th>Account Status</th>
                            <th class="text-end" style="min-width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($artisans_res && mysqli_num_rows($artisans_res) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($artisans_res)): 
                                // 1. Status formatting
                                $v_status = ucfirst(strtolower($row['verification_status'] ?? 'Pending'));
                                $a_status = ucfirst(strtolower($row['account_status'] ?? 'Active'));

                                // 2. Safe location detection (Check 'location', fallback to 'address', default to 'Not Specified')
                                $location_display = !empty(trim($row['location'] ?? '')) 
                                    ? $row['location'] 
                                    : (!empty(trim($row['address'] ?? '')) ? $row['address'] : 'Not Specified');

                                // 3. Safe experience year formatting
                                $has_experience = isset($row['experience_year']) && $row['experience_year'] !== '' && $row['experience_year'] !== null;
                                $exp_display = $has_experience ? intval($row['experience_year']) . ' Years' : 'Not Specified';

                                // 4. Safe product count
                                $total_products = intval($row['total_products'] ?? 0);
                            ?>
                            <tr>
                                <!-- Artisan ID -->
                                <td class="fw-bold">#<?= sprintf("%02d", $row['artisan_id']); ?></td>

                                <!-- Full Name & Description -->
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($row['full_name'] ?? 'N/A'); ?></div>
                                    <?php if (!empty($row['description'])): ?>
                                        <small class="text-muted d-block text-truncate" style="max-width: 180px;" title="<?= htmlspecialchars($row['description']); ?>">
                                            <i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($row['description']); ?>
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <!-- Email & Phone -->
                                <td>
                                    <div><i class="bi bi-envelope text-muted me-1"></i><?= htmlspecialchars($row['email'] ?? 'N/A'); ?></div>
                                    <small class="text-muted"><i class="bi bi-telephone text-muted me-1"></i><?= htmlspecialchars($row['phone'] ?? 'N/A'); ?></small>
                                </td>

                                <!-- Craft Category -->
                                <td>
                                    <span class="badge bg-light text-dark border fw-normal">
                                        <?= htmlspecialchars($row['craft_name'] ?? 'General Craft'); ?>
                                    </span>
                                </td>

                                <!-- Location -->
                                <td>
                                    <i class="bi bi-geo-alt text-danger me-1"></i><?= htmlspecialchars($location_display); ?>
                                </td>

                                <!-- Verification Status -->
                                <td>
                                    <?php if ($v_status === 'Approved'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i> Approved</span>
                                    <?php elseif ($v_status === 'Rejected'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-x-circle-fill me-1"></i> Rejected</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-hourglass-split me-1"></i> Pending</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Account Status -->
                                <td>
                                    <?php if ($a_status === 'Active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Suspended</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Quick Actions -->
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        
                                        <!-- View Profile Modal Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-info" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewModal<?= $row['artisan_id']; ?>" 
                                                title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <!-- Status-based Forms -->
                                        <?php if ($v_status === 'Pending'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="update_verify_status">
                                                <input type="hidden" name="artisan_id" value="<?= $row['artisan_id']; ?>">
                                                <input type="hidden" name="status" value="Approved">
                                                <button type="submit" class="btn btn-sm btn-success" title="Approve Verification"><i class="bi bi-check-lg"></i></button>
                                            </form>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="update_verify_status">
                                                <input type="hidden" name="artisan_id" value="<?= $row['artisan_id']; ?>">
                                                <input type="hidden" name="status" value="Rejected">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Reject this artisan application?')" title="Reject Application"><i class="bi bi-x-lg"></i></button>
                                            </form>

                                        <?php elseif ($v_status === 'Approved'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="toggle_account_status">
                                                <input type="hidden" name="user_id" value="<?= $row['user_id']; ?>">
                                                <input type="hidden" name="current_status" value="<?= strtolower($a_status); ?>">
                                                <?php if (strtolower($a_status) === 'active'): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" onclick="return confirm('Suspend this user account?')" title="Suspend Account"><i class="bi bi-slash-circle"></i></button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Account"><i class="bi bi-play-circle"></i></button>
                                                <?php endif; ?>
                                            </form>

                                        <?php elseif ($v_status === 'Rejected'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="update_verify_status">
                                                <input type="hidden" name="artisan_id" value="<?= $row['artisan_id']; ?>">
                                                <input type="hidden" name="status" value="Approved">
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Approve Artisan"><i class="bi bi-check-lg"></i></button>
                                            </form>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="delete_artisan">
                                                <input type="hidden" name="user_id" value="<?= $row['user_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete this artisan and user account?')" title="Delete Account"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>

                            <!-- ========================================== -->
                            <!-- DYNAMIC ARTISAN PROFILE MODAL              -->
                            <!-- ========================================== -->
                            <div class="modal fade" id="viewModal<?= $row['artisan_id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header bg-dark text-white">
                                            <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-person-badge me-2"></i>Artisan Profile</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            
                                            <!-- Header -->
                                            <div class="text-center mb-4">
                                                <div class="rounded-circle bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width: 70px; height: 70px;">
                                                    <i class="bi bi-person-fill text-secondary fs-1"></i>
                                                </div>
                                                <h5 class="fw-bold mb-0"><?= htmlspecialchars($row['full_name'] ?? 'N/A'); ?></h5>
                                                <small class="text-muted"><?= htmlspecialchars($row['craft_name'] ?? 'General Artisan'); ?></small>
                                            </div>

                                            <!-- Details List -->
                                            <ul class="list-group list-group-flush mb-4 style-list">
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span class="text-muted"><i class="bi bi-envelope me-2"></i>Email</span>
                                                    <span class="fw-semibold"><?= htmlspecialchars($row['email'] ?? 'N/A'); ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span class="text-muted"><i class="bi bi-telephone me-2"></i>Phone</span>
                                                    <span class="fw-semibold"><?= htmlspecialchars($row['phone'] ?? 'N/A'); ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span class="text-muted"><i class="bi bi-geo-alt me-2"></i>Location</span>
                                                    <span class="fw-semibold"><?= htmlspecialchars($location_display); ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span class="text-muted"><i class="bi bi-award me-2"></i>Experience</span>
                                                    <span class="fw-semibold"><?= htmlspecialchars($exp_display); ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span class="text-muted"><i class="bi bi-palette me-2"></i>Craft Category</span>
                                                    <span class="fw-semibold"><?= htmlspecialchars($row['craft_name'] ?? 'General'); ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span class="text-muted"><i class="bi bi-shield-check me-2"></i>Verification</span>
                                                    <span><?= $v_status; ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span class="text-muted"><i class="bi bi-person-lock me-2"></i>Account Status</span>
                                                    <span><?= $a_status; ?></span>
                                                </li>
                                            </ul>

                                            <!-- Statistics & Quick Links -->
                                            <div class="row g-2 text-center">
                                                <div class="col-6">
                                                    <div class="p-2 border rounded bg-light">
                                                        <small class="text-muted d-block">Total Products</small>
                                                        <span class="fw-bold text-dark fs-6"><?= $total_products; ?> Items</span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="p-2 border rounded bg-light">
                                                        <a href="products.php?artisan_id=<?= $row['artisan_id']; ?>" class="btn btn-sm btn-outline-primary w-100 mt-1" style="font-size:12px;">
                                                            <i class="bi bi-box-seam me-1"></i> View Products
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No artisan records found matching your filters.</td>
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