<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$nama_guru = $_SESSION['nama'];

// Proses tambah kuis
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_kuis'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $link = mysqli_real_escape_string($conn, $_POST['link_google_form']);
    $nilai_minimal = mysqli_real_escape_string($conn, $_POST['nilai_minimal']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    $query = "INSERT INTO daftar_kuis (judul, link_google_form, nilai_minimal, deskripsi, status) 
              VALUES ('$judul', '$link', '$nilai_minimal', '$deskripsi', 'nonaktif')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['toast_success'] = "✅ Kuis berhasil ditambahkan!";
    } else {
        $_SESSION['toast_error'] = "❌ Gagal menambahkan kuis!";
    }
    header("Location: setting_kuis.php");
    exit();
}

// Proses edit kuis
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_kuis'])) {
    $id = mysqli_real_escape_string($conn, $_POST['kuis_id']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $link = mysqli_real_escape_string($conn, $_POST['link_google_form']);
    $nilai_minimal = mysqli_real_escape_string($conn, $_POST['nilai_minimal']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    $query = "UPDATE daftar_kuis SET 
              judul = '$judul',
              link_google_form = '$link',
              nilai_minimal = '$nilai_minimal',
              deskripsi = '$deskripsi'
              WHERE id = '$id'";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['toast_success'] = "✅ Kuis berhasil diupdate!";
    } else {
        $_SESSION['toast_error'] = "❌ Gagal mengupdate kuis!";
    }
    header("Location: setting_kuis.php");
    exit();
}

// Proses hapus kuis
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    $query = "DELETE FROM daftar_kuis WHERE id = '$id'";
    if (mysqli_query($conn, $query)) {
        $_SESSION['toast_success'] = "✅ Kuis berhasil dihapus!";
    } else {
        $_SESSION['toast_error'] = "❌ Gagal menghapus kuis!";
    }
    header("Location: setting_kuis.php");
    exit();
}

// Proses aktifkan kuis
if (isset($_GET['aktifkan'])) {
    $id = mysqli_real_escape_string($conn, $_GET['aktifkan']);
    mysqli_query($conn, "UPDATE daftar_kuis SET status = 'nonaktif'");
    $query = "UPDATE daftar_kuis SET status = 'aktif' WHERE id = '$id'";
    if (mysqli_query($conn, $query)) {
        $_SESSION['toast_success'] = "✅ Kuis berhasil diaktifkan!";
    } else {
        $_SESSION['toast_error'] = "❌ Gagal mengaktifkan kuis!";
    }
    header("Location: setting_kuis.php");
    exit();
}

// Proses nonaktifkan kuis
if (isset($_GET['nonaktifkan'])) {
    $id = mysqli_real_escape_string($conn, $_GET['nonaktifkan']);
    $query = "UPDATE daftar_kuis SET status = 'nonaktif' WHERE id = '$id'";
    if (mysqli_query($conn, $query)) {
        $_SESSION['toast_success'] = "✅ Kuis berhasil dinonaktifkan!";
    } else {
        $_SESSION['toast_error'] = "❌ Gagal menonaktifkan kuis!";
    }
    header("Location: setting_kuis.php");
    exit();
}

