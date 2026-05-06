<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_nama = $_SESSION['nama'];

// Ambil ID guru yang akan dihapus
$id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : 0;

// Cek apakah guru dengan ID tersebut ada
$cek_query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$id' AND role = 'guru'");
$guru = mysqli_fetch_assoc($cek_query);

if (!$guru) {
    $_SESSION['error'] = "Data guru tidak ditemukan!";
    header("Location: kelola_guru.php");
    exit();
}

// Cegah admin menghapus akun sendiri
if ($id == $admin_id) {
    $_SESSION['error'] = "Anda tidak dapat menghapus akun sendiri!";
    header("Location: kelola_guru.php");
    exit();
}

// Proses hapus jika tombol konfirmasi ditekan
if (isset($_POST['confirm_delete'])) {
    $delete_query = mysqli_query($conn, "DELETE FROM users WHERE id = '$id' AND role = 'guru'");
    
    if ($delete_query) {
        $_SESSION['success'] = "Akun guru " . $guru['nama_lengkap'] . " berhasil dihapus!";
        header("Location: kelola_guru.php");
        exit();
    } else {
        $error = "Gagal menghapus akun guru: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Hapus Guru - K3 TBSM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; overflow-x: hidden; }
        .sidebar { position: fixed; left: -280px; top: 0; width: 280px; height: 100%; background: linear-gradient(180deg, #0f1228 0%, #1a1f3a 100%); transition: left 0.3s ease; z-index: 1050; overflow-y: auto; }
        .sidebar.open { left: 0; }
        .sidebar-header { padding: 25px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header .logo-icon { width: 55px; height: 55px; background: linear-gradient(135deg, #ff6b35, #ff4757); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; }
        .sidebar-header .logo-icon i { font-size: 26px; color: white; }
        .sidebar-header h4 { font-weight: 700; color: white; margin-bottom: 5px; }
        .sidebar-header p { font-size: 12px; opacity: 0.6; color: white; }
        .nav-menu { padding: 20px 15px; }
        .nav-item { list-style: none; margin-bottom: 8px; }
        .nav-link-custom { display: flex; align-items: center; padding: 12px 16px; color: #a0a3c5; text-decoration: none; border-radius: 12px; transition: all 0.3s; font-weight: 500; }
        .nav-link-custom i { width: 24px; margin-right: 12px; }
        .nav-link-custom:hover { background: rgba(255,107,53,0.15); color: #ff6b35; }
        .nav-link-custom.active { background: linear-gradient(135deg, #ff6b35, #ff4757); color: white; }
        .nav-divider { height: 1px; background: rgba(255,255,255,0.08); margin: 20px 0; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1040; display: none; }
        .sidebar-overlay.active { display: block; }
        .main-content { margin-left: 0; padding: 24px 32px; transition: margin-left 0.3s; min-height: 100vh; }
        .top-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
        .hamburger-btn { background: white; border: 1px solid #e2e8f0; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .hamburger-btn:hover { background: #ff6b35; border-color: #ff6b35; color: white; }
        .top-right { display: flex; align-items: center; gap: 20px; }
        .date-badge { background: white; padding: 8px 18px; border-radius: 40px; font-size: 0.85rem; border: 1px solid #e2e8f0; }
        .admin-profile { display: flex; align-items: center; gap: 12px; background: white; padding: 6px 16px 6px 12px; border-radius: 40px; border: 1px solid #e2e8f0; }
        .admin-avatar { width: 38px; height: 38px; background: linear-gradient(135deg, #ff6b35, #ff4757); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; }
        .admin-info .name { font-weight: 700; font-size: 0.85rem; }
        .admin-info .role { font-size: 0.7rem; color: #64748b; }
        
        /* Confirmation Card */
        .confirmation-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #eef2ff;
            overflow: hidden;
            max-width: 600px;
            margin: 0 auto;
        }
        .confirmation-header {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            padding: 25px 30px;
            color: white;
            text-align: center;
        }
        .confirmation-header h3 { font-weight: 700; margin-bottom: 5px; }
        .confirmation-body { padding: 30px; text-align: center; }
        .confirmation-body .warning-icon {
            width: 80px;
            height: 80px;
            background: #fee2e2;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .warning-icon i { font-size: 2.5rem; color: #dc2626; }
        .guru-info {
            background: #f8fafc;
            border-radius: 16px;
            padding: 15px;
            margin: 20px 0;
            text-align: left;
        }
        .guru-info p { margin-bottom: 8px; }
        .btn-confirm { background: #dc2626; border: none; padding: 12px 30px; border-radius: 50px; color: white; font-weight: 700; transition: all 0.3s; }
        .btn-confirm:hover { background: #b91c1c; transform: translateY(-2px); }
        .btn-cancel { background: #e2e8f0; border: none; padding: 12px 25px; border-radius: 50px; color: #475569; font-weight: 600; transition: all 0.3s; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-cancel:hover { background: #cbd5e1; }
        
        @media (min-width: 992px) { .main-content { margin-left: 280px; } .sidebar { left: 0; } .hamburger-btn { display: none; } }
        @media (max-width: 768px) { .main-content { padding: 16px; } .admin-info { display: none; } }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header text-center">
        <div class="logo-icon mx-auto"><i class="fas fa-motorcycle"></i></div>
        <h4>K3 TBSM</h4>
        <p>Panel Guru / Admin</p>
    </div>
    <ul class="nav-menu">
        <li class="nav-item"><a href="index.php" class="nav-link-custom"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
        <li class="nav-item"><a href="monitoring.php" class="nav-link-custom"><i class="fas fa-users"></i><span>Monitoring Siswa</span></a></li>
        <li class="nav-item"><a href="setting_kuis.php" class="nav-link-custom"><i class="fas fa-google"></i><span>Setting Kuis</span></a></li>
        <li class="nav-item"><a href="jobsheet_review.php" class="nav-link-custom"><i class="fas fa-tasks"></i><span>Review Jobsheet</span></a></li>
        <li class="nav-item"><a href="laporan_insiden.php" class="nav-link-custom"><i class="fas fa-exclamation-triangle"></i><span>Laporan Insiden</span></a></li>
        
        <div class="nav-divider"></div>
        <li class="nav-item"><a href="kelola_guru.php" class="nav-link-custom"><i class="fas fa-chalkboard-user"></i><span>Kelola Guru</span></a></li>
        <li class="nav-item"><a href="tambah_guru.php" class="nav-link-custom"><i class="fas fa-user-plus"></i><span>Add Guru</span></a></li>

        <div class="nav-divider"></div>
        <li class="nav-item"><a href="../logout.php" class="nav-link-custom"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
    </ul>
</div>

<div class="main-content">
    <div class="top-nav">
        <button class="hamburger-btn" id="hamburgerBtn"><i class="fas fa-bars"></i></button>
        <div class="top-right">
            <div class="date-badge"><i class="far fa-calendar-alt me-2 text-primary"></i><?php echo date('l, d F Y'); ?></div>
            <div class="admin-profile">
                <div class="admin-avatar"><i class="fas fa-user-tie"></i></div>
                <div class="admin-info"><div class="name"><?php echo $admin_nama; ?></div><div class="role">Administrator</div></div>
            </div>
        </div>
    </div>

    <div class="confirmation-card">
        <div class="confirmation-header">
            <h3><i class="fas fa-trash-alt me-2"></i> Hapus Akun Guru</h3>
            <p>Konfirmasi penghapusan akun</p>
        </div>
        <div class="confirmation-body">
            <div class="warning-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h5 class="fw-bold mb-2">Apakah Anda yakin?</h5>
            <p class="text-muted">Menghapus akun guru akan menghapus semua data terkait.<br>Tindakan ini tidak dapat dibatalkan!</p>
            
            <div class="guru-info">
                <p><strong><i class="fas fa-id-card me-2"></i> NIP:</strong> <?php echo $guru['nis_nip']; ?></p>
                <p><strong><i class="fas fa-user me-2"></i> Nama:</strong> <?php echo $guru['nama_lengkap']; ?></p>
                <p><strong><i class="fas fa-calendar me-2"></i> Tanggal Daftar:</strong> <?php echo date('d F Y', strtotime($guru['created_at'])); ?></p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger py-2 mb-3"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="d-flex gap-3 justify-content-center mt-3">
                <a href="kelola_guru.php" class="btn-cancel">
                    <i class="fas fa-arrow-left"></i> Batal
                </a>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="confirm_delete" class="btn-confirm" onclick="return confirm('Yakin ingin menghapus akun guru <?php echo $guru['nama_lengkap']; ?>?')">
                        <i class="fas fa-trash-alt me-2"></i> Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    function openSidebar() { sidebar.classList.add('open'); overlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('active'); document.body.style.overflow = ''; }
    hamburgerBtn?.addEventListener('click', openSidebar);
    overlay.addEventListener('click', closeSidebar);
    window.addEventListener('resize', () => { if (window.innerWidth >= 992) { sidebar.classList.remove('open'); overlay.classList.remove('active'); document.body.style.overflow = ''; } });
</script>
</body>
</html>