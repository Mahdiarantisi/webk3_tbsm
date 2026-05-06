<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$nama_guru = $_SESSION['nama'];

// Ambil data statistik (tanpa nilai test)
$total_siswa = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'siswa'"))['total'];
$total_jobsheet = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm"))['total'];
$notif_jobsheet = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'submit'"))['total'];
$notif_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'laporan'"))['total'];
$total_notifikasi = $notif_jobsheet + $notif_laporan;

// Ambil statistik kuis dari Google Form
$total_kuis = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM daftar_kuis"))['total'];
$kuis_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM daftar_kuis WHERE status = 'aktif' LIMIT 1"));
$siswa_sudah_kuis = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) as total FROM nilai_test WHERE jenis_test = 'kuis_google'"))['total'];

// Ambil aktivitas terbaru
$query_aktivitas = "
    (SELECT 'jobsheet' as tipe, j.judul_praktik as judul, j.created_at, u.nama_lengkap
     FROM jobsheet_tbsm j JOIN users u ON j.user_id = u.id
     WHERE j.status = 'submit'
     ORDER BY j.created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'laporan' as tipe, l.judul_laporan as judul, l.created_at, u.nama_lengkap
     FROM laporan_insiden l JOIN users u ON l.user_id = u.id
     WHERE l.status = 'laporan'
     ORDER BY l.created_at DESC LIMIT 5)
    ORDER BY created_at DESC LIMIT 6
";
$aktivitas = mysqli_query($conn, $query_aktivitas);

// Ambil 10 siswa terbaru untuk daftar registrasi
$query_siswa_baru = "SELECT nama_lengkap, nis_nip, created_at FROM users WHERE role = 'siswa' ORDER BY created_at DESC LIMIT 10";
$siswa_baru = mysqli_query($conn, $query_siswa_baru);

// Hitung total siswa baru bulan ini
$bulan_ini = date('m');
$tahun_ini = date('Y');
$total_bulan_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='siswa' AND MONTH(created_at)=$bulan_ini AND YEAR(created_at)=$tahun_ini"))['total'];

// Ambil statistik jobsheet
$total_jobsheet_all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm"))['total'];
$jobsheet_dinilai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'dinilai'"))['total'];
$jobsheet_perlu = $total_jobsheet_all - $jobsheet_dinilai;
$rata_nilai_jobsheet = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(nilai) as avg FROM jobsheet_tbsm WHERE status = 'dinilai'"))['avg'];

// Ambil 5 siswa dengan jobsheet terbanyak
$query_top5_jobsheet = "
    SELECT u.nama_lengkap, u.nis_nip, u.kelas, COUNT(j.id) as total_jobsheet
    FROM users u
    LEFT JOIN jobsheet_tbsm j ON u.id = j.user_id
    WHERE u.role = 'siswa'
    GROUP BY u.id
    ORDER BY total_jobsheet DESC
    LIMIT 5
