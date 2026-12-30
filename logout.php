<?php
session_start();

// Session များကို ဖျက်ဆီးခြင်း (Cart ရော User Session ပါ ပျက်သွားမည်)
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Logout လုပ်ပြီးပါက Login Page သို့မဟုတ် Home သို့ ပြန်ပို့ခြင်း
header("Location: login.php");
exit();
?>