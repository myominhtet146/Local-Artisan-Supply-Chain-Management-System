<?php
session_start();
// Database Connection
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

// ---------------------------------------------------------
// 1. Approve / Reject Action Handling (POST Request)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    $id     = intval($_POST['target_id']);
    $type   = $_POST['entity_type']; // 'artisan' or 'supplier'
    $action = $_POST['action_type']; // 'approve' or 'reject'
    $status = ($action === 'approve') ? 'Approved' : 'Rejected';

    if ($type === 'artisan') {
        // status အစား verification_status သို့ ပြောင်းလဲထားပါသည်
        $stmt = $conn->prepare("UPDATE artisan_profiles SET verification_status = ? WHERE artisan_id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    } elseif ($type === 'supplier') {
        // status အစား verification_status သို့ ပြောင်းလဲထားပါသည်
        $stmt = $conn->prepare("UPDATE supplier_profiles SET verification_status = ? WHERE supplier_id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    }

    header("Location: verify.php?success=1");
    exit();
}

// ---------------------------------------------------------
// 2. Pending Counts Fetching (Summary Cards)
// ---------------------------------------------------------
$artisan_count_res = $conn->query("SELECT COUNT(*) AS total FROM artisan_profiles WHERE verification_status = 'Pending'");
$pending_artisans = $artisan_count_res ? $artisan_count_res->fetch_assoc()['total'] : 0;

$supplier_count_res = $conn->query("SELECT COUNT(*) AS total FROM supplier_profiles WHERE verification_status = 'Pending'");
$pending_suppliers = $supplier_count_res ? $supplier_count_res->fetch_assoc()['total'] : 0;

// ---------------------------------------------------------
// 3. Artisans Data Fetching (Corrected Query)
// ---------------------------------------------------------
$artisan_sql = "SELECT ap.artisan_id,
                       COALESCE(u.full_name, 'Unknown') AS artisan_name,
                       COALESCE(c.category_name, 'General') AS category,
                       COALESCE(ap.location, 'N/A') AS location,
                       ap.verification_status AS status,
                       u.email,
                       u.phone,
                       ap.experience_year,
                       ap.description
                FROM artisan_profiles ap
                LEFT JOIN users u ON ap.user_id = u.user_id
                LEFT JOIN craft_categories c ON ap.category_id = c.category_id
                ORDER BY FIELD(ap.verification_status, 'Pending') DESC, ap.artisan_id DESC";

$artisans = $conn->query($artisan_sql);

// Query Error ရှိမရှိ စစ်ဆေးရန်
if (!$artisans) {
    die("Artisan Query Error: " . $conn->error);
}

// ---------------------------------------------------------
// 4. Suppliers Data Fetching (Corrected Query)
// ---------------------------------------------------------
$supplier_sql = "SELECT sp.supplier_id,
                        COALESCE(u.full_name, 'N/A') AS supplier_name,
                        COALESCE(sp.company_name, 'N/A') AS company_name,
                        COALESCE(sp.location, 'N/A') AS location,
                        sp.verification_status AS status,
                        u.email,
                        u.phone,
                        sp.description
                 FROM supplier_profiles sp
                 LEFT JOIN users u ON sp.user_id = u.user_id
                 ORDER BY FIELD(sp.verification_status, 'Pending') DESC, sp.supplier_id DESC";

$suppliers = $conn->query($supplier_sql);

// Query Error ရှိမရှိ စစ်ဆေးရန်
if (!$suppliers) {
    die("Supplier Query Error: " . $conn->error);
}
?>

<?php require_once 'head.php'; ?>

<body>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div>
                <h4>🧵 Artisan Hub</h4>
                <small>Request Portal</small>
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
            <a href="verify.php" class="active"><i class="bi bi-shield-check"></i> 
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

    <div class="main-content">

        <!-- Page Header -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h4 class="fw-bold mb-0"><i class="bi bi-shield-check me-2 text-primary"></i></i>Verification Management</h4>
        </div>

        <!-- 1. Top Summary Cards (Pending Artisans & Pending Suppliers) -->
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-4">
                <div class="stat-card">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fw-semibold">Pending Artisans</span>
                            <div class="stat-number mt-1"><?= number_format($pending_artisans) ?></div>
                        </div>
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary">
                            <i class="bi bi-person-circle fs-2"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="stat-card supplier">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fw-semibold">Pending Suppliers</span>
                            <div class="stat-number mt-1"><?= number_format($pending_suppliers) ?></div>
                        </div>
                        <div class="bg-info bg-opacity-10 p-3 rounded-circle text-info">
                            <i class="bi bi-truck fs-2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Card Section -->
        <div class="dashboard-card">

            <!-- 2. Nav Tabs -->
            <ul class="nav nav-pills mb-4 gap-2" id="verificationTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="artisans-tab" data-bs-toggle="pill" data-bs-target="#artisans-pane" type="button" role="tab">
                        <i class="fa-solid fa-users me-2"></i>Artisans Verification
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="suppliers-tab" data-bs-toggle="pill" data-bs-target="#suppliers-pane" type="button" role="tab">
                        <i class="fa-solid fa-boxes-packing me-2"></i>Suppliers Verification
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="verificationTabContent">

                <!-- ========================================== -->
                <!-- TAB 1: ARTISAN VERIFICATION TABLE          -->
                <!-- ========================================== -->
                <div class="tab-pane fade show active" id="artisans-pane" role="tabpanel" tabindex="0">
                    <div class="table-responsive">
                        <table id="artisansTable" class="table table-hover align-middle mb-0 w-100 table-bordered" style="font-size: 14px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">ID</th>
                                    <th>Artisan</th>
                                    <th>Category</th>
                                    <th>Location</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($artisans && $artisans->num_rows > 0): ?>
                                    <?php while ($row = $artisans->fetch_assoc()): ?>
                                        <tr>
                                            <td class="ps-3 fw-bold">#<?= str_pad($row['artisan_id'], 2, '0', STR_PAD_LEFT) ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($row['artisan_name']) ?></td>
                                            <td><?= htmlspecialchars($row['category']) ?></td>
                                            <td><?= htmlspecialchars($row['location']) ?></td>
                                            <td class="text-center">
                                                <?php
                                                    $badgeClass = match($row['status']) {
                                                        'Approved' => 'badge-approved',
                                                        'Rejected' => 'badge-rejected',
                                                        default    => 'badge-pending'
                                                    };
                                                ?>
                                                <span class="badge <?= $badgeClass ?> px-2 py-1" style="font-size:13px;">
                                                    <?= $row['status'] ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <!-- View Details Button -->
                                                    <button class="btn btn-sm btn-outline-info" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#artisanModal<?= $row['artisan_id'] ?>">
                                                        <i class="fa-solid fa-eye me-1"></i> View
                                                    </button>

                                                    <?php if ($row['status'] === 'Pending'): ?>
                                                        <!-- Approve Action Form -->
                                                        <form method="POST" class="d-inline" onsubmit="return confirm('Approve this artisan?');">
                                                            <input type="hidden" name="target_id" value="<?= $row['artisan_id'] ?>">
                                                            <input type="hidden" name="entity_type" value="artisan">
                                                            <input type="hidden" name="action_type" value="approve">
                                                            <button type="submit" class="btn btn-sm btn-success">
                                                                <i class="fa-solid fa-check me-1"></i> Approve
                                                            </button>
                                                        </form>

                                                        <!-- Reject Action Form -->
                                                        <button type="button" 
                                                                class="btn btn-sm btn-outline-danger btn-reject" 
                                                                data-id="<?= $row['artisan_id'] ?>" 
                                                                data-type="artisan" 
                                                                data-name="<?= htmlspecialchars($row['artisan_name'], ENT_QUOTES, 'UTF-8') ?>" 
                                                                title="Reject Application">
                                                            <i class="bi bi-x-circle"></i> Reject
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Artisan View Modal -->
                                        <div class="modal fade" id="artisanModal<?= $row['artisan_id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fw-bold">Artisan Details (#<?= str_pad($row['artisan_id'], 2, '0', STR_PAD_LEFT) ?>)</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-2"><strong>Name:</strong> <?= htmlspecialchars($row['artisan_name']) ?></div>
                                                        <div class="mb-2"><strong>Category:</strong> <?= htmlspecialchars($row['category']) ?></div>
                                                        <div class="mb-2"><strong>Location:</strong> <?= htmlspecialchars($row['location']) ?></div>
                                                        <div class="mb-2"><strong>Email:</strong> <?= htmlspecialchars($row['email'] ?? 'N/A') ?></div>
                                                        <div class="mb-2"><strong>Phone:</strong> <?= htmlspecialchars($row['phone'] ?? 'N/A') ?></div>
                                                        <div class="mb-2"><strong>Status:</strong> <span class="badge <?= $badgeClass ?>"><?= $row['status'] ?></span></div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- End Modal -->

                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- TAB 2: SUPPLIER VERIFICATION TABLE         -->
                <!-- ========================================== -->
                <div class="tab-pane fade" id="suppliers-pane" role="tabpanel" tabindex="0">
                    <div class="table-responsive">
                        <table id="suppliersTable" class="table table-hover align-middle mb-0 w-100 table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">ID</th>
                                    <th>Supplier Name</th>
                                    <th>Company Name</th>
                                    <th>Location</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($suppliers && $suppliers->num_rows > 0): ?>
                                    <?php while ($row = $suppliers->fetch_assoc()): ?>
                                        <tr>
                                            <td class="ps-3 fw-bold">#<?= str_pad($row['supplier_id'], 2, '0', STR_PAD_LEFT) ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($row['supplier_name']) ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    <i class="fa-solid fa-building me-1"></i><?= htmlspecialchars($row['company_name']) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($row['location']) ?></td>
                                            <td class="text-center">
                                                <?php
                                                    $badgeClass = match($row['status']) {
                                                        'Approved' => 'badge-approved',
                                                        'Rejected' => 'badge-rejected',
                                                        default    => 'badge-pending'
                                                    };
                                                ?>
                                                <span class="badge <?= $badgeClass ?> px-2 py-1">
                                                    <?= $row['status'] ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <!-- View Details Button -->
                                                    <button class="btn btn-sm btn-outline-info" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#supplierModal<?= $row['supplier_id'] ?>">
                                                        <i class="fa-solid fa-eye me-1"></i> View
                                                    </button>

                                                    <?php if ($row['status'] === 'Pending'): ?>
                                                        <!-- Approve Action Form -->
                                                        <form method="POST" class="d-inline" onsubmit="return confirm('Approve this supplier?');">
                                                            <input type="hidden" name="target_id" value="<?= $row['supplier_id'] ?>">
                                                            <input type="hidden" name="entity_type" value="supplier">
                                                            <input type="hidden" name="action_type" value="approve">
                                                            <button type="submit" class="btn btn-sm btn-success">
                                                                <i class="fa-solid fa-check me-1"></i> Approve
                                                            </button>
                                                        </form>

                                                        <!-- Reject Action Form -->
                                                        <button type="button" 
                                                                class="btn btn-sm btn-outline-danger btn-reject" 
                                                                data-id="<?= $row['supplier_id'] ?>" 
                                                                data-type="artisan" 
                                                                data-name="<?= htmlspecialchars($row['supplier_name'], ENT_QUOTES, 'UTF-8') ?>" 
                                                                title="Reject Application">
                                                            <i class="bi bi-x-circle"></i> Reject
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Supplier View Modal -->
                                        <div class="modal fade" id="supplierModal<?= $row['supplier_id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fw-bold">Supplier Details (#<?= str_pad($row['supplier_id'], 2, '0', STR_PAD_LEFT) ?>)</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-2"><strong>Supplier Name:</strong> <?= htmlspecialchars($row['supplier_name']) ?></div>
                                                        <div class="mb-2"><strong>Company Name:</strong> <?= htmlspecialchars($row['company_name']) ?></div>
                                                        <div class="mb-2"><strong>Location:</strong> <?= htmlspecialchars($row['location']) ?></div>
                                                        <div class="mb-2"><strong>Email:</strong> <?= htmlspecialchars($row['email'] ?? 'N/A') ?></div>
                                                        <div class="mb-2"><strong>Phone:</strong> <?= htmlspecialchars($row['phone'] ?? 'N/A') ?></div>
                                                        <div class="mb-2"><strong>Status:</strong> <span class="badge <?= $badgeClass ?>"><?= $row['status'] ?></span></div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- End Modal -->

                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>


    <!-- Reject Confirmation Modal -->
    <div class="modal fade" id="rejectUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-exclamation-circle text-danger display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Reject Application?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to reject <strong id="reject_entity_name"></strong>? Action cannot be undone.</p>
                    
                    <form method="POST" action="verify.php">
                        <!-- PHP POST Input Fields -->
                        <input type="hidden" name="action_type" value="reject">
                        <input type="hidden" name="target_id" id="reject_target_id">
                        <input type="hidden" name="entity_type" id="reject_entity_type">

                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-sm btn-danger px-3">Confirm Reject</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- JS Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            // 1. Table ကို တစ်ကြိမ်သာ Initialise လုပ်ပါ
            var artisansTable = $('#artisansTable').DataTable({
                pageLength: 10,
                responsive: true,
                autoWidth: false,
                order: [],
                language: {
                    lengthMenu: "_MENU_ entries per page",
                    zeroRecords: "No artisans pending verification.",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    paginate: { first: "«", previous: "‹", next: "›", last: "»" }
                },
                columnDefs: [
                    { targets: [4, 5], className: 'text-center' }
                ]
            });

            var suppliersTable = $('#suppliersTable').DataTable({
                pageLength: 10,
                responsive: true,
                autoWidth: false,
                order: [],
                language: {
                    lengthMenu: "_MENU_ entries per page",
                    zeroRecords: "No suppliers pending verification.",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    paginate: { first: "«", previous: "‹", next: "›", last: "»" }
                },
                columnDefs: [
                    { targets: [4, 5], className: 'text-center' }
                ]
            });

            // 2. Tab ပြောင်းလျှင် Column Size ညှိရန်အတွက် DataTable() ကို ထပ်မခေါ်ဘဲ ရေးနည်း
            $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            });
        });

        $(document).ready(function() {
            // Reject Button Click Handler
            $('.btn-reject').on('click', function() {
                var targetId = $(this).data('id');
                var entityType = $(this).data('type'); // 'artisan' or 'supplier'
                var entityName = $(this).data('name');

                // Modal Input values များ ထည့်သွင်းပေးခြင်း
                $('#reject_target_id').val(targetId);
                $('#reject_entity_type').val(entityType);
                $('#reject_entity_name').text(entityName);

                // Modal ကို ဖွင့်ပေးခြင်း
                $('#rejectUserModal').modal('show');
            });
        });
    </script>
</body>
</html>