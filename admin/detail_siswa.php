<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$nama_guru = $_SESSION['nama'];
$siswa_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($siswa_id == 0) {
    header("Location: monitoring_siswa.php");
    exit();
}

// Ambil data siswa
$query_siswa = "SELECT * FROM users WHERE id = '$siswa_id' AND role = 'siswa'";
$result_siswa = mysqli_query($conn, $query_siswa);
if (mysqli_num_rows($result_siswa) == 0) {
    header("Location: monitoring_siswa.php");
    exit();
}
$siswa = mysqli_fetch_assoc($result_siswa);

// Ambil data nilai kuis Google Form
$query_kuis = "
    SELECT nilai, tanggal 
    FROM nilai_test 
    WHERE user_id = '$siswa_id' AND jenis_test = 'kuis_google' 
    ORDER BY id DESC LIMIT 1
";
$kuis_data = mysqli_fetch_assoc(mysqli_query($conn, $query_kuis));
$nilai_kuis = $kuis_data['nilai'] ?? null;
$tanggal_kuis = $kuis_data['tanggal'] ?? null;
$sudah_kuis = !is_null($nilai_kuis);

// Ambil statistik jobsheet
$query_jobsheet = "
    SELECT 
        COUNT(*) as total_jobsheet,
        SUM(CASE WHEN status = 'submit' THEN 1 ELSE 0 END) as perlu_dinilai,
        SUM(CASE WHEN status = 'dinilai' THEN 1 ELSE 0 END) as sudah_dinilai,
        AVG(nilai) as rata_nilai_jobsheet
    FROM jobsheet_tbsm 
    WHERE user_id = '$siswa_id'
";
$stat_jobsheet = mysqli_fetch_assoc(mysqli_query($conn, $query_jobsheet));

// Ambil riwayat jobsheet
$query_riwayat_jobsheet = "
    SELECT * FROM jobsheet_tbsm 
    WHERE user_id = '$siswa_id' 
    ORDER BY created_at DESC
";
$riwayat_jobsheet = mysqli_query($conn, $query_riwayat_jobsheet);

// Ambil statistik laporan insiden
$query_laporan = "
    SELECT 
        COUNT(*) as total_laporan,
        SUM(CASE WHEN status = 'laporan' THEN 1 ELSE 0 END) as baru,
        SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as diproses,
        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai
    FROM laporan_insiden 
    WHERE user_id = '$siswa_id'
";
$stat_laporan = mysqli_fetch_assoc(mysqli_query($conn, $query_laporan));

// Ambil riwayat laporan
$query_riwayat_laporan = "
    SELECT * FROM laporan_insiden 
    WHERE user_id = '$siswa_id' 
    ORDER BY created_at DESC
";
$riwayat_laporan = mysqli_query($conn, $query_riwayat_laporan);

