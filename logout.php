<?php
// session_start();
// session_destroy(); // Hapus semua sesi
// header("Location: index.php"); // Lempar balik ke login
// exit();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Kosongkan semua variabel session
$_SESSION = [];

// 2. Hapus cookie session di browser agar benar-benar bersih
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 3. Hancurkan session di server
session_destroy();

// 4. Redirect ke halaman login tanpa cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Location: index.php");
exit();
?>