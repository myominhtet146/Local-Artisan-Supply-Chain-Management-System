<?php
session_start();
// Database connection
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if (!isset($_SESSION['role_name']) || strtolower($_SESSION['role_name']) !== 'admin') {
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


// Message ဖျက်သည့် Logic (Fixing the submit check)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_message') {
    $message_id = intval($_POST['message_id']);

    if ($message_id > 0) {
        $delete_stmt = mysqli_prepare($conn, "DELETE FROM contact_messages WHERE message_id = ?");
        mysqli_stmt_bind_param($delete_stmt, "i", $message_id);

        if (mysqli_stmt_execute($delete_stmt)) {
            $_SESSION['success_msg'] = "Message deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Failed to delete message.";
        }
        mysqli_stmt_close($delete_stmt);
    }
    
    header("Location: message.php");
    exit();
}

// Fetch Messages
$query = "SELECT * FROM contact_messages ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

?>

<?php require_once 'head.php' ?>
<body>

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
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="artisans.php"><i class="bi bi-palette"></i> Artisans</a>
            <a href="suppliers.php"><i class="bi bi-shop"></i> Suppliers</a>
            <a href="categories.php"><i class="bi bi-tags"></i> Craft Categories</a>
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
            <a href="message.php" class="active"><i class="bi bi-envelope-paper-fill"></i> Messages </a>
            <a href="settings.php"><i class="bi bi-gear"></i> Settings</a>

            <hr style="border-color: rgba(255,255,255,.15); margin: 15px 0;">
            <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </aside>

    <div class="main-content" style="margin-left: 250px; padding: 28px;">

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h1 class="page-title fw-bold">Contact Messages Management</h1>
                    <div class="page-subtitle">View and manage customer feedback and messages.</div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                    <h5 class="fw-bold mb-0" style="font-size: 16px;">Messages</h5>
                </div>

                <div class="table-responsive">
                    <table id="messagesTable" class="table table-hover align-middle w-100 table-bordered" style="font-size: 14px;">
                        <thead>
                            <tr class="text-start">
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th class="text-start">Phone</th>
                                <th>Message</th>
                                <th>Sent Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php $i = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr class="text-start">
                                        <td class="ps-4 fw-bold text-start"><?= $i++ ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['full_name']) ?></td>
                                        <td><a href="mailto:<?= htmlspecialchars($row['email']) ?>" class="text-decoration-none"><?= htmlspecialchars($row['email']) ?></a></td>
                                        <td class="text-start"><?= htmlspecialchars($row['phone']) ?></td>
                                        <td style="max-width: 300px;"><?= nl2br(htmlspecialchars($row['message'])) ?></td>
                                        <td class="small text-muted"><?= date('M d, Y h:i A', strtotime($row['created_at'])) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-danger btn-delete-message" 
                                                    data-id="<?php echo $row['message_id']; ?>" 
                                                    data-name="<?php echo htmlspecialchars($row['full_name']); ?>" 
                                                    title="Delete Message">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No messages found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
    </div>

    <div class="modal fade" id="deleteMessageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-exclamation-circle text-danger display-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Delete Message?</h6>
                    <p class="text-muted small mb-3">Are you sure you want to delete message from <strong id="delete_sender_name"></strong>? Action cannot be undone.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="delete_message">
                        <input type="hidden" name="message_id" id="delete_message_id">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-sm btn-danger px-3">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function () {
            // Sidebar Toggle for Mobile
            $('#toggleSidebar').on('click', function () {
                $('#sidebar').toggleClass('show');
            });

            // Initialize DataTables
            const table = $('#messagesTable').DataTable({
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                ordering: true,
                responsive: true,
                columnDefs: [
                    { orderable: false, targets: [6] } // Disable sorting on Action
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search messages...",
                    lengthMenu: "Show _MENU_ entries"
                }
            });

            // Open Delete Modal with Data Populate (Updated Script)
            $(document).on('click', '.btn-delete-message', function () {
                let id = $(this).data('id');
                let name = $(this).data('name');

                $('#delete_message_id').val(id);
                $('#delete_sender_name').text(name);

                $('#deleteMessageModal').modal('show');
            });
        });
    </script>
</body>
</html>