// Hitung notifikasi
$notif_jobsheet = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'submit'"))['total'];
$notif_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'laporan'"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Detail Siswa - K3 TBSM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; overflow-x: hidden; width: 100%; }

        .logo-icon,
        .logo-icon-smk {
            display: inline-block;
            position: relative;
            top: -2px;
        }

        .logo-icon {
            height: 30px;
            vertical-align: middle;
            margin-right: 10px;
        }

        .logo-icon-smk {
            height: 35px;
            vertical-align: middle;
            margin-right: 10px;
        }
        
        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: -280px;
            top: 0;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #0f1228 0%, #1a1f3a 100%);
            box-shadow: 10px 0 30px rgba(0,0,0,0.3);
            transition: left 0.3s ease;
            z-index: 1050;
            overflow-y: auto;
        }
        .sidebar::-webkit-scrollbar { width: 3px; }
        .sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
        .sidebar::-webkit-scrollbar-thumb { background: #ff6b35; border-radius: 10px; }
        .sidebar.open { left: 0; }
        .sidebar-header { padding: 25px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header .logo-icon { width: 55px; height: 55px; background: linear-gradient(135deg, #ff6b35, #ff4757); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; }
        .sidebar-header .logo-icon i { font-size: 26px; color: white; }
        .sidebar-header h4 { font-weight: 700; color: white; margin-bottom: 5px; }
        .sidebar-header p { font-size: 12px; opacity: 0.6; margin-bottom: 0; color: white; }
        .nav-menu { padding: 20px 15px; }
        .nav-item { list-style: none; margin-bottom: 8px; }
        .nav-link-custom { display: flex; align-items: center; padding: 12px 16px; color: #a0a3c5; text-decoration: none; border-radius: 12px; transition: all 0.3s; font-weight: 500; }
        .nav-link-custom i { width: 24px; font-size: 1.1rem; margin-right: 12px; }
        .nav-link-custom span { flex: 1; }
        .nav-link-custom:hover { background: rgba(255,107,53,0.15); color: #ff6b35; }
        .nav-link-custom.active { background: linear-gradient(135deg, #ff6b35, #ff4757); color: white; box-shadow: 0 5px 15px rgba(255,107,53,0.3); }
        .nav-badge { background: #ff4757; color: white; border-radius: 20px; padding: 2px 8px; font-size: 10px; font-weight: 600; margin-left: auto; }
        .nav-divider { height: 1px; background: rgba(255,255,255,0.08); margin: 20px 0; }

        /* OVERLAY */
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1040; display: none; }
        .sidebar-overlay.active { display: block; }

        /* MAIN CONTENT */
        .main-content { 
            margin-left: 0; 
            padding: 20px; 
            transition: margin-left 0.3s; 
            min-height: 100vh; 
            width: 100%;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* TOP NAVIGATION */
        .top-nav {
            background: white;
            border-radius: 20px;
            padding: 12px 20px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            border: 1px solid #eef2ff;
            width: 100%;
            flex-wrap: nowrap;
        }
        .nav-left { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
        .nav-right { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
        .hamburger-btn {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            flex-shrink: 0;
        }
        .hamburger-btn:hover { background: #ff6b35; border-color: #ff6b35; color: white; }
        .page-title h1 { font-size: 1.2rem; font-weight: 700; margin-bottom: 0; }
        .page-title p { color: #64748b; margin-bottom: 0; font-size: 0.7rem; display: none; }
        
        .date-badge {
            background: #f8fafc;
            padding: 6px 14px;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 500;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            padding: 5px 14px 5px 10px;
            border-radius: 40px;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            transition: all 0.3s;
            flex-shrink: 0;
        }
        .admin-profile:hover { background: white; border-color: #ff6b35; }
        .admin-avatar { width: 34px; height: 34px; background: linear-gradient(135deg, #ff6b35, #ff4757); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; }
        .admin-avatar i { font-size: 0.9rem; }
        .admin-info .name { font-weight: 700; font-size: 0.8rem; line-height: 1.2; }
        .admin-info .role { font-size: 0.6rem; color: #64748b; }

        /* PROFILE CARD */
        .profile-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            overflow: hidden;
            margin-bottom: 24px;
        }
        .profile-header {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            padding: 30px;
            text-align: center;
            color: white;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 15px;
            border: 4px solid rgba(255,255,255,0.2);
        }
        .profile-name { font-size: 1.5rem; font-weight: 800; margin-bottom: 5px; }
        .profile-nis { font-size: 0.85rem; opacity: 0.7; }
        .profile-body { padding: 24px; }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .info-item {
            text-align: center;
            padding: 15px;
            background: #f8fafc;
            border-radius: 16px;
        }
        .info-label { font-size: 0.7rem; color: #64748b; margin-bottom: 5px; }
        .info-value { font-size: 1rem; font-weight: 700; }
        .badge-kuis-belum { background: #f1f5f9; color: #64748b; padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
        .badge-kuis-sudah { background: #4caf50; color: white; padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; font-weight: 600; display: inline-block; }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            border: 1px solid #eef2ff;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
        }
        .stat-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .stat-header h4 { font-size: 0.85rem; font-weight: 600; color: #64748b; margin-bottom: 0; }
        .stat-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .stat-icon.green { background: #ecfdf5; color: #10b981; }
        .stat-icon.orange { background: #fff7ed; color: #f97316; }
        .stat-value { font-size: 1.8rem; font-weight: 800; margin-bottom: 5px; }
        .stat-detail { display: flex; justify-content: space-between; margin-top: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9; font-size: 0.7rem; color: #64748b; }

        /* SECTION TITLE */
        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 24px 0 16px;
        }
        .section-title h3 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-title h3 i { color: #ff6b35; }

        /* TABLES */
        .table-wrapper {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            overflow-x: auto;
            margin-bottom: 24px;
        }
        .data-table { width: 100%; min-width: 600px; border-collapse: collapse; font-size: 0.8rem; }
        .data-table th { padding: 12px 16px; background: #f8fafc; font-weight: 700; font-size: 0.7rem; color: #475569; border-bottom: 1px solid #eef2ff; }
        .data-table td { padding: 10px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .badge-status { padding: 4px 10px; border-radius: 30px; font-size: 0.65rem; font-weight: 600; }
        .badge-submit { background: #fef3c7; color: #d97706; }
        .badge-dinilai { background: #dcfce7; color: #166534; }
        .badge-baru { background: #fee2e2; color: #dc2626; }
        .badge-diproses { background: #fef3c7; color: #d97706; }
        .badge-selesai { background: #dcfce7; color: #166534; }
        .btn-back {
            background: #f1f5f9;
            border: none;
            border-radius: 40px;
            padding: 8px 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-decoration: none;
            color: #475569;
            transition: all 0.3s;
        }
        .btn-back:hover { background: #e2e8f0; }

        /* DESKTOP */
        @media (min-width: 992px) {
            .main-content { margin-left: 280px; padding: 24px 32px; max-width: calc(100% - 280px); }
            .sidebar { left: 0; }
            .hamburger-btn { display: none; }
            .page-title h1 { font-size: 1.5rem; }
            .page-title p { display: block; }
        }

        /* TABLET */
        @media (min-width: 768px) and (max-width: 991px) {
            .main-content { padding: 20px; max-width: 100%; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
            .info-grid { grid-template-columns: repeat(3, 1fr); }
            .date-badge { display: inline-flex; }
        }

        /* MOBILE */
        @media (max-width: 767px) {
            .main-content { padding: 16px; max-width: 100%; }
            .top-nav { padding: 10px 16px; }
            .nav-left { gap: 10px; }
            .nav-right { gap: 8px; }
            .page-title h1 { font-size: 1rem; }
            .page-title p { display: none; }
            .date-badge { display: none; }
            .admin-info { display: none; }
            .admin-profile { padding: 4px 10px; }
            .admin-avatar { width: 30px; height: 30px; }
            .profile-header { padding: 20px; }
            .profile-avatar { width: 70px; height: 70px; font-size: 2rem; }
            .profile-name { font-size: 1.2rem; }
            .stats-grid { grid-template-columns: 1fr; gap: 12px; }
            .info-grid { grid-template-columns: 1fr; gap: 10px; }
            .section-title h3 { font-size: 0.95rem; }
        }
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
        <li class="nav-item"><a href="setting_kuis.php" class="nav-link-custom"><i class="fas fa-google"></i><span>Setting Kuis</span></a></li>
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

    <!-- TOP NAVIGATION -->
    <div class="top-nav">
        <div class="nav-left">
            <button class="hamburger-btn" id="hamburgerBtn"><i class="fas fa-bars"></i></button>
            <div class="page-title">
                <h1><i class="fas fa-user-graduate me-2" style="color: #ff6b35;"></i> Detail Siswa</h1>
                <p>Informasi lengkap profil dan aktivitas siswa</p>
            </div>
        </div>
        <div class="nav-right">
            <div class="date-badge"><i class="far fa-calendar-alt me-1"></i><?php echo date('d/m/Y'); ?></div>
            <div class="admin-profile">
                <div class="admin-avatar"><i class="fas fa-user-tie"></i></div>
                <div class="admin-info">
                    <div class="name"><?php echo $nama_guru; ?></div>
                    <div class="role">Admin</div>
                </div>
            </div>
        </div>
    </div>

    <!-- BACK BUTTON -->
    <div class="mb-3">
        <a href="javascript:history.back()" class="btn-back"><i class="fas fa-arrow-left me-2"></i> Kembali</a>
    </div>

    <!-- PROFILE CARD -->
    <div class="profile-card">
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user-graduate"></i>
            </div>
            <h2 class="profile-name"><?php echo $siswa['nama_lengkap']; ?></h2>
            <p class="profile-nis">NIS: <?php echo $siswa['nis_nip']; ?></p>
        </div>
        <div class="profile-body">
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label"><i class="fas fa-graduation-cap me-1"></i> Kelas</div>
                    <div class="info-value"><?php echo $siswa['kelas'] ?: 'Belum diisi'; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label"><i class="fas fa-calendar me-1"></i> Bergabung</div>
                    <div class="info-value"><?php echo date('d F Y', strtotime($siswa['created_at'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label"><i class="fab fa-google me-1"></i> Status Kuis</div>
                    <div class="info-value">
                        <?php if($sudah_kuis): ?>
                            <span class="badge-kuis-sudah">✅ Sudah (<?php echo $nilai_kuis; ?>)</span>
                        <?php else: ?>
                            <span class="badge-kuis-belum">⏳ Belum</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STATISTIK CARDS (Jobsheet & Laporan) -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <h4><i class="fas fa-tasks me-1"></i> Jobsheet</h4>
                <div class="stat-icon green"><i class="fas fa-clipboard-list"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_jobsheet['total_jobsheet'] ?? 0; ?></div>
            <div class="stat-detail"><span>📋 Total: <?php echo $stat_jobsheet['total_jobsheet'] ?? 0; ?></span><span>✅ Dinilai: <?php echo $stat_jobsheet['sudah_dinilai'] ?? 0; ?></span></div>
            <div class="stat-detail"><span>⏳ Perlu dinilai: <?php echo $stat_jobsheet['perlu_dinilai'] ?? 0; ?></span><span>📊 Rata: <?php echo round($stat_jobsheet['rata_nilai_jobsheet'] ?? 0); ?></span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4><i class="fas fa-exclamation-triangle me-1"></i> Laporan Insiden</h4>
                <div class="stat-icon orange"><i class="fas fa-bell"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_laporan['total_laporan'] ?? 0; ?></div>
            <div class="stat-detail"><span>📋 Total: <?php echo $stat_laporan['total_laporan'] ?? 0; ?></span><span>🆕 Baru: <?php echo $stat_laporan['baru'] ?? 0; ?></span></div>
            <div class="stat-detail"><span>⚙️ Diproses: <?php echo $stat_laporan['diproses'] ?? 0; ?></span><span>✅ Selesai: <?php echo $stat_laporan['selesai'] ?? 0; ?></span></div>
        </div>
    </div>

    <!-- RIWAYAT JOBSHEET -->
    <div class="section-title">
        <h3><i class="fas fa-tasks"></i> Riwayat Jobsheet</h3>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr><th>No</th><th>Judul Praktik</th><th>Komponen</th><th>Status</th><th>Nilai</th><th>Tanggal</th></tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if(mysqli_num_rows($riwayat_jobsheet) > 0) {
                    while($row = mysqli_fetch_assoc($riwayat_jobsheet)) {
                        $status_class = $row['status'] == 'submit' ? 'badge-submit' : 'badge-dinilai';
                        $status_text = $row['status'] == 'submit' ? '⏳ Perlu Dinilai' : '✅ Sudah Dinilai';
                ?>
                <tr><td><?php echo $no++; ?></td><td><?php echo $row['judul_praktik']; ?></td><td><?php echo $row['komponen_motor'] ?: '-'; ?></td><td><span class="badge-status <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td><td><?php echo $row['nilai'] ?: '-'; ?></td><td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td></tr>
                <?php } } else { ?>
                <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada jobsheet</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- RIWAYAT LAPORAN INSIDEN -->
    <div class="section-title">
        <h3><i class="fas fa-exclamation-triangle"></i> Riwayat Laporan Insiden</h3>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr><th>No</th><th>Judul Laporan</th><th>Lokasi</th><th>Status</th><th>Tanggal Kejadian</th></tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if(mysqli_num_rows($riwayat_laporan) > 0) {
                    while($row = mysqli_fetch_assoc($riwayat_laporan)) {
                        $status_class = '';
                        if($row['status'] == 'laporan') $status_class = 'badge-baru';
                        elseif($row['status'] == 'diproses') $status_class = 'badge-diproses';
                        else $status_class = 'badge-selesai';
                        $status_text = $row['status'] == 'laporan' ? '🆕 Baru' : ($row['status'] == 'diproses' ? '⚙️ Diproses' : '✅ Selesai');
                ?>
                <tr><td><?php echo $no++; ?></td><td><?php echo $row['judul_laporan']; ?></td><td><?php echo $row['lokasi_kejadian'] ?: '-'; ?></td><td><span class="badge-status <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td><td><?php echo date('d/m/Y', strtotime($row['tanggal_kejadian'])); ?></td></tr>
                <?php } } else { ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada laporan insiden</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

</div>

<script>
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var hamburgerBtn = document.getElementById('hamburgerBtn');
    
    function openSidebar() { 
        sidebar.classList.add('open'); 
        overlay.classList.add('active'); 
        document.body.style.overflow = 'hidden'; 
    }
    
    function closeSidebar() { 
        sidebar.classList.remove('open'); 
        overlay.classList.remove('active'); 
        document.body.style.overflow = ''; 
    }
    
    if (hamburgerBtn) {
        hamburgerBtn.addEventListener('click', openSidebar);
    }
    overlay.addEventListener('click', closeSidebar);
    
    document.querySelectorAll('.nav-link-custom').forEach(function(link) { 
        link.addEventListener('click', function() { 
            if(window.innerWidth < 992) closeSidebar(); 
        }); 
    });
    
    window.addEventListener('resize', function() { 
        if(window.innerWidth >= 992) { 
            sidebar.classList.remove('open'); 
            overlay.classList.remove('active'); 
            document.body.style.overflow = ''; 
        } 
    });
</script>

</body>
</html>