";
$top5_jobsheet = mysqli_query($conn, $query_top5_jobsheet);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Dashboard Guru - K3 TBSM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
        
        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: -280px;
            top: 0;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #0f1228 0%, #1a1f3a 100%);
            box-shadow: 10px 0 30px rgba(0, 0, 0, 0.3);
            transition: left 0.3s ease;
            z-index: 1050;
            overflow-y: auto;
        }

        .sidebar::-webkit-scrollbar {
            width: 3px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.05);
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: #ff6b35;
            border-radius: 10px;
        }

        .sidebar.open {
            left: 0;
        }

        .sidebar-header {
            padding: 25px;
            text-align: center;
        }

        .sidebar-header .logo-icon {
            width: 55px;
            height: 55px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
        }

        .sidebar-header .logo-icon i {
            font-size: 26px;
            color: white;
        }

        .sidebar-header h4 {
            font-weight: 700;
            color: white;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.6;
            margin-bottom: 0;
            color: white;
        }

        .nav-menu {
            padding: 20px 15px;
        }

        .nav-item {
            list-style: none;
            margin-bottom: 8px;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: #a0a3c5;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-link-custom i {
            width: 24px;
            font-size: 1.1rem;
            margin-right: 12px;
        }

        .nav-link-custom span {
            flex: 1;
        }

        .nav-link-custom:hover {
            background: rgba(255, 107, 53, 0.15);
            color: #ff6b35;
        }

        .nav-link-custom.active {
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            color: white;
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }

        .nav-badge {
            background: #ff4757;
            color: white;
            border-radius: 20px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 600;
            margin-left: auto;
        }

        .nav-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.08);
            margin: 20px 0;
        }

        /* OVERLAY */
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

        .sidebar-overlay.active {
            display: block;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 0;
            padding: 24px 32px;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        /* Top Navigation */
        .top-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .hamburger-btn {
            background: white;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .hamburger-btn:hover {
            background: #ff6b35;
            border-color: #ff6b35;
            color: white;
        }

        .top-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .date-badge {
            background: white;
            padding: 8px 18px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
            border: 1px solid #e2e8f0;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            background: white;
            padding: 6px 16px 6px 12px;
            border-radius: 40px;
            border: 1px solid #e2e8f0;
        }

        .admin-avatar {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .admin-info .name {
            font-weight: 700;
            font-size: 0.85rem;
        }

        .admin-info .role {
            font-size: 0.7rem;
            color: #64748b;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 24px 28px;
            margin-bottom: 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .welcome-text h2 {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: white;
        }

        .welcome-text p {
            color: rgba(255,255,255,0.85);
            margin-bottom: 0;
            font-size: 0.85rem;
        }

        .notification-badge {
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 50px;
            color: white;
            font-weight: 500;
            font-size: 0.85rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 18px;
            transition: all 0.3s;
            border: 1px solid #eef2ff;
            position: relative;
            overflow: hidden;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px -8px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-bottom: 12px;
        }

        .stat-icon.blue { background: #eef2ff; color: #4f46e5; }
        .stat-icon.orange { background: #fff7ed; color: #f97316; }
        .stat-icon.green { background: #ecfdf5; color: #10b981; }
        .stat-icon.purple { background: #f5f3ff; color: #8b5cf6; }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 2px;
            color: #0f172a;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* 2 Columns */
        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 28px;
        }

        /* Cards */
        .card-premium {
            background: white;
            border-radius: 18px;
            border: 1px solid #eef2ff;
            overflow: hidden;
        }

        .card-header-premium {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            font-weight: 600;
            font-size: 0.95rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* DAFTAR REGISTRASI */
        .registrasi-list {
            padding: 5px 0;
        }
        .registrasi-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.2s;
        }
        .registrasi-item:hover {
            background: #f8fafc;
        }
        .registrasi-nama {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.85rem;
        }
        .registrasi-tanggal {
            font-size: 0.75rem;
            color: #64748b;
        }
        .registrasi-total {
            background: #f8fafc;
            padding: 12px 20px;
            display: flex;
            justify-content: space-between;
            font-weight: 600;
            border-top: 1px solid #eef2ff;
        }

        /* Top 5 Jobsheet */
        .top-list {
            padding: 5px 0;
        }
        .top-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 20px;
            border-bottom: 1px solid #f1f5f9;
        }
        .rank-badge {
            width: 30px;
            height: 30px;
            background: #f1f5f9;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.8rem;
        }
        .rank-1 { background: #fef3c7; color: #d97706; }
        .rank-2 { background: #f1f5f9; color: #475569; }
        .rank-3 { background: #fed7aa; color: #9a3412; }
        .student-score {
            font-weight: 800;
            color: #ff6b35;
        }

        /* Activity */
        .activity-list {
            padding: 5px 0;
        }
        .activity-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 20px;
            border-bottom: 1px solid #f1f5f9;
        }
        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .activity-icon.jobsheet { background: #fef3c7; color: #d97706; }
        .activity-icon.laporan { background: #fee2e2; color: #dc2626; }
        .activity-text {
            flex: 1;
        }
        .activity-text strong {
            font-size: 0.8rem;
        }
        .activity-text p {
            font-size: 0.65rem;
            color: #64748b;
            margin-bottom: 0;
        }
        .activity-time {
            font-size: 0.65rem;
            color: #94a3b8;
        }

        /* Tips */
        .tips-content {
            padding: 20px;
            text-align: center;
        }
        .tips-icon {
            width: 60px;
            height: 60px;
            background: #fff7ed;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
        }
        .tips-icon i {
            font-size: 1.6rem;
            color: #f97316;
        }
        .tips-quote {
            font-style: italic;
            color: #334155;
            font-size: 0.8rem;
            line-height: 1.5;
        }

        /* Kuis Status Card */
        .kuis-status {
            background: white;
            border-radius: 18px;
            border: 1px solid #eef2ff;
            overflow: hidden;
            margin-bottom: 28px;
        }
        .kuis-status .card-header-premium {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        /* Responsive */
        @media (min-width: 992px) {
            .main-content {
                margin-left: 280px;
            }
            .sidebar {
                left: 0;
            }
            .hamburger-btn {
                display: none;
            }
        }

        @media (max-width: 991px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            .two-columns {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 16px;
            }
            .welcome-banner {
                padding: 16px;
                text-align: center;
                justify-content: center;
            }
            .welcome-text h2 {
                font-size: 1.2rem;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .top-right .date-badge {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .admin-info {
                display: none;
            }
            .admin-profile {
                padding: 6px 12px;
            }
        }
    </style>
</head>
<body>

<!-- OVERLAY -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header text-center">
        <div class="logo-icon">
            <img src="../assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">
        </div>
        <h4>K3 TBSM</h4>
        <p>Panel Guru / Admin</p>
    </div>
    
    <ul class="nav-menu">
        <li class="nav-item">
            <a href="index.php" class="nav-link-custom active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="monitoring.php" class="nav-link-custom">
                <i class="fas fa-users"></i>
                <span>Monitoring Siswa</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="setting_kuis.php" class="nav-link-custom">
                <i class="fas fa-google"></i>
                <span>Setting Kuis</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="jobsheet_review.php" class="nav-link-custom">
                <i class="fas fa-tasks"></i>
                <span>Review Jobsheet</span>
                <?php if($notif_jobsheet > 0): ?>
                    <span class="nav-badge"><?php echo $notif_jobsheet; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a href="laporan_insiden.php" class="nav-link-custom">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Laporan Insiden</span>
                <?php if($notif_laporan > 0): ?>
                    <span class="nav-badge"><?php echo $notif_laporan; ?></span>
                <?php endif; ?>
            </a>
        </li>
       <div class="nav-divider"></div>
        <li class="nav-item">
            <a href="kelola_guru.php" class="nav-link-custom">
                <i class="fas fa-chalkboard-user"></i>
                <span>Kelola Guru</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="tambah_guru.php" class="nav-link-custom">
                <i class="fas fa-user-plus"></i>
                <span>Tambah Guru</span>
            </a>
        </li>
        <div class="nav-divider"></div>
        <li class="nav-item">
            <a href="../logout.php" class="nav-link-custom">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    
    <!-- TOP NAVIGATION -->
    <div class="top-nav">
        <button class="hamburger-btn" id="hamburgerBtn">
            <i class="fas fa-bars"></i>
        </button>
        <div class="top-right">
            <div class="date-badge">
                <i class="far fa-calendar-alt me-2 text-primary"></i>
                <?php echo date('l, d F Y'); ?>
            </div>
            <div class="admin-profile">
                <div class="admin-avatar">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="admin-info">
                    <div class="name"><?php echo $nama_guru; ?></div>
                    <div class="role">Administrator</div>
                </div>
            </div>
        </div>
    </div>

    <!-- WELCOME BANNER -->
    <div class="welcome-banner">
        <div class="welcome-text">
            <h2>Selamat Datang, <?php echo $nama_guru; ?>! 👋</h2>
            <p>Pantau aktivitas, jobsheet, dan laporan siswa TBSM</p>
        </div>
        <div class="notification-badge">
            <i class="fas fa-bell me-2"></i>
            <?php if($total_notifikasi > 0): ?>
                <?php echo $total_notifikasi; ?> tugas perlu diselesaikan
            <?php else: ?>
                Semua dalam kendali
            <?php endif; ?>
        </div>
    </div>

    <!-- STATISTIK CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-user-graduate"></i></div>
            <div class="stat-value"><?php echo $total_siswa; ?></div>
            <div class="stat-label">Total Siswa Aktif</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fas fa-tasks"></i></div>
            <div class="stat-value"><?php echo $total_jobsheet_all; ?></div>
            <div class="stat-label">Total Jobsheet</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-chart-line"></i></div>
            <div class="stat-value"><?php echo round($rata_nilai_jobsheet ?? 0); ?></div>
            <div class="stat-label">Rata-rata Nilai Jobsheet</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-clock"></i></div>
            <div class="stat-value"><?php echo $notif_jobsheet; ?></div>
            <div class="stat-label">Jobsheet Perlu Review</div>
        </div>
    </div>

    <!-- STATUS KUIS GOOGLE FORM -->
    <div class="kuis-status">
        <div class="card-header-premium">
            <span><i class="fab fa-google me-2"></i> Status Kuis Google Form</span>
        </div>
        <div class="registrasi-list">
            <div class="registrasi-item">
                <span>Total Kuis</span>
                <span class="fw-bold"><?php echo $total_kuis; ?></span>
            </div>
            <div class="registrasi-item">
                <span>Kuis Aktif</span>
                <span class="fw-bold text-success"><?php echo $kuis_aktif['judul'] ?? 'Tidak ada'; ?></span>
            </div>
            <div class="registrasi-item">
                <span>Siswa Sudah Mengerjakan</span>
                <span class="fw-bold"><?php echo $siswa_sudah_kuis; ?> / <?php echo $total_siswa; ?></span>
            </div>
            <?php if(!$kuis_aktif): ?>
            <div class="registrasi-item text-warning">
                <span><i class="fas fa-exclamation-triangle"></i> Belum ada kuis aktif</span>
                <a href="setting_kuis.php" class="btn btn-sm" style="background: #ff6b35; color: white; border-radius: 20px;">Atur Kuis</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 2 COLUMNS -->
    <div class="two-columns">
        
        <!-- DAFTAR REGISTRASI - LIST SISWA BARU -->
        <div class="card-premium">
            <div class="card-header-premium">
                <span><i class="fas fa-user-plus me-2" style="color: #ff6b35;"></i> Daftar Registrasi</span>
                <span class="text-muted small">
                    <i class="far fa-calendar-alt me-1"></i> Siswa baru terbaru
                </span>
            </div>
            <div class="registrasi-list">
                <?php if(mysqli_num_rows($siswa_baru) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($siswa_baru)): 
                        $tanggal = date('d F Y', strtotime($row['created_at']));
                    ?>
                    <div class="registrasi-item">
                        <div class="d-flex flex-column">
                            <span class="registrasi-nama"><?php echo $row['nama_lengkap']; ?></span>
                            <small class="text-muted" style="font-size: 0.7rem;">NIS: <?php echo $row['nis_nip']; ?></small>
                        </div>
                        <span class="registrasi-tanggal"><?php echo $tanggal; ?></span>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-4">Belum ada siswa yang mendaftar</div>
                <?php endif; ?>
                
                <div class="registrasi-total">
                    <span>Total Registrasi Bulan Ini</span>
                    <span style="color: #ff6b35; font-weight: 800;"><?php echo $total_bulan_ini; ?> siswa</span>
                </div>
            </div>
        </div>

        <!-- TOP 5 SISWA TERAKTIF (JOBSHEET TERBANYAK) -->
        <div class="card-premium">
            <div class="card-header-premium">
                <span><i class="fas fa-trophy me-2" style="color: #ff6b35;"></i> Top 5 Jobsheet Terbanyak</span>
            </div>
            <div class="top-list">
                <?php 
                $rank = 1;
                if(mysqli_num_rows($top5_jobsheet) > 0):
                    while($top = mysqli_fetch_assoc($top5_jobsheet)): 
                        $rank_class = '';
                        if($rank == 1) $rank_class = 'rank-1';
                        elseif($rank == 2) $rank_class = 'rank-2';
                        elseif($rank == 3) $rank_class = 'rank-3';
                ?>
                <div class="top-item">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rank-badge <?php echo $rank_class; ?>">
                            <?php echo $rank; ?>
                        </div>
                        <div>
                            <div class="fw-semibold" style="font-size: 0.85rem;"><?php echo $top['nama_lengkap']; ?></div>
                            <small class="text-muted"><?php echo $top['nis_nip']; ?> | <?php echo $top['kelas'] ?: 'TBSM'; ?></small>
                        </div>
                    </div>
                    <div class="student-score">
                        <?php echo $top['total_jobsheet']; ?> <span class="small fw-normal">jobsheet</span>
                    </div>
                </div>
                <?php 
                $rank++;
                endwhile; 
                else:
                ?>
                <div class="text-center text-muted py-4">Belum ada data jobsheet</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 2 COLUMNS: ACTIVITY + TIPS -->
    <div class="two-columns">
        <!-- AKTIVITAS TERBARU -->
        <div class="card-premium">
            <div class="card-header-premium">
                <span><i class="fas fa-clock me-2" style="color: #ff6b35;"></i> Aktivitas Terbaru</span>
                <span class="badge" style="background: #ff6b35;">Live</span>
            </div>
            <div class="activity-list">
                <?php if(mysqli_num_rows($aktivitas) > 0): ?>
                    <?php while($act = mysqli_fetch_assoc($aktivitas)): ?>
                    <div class="activity-item">
                        <div class="activity-icon <?php echo $act['tipe'] == 'jobsheet' ? 'jobsheet' : 'laporan'; ?>">
                            <i class="fas <?php echo $act['tipe'] == 'jobsheet' ? 'fa-tasks' : 'fa-exclamation-triangle'; ?>"></i>
                        </div>
                        <div class="activity-text">
                            <strong><?php echo $act['nama_lengkap']; ?></strong>
                            <p><?php echo $act['tipe'] == 'jobsheet' ? 'Mengirim jobsheet' : 'Melaporkan insiden'; ?></p>
                        </div>
                        <div class="activity-time">
                            <?php 
                            $waktu = strtotime($act['created_at']);
                            $diff = time() - $waktu;
                            if($diff < 3600) echo floor($diff/60) . ' menit';
                            elseif($diff < 86400) echo floor($diff/3600) . ' jam';
                            else echo date('d/m', $waktu);
                            ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-4">Belum ada aktivitas</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TIPS K3 -->
        <div class="card-premium">
            <div class="card-header-premium">
                <span><i class="fas fa-lightbulb me-2" style="color: #ff6b35;"></i> Tips K3 Hari Ini</span>
            </div>
            <div class="tips-content">
                <div class="tips-icon">
                    <i class="fas fa-hard-hat"></i>
                </div>
                <p class="tips-quote">"Gunakan APD lengkap sebelum memasuki bengkel. Safety First, Zero Accident!"</p>
                <hr class="my-2">
                <small class="text-muted"><i class="fas fa-check-circle text-success me-1"></i> Pantau terus jobsheet siswa</small>
            </div>
        </div>
    </div>

</div>

<script>
    // Toggle Sidebar
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const hamburgerBtn = document.getElementById('hamburgerBtn');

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

    document.querySelectorAll('.nav-link-custom').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                closeSidebar();
            }
        });
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
</script>

</body>
</html>