<?php
// layouts/auth_and_config.php

// 1. Paksa durasi session & cookie 7 hari + path root eksplisit
$sessionLifetime = 604800; // 7 hari
ini_set('session.gc_maxlifetime', $sessionLifetime);
ini_set('session.cookie_lifetime', $sessionLifetime);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// 2. Cegah browser / Turbo meng-cache halaman terproteksi & redirect
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// 3. CEK LOGIN (SATPAM)
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// 4. KONEKSI DATABASE
include dirname(__DIR__) . '/config.php';

// 5. AMBIL DATA USER LOGIN
$id_user = $_SESSION['user_id'];
$role_user = $_SESSION['role'];

// --- LOGIKA NOTIFIKASI GLOBAL ---
$today = date('Y-m-d');
// Hitung Breakdown
$qBD = mysqli_query($conn, "SELECT * FROM tb_daily_reports WHERE category='Breakdown' AND status='Open'");
$cBD = mysqli_num_rows($qBD);
// Hitung Overdue
$qOD = mysqli_query($conn, "SELECT * FROM tb_projects WHERE due_date < '$today' AND status != 'Done'");
$cOD = mysqli_num_rows($qOD);

$totalNotif = $cBD + $cOD;

// 6. DATA TEAM LIST
$queryUsers = mysqli_query($conn, "SELECT short_name FROM tb_users 
                                   WHERE short_name IS NOT NULL 
                                     AND short_name != '' 
                                     AND is_field_member = 1");
$teamList = [];
while ($u = mysqli_fetch_assoc($queryUsers)) {
    $teamList[] = $u['short_name'];
}
?>