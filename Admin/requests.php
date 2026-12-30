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

// Filter Variables ရယူခြင်း
$search   = isset($_GET['search']) ? trim($_GET['search']) : '';
$status   = isset($_GET['status']) ? trim($_GET['status']) : '';
$artisan  = isset($_GET['artisan']) ? trim($_GET['artisan']) : '';
$supplier = isset($_GET['supplier']) ? trim($_GET['supplier']) : '';
$material = isset($_GET['material']) ? trim($_GET['material']) : '';

// Base Query (SQL Comments များကို ဖယ်ရှားထားပြီး u.username ဟု ပြင်ဆင်ထားပါသည်)
$sql = "SELECT mr.request_id,
               mr.quantity,
               mr.message,
               mr.status,
               mr.request_date,
               ap.artisan_id,
               COALESCE(u.full_name, 'Unknown') AS artisan_name,
               rm.material_id,
               rm.material_name,
               rm.unit,
               sp.supplier_id,
               sp.company_name AS supplier_name
        FROM material_requests mr
        LEFT JOIN artisan_profiles ap ON mr.artisan_id = ap.artisan_id
        LEFT JOIN users u ON ap.user_id = u.user_id
        LEFT JOIN raw_materials rm ON mr.material_id = rm.material_id
        LEFT JOIN supplier_profiles sp ON rm.supplier_id = sp.supplier_id
        WHERE 1=1";

$params = [];
$types  = "";

// Filter Conditioning
if (!empty($search)) {
    $sql .= " AND (u.username LIKE ? OR sp.company_name LIKE ? OR rm.material_name LIKE ? OR mr.request_id LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ssss";
}

if (!empty($status)) {
    $sql .= " AND mr.status = ?";
    $params[] = $status;
    $types .= "s";
}

if (!empty($artisan)) {
    $sql .= " AND mr.artisan_id = ?";
    $params[] = $artisan;
    $types .= "i";
}

if (!empty($supplier)) {
    $sql .= " AND rm.supplier_id = ?";
    $params[] = $supplier;
    $types .= "i";
}

if (!empty($material)) {
    $sql .= " AND mr.material_id = ?";
    $params[] = $material;
    $types .= "i";
}

$sql .= " ORDER BY mr.request_date DESC";

// Prepare Query
$stmt = $conn->prepare($sql);

// Query Error စစ်ဆေးရန် Handling ထည့်သွင်းခြင်း
if (!$stmt) {
    die("SQL Prepare Failed: " . $conn->error);
}

// Bind Parameters (Filter များ ရှိမှသာ အလုပ်လုပ်မည်)
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Dropdown Filters အတွက် Data များကို ဆွဲထုတ်ခြင်း
$artisans  = $conn->query("SELECT ap.artisan_id, u.full_name FROM artisan_profiles ap JOIN users u ON ap.user_id = u.user_id");
$suppliers = $conn->query("SELECT supplier_id, company_name FROM supplier_profiles");
$materials = $conn->query("SELECT material_id, material_name FROM raw_materials");
?>

<?php require_once 'head.php'; ?>

