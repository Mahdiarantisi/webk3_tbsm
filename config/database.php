<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'webk3_tbsm';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Fungsi cek login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fungsi cek role
function isGuru() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'guru';
}

function isSiswa() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'siswa';
}

// Redirect jika belum login
function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}
?>
