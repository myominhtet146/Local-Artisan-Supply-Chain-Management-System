<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php'; // $conn variable ပါဝင်ရပါမည်

function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function sendJsonResponse($status, $message, $cartCount = 0) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'cart_count' => $cartCount
    ]);
    exit();
}

$is_logged_in = (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) 
                && (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Customer');

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_REQUEST['action'] ?? '';
$product_id = intval($_REQUEST['id'] ?? $_POST['product_id'] ?? 0);

// =========================================================================
// ACTION 1: ADD TO CART (MySQLi)
// =========================================================================
if ($action === 'add') {
    if (!$is_logged_in) {
        if (isAjaxRequest()) {
            sendJsonResponse('unauthorized', 'Please login to add items to cart.');
        } else {
            header("Location: login.php");
            exit();
        }
    }

    if ($product_id <= 0) {
        if (isAjaxRequest()) sendJsonResponse('error', 'Invalid Product ID.');
        header("Location: index.php");
        exit();
    }

    // Stock & Status ကို MySQLi ဖြင့် စစ်ဆေးခြင်း
    $stmt = mysqli_prepare($conn, "SELECT stock, status FROM products WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);

    if (!$product || $product['status'] !== 'Available') {
        if (isAjaxRequest()) sendJsonResponse('error', 'Product is currently unavailable.');
        header("Location: index.php");
        exit();
    }

    $current_qty = $_SESSION['cart'][$product_id] ?? 0;
    $new_qty = $current_qty + 1;

    if ($new_qty > $product['stock']) {
        if (isAjaxRequest()) sendJsonResponse('error', 'Sorry, max stock limit reached for this item.');
        header("Location: cart.php");
        exit();
    }

    $_SESSION['cart'][$product_id] = $new_qty;
    $total_cart_items = array_sum($_SESSION['cart']);

    if (isAjaxRequest()) {
        sendJsonResponse('success', 'Item successfully added to cart!', $total_cart_items);
    } else {
        header("Location: cart.php");
        exit();
    }
}

// =========================================================================
// ACTION 2: UPDATE QUANTITY (MySQLi)
// =========================================================================
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantity = intval($_POST['quantity'] ?? 1);

    if ($product_id > 0 && $quantity > 0) {
        $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE product_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $product = mysqli_fetch_assoc($result);

        if ($product) {
            if ($quantity <= $product['stock']) {
                $_SESSION['cart'][$product_id] = $quantity;
            } else {
                $_SESSION['cart'][$product_id] = $product['stock'];
            }
        }
    }

    header("Location: cart.php");
    exit();
}

// =========================================================================
// ACTION 3: REMOVE SINGLE ITEM
// =========================================================================
if ($action === 'remove' && $product_id > 0) {
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
    header("Location: cart.php");
    exit();
}

// =========================================================================
// ACTION 4: CLEAR ALL CART
// =========================================================================
if ($action === 'clear') {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit();
}

header("Location: index.php");
exit();
?>