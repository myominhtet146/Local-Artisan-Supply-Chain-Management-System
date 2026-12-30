<?php
session_start();
// Database connection ချိတ်ဆက်ခြင်း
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

// Form Handling Logic (Add, Edit, Delete, Toggle Status)
$message = '';
$error = '';

if(isset($_GET['id'])){
    $id = $_GET['id'];
}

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

// add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $fullName = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $rawPassword = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
    $phone    = trim($_POST['phone'] ?? '');
    $roleId   = (int)($_POST['role_id'] ?? 0);

    // --- Password Validation Check (Server-side) ---
    $hasLetter = preg_match('/[a-zA-Z]/', $rawPassword);
    $hasNumber = preg_match('/[0-9]/', $rawPassword);
    $hasSymbol = preg_match('/[^a-zA-Z0-9]/', $rawPassword);
    $hasMinLen = strlen($rawPassword) >= 6;

    if (!$hasLetter || !$hasNumber || !$hasSymbol || !$hasMinLen) {
        $_SESSION['message'] = "Password မမှန်ကန်ပါ။ စာလုံး၊ ကိန်းဂဏန်း၊ သင်္ကေတ နှင့် အနည်းဆုံး ၆ လုံး ပါဝင်ရပါမည်။";
        $_SESSION['message_type'] = "danger";
        // Redirect or stop execution
        header("Location: users.php");
        exit();
    }

    $password = password_hash($rawPassword, PASSWORD_DEFAULT);

    // 1. Check Role Name from DB
    $roleStmt = $conn->prepare("SELECT role_name FROM roles WHERE role_id = ?");
    $roleStmt->bind_param("i", $roleId);
    $roleStmt->execute();
    $roleResult = $roleStmt->get_result()->fetch_assoc();
    $roleName = strtolower($roleResult['role_name'] ?? '');

    // Transaction စတင်မည်
    $conn->begin_transaction();

    try {
        // 2. Insert into users table
        $userStmt = $conn->prepare("INSERT INTO users (role_id, full_name, email, password, phone, status) VALUES (?, ?, ?, ?, ?, 'Active')");
        $userStmt->bind_param("issss", $roleId, $fullName, $email, $password, $phone);
        $userStmt->execute();
        
        $newUserId = $conn->insert_id;

        // 3. Role က Artisan သို့မဟုတ် Supplier ဖြစ်ပါက Profile ထည့်သွင်းမည် (Approved Status ဖြင့်)
        if ($roleName === 'artisan') {
            $categoryId   = (int)($_POST['artisan_category_id'] ?? 0);
            $expYear      = (int)($_POST['experience_year'] ?? 0);
            $artLocation  = trim($_POST['artisan_location'] ?? '');
            $artAddress   = trim($_POST['artisan_address'] ?? '');
            $artDesc      = trim($_POST['artisan_description'] ?? '');
            $artStatus    = 'Approved'; // Admin ကိုယ်တိုင် ထည့်ပေးခြင်းဖြစ်သောကြောင့် အဆင်သင့်သုံးနိုင်ရန် Approved လုပ်ပေးမည်

            $artStmt = $conn->prepare("INSERT INTO artisan_profiles (user_id, category_id, address, location, experience_year, description, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $artStmt->bind_param("iississ", $newUserId, $categoryId, $artAddress, $artLocation, $expYear, $artDesc, $artStatus);
            $artStmt->execute();

        } else if ($roleName === 'supplier') {
            $compName     = trim($_POST['company_name'] ?? '');
            $supLocation  = trim($_POST['supplier_location'] ?? '');
            $supAddress   = trim($_POST['supplier_address'] ?? '');
            $supDesc      = trim($_POST['supplier_description'] ?? '');
            $supStatus    = 'Approved'; // Admin ထည့်ပေးခြင်း ဖြစ်၍ Approved အဖြစ် တန်းထားမည်

            $supStmt = $conn->prepare("INSERT INTO supplier_profiles (user_id, company_name, address, location, description, verification_status) VALUES (?, ?, ?, ?, ?, ?)");
            $supStmt->bind_param("isssss", $newUserId, $compName, $supAddress, $supLocation, $supDesc, $supStatus);
            $supStmt->execute();
        }

        // Error မရှိပါက Commit လုပ်မည်
        $conn->commit();
        $_SESSION['message'] = "User created successfully with Approved status!";
        $_SESSION['message_type'] = "success";

    } catch (Exception $e) {
        $conn->rollback();
        $errorMsg = "Failed to create user: " . $e->getMessage();
    }
}

