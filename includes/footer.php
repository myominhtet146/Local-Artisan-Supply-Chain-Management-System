<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// Setting Fetch လုပ်ပေးမည့် Helper Function (မရှိသေးပါက)
if (!function_exists('getSetting')) {
    function getSetting($conn, $key, $default = '') {
        $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
        if ($stmt) {
            $stmt->bind_param("s", $key);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                return $row['setting_value'];
            }
        }
        return $default;
    }
}

// Database မှ dynamic data များကို ယူခြင်း
$siteName = getSetting($conn, 'site_name', 'Artisan Hub');
$contactAddress = getSetting($conn, 'site_address', 'Computer University Campus, Yangon, Myanmar');
$contactPhone   = getSetting($conn, 'site_phone', '+95 9 123 456 789');
$contactEmail   = getSetting($conn, 'site_email', 'support@artisanhub.com');

?>

<!-- FOOTER -->
    <footer class="bg-dark text-white pt-5 pb-3">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <i class="bi bi-shop me-2 fs-5 text-warning"></i>
                    <span class="fw-bold fs-4"><?php echo htmlspecialchars($siteName); ?></span>
                    <p class="text-secondary small">The Myanmar Traditional Crafts Project is a digital platform built to support and streamline the business workflows of local artisans.</p>
                </div>
                <div class="col-md-4">
                    <h5 class="fw-bold mb-3">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-secondary text-decoration-none">Home</a></li>
                        <li><a href="login.php" class="text-secondary text-decoration-none">Login</a></li>
                        <li><a href="register.php" class="text-secondary text-decoration-none">Register Account</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5 class="fw-bold mb-3">Contact Us</h5>
                    <p class="text-secondary small m-0"><i class="bi bi-geo-alt me-2"></i> <?php echo htmlspecialchars($contactAddress); ?></p>
                    <p class="text-secondary small m-0"><i class="bi bi-envelope me-2"></i> <?php echo htmlspecialchars($contactEmail); ?></p>
                    <p class="text-secondary small m-0"> <i class="bi bi-telephone-fill me-2"></i> <?php echo htmlspecialchars($contactPhone); ?></p>
                </div>
            </div>
            <hr class="border-secondary mt-4">
            <div class="text-center text-secondary small">
                &copy; <?= date('Y') ?> Local Artisan & Traditional Crafts Supply Chain System. All rights reserved.
            </div>
        </div>
    </footer>
