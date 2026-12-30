<?php
session_start();
require_once 'config/database.php'; // MySQLi connection ($conn)

// Enable MySQLi Error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Email နှင့် Password ဖြည့်စွက်ပေးပါ။";
        header("Location: login.php");
        exit();
    }

    try {
        // Query joining users and roles tables
        $sql = "SELECT u.user_id, u.full_name, u.email, u.password, u.status, u.profile_image, r.role_name 
                FROM users u 
                INNER JOIN roles r ON u.role_id = r.role_id 
                WHERE u.email = ? LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // 1. Verify Password
            if (password_verify($password, $user['password'])) {

                // 2. Check Account Status
                if ($user['status'] !== 'Active') {
                    $_SESSION['error'] = "သင်၏ အကောင့်အား ပိတ်ထားပါသည်။ Admin ထံ ဆက်သွယ်ပါ။";
                    header("Location: login.php");
                    exit();
                }

                // 3. Set Session Data
                $_SESSION['user_id']       = $user['user_id'];
                $_SESSION['full_name']     = $user['full_name'];
                $_SESSION['email']         = $user['email'];
                $_SESSION['role_name']     = $user['role_name'];
                $_SESSION['profile_image'] = $user['profile_image'];

                // 4. Role-based Dashboard Redirection
                $role = strtolower($user['role_name']);
                
                switch ($role) {
                    case 'admin':
                        header("Location: Admin/index.php");
                        break;
                    case 'artisan':
                        header("Location: artisan/dashboard.php");
                        break;
                    case 'supplier':
                        header("Location: supplier/dashboard.php");
                        break;
                    case 'customer':
                    default:
                        header("Location: index.php");
                        break;
                }
                exit();

            } else {
                $_SESSION['error'] = "Password မှားယွင်းနေပါသည်။";
                header("Location: login.php");
                exit();
            }

        } else {
            $_SESSION['error'] = "ဤ Email ဖြင့် အကောင့်ဖွင့်ထားခြင်း မရှိပါ။";
            header("Location: login.php");
            exit();
        }

        $stmt->close();

    } catch (mysqli_sql_exception $e) {
        $_SESSION['error'] = "Database Error: " . $e->getMessage();
        header("Location: login.php");
        exit();
    }

} else {
    header("Location: login.php");
    exit();
}
?>