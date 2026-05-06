<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$siswa_id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : 0;

if ($siswa_id > 0) {
    // Hapus data pre_test (karena kuis siswa menggunakan pre_test)
    $query = "DELETE FROM nilai_test WHERE user_id = '$siswa_id' AND jenis_test = 'pre_test'";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['toast_success'] = "✅ Kuis siswa berhasil direset! Siswa dapat mengerjakan ulang.";
    } else {
        $_SESSION['toast_error'] = "❌ Gagal mereset kuis: " . mysqli_error($conn);
    }
} else {
    $_SESSION['toast_error'] = "❌ ID siswa tidak valid!";
}

header("Location: monitoring.php");
exit();
?>