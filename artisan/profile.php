<?php
session_start();
require_once __DIR__ . '/../config/database.php';

/** @var mysqli $conn */

// Session Check
if (!isset($_SESSION['user_id'])) {

    header("Location: ../login.php");
    exit();
}
if (
    !isset($_SESSION['role_name']) ||
    strtolower($_SESSION['role_name']) !== 'artisan'
) {

    header("Location: ../login.php");
    exit();
}


$user_id = (int)$_SESSION['user_id'];
$msg = ''; 
$err = '';

// Update Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $location = mysqli_real_escape_string($conn, trim($_POST['location']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    $experience_year = (int)$_POST['experience_year'];
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));

    // 1. Handle Image Upload for `users` table
    $img_query = "";
    if (!empty($_FILES['profile_image']['name'])) {
        $file_name = time() . '_' . basename($_FILES['profile_image']['name']);
        $target = "../uploads/profiles/" . $file_name;
        
        // Ensure directory exists
        if (!is_dir("../uploads/profiles/")) {
            mkdir("../uploads/profiles/", 0777, true);
        }

        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
            $img_query = ", profile_image = '$file_name'";
        } else {
            $err = "Failed to upload profile image.";
        }
    }

    if (empty($err)) {
        // 2. Update `users` table (phone & profile_image)
        $sql_user = "UPDATE users SET phone = '$phone' $img_query WHERE user_id = $user_id";
        
        // 3. Update `artisan_profiles` table (location, address, experience_year, description)
        $sql_artisan = "UPDATE artisan_profiles 
                        SET location = '$location', 
                            address = '$address', 
                            experience_year = $experience_year, 
                            description = '$description' 
                        WHERE user_id = $user_id";

        if (mysqli_query($conn, $sql_user) && mysqli_query($conn, $sql_artisan)) {
            $msg = "Profile updated successfully!";
        } else {
            $err = "Failed to update profile: " . mysqli_error($conn);
        }
    }
}

// Fetch Profile Data (JOIN users, artisan_profiles, and craft_categories)
$query = mysqli_query($conn, "
    SELECT u.full_name, u.email, u.phone, u.profile_image, u.status AS account_status,
           a.location, a.address, a.experience_year, a.description, a.verification_status,
           c.category_name
    FROM users u 
    LEFT JOIN artisan_profiles a ON u.user_id = a.user_id 
    LEFT JOIN craft_categories c ON a.category_id = c.category_id
    WHERE u.user_id = $user_id 
    LIMIT 1
");

$data = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | Artisan Hub</title>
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
        .profile-img-preview { width: 90px; height: 90px; object-fit: cover; border-radius: 50%; border: 3px solid #6f4e37; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h4 class="fw-bold mb-4">My Profile</h4>

        <?php if($msg): ?><div class="alert alert-success alert-dismissible fade show"><?= $msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
        <?php if($err): ?><div class="alert alert-danger alert-dismissible fade show"><?= $err; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

        <div class="profile-card">
            <form method="POST" enctype="multipart/form-data">
                
                <!-- Profile Image & Header Summary -->
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <?php 
                        $img_src = !empty($data['profile_image']) && $data['profile_image'] !== 'default.png' 
                            ? "../uploads/profiles/" . htmlspecialchars($data['profile_image']) 
                            : "../uploads/profiles/default.png";
                    ?>
                    <img src="<?= $img_src; ?>" alt="Profile Image" class="profile-img-preview" onerror="this.src='https://via.placeholder.com/90?text=User'">
                    <div>
                        <h5 class="fw-bold mb-1"><?= htmlspecialchars($data['full_name']); ?></h5>
                        <p class="text-muted small mb-0"><i class="bi bi-tag-fill me-1"></i> Craft Category: <strong><?= htmlspecialchars($data['category_name'] ?? 'Not Set'); ?></strong></p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name (Read-only)</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($data['full_name']); ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email (Read-only)</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($data['email']); ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($data['phone'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Location / City</label>
                        <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($data['location'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Years of Experience</label>
                        <input type="number" name="experience_year" class="form-control" value="<?= (int)($data['experience_year'] ?? 0); ?>" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Verification Status</label>
                        <div>
                            <?php 
                                $v_status = $data['verification_status'] ?? 'Pending';
                                $v_badge = match($v_status) {
                                    'Approved' => 'bg-success',
                                    'Rejected' => 'bg-danger',
                                    default => 'bg-warning text-dark'
                                };
                            ?>
                            <span class="badge <?= $v_badge; ?> px-3 py-2"><?= ucfirst($v_status); ?></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Account Status</label>
                        <div>
                            <?php 
                                $acc_status = $data['account_status'] ?? 'Active';
                                $acc_badge = ($acc_status === 'Active') ? 'bg-success' : 'bg-secondary';
                            ?>
                            <span class="badge <?= $acc_badge; ?> px-3 py-2"><?= ucfirst($acc_status); ?></span>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Address</label>
                        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($data['address'] ?? ''); ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Artisan Bio / Description</label>
                        <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($data['description'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Change Profile Image</label>
                        <input type="file" name="profile_image" class="form-control" accept="image/*">
                    </div>
                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn text-white px-4" style="background: #6f4e37;">Save Profile Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>