// edit user
if (isset($_POST['update'])) {
    $id = intval($_POST['user_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']); // Keep email as entered by the user
    $role = intval($_POST['role']);

    // Check email
    $check = mysqli_query($conn, "SELECT user_id FROM users WHERE email = '$email'");
    if ($check && mysqli_num_rows($check) > 0) {
        $error = "Email address is already registered!";
    } elseif (!$check) {
        $error = "Database Query Error: " . mysqli_error($conn);
    }
    else {
        // Insert into database without hashing the password
        $sql = "UPDATE users SET full_name = '$name', email = '$email', role_id = $role WHERE user_id = $id";
        if (mysqli_query($conn, $sql)) {
            $_SESSION['message'] = "User updated successfully!";
            $_SESSION['message_type'] = "success";

            header("Location: users.php");
            exit();
        } else {
            $error = "Error updating user: " . mysqli_error($conn);
        }
    }
}

//delete user
if (isset($_POST['delete'])) {
    $user_id = intval($_POST['user_id']);

    $sql = "DELETE FROM users WHERE user_id = $user_id";

    if (mysqli_query($conn, $sql)) {
            $_SESSION['message'] = "User deleted successfully!";
            $_SESSION['message_type'] = "success";

            header("Location: users.php");
            exit();
        } else {
            $error = "Error updating user: " . mysqli_error($conn);
        }
}

// toggle status
if (isset($_POST['toggle_status'])) {
    $user_id        = intval($_POST['user_id']);
    // စာလုံးအကြီး/အသေး မကွဲပြားစေရန် strtolower() သုံးပါမည်
    $current_status = strtolower(trim($_POST['current_status']));

    // Active ဖြစ်နေပါက inactive သို့၊ ကျန်တာဖြစ်ပါက active သို့ ပြောင်းပါမည်
    $new_status = ($current_status === 'active') ? 'inactive' : 'active';

    // မိမိ Database ထဲရှိ Primary Key column name (user_id သို့မဟုတ် id) ကို သေချာစစ်ပါ
    $sql = "UPDATE users SET status = '$new_status' WHERE user_id = $user_id";

    if (mysqli_query($conn, $sql)) {
        if (mysqli_affected_rows($conn) > 0) {
            $_SESSION['message'] = "Status changed to " . ucfirst($new_status) . "!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "No row was updated. Check if user_id ($user_id) exists.";
            $_SESSION['message_type'] = "warning";
        }
    } else {
            $_SESSION['message'] = "Error: " . mysqli_error($conn);
            $_SESSION['message_type'] = "danger";
    }

    header("Location: users.php");
    exit();

}

?>