// Ambil semua daftar kuis
$kuis_query = mysqli_query($conn, "SELECT * FROM daftar_kuis ORDER BY 
    CASE status WHEN 'aktif' THEN 0 ELSE 1 END, 
    created_at DESC");
$total_kuis = mysqli_num_rows($kuis_query);

$aktif_query = mysqli_query($conn, "SELECT * FROM daftar_kuis WHERE status = 'aktif' LIMIT 1");
$ada_kuis_aktif = mysqli_num_rows($aktif_query) > 0;
$kuis_aktif = mysqli_fetch_assoc($aktif_query);

$notif_jobsheet = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'submit'"))['total'];
$notif_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'laporan'"))['total'];

$toast_success = isset($_SESSION['toast_success']) ? $_SESSION['toast_success'] : null;
$toast_error = isset($_SESSION['toast_error']) ? $_SESSION['toast_error'] : null;
unset($_SESSION['toast_success']);
unset($_SESSION['toast_error']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Setting Kuis - K3 TBSM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fb;
            overflow-x: hidden;
        }

        .logo-icon,
        .logo-icon-smk {
            display: inline-block;
            position: relative;
            top: -2px;
        }

        .logo-icon {
            height: 60px;
            width: auto;
            object-fit: contain;
            vertical-align: middle;
            margin-right: 10px;
        }

        .logo-icon-smk {
            height: 35px;
            vertical-align: middle;
            margin-right: 10px;
        }

        /* ========== SIDEBAR (Mobile First) ========== */
        .sidebar {
            position: fixed;
            left: -280px;
            top: 0;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #0f1228 0%, #1a1f3a 100%);
            transition: left 0.3s ease;
            z-index: 1050;
            overflow-y: auto;
        }
        .sidebar::-webkit-scrollbar { width: 3px; }
        .sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
        .sidebar::-webkit-scrollbar-thumb { background: #ff6b35; border-radius: 10px; }
        .sidebar.open { left: 0; }
        .sidebar-header { padding: 25px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header .logo-icon { width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; }
        .sidebar-header .logo-icon i { font-size: 26px; color: white; }
        .sidebar-header h4 { font-weight: 700; color: white; }
        .nav-menu { padding: 20px 15px; }
        .nav-item { list-style: none; margin-bottom: 8px; }
        .nav-link-custom { display: flex; align-items: center; padding: 12px 16px; color: #a0a3c5; text-decoration: none; border-radius: 12px; transition: all 0.3s; font-weight: 500; }
        .nav-link-custom i { width: 24px; margin-right: 12px; }
        .nav-link-custom:hover { background: rgba(255,107,53,0.15); color: #ff6b35; }
        .nav-link-custom.active { background: linear-gradient(135deg, #ff6b35, #ff4757); color: white; }
        .nav-badge { background: #ff4757; color: white; border-radius: 20px; padding: 2px 8px; font-size: 10px; font-weight: 600; margin-left: auto; }
        .nav-divider { height: 1px; background: rgba(255,255,255,0.08); margin: 20px 0; }
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1040;
            display: none;
        }
        .sidebar-overlay.active { display: block; }

        /* ========== MAIN CONTENT (Mobile First) ========== */
        .main-content {
            padding: 16px;
            min-height: 100vh;
            width: 100%;
        }

        /* ========== TOP NAVIGATION ========== */
        .top-nav {
            background: white;
            border-radius: 20px;
            padding: 12px 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #eef2ff;
            gap: 12px;
            flex-wrap: wrap;
        }
        .nav-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .hamburger-btn {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }
        .hamburger-btn:hover { background: #ff6b35; border-color: #ff6b35; color: white; }
        .page-title h1 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0;
        }
        .page-title p {
            font-size: 0.65rem;
            color: #64748b;
            margin-bottom: 0;
            display: none;
        }
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            padding: 5px 12px;
            border-radius: 40px;
            flex-shrink: 0;
        }
        .admin-avatar {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .admin-avatar i { font-size: 0.85rem; }
        .admin-info .name { font-size: 0.75rem; font-weight: 700; }
        .admin-info .role { font-size: 0.6rem; color: #64748b; }

        /* ========== BUTTON TAMBAH ========== */
        .btn-tambah {
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            width: 100%;
            margin-bottom: 16px;
        }

        /* ========== INFO CARDS GRID ========== */
        .info-cards {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }
        .info-card-mini {
            background: white;
            border-radius: 20px;
            padding: 15px;
            border: 1px solid #eef2ff;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .info-card-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .info-card-text h4 { font-size: 1.4rem; font-weight: 800; margin-bottom: 0; }
        .info-card-text p { font-size: 0.7rem; color: #64748b; margin-bottom: 0; }

        /* ========== CARD VIEW UNTUK KUIS (Mobile) ========== */
        .kuis-card-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .kuis-item-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            overflow: hidden;
            transition: all 0.3s;
        }
        .kuis-item-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .card-header-kuis {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            padding: 14px 16px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .card-header-kuis h6 {
            font-size: 0.9rem;
            font-weight: 700;
            margin-bottom: 0;
        }
        .card-body-kuis { padding: 16px; }
        .info-row-kuis {
            display: flex;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 8px;
        }
        .info-label-kuis {
            width: 100px;
            font-size: 0.7rem;
            color: #64748b;
            flex-shrink: 0;
        }
        .info-value-kuis {
            flex: 1;
            font-size: 0.75rem;
            font-weight: 500;
            word-break: break-all;
        }
        .link-google {
            background: #f8fafc;
            padding: 8px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            word-break: break-all;
        }
        .link-google i { color: #ea4335; margin-right: 6px; }
        .status-badge-active, .status-badge-inactive {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 30px;
            font-size: 0.65rem;
            font-weight: 600;
        }
        .status-badge-active { background: #dcfce7; color: #166534; }
        .status-badge-inactive { background: #f1f5f9; color: #64748b; }
        .action-buttons-card {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
            flex-wrap: wrap;
        }
        .btn-action-card {
            flex: 1;
            padding: 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }
        .btn-activate-card { background: #dcfce7; color: #166534; }
        .btn-activate-card:hover { background: #166534; color: white; }
        .btn-deactivate-card { background: #fef3c7; color: #d97706; }
        .btn-deactivate-card:hover { background: #d97706; color: white; }
        .btn-edit-card { background: #eef2ff; color: #4f46e5; }
        .btn-edit-card:hover { background: #4f46e5; color: white; }
        .btn-delete-card { background: #fee2e2; color: #dc2626; }
        .btn-delete-card:hover { background: #dc2626; color: white; }

        /* ========== TABEL VIEW (Desktop) ========== */
        .table-view {
            display: none;
        }
        .table-kuis-container {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            overflow-x: auto;
        }
        .table-kuis {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }
        .table-kuis th {
            padding: 12px 12px;
            background: #f8fafc;
            font-size: 0.7rem;
            font-weight: 700;
            border-bottom: 1px solid #eef2ff;
            text-align: left;
        }
        .table-kuis td {
            padding: 12px 12px;
            font-size: 0.75rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .table-kuis tr:last-child td { border-bottom: none; }
        .google-link-table {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #f8fafc;
            padding: 4px 8px;
            border-radius: 30px;
            font-size: 0.7rem;
            text-decoration: none;
            color: #475569;
        }
        .action-buttons-table {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn-action-table {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            cursor: pointer;
            font-size: 0.7rem;
        }

        /* Toast */
        .toast-notification {
            position: fixed;
            top: 70px;
            right: 10px;
            left: 10px;
            background: white;
            border-radius: 14px;
            padding: 12px 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInRight 0.3s ease;
            border-left: 4px solid;
        }
        .toast-notification.success { border-left-color: #4caf50; }
        .toast-notification.error { border-left-color: #f44336; }
        .toast-message { flex: 1; font-size: 0.8rem; }
        .toast-close { background: none; border: none; font-size: 1rem; cursor: pointer; }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; visibility: hidden; }
        }

        /* ========== TABLET (≥768px) ========== */
        @media (min-width: 768px) {
            .main-content { padding: 20px; }
            .top-nav { padding: 12px 20px; }
            .page-title p { display: block; }
            .btn-tambah { width: auto; margin-bottom: 0; }
            .info-cards { grid-template-columns: repeat(3, 1fr); gap: 16px; }
            .toast-notification { right: 20px; left: auto; min-width: 320px; top: 20px; }
        }

        /* ========== DESKTOP (≥992px) ========== */
        @media (min-width: 992px) {
            .main-content { margin-left: 280px; padding: 24px 32px; max-width: calc(100% - 280px); }
            .sidebar { left: 0; }
            .hamburger-btn { display: none; }
            .page-title h1 { font-size: 1.5rem; }
            
            /* Tampilkan tabel, sembunyikan card view */
            .card-view { display: none; }
            .table-view { display: block; }
            
            .btn-tambah { width: auto; }
            .info-cards { gap: 20px; }
        }

        /* Info Status */
        .info-status {
            margin-top: 20px;
            padding: 12px 16px;
            background: white;
            border-radius: 16px;
            border: 1px solid #eef2ff;
            font-size: 0.75rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
        }
        .empty-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
        }
        .empty-icon i { font-size: 2rem; color: #cbd5e1; }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header text-center">
        <img src="../assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">
        <h4>K3 TBSM</h4>
        <p>Panel Guru / Admin</p>
    </div>
    <ul class="nav-menu">
        <li class="nav-item"><a href="index.php" class="nav-link-custom"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
        <li class="nav-item"><a href="monitoring.php" class="nav-link-custom"><i class="fas fa-users"></i><span>Monitoring Siswa</span></a></li>
        <li class="nav-item"><a href="setting_kuis.php" class="nav-link-custom active"><i class="fas fa-google"></i><span>Setting Kuis</span></a></li>
        <li class="nav-item"><a href="jobsheet_review.php" class="nav-link-custom"><i class="fas fa-tasks"></i><span>Review Jobsheet</span><?php if($notif_jobsheet > 0): ?><span class="nav-badge"><?php echo $notif_jobsheet; ?></span><?php endif; ?></a></li>
        <li class="nav-item"><a href="laporan_insiden.php" class="nav-link-custom"><i class="fas fa-exclamation-triangle"></i><span>Laporan Insiden</span><?php if($notif_laporan > 0): ?><span class="nav-badge"><?php echo $notif_laporan; ?></span><?php endif; ?></a></li>
        <div class="nav-divider"></div>
        <li class="nav-item"><a href="kelola_guru.php" class="nav-link-custom"><i class="fas fa-chalkboard-user"></i><span>Kelola Guru</span></a></li>
        <li class="nav-item"><a href="tambah_guru.php" class="nav-link-custom"><i class="fas fa-user-plus"></i><span>Add Guru</span></a></li>
        <div class="nav-divider"></div>
        <li class="nav-item"><a href="../logout.php" class="nav-link-custom"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
    </ul>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <!-- TOP NAV -->
    <div class="top-nav">
        <div class="nav-left">
            <button class="hamburger-btn" id="hamburgerBtn"><i class="fas fa-bars"></i></button>
            <div class="page-title">
                <h1><i class="fab fa-google me-2" style="color: #ff6b35;"></i> Setting Kuis</h1>
                <p>Buat dan kelola daftar kuis Google Form</p>
            </div>
        </div>
        <div class="admin-profile">
            <div class="admin-avatar"><i class="fas fa-user-tie"></i></div>
            <div class="admin-info">
                <div class="name"><?php echo $nama_guru; ?></div>
                <div class="role">Admin</div>
            </div>
        </div>
    </div>

    <!-- INFO CARDS & BUTTON -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div class="info-cards w-100 w-md-auto">
            <div class="info-card-mini">
                <div class="info-card-icon"><i class="fas fa-list"></i></div>
                <div class="info-card-text"><h4><?php echo $total_kuis; ?></h4><p>Total Kuis</p></div>
            </div>
            <div class="info-card-mini">
                <div class="info-card-icon" style="background: linear-gradient(135deg, #4caf50, #45a049);"><i class="fas fa-check-circle"></i></div>
                <div class="info-card-text"><h4><?php echo $ada_kuis_aktif ? '1' : '0'; ?></h4><p>Kuis Aktif</p></div>
            </div>
            <div class="info-card-mini">
                <div class="info-card-icon" style="background: linear-gradient(135deg, #2196f3, #1976d2);"><i class="fas fa-users"></i></div>
                <div class="info-card-text"><h4><?php echo $total_kuis; ?></h4><p>Total Dibuat</p></div>
            </div>
        </div>
        <button class="btn-tambah" data-bs-toggle="modal" data-bs-target="#tambahModal">
            <i class="fas fa-plus me-2"></i> Tambah Kuis
        </button>
    </div>

    <!-- ========== CARD VIEW (Mobile) ========== -->
    <div class="card-view">
        <?php if($total_kuis > 0): ?>
            <?php mysqli_data_seek($kuis_query, 0); ?>
            <?php while($kuis = mysqli_fetch_assoc($kuis_query)): ?>
            <div class="kuis-item-card">
                <div class="card-header-kuis">
                    <h6><?php echo htmlspecialchars($kuis['judul']); ?></h6>
                    <?php if($kuis['status'] == 'aktif'): ?>
                        <span class="status-badge-active"><i class="fas fa-check-circle"></i> Aktif</span>
                    <?php else: ?>
                        <span class="status-badge-inactive"><i class="fas fa-pause-circle"></i> Nonaktif</span>
                    <?php endif; ?>
                </div>
                <div class="card-body-kuis">
                    <div class="info-row-kuis">
                        <div class="info-label-kuis"><i class="fas fa-link"></i> Link</div>
                        <div class="info-value-kuis">
                            <a href="<?php echo $kuis['link_google_form']; ?>" target="_blank" class="link-google text-decoration-none d-inline-block w-100">
                                <i class="fab fa-google"></i> <?php echo substr($kuis['link_google_form'], 0, 50); ?>...
                            </a>
                        </div>
                    </div>
                    <div class="info-row-kuis">
                        <div class="info-label-kuis"><i class="fas fa-star"></i> Nilai Min</div>
                        <div class="info-value-kuis"><?php echo $kuis['nilai_minimal']; ?></div>
                    </div>
                    <div class="info-row-kuis">
                        <div class="info-label-kuis"><i class="fas fa-calendar"></i> Dibuat</div>
                        <div class="info-value-kuis"><?php echo date('d/m/Y', strtotime($kuis['created_at'])); ?></div>
                    </div>
                    <?php if($kuis['deskripsi']): ?>
                    <div class="info-row-kuis">
                        <div class="info-label-kuis"><i class="fas fa-align-left"></i> Deskripsi</div>
                        <div class="info-value-kuis"><?php echo htmlspecialchars(substr($kuis['deskripsi'], 0, 80)); ?>...</div>
                    </div>
                    <?php endif; ?>
                    <div class="action-buttons-card">
                        <?php if($kuis['status'] == 'aktif'): ?>
                            <button class="btn-action-card btn-deactivate-card" onclick="confirmNonaktif('?nonaktifkan=<?php echo $kuis['id']; ?>')">
                                <i class="fas fa-pause"></i> Nonaktifkan
                            </button>
                        <?php else: ?>
                            <button class="btn-action-card btn-activate-card" onclick="confirmAktifkan('?aktifkan=<?php echo $kuis['id']; ?>')">
                                <i class="fas fa-play"></i> Aktifkan
                            </button>
                        <?php endif; ?>
                        <button class="btn-action-card btn-edit-card" onclick='editKuis(<?php echo json_encode($kuis); ?>)'>
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn-action-card btn-delete-card" onclick="confirmHapus('?hapus=<?php echo $kuis['id']; ?>')">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fab fa-google"></i></div>
                <h5 class="text-muted">Belum Ada Kuis</h5>
                <p class="small text-muted">Klik tombol "Tambah Kuis" untuk membuat kuis pertama</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========== TABLE VIEW (Desktop) ========== -->
    <div class="table-view">
        <div class="table-kuis-container">
            <div style="overflow-x: auto;">
                <table class="table-kuis">
                    <thead>
                        <tr><th>No</th><th>Judul Kuis</th><th>Link Google Form</th><th>Nilai Min</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php if($total_kuis > 0): ?>
                            <?php 
                            mysqli_data_seek($kuis_query, 0);
                            $no = 1; 
                            while($kuis = mysqli_fetch_assoc($kuis_query)): 
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><strong><?php echo htmlspecialchars($kuis['judul']); ?></strong><br><small class="text-muted"><?php echo substr($kuis['deskripsi'], 0, 30); ?>...</small></td>
                                <td>
                                    <a href="<?php echo $kuis['link_google_form']; ?>" target="_blank" class="google-link-table text-decoration-none">
                                        <i class="fab fa-google"></i> <?php echo substr($kuis['link_google_form'], 0, 30); ?>...
                                    </a>
                                </td>
                                <td><span class="badge" style="background:#fff7ed;color:#d97706;padding:4px 8px;border-radius:20px;"><?php echo $kuis['nilai_minimal']; ?></span></td>
                                <td>
                                    <?php if($kuis['status'] == 'aktif'): ?>
                                        <span class="status-badge-active"><i class="fas fa-check-circle"></i> Aktif</span>
                                    <?php else: ?>
                                        <span class="status-badge-inactive"><i class="fas fa-pause-circle"></i> Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?php echo date('d/m/Y', strtotime($kuis['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons-table">
                                        <?php if($kuis['status'] == 'aktif'): ?>
                                            <button class="btn-action-table btn-deactivate-card" onclick="confirmNonaktif('?nonaktifkan=<?php echo $kuis['id']; ?>')"><i class="fas fa-pause"></i></button>
                                        <?php else: ?>
                                            <button class="btn-action-table btn-activate-card" onclick="confirmAktifkan('?aktifkan=<?php echo $kuis['id']; ?>')"><i class="fas fa-play"></i></button>
                                        <?php endif; ?>
                                        <button class="btn-action-table btn-edit-card" onclick='editKuis(<?php echo json_encode($kuis); ?>)'><i class="fas fa-edit"></i></button>
                                        <button class="btn-action-table btn-delete-card" onclick="confirmHapus('?hapus=<?php echo $kuis['id']; ?>')"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center py-4">Belum ada kuis</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- INFO STATUS -->
    <div class="info-status">
        <i class="fas fa-info-circle me-1"></i>
        <?php if($ada_kuis_aktif): ?>
            ✅ Kuis <strong>"<?php echo htmlspecialchars($kuis_aktif['judul']); ?>"</strong> sedang aktif. Siswa akan melihat kuis ini.
        <?php else: ?>
            ⚠️ Tidak ada kuis yang aktif. Siswa akan melihat pesan "Belum ada kuis aktif".
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah Kuis -->
<div class="modal fade" id="tambahModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 24px;">
            <div class="modal-header" style="background: linear-gradient(135deg, #ff6b35, #ff4757); color: white;">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Tambah Kuis Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-semibold">Judul Kuis <span class="text-danger">*</span></label><input type="text" name="judul" class="form-control" placeholder="Contoh: Kuis K3 Bab 1" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Link Google Form <span class="text-danger">*</span></label><input type="url" name="link_google_form" class="form-control" placeholder="https://forms.gle/xxxxxxxxxx" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Nilai Minimal Lulus</label><input type="number" name="nilai_minimal" class="form-control" value="75" min="0" max="100"></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Deskripsi Kuis</label><textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi singkat tentang kuis..."></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_kuis" class="btn" style="background: #ff6b35; color: white;">Simpan Kuis</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kuis -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 24px;">
            <div class="modal-header" style="background: linear-gradient(135deg, #2196f3, #1976d2); color: white;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Kuis</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="kuis_id" id="edit_id">
                    <div class="mb-3"><label class="form-label fw-semibold">Judul Kuis</label><input type="text" name="judul" id="edit_judul" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Link Google Form</label><input type="url" name="link_google_form" id="edit_link" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Nilai Minimal Lulus</label><input type="number" name="nilai_minimal" id="edit_nilai" class="form-control" min="0" max="100"></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Deskripsi Kuis</label><textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="3"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_kuis" class="btn" style="background: #2196f3; color: white;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'toast-notification ' + type;
        toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i><span class="toast-message">${message}</span><button class="toast-close" onclick="this.parentElement.remove()">&times;</button>`;
        document.body.appendChild(toast);
        setTimeout(() => { if(toast) { toast.style.animation = 'fadeOut 0.3s ease'; setTimeout(() => toast.remove(), 300); } }, 4000);
    }
    
    <?php if($toast_success): ?> showToast('<?php echo addslashes($toast_success); ?>', 'success'); <?php endif; ?>
    <?php if($toast_error): ?> showToast('<?php echo addslashes($toast_error); ?>', 'error'); <?php endif; ?>
    
    function confirmAktifkan(url) {
        Swal.fire({ title: 'Aktifkan Kuis?', text: 'Kuis lain akan otomatis dinonaktifkan. Yakin ingin mengaktifkan kuis ini?', icon: 'question', showCancelButton: true, confirmButtonColor: '#4caf50', cancelButtonColor: '#6c757d', confirmButtonText: 'Ya, Aktifkan!', cancelButtonText: 'Batal' })
        .then((result) => { if (result.isConfirmed) window.location.href = url; });
    }
    function confirmNonaktif(url) {
        Swal.fire({ title: 'Nonaktifkan Kuis?', text: 'Kuis akan dinonaktifkan dan siswa tidak bisa mengerjakannya.', icon: 'question', showCancelButton: true, confirmButtonColor: '#ff9800', cancelButtonColor: '#6c757d', confirmButtonText: 'Ya, Nonaktifkan!', cancelButtonText: 'Batal' })
        .then((result) => { if (result.isConfirmed) window.location.href = url; });
    }
    function confirmHapus(url) {
        Swal.fire({ title: 'Hapus Kuis?', text: 'Kuis yang dihapus tidak dapat dikembalikan!', icon: 'warning', showCancelButton: true, confirmButtonColor: '#f44336', cancelButtonColor: '#6c757d', confirmButtonText: 'Ya, Hapus!', cancelButtonText: 'Batal' })
        .then((result) => { if (result.isConfirmed) window.location.href = url; });
    }
    function editKuis(kuis) {
        document.getElementById('edit_id').value = kuis.id;
        document.getElementById('edit_judul').value = kuis.judul;
        document.getElementById('edit_link').value = kuis.link_google_form;
        document.getElementById('edit_nilai').value = kuis.nilai_minimal;
        document.getElementById('edit_deskripsi').value = kuis.deskripsi;
        new bootstrap.Modal(document.getElementById('editModal')).show();
    }

    var sidebar = document.getElementById('sidebar'), overlay = document.getElementById('sidebarOverlay'), hamburgerBtn = document.getElementById('hamburgerBtn');
    function openSidebar() { sidebar.classList.add('open'); overlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('active'); document.body.style.overflow = ''; }
    hamburgerBtn?.addEventListener('click', openSidebar);
    overlay.addEventListener('click', closeSidebar);
    window.addEventListener('resize', function() { if(window.innerWidth >= 992) closeSidebar(); });
</script>

</body>
</html>