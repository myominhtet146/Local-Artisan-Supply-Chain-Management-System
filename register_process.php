<?php
session_start();

require_once 'config/database.php';

// MySQLi exception mode
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Only allow POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit();
}

try {

    /* =========================================================
       1. RECEIVE FORM DATA (With Key Name Fallbacks)
    ========================================================= */

    $fullName = trim($_POST['name'] ?? $_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $roleName = trim($_POST['role'] ?? '');

    $categoryId = (int)($_POST['category_id'] ?? 0);
    $companyName = trim($_POST['company_name'] ?? '');
    $address = trim($_POST['address'] ?? $_POST['business_address'] ?? $_POST['customer_address'] ?? '');
    $location = trim($_POST['location'] ?? $_POST['supplier_township'] ?? '');
    $experienceYear = (int)($_POST['experience_year'] ?? $_POST['experience_years'] ?? 0);
    $description = trim($_POST['description'] ?? '');


    /* =========================================================
       2. BASIC VALIDATION
    ========================================================= */

    if (
        empty($fullName) ||
        empty($email) ||
        empty($phone) ||
        empty($password) ||
        empty($roleName)
    ) {
        $_SESSION['error'] = "အချက်အလက်များကို အပြည့်အစုံ ဖြည့်စွက်ပေးပါ။ (Name, Email, Phone, Password, Role)";
        header("Location: register.php");
        exit();
    }

    // Email validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "မှန်ကန်သော Email Address ဖြည့်ပါ။";
        header("Location: register.php");
        exit();
    }

    // Password Strong Validation (Length, Letter, Number, Symbol)
    $hasLetter = preg_match('/[a-zA-Z]/', $password);
    $hasNumber = preg_match('/[0-9]/', $password);
    $hasSymbol = preg_match('/[^a-zA-Z0-9]/', $password);

    if (strlen($password) < 6 || !$hasLetter || !$hasNumber || !$hasSymbol) {
        $_SESSION['error'] = "Password တွင် အနည်းဆုံး 6 characters ရှိရမည်ဖြစ်ပြီး Letter, Number, Symbol များ ပါဝင်ရပါမည်။";
        header("Location: register.php");
        exit();
    }

    // Allowed roles check
    $allowedRoles = ['artisan', 'supplier', 'customer'];
    $roleLower = strtolower($roleName);

    if (!in_array($roleLower, $allowedRoles)) {
        $_SESSION['error'] = "ရွေးချယ်ထားသော Role မမှန်ပါ။";
        header("Location: register.php");
        exit();
    }

    // Role တစ်ခုချင်းစီအလိုက် မဖြစ်မနေ ဖြည့်ရမည့် Validation
    if ($roleLower === 'artisan') {
        if ($categoryId <= 0 || empty($location) || empty($address)) {
            $_SESSION['error'] = "Artisan အတွက် Craft Category, Location နှင့် Address များကို အပြည့်အစုံ ဖြည့်စွက်ပေးပါ။";
            header("Location: register.php");
            exit();
        }
    } elseif ($roleLower === 'supplier') {
        if (empty($companyName) || empty($location) || empty($address)) {
            $_SESSION['error'] = "Supplier အတွက် Company Name, Location နှင့် Address များကို အပြည့်အစုံ ဖြည့်စွက်ပေးပါ။";
            header("Location: register.php");
            exit();
        }
    }
    // } elseif ($roleLower === 'customer') {
    //     if (empty($address)) {
    //         $_SESSION['error'] = "Customer အတွက် Delivery Address ကို ဖြည့်စွက်ပေးပါ။";
    //         header("Location: register.php");
    //         exit();
    //     }
    // }


    /* =========================================================
       3. CHECK DUPLICATE EMAIL
    ========================================================= */

    $checkStmt = $conn->prepare("
        SELECT user_id
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        $checkStmt->close();
        $_SESSION['error'] = "ဤ Email ဖြင့် အကောင့်ဖွင့်ပြီးသား ဖြစ်နေပါသည်။";
        header("Location: register.php");
        exit();
    }

    $checkStmt->close();


    /* =========================================================
       4. GET ROLE ID
    ========================================================= */

    $roleStmt = $conn->prepare("
        SELECT role_id, role_name
        FROM roles
        WHERE LOWER(role_name) = LOWER(?)
        LIMIT 1
    ");

    $roleStmt->bind_param("s", $roleName);
    $roleStmt->execute();
    $roleResult = $roleStmt->get_result();
    $roleRow = $roleResult->fetch_assoc();

    if (!$roleRow) {
        $roleStmt->close();
        $_SESSION['error'] = "ရွေးချယ်ထားသော Role စနစ်ထဲတွင် မရှိသေးပါ။";
        header("Location: register.php");
        exit();
    }

    $roleId = (int)$roleRow['role_id'];
    $actualRoleName = strtolower($roleRow['role_name']);
    $roleStmt->close();


    /* =========================================================
       5. HASH PASSWORD
    ========================================================= */

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);


    /* =========================================================
       6. START DATABASE TRANSACTION
    ========================================================= */

    $conn->begin_transaction();


    /* =========================================================
       7. INSERT INTO USERS TABLE
    ========================================================= */

    $insertUserStmt = $conn->prepare("
        INSERT INTO users
        (
            role_id,
            full_name,
            email,
            password,
            phone,
            status
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            'Active'
        )
    ");

    $insertUserStmt->bind_param(
        "issss",
        $roleId,
        $fullName,
        $email,
        $hashedPassword,
        $phone
    );

    $insertUserStmt->execute();
    $newUserId = $conn->insert_id;
    $insertUserStmt->close();


    /* =========================================================
       8. ARTISAN REGISTRATION
    ========================================================= */

    if ($actualRoleName === 'artisan') {
        $artisanStmt = $conn->prepare("
            INSERT INTO artisan_profiles
            (
                user_id,
                category_id,
                address,
                location,
                experience_year,
                description,
                verification_status
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                'Pending'
            )
        ");

        $artisanStmt->bind_param(
            "iissis",
            $newUserId,
            $categoryId,
            $address,
            $location,
            $experienceYear,
            $description
        );

        $artisanStmt->execute();
        $artisanStmt->close();
    }


    /* =========================================================
       9. SUPPLIER REGISTRATION
    ========================================================= */

    if ($actualRoleName === 'supplier') {
        $supplierStmt = $conn->prepare("
            INSERT INTO supplier_profiles
            (
                user_id,
                company_name,
                address,
                location,
                description,
                verification_status
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                ?,
                'Pending'
            )
        ");

        $supplierStmt->bind_param(
            "issss",
            $newUserId,
            $companyName,
            $address,
            $location,
            $description
        );

        $supplierStmt->execute();
        $supplierStmt->close();
    }


    /* =========================================================
       10. COMMIT TRANSACTION
    ========================================================= */

    $conn->commit();


    /* =========================================================
       11. SUCCESS MESSAGE
    ========================================================= */

    if ($actualRoleName === 'artisan') {
        $_SESSION['success'] = "Artisan Account အောင်မြင်စွာ ဖန်တီးပြီးပါပြီ။ Admin မှ Verification ပြုလုပ်ပြီးပါက စတင်အသုံးပြုနိုင်ပါမည်။";
    } elseif ($actualRoleName === 'supplier') {
        $_SESSION['success'] = "Supplier Account အောင်မြင်စွာ ဖန်တီးပြီးပါပြီ။ Admin Verification ကို စောင့်ဆိုင်းပေးပါ။";
    } else {
        $_SESSION['success'] = "Customer Account အောင်မြင်စွာ ဖန်တီးပြီးပါပြီ။";
    }

    header("Location: login.php");
    exit();

} catch (Throwable $e) {

    /* =========================================================
       ROLLBACK IF ERROR
    ========================================================= */
    if (isset($conn) && $conn instanceof mysqli) {
        try {
            $conn->rollback();
        } catch (Exception $rollbackError) {
            // Ignore rollback failure
        }
    }

    $_SESSION['error'] = "Database Error: " . $e->getMessage();
    header("Location: register.php");
    exit();
}