<?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type']; ?> alert-dismissible fade show my-3" style="margin-left:260px;" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i>
            <?= htmlspecialchars($_SESSION['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>

        <?php 
            // ပြသပြီးပါက Message များကို ပြန်ဖျက်ပေးခြင်း
            unset($_SESSION['message']); 
            unset($_SESSION['message_type']);
        ?>
    <?php endif; ?>

<?php require_once 'head.php' ?>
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
            <a href="users.php" class="active"><i class="bi bi-people"></i> Users</a>
            <a href="artisans.php"><i class="bi bi-palette"></i> Artisans</a>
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

    <!-- Main Content Layout -->
    <div class="main-content" style="margin-left: 250px; padding: 28px;">
        
        <!-- Topbar Header -->
        <!-- <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-list mobile-menu" id="toggleSidebar"></i>
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="globalSearchInput" placeholder="Search users...">
                </div>
            </div>

            <div class="topbar-right">
                <div class="notification">
                    <i class="bi bi-bell"></i>
                    <span class="notification-badge">3</span>
                </div>
                <div class="admin-profile">
                    <div class="admin-avatar">A</div>
                    <div class="admin-name d-none d-sm-block">System Admin</div>
                </div>
            </div>
        </header> -->

        <!-- Page Main Content Body -->
            
            <!-- Alert Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Title & Top Add Button -->
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h1 class="page-title fw-bold">User Management</h1>
                    <div class="page-subtitle">View, manage, and assign roles for system users.</div>
                </div>
                <button class="btn text-white px-3 fw-medium" style="background: #6f4e37;" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="bi bi-person-plus-fill me-1"></i> Add New User
                </button>
            </div>

            <!-- Role Quick Stats Row -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <?php
                        $sql = "SELECT COUNT(*) as user_count from users ";
                        $res = mysqli_query($conn,$sql);
                        if($res->num_rows>0){
                            $data = mysqli_fetch_assoc($res);
                            $usercount = $data["user_count"];
                        }else{
                            $usercount = 0;
                        }
                            
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon icon-brown"><i class="bi bi-people-fill"></i></div>
                        <div class="stat-title">Total Users</div>
                        <div class="stat-value"><?php echo $usercount; ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <?php
                        $sql = "SELECT COUNT(*) as artisan_count 
                                FROM users 
                                JOIN roles ON users.role_id = roles.role_id 
                                WHERE LOWER(roles.role_name) = 'artisan'";
                                
                        $res = mysqli_query($conn, $sql);
                        
                        if ($res && mysqli_num_rows($res) > 0) {
                            $data = mysqli_fetch_assoc($res);
                            $artisancount = $data["artisan_count"];
                        } else {
                            $artisancount = 0;
                        }
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon icon-gold"><i class="bi bi-palette-fill"></i></div>
                        <div class="stat-title">Artisans</div>
                        <div class="stat-value"><?php echo $artisancount; ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <?php
                        $sql = "SELECT COUNT(*) as supplier_count 
                                FROM users 
                                JOIN roles ON users.role_id = roles.role_id 
                                WHERE LOWER(roles.role_name) = 'supplier'";
                                
                        $res = mysqli_query($conn, $sql);
                        
                        if ($res && mysqli_num_rows($res) > 0) {
                            $data = mysqli_fetch_assoc($res);
                            $suppliercount = $data["supplier_count"];
                        } else {
                            $suppliercount = 0;
                        }
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon icon-blue"><i class="bi bi-shop"></i></div>
                        <div class="stat-title">Suppliers</div>
                        <div class="stat-value"><?php echo $suppliercount; ?></div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <?php
                        $sql = "SELECT COUNT(*) as customer_count 
                                FROM users 
                                JOIN roles ON users.role_id = roles.role_id 
                                WHERE LOWER(roles.role_name) = 'customer'";
                                
                        $res = mysqli_query($conn, $sql);
                        
                        if ($res && mysqli_num_rows($res) > 0) {
                            $data = mysqli_fetch_assoc($res);
                            $customercount = $data["customer_count"];
                        } else {
                            $customercount = 0;
                        }
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon icon-green"><i class="bi bi-person-badge"></i></div>
                        <div class="stat-title">Customers</div>
                        <div class="stat-value"><?php echo $customercount; ?></div>
                    </div>
                </div>
            </div>

            <!-- Main DataTable Card -->
            <div class="dashboard-card">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                    <h5 class="fw-bold mb-0" style="font-size: 16px;">Registered Users</h5>
                    
                    <!-- Role Filter Dropdown -->
                    <div class="d-flex gap-2">
                        <select id="roleFilter" class="form-select form-select-sm" style="width: 160px;">
                            <option value="">All Roles</option>
                            <option value="Admin">Admin</option>
                            <option value="Artisan">Artisan</option>
                            <option value="Supplier">Supplier</option>
                            <option value="Customer">Customer</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="usersTable" class="table table-hover align-middle w-100 table-bordered" style="font-size: 14px;">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th class="text-start">Joined Date</th>
                                <th style="width: 120px;" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                                <!-- Demo Row Data when Database is empty -->
                                <?php 
                                    $sql = "SELECT * from users inner join roles on roles.role_id = users.role_id";
                                    $res = mysqli_query($conn,$sql);
                                    $no = 1;
                                    while($data = mysqli_fetch_assoc($res)):
                                ?> 
                                <tr>
                                    <td class="fw-bold text-muted"># <?php echo $no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <!-- <div class="user-initial-avatar">M</div> -->
                                            <span class="fw-semibold"><?php echo $data['full_name'] ?></span>
                                        </div>
                                    </td>
                                    <td class="text-secondary"><?php echo $data['email'] ?></td>
                                    <td><span class="role-badge role-artisan"><?php echo $data['role_name'] ?></span></td>
                                    <td><span class="status-badge status-active"><?php echo $data['status'] ?></span></td>
                                    <td class="text-muted text-start"><?php echo $data['created_at'] ?></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <button class="btn-action btn-action-edit btn-edit-user edit-btn" 
                                                    data-id="<?php echo $data['user_id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($data['full_name'] ?? ''); ?>"
                                                    data-email="<?php echo htmlspecialchars($data['email'] ?? ''); ?>"
                                                    data-role-id="<?php echo $data['role_id'] ?? ''; ?>"
                                                    title="Edit User">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $data['user_id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $data['status']; ?>">
                                                <button type="submit" name="toggle_status" class="btn-action btn-action-toggle" title="Toggle Active/Inactive">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                            </form>
                                            <button class="btn-action btn-action-delete btn-delete-user" 
                                                    data-id="<?php echo $data['user_id']; ?>" 
                                                    data-name="<?php echo htmlspecialchars($data['full_name'] ?? ''); ?>" 
                                                    title="Delete User">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

    </div>

    <!-- ================= MODALS ================= -->

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header text-white" style="background: #6f4e37;">
                    <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Add New User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body p-4">
                        <input type="hidden" name="action" value="add_user">
                        
                        <!-- Basic User Info -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-semibold">Full Name</label>
                                <input type="text" name="name" class="form-control" required placeholder="Enter name">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-semibold">Email Address</label>
                                <input type="email" name="email" class="form-control" required placeholder="user@example.com">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3 position-relative">
                                <label class="form-label small fw-semibold">Password</label>
                                <input type="password" name="password" id="addUserPassword" class="form-control" required placeholder="••••••••">

                                <!-- Checklist Popover Box -->
                                <div id="addUserPasswordChecklist" class="password-popover">
                                    <div class="fw-semibold text-muted small mb-1">Password Requirements:</div>
                                    <div class="d-flex flex-column gap-1 small">
                                        <span id="chk-letter" class="text-danger"><i class="bi bi-x-circle me-1"></i> Letter</span>
                                        <span id="chk-number" class="text-danger"><i class="bi bi-x-circle me-1"></i> Number</span>
                                        <span id="chk-symbol" class="text-danger"><i class="bi bi-x-circle me-1"></i> Symbol</span>
                                        <span id="chk-length" class="text-danger"><i class="bi bi-x-circle me-1"></i> Min 6 Chars</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-semibold">Phone</label>
                                <input type="text" name="phone" class="form-control" placeholder="09xxxxxxxxx">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">User Role</label>
                            <select name="role_id" id="userRoleSelect" class="form-select" required onchange="toggleRoleFields()">
                                <option value="">Choose Roles</option>
                                <?php 
                                    $sql = "SELECT * FROM roles";
                                    $res = mysqli_query($conn, $sql);
                                    while($data = mysqli_fetch_assoc($res)):
                                ?>
                                <option value="<?php echo $data['role_id']; ?>" data-role="<?php echo strtolower($data['role_name']); ?>">
                                    <?php echo htmlspecialchars($data['role_name']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <!-- Dynamic Fields for ARTISAN -->
                        <div id="artisanFields" class="border rounded p-3 bg-light mb-3" style="display: none;">
                            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-palette me-2"></i>Artisan Profile Details</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Craft Category</label>
                                    <select name="artisan_category_id" class="form-select">
                                        <option value="">Select Category</option>
                                        <?php 
                                            $cat_sql = "SELECT * FROM craft_categories";
                                            $cat_res = mysqli_query($conn, $cat_sql);
                                            while($cat = mysqli_fetch_assoc($cat_res)):
                                        ?>
                                        <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Experience (Years)</label>
                                    <input type="number" name="experience_year" class="form-control" placeholder="e.g. 5">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Location / Region</label>
                                    <input type="text" name="artisan_location" class="form-control" placeholder="e.g. Mandalay">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Address</label>
                                    <input type="text" name="artisan_address" class="form-control" placeholder="Full address">
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Description</label>
                                <textarea name="artisan_description" class="form-control" rows="2" placeholder="Brief bio/description"></textarea>
                            </div>
                        </div>

                        <!-- Dynamic Fields for SUPPLIER -->
                        <div id="supplierFields" class="border rounded p-3 bg-light mb-3" style="display: none;">
                            <h6 class="fw-bold text-success mb-3"><i class="bi bi-shop me-2"></i>Supplier Profile Details</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Company Name</label>
                                    <input type="text" name="company_name" class="form-control" placeholder="Company Name">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Location / City</label>
                                    <input type="text" name="supplier_location" class="form-control" placeholder="e.g. Yangon">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Address</label>
                                <input type="text" name="supplier_address" class="form-control" placeholder="Company Address">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Description</label>
                                <textarea name="supplier_description" class="form-control" rows="2" placeholder="Material supply details"></textarea>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save" class="btn btn-sm text-white px-3" style="background: #6f4e37;">Save User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header text-white" style="background: #6f4e37;">
                    <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="action" value="edit_user">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Full Name</label>
                            <input type="text" name="name"  id="edit_name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email" name="email"  id="edit_email" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">User Role</label>
                            <select name="role" id="edit_role" class="form-select" required>
                                <option value="">Choose Roles</option>
                                <?php 
                                    $sql = "SELECT * FROM roles";
                                    $res = mysqli_query($conn, $sql);
                                    while($data = mysqli_fetch_assoc($res)):
                                ?>
                                <option value="<?php echo $data['role_id'] ?>"><?php echo $data['role_name'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update" class="btn btn-sm text-white px-3" style="background: #6f4e37;">Update Users</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-exclamation-circle text-danger display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Delete User?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to delete <strong id="delete_user_name"></strong>? Action cannot be undone.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="delete_user">
                        <input type="hidden" name="user_id" id="delete_user_id">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete" class="btn btn-sm btn-danger px-3">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts (jQuery, Bootstrap JS, DataTables) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
        function toggleRoleFields() {
            const roleSelect = document.getElementById('userRoleSelect');
            const selectedOption = roleSelect.options[roleSelect.selectedIndex];
            const roleName = selectedOption.getAttribute('data-role');

            const artisanFields = document.getElementById('artisanFields');
            const supplierFields = document.getElementById('supplierFields');

            // Reset visibility
            artisanFields.style.display = 'none';
            supplierFields.style.display = 'none';

            if (roleName === 'artisan') {
                artisanFields.style.display = 'block';
            } else if (roleName === 'supplier') {
                supplierFields.style.display = 'block';
            }
        }

        $(document).ready(function () {
            // Sidebar Toggle for Mobile
            $('#toggleSidebar').on('click', function () {
                $('#sidebar').toggleClass('show');
            });

            // Initialize DataTables
            const table = $('#usersTable').DataTable({
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                ordering: true,
                responsive: true,
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search users...",
                    lengthMenu: "Show _MENU_ entries"
                }
            });

            // Global Header Search Sync
            $('#globalSearchInput').on('keyup', function () {
                table.search(this.value).draw();
            });

            // Role Dropdown Filter
            $('#roleFilter').on('change', function () {
                const role = $(this).val();
                table.column(3).search(role).draw();
            });

            // Open Edit Modal with Data Populate
            $(document).ready(function () {
                $(document).on('click', '.btn-edit-user', function () {
                    let id = $(this).data('id');
                    let name = $(this).data('name');
                    let email = $(this).data('email');
                    let roleId = $(this).data('role-id');

                    // Form fields ထဲသို့ တန်ဖိုးများ ထည့်ပေးခြင်း
                    $('#edit_user_id').val(id);
                    $('#edit_name').val(name);
                    $('#edit_email').val(email);
                    $('#edit_role_id').val(roleId);

                    // Modal ဖွင့်ခြင်း
                    $('#editUserModal').modal('show');
                });
            });

            // Open Delete Modal with Data Populate
            $(document).ready(function () {
                $(document).on('click', '.btn-delete-user', function () {
                    let id = $(this).data('id');
                    let name = $(this).data('name');

                    $('#delete_user_id').val(id);
                    $('#delete_user_name').text(name);

                    $('#deleteUserModal').modal('show');
                });

                // --- Password Real-time Checklist Logic ---
                const passInput = $('#addUserPassword');
                const popoverBox = $('#addUserPasswordChecklist');

                const chkLetter = $('#chk-letter');
                const chkNumber = $('#chk-number');
                const chkSymbol = $('#chk-symbol');
                const chkLength = $('#chk-length');

                // Show box on Focus
                passInput.on('focus', function () {
                    popoverBox.addClass('show');
                });

                // Hide box on Blur
                passInput.on('blur', function () {
                    popoverBox.removeClass('show');
                });

                // Real-time Check
                passInput.on('input', function () {
                    const val = $(this).val();

                    const hasLetter = /[a-zA-Z]/.test(val);
                    const hasNumber = /[0-9]/.test(val);
                    const hasSymbol = /[^a-zA-Z0-9]/.test(val);
                    const hasMinLen = val.length >= 6;

                    updateIndicator(chkLetter, hasLetter, 'Letter');
                    updateIndicator(chkNumber, hasNumber, 'Number');
                    updateIndicator(chkSymbol, hasSymbol, 'Symbol');
                    updateIndicator(chkLength, hasMinLen, 'Min 6 Chars');
                });

                function updateIndicator(el, isValid, labelText) {
                    if (isValid) {
                        el.attr('class', 'text-success fw-semibold');
                        el.html(`<i class="bi bi-check-circle-fill me-1"></i> ${labelText}`);
                    } else {
                        el.attr('class', 'text-danger');
                        el.html(`<i class="bi bi-x-circle me-1"></i> ${labelText}`);
                    }
                }
            });
        });
    </script>
</body>
</html>