<body>

    <!-- Sidebar Navigation -->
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
            <a href="requests.php" class="active"><i class="bi bi-clipboard-check"></i> Material Requests</a>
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

    <!-- Main Content Area -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fa-solid =>📋 me-2"></i>Material Requests</h3>
                <p class="text-muted mb-0">Monitor material requests between the artisan and the supplier.</p>
            </div>
        </div>

        <!-- Filter & Search Bar Section -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="material_requests.php" class="row g-3">
                    <!-- Search Input -->
                    <div class="col-md-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search ID, Artisan, Supplier..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>

                    <!-- Filter by Status -->
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">Status All</option>
                            <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="Approved" <?= $status === 'Approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="Rejected" <?= $status === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                            <option value="Delivered" <?= $status === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                        </select>
                    </div>

                    <!-- Filter by Artisan -->
                    <div class="col-md-2">
                        <select name="artisan" class="form-select">
                            <option value="">Artisan All</option>
                            <?php while ($row = $artisans->fetch_assoc()): ?>
                                <option value="<?= $row['artisan_id'] ?>" <?= $artisan == $row['artisan_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['full_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Filter by Supplier -->
                    <div class="col-md-2">
                        <select name="supplier" class="form-select">
                            <option value="">Supplier All</option>
                            <?php while ($row = $suppliers->fetch_assoc()): ?>
                                <option value="<?= $row['supplier_id'] ?>" <?= $supplier == $row['supplier_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['company_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Filter by Material -->
                    <div class="col-md-2">
                        <select name="material" class="form-select">
                            <option value="">Material All</option>
                            <?php while ($row = $materials->fetch_assoc()): ?>
                                <option value="<?= $row['material_id'] ?>" <?= $material == $row['material_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['material_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Filter Action Buttons -->
                    <div class="col-md-1 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i></button>
                        <a href="material_requests.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Data Table Section -->
        <div class="dashboard-card">
            <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                <h5 class="fw-bold mb-0" style="font-size: 16px;">Material Requests</h5>
            </div>

            <div class="table-responsive">
                <!-- Table တွင် id="ordersTable" ထည့်သွင်းပေးထားပါသည် -->
                <table id="ordersTable" class="table table-hover align-middle mb-0 w-100 table-bordered" style="font-size: 14px;">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">ID</th>
                            <th>Artisan</th>
                            <th>Supplier</th>
                            <th>Material</th>
                            <th>Quantity</th>
                            <th>Unit</th>
                            <th class="text-center">Status</th>
                            <th>Request Date</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($result) && $result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="ps-3 fw-bold">#<?= str_pad($row['request_id'], 3, '0', STR_PAD_LEFT) ?></td>
                                    <td><?= htmlspecialchars($row['artisan_name'] ?? 'Unknown') ?></td>
                                    <td><?= htmlspecialchars($row['supplier_name'] ?? 'Unassigned') ?></td>
                                    <td><?= htmlspecialchars($row['material_name']) ?></td>
                                    <td class="text-center"><?= number_format($row['quantity'], 2) ?></td>
                                    <td><?= htmlspecialchars($row['unit'] ?? '') ?></td>
                                    <td class="text-center">
                                        <?php
                                            $badgeClass = match($row['status']) {
                                                'Pending'   => 'badge-pending',
                                                'Approved'  => 'badge-approved',
                                                'Rejected'  => 'badge-rejected',
                                                'Delivered' => 'badge-delivered',
                                                default     => 'bg-secondary'
                                            };
                                        ?>
                                        <span class="badge <?= $badgeClass ?> px-2 py-1" style="font-size:13px;">
                                            <?= $row['status'] ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y h:i A', strtotime($row['request_date'])) ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-info" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewModal<?= $row['request_id'] ?>">
                                            <i class="fa-solid fa-eye me-1"></i> View Details
                                        </button>
                                    </td>
                                </tr>

                                <!-- View Details Modal -->
                                <div class="modal fade" id="viewModal<?= $row['request_id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Request Details (#<?= str_pad($row['request_id'], 3, '0', STR_PAD_LEFT) ?>)</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3"><strong>Artisan:</strong> <?= htmlspecialchars($row['artisan_name'] ?? 'Unknown') ?></div>
                                                <div class="mb-3"><strong>Supplier:</strong> <?= htmlspecialchars($row['supplier_name'] ?? 'Unassigned') ?></div>
                                                <div class="mb-3"><strong>Material Required:</strong> <?= htmlspecialchars($row['material_name']) ?></div>
                                                <div class="mb-3"><strong>Quantity:</strong> <?= number_format($row['quantity'], 2) ?></div>
                                                <div class="mb-3"><strong>Unit:</strong> <?= htmlspecialchars($row['unit'] ?? '') ?></div>
                                                <div class="mb-3"><strong>Status:</strong> <span class="badge <?= $badgeClass ?>"><?= $row['status'] ?></span></div>
                                                <div class="mb-3"><strong>Request Date:</strong> <?= date('d M Y, h:i A', strtotime($row['request_date'])) ?></div>
                                                <div class="mb-3">
                                                    <strong>Message / Note:</strong>
                                                    <p class="p-2 bg-light border rounded mt-1 mb-0">
                                                        <?= !empty($row['message']) ? nl2br(htmlspecialchars($row['message'])) : 'No message attached.' ?>
                                                    </p>
                                                </div>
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

    <!-- JS Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#ordersTable').DataTable({
                pageLength: 10,
                responsive: true,
                autoWidth: false,
                searching: false, // Search bar ဖျောက်ထားသည်
                order: [],
                language: {
                    lengthMenu: "_MENU_ entries per page",
                    zeroRecords: "No data available in table",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    infoEmpty: "Showing 0 to 0 of 0 entries",
                    infoFiltered: "(filtered from _MAX_ total entries)",
                    paginate: {
                        first: "«",
                        previous: "‹",
                        next: "›",
                        last: "»"
                    }
                },
                columnDefs: [
                    { targets: [6, 8], className: 'text-center' },
                    { targets: [4], className: 'text-end' }
                ]
            });
        });
    </script>
</body>
</html>