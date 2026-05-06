<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$nama_guru = $_SESSION['nama'];

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$kelas_filter = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$jenis_test = isset($_GET['jenis_test']) ? mysqli_real_escape_string($conn, $_GET['jenis_test']) : '';

// Query untuk count total
$count_query = "
    SELECT COUNT(*) as total FROM nilai_test n
    JOIN users u ON n.user_id = u.id
    WHERE u.role = 'siswa'
";
if ($search != '') {
    $count_query .= " AND (u.nis_nip LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%')";
}
if ($kelas_filter != '') {
    $count_query .= " AND u.kelas = '$kelas_filter'";
}
if ($jenis_test != '') {
    $count_query .= " AND n.jenis_test = '$jenis_test'";
}
$total_result = mysqli_fetch_assoc(mysqli_query($conn, $count_query));
$total_data = $total_result['total'];
$total_pages = ceil($total_data / $limit);

// Query ambil data nilai
$query = "
    SELECT 
        n.id, n.user_id, n.jenis_test, n.nilai, n.tanggal,
        u.nis_nip, u.nama_lengkap, u.kelas
    FROM nilai_test n
    JOIN users u ON n.user_id = u.id
    WHERE u.role = 'siswa'
";
if ($search != '') {
    $query .= " AND (u.nis_nip LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%')";
}
if ($kelas_filter != '') {
    $query .= " AND u.kelas = '$kelas_filter'";
}
if ($jenis_test != '') {
    $query .= " AND n.jenis_test = '$jenis_test'";
}
$query .= " ORDER BY n.tanggal DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

// Ambil daftar kelas
$kelas_list = mysqli_query($conn, "SELECT DISTINCT kelas FROM users WHERE role = 'siswa' AND kelas IS NOT NULL AND kelas != '' ORDER BY kelas");

// Statistik nilai
$stat_pre_test = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(nilai) as avg, COUNT(*) as total, MIN(nilai) as min, MAX(nilai) as max FROM nilai_test WHERE jenis_test = 'pre_test'"));
$stat_post_test = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(nilai) as avg, COUNT(*) as total, MIN(nilai) as min, MAX(nilai) as max FROM nilai_test WHERE jenis_test = 'post_test'"));

// Distribusi nilai
$distribusi = array(
    'A (90-100)' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM nilai_test WHERE nilai BETWEEN 90 AND 100"))['total'],
    'B (75-89)' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM nilai_test WHERE nilai BETWEEN 75 AND 89"))['total'],
    'C (60-74)' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM nilai_test WHERE nilai BETWEEN 60 AND 74"))['total'],
    'D (<60)' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM nilai_test WHERE nilai < 60"))['total']
);

// Hitung notifikasi
$notif_jobsheet = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'submit'"))['total'];
$notif_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'laporan'"))['total'];

$filter_active = '';
if ($jenis_test == 'pre_test') $filter_active = 'Pre-test';
elseif ($jenis_test == 'post_test') $filter_active = 'Post-test';
else $filter_active = 'Semua Test';

// Hitung total untuk persentase
$total_nilai = array_sum($distribusi);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Nilai Pre-test & Post-test - K3 TBSM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; overflow-x: hidden; width: 100%; }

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

        /* STATISTIK CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 24px;
            width: 100%;
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            border: 1px solid #eef2ff;
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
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
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .stat-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .stat-header h4 { font-size: 0.85rem; font-weight: 600; color: #64748b; margin-bottom: 0; }
        .stat-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .stat-icon.pre { background: #eef2ff; color: #4f46e5; }
        .stat-icon.post { background: #ecfdf5; color: #10b981; }
        .stat-icon.total { background: #fef3c7; color: #d97706; }
        .stat-icon.top { background: #fee2e2; color: #ef4444; }
        .stat-value { font-size: 1.8rem; font-weight: 800; margin-bottom: 5px; }
        .stat-detail { display: flex; justify-content: space-between; margin-top: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9; font-size: 0.7rem; color: #64748b; }

        /* GRADE CARD - TAMPILAN BAGUS UNTUK SEMUA DEVICE */
        .grade-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            padding: 20px;
            margin-bottom: 24px;
            width: 100%;
        }
        .grade-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .grade-header h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .grade-header h3 i { color: #ff6b35; }
        .grade-stats {
            display: flex;
            gap: 8px;
        }
        .total-badge {
            background: #f1f5f9;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #475569;
        }
        
        /* Grid Grade yang bagus */
        .grade-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }
        .grade-item-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 16px;
            text-align: center;
            transition: all 0.3s;
            border: 1px solid #eef2ff;
        }
        .grade-item-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .grade-letter {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 5px;
        }
        .grade-letter.A { color: #10b981; }
        .grade-letter.B { color: #3b82f6; }
        .grade-letter.C { color: #f59e0b; }
        .grade-letter.D { color: #ef4444; }
        .grade-range {
            font-size: 0.65rem;
            color: #64748b;
            margin-bottom: 12px;
        }
        .grade-count-card {
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 5px;
        }
        .grade-count-card.A { color: #10b981; }
        .grade-count-card.B { color: #3b82f6; }
        .grade-count-card.C { color: #f59e0b; }
        .grade-count-card.D { color: #ef4444; }
        .grade-percent {
            font-size: 0.7rem;
            color: #64748b;
            background: white;
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-block;
        }
        
        /* Progress Bar Style untuk Mobile (alternatif) */
        .grade-progress-list {
            display: none;
        }
        .grade-progress-item {
            margin-bottom: 16px;
        }
        .grade-progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }
        .grade-progress-name {
            font-weight: 600;
            font-size: 0.8rem;
        }
        .grade-progress-name.A { color: #10b981; }
        .grade-progress-name.B { color: #3b82f6; }
        .grade-progress-name.C { color: #f59e0b; }
        .grade-progress-name.D { color: #ef4444; }
        .grade-progress-count {
            font-size: 0.7rem;
            color: #64748b;
        }
        .grade-progress-bar-bg {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }
        .grade-progress-bar-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.5s ease;
        }

        /* FILTER SECTION */
        .filter-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            padding: 20px;
            margin-bottom: 24px;
            width: 100%;
        }
        .filter-chips { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; }
        .chip {
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .chip i { margin-right: 6px; }
        .chip:hover { background: #ff6b35; border-color: #ff6b35; color: white; }
        .chip.active { background: #ff6b35; border-color: #ff6b35; color: white; }
        .search-wrapper { position: relative; }
        .search-wrapper i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .search-wrapper input { padding-left: 42px; border-radius: 14px; border: 1px solid #e2e8f0; height: 44px; width: 100%; font-size: 0.85rem; }
        .filter-select-custom { border-radius: 14px; border: 1px solid #e2e8f0; height: 44px; width: 100%; padding: 0 14px; font-size: 0.85rem; background: white; }
        .btn-primary-custom { background: #ff6b35; border: none; border-radius: 14px; height: 44px; color: white; font-weight: 600; width: 100%; transition: all 0.3s; }
        .btn-primary-custom:hover { background: #e55a2b; transform: translateY(-2px); }
        .btn-secondary-custom { background: #f1f5f9; border: none; border-radius: 14px; height: 44px; color: #475569; font-weight: 500; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.3s; }
        .btn-secondary-custom:hover { background: #e2e8f0; }
        .info-text { font-size: 0.7rem; color: #64748b; margin-top: 16px; text-align: center; }

        /* TABLE */
        .table-wrapper {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            width: 100%;
        }
        .data-table { width: 100%; min-width: 700px; border-collapse: collapse; font-size: 0.8rem; }
        .data-table th { padding: 14px 12px; background: #f8fafc; font-weight: 700; font-size: 0.7rem; color: #475569; border-bottom: 1px solid #eef2ff; text-align: left; }
        .data-table td { padding: 12px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .data-table tr:hover { background: #f8fafc; }
        .badge-grade { padding: 4px 10px; border-radius: 30px; font-size: 0.65rem; font-weight: 700; display: inline-block; }
        .badge-A { background: #dcfce7; color: #166534; }
        .badge-B { background: #dbeafe; color: #1e40af; }
        .badge-C { background: #fed7aa; color: #9a3412; }
        .badge-D { background: #fee2e2; color: #dc2626; }
        .badge-test-type { padding: 4px 10px; border-radius: 30px; font-size: 0.65rem; font-weight: 600; display: inline-block; }
        .badge-pre { background: #eef2ff; color: #4f46e5; }
        .badge-post { background: #ecfdf5; color: #10b981; }
        .btn-icon { padding: 5px 12px; border-radius: 10px; font-size: 0.65rem; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; transition: all 0.3s; }
        .btn-detail { background: #eef2ff; color: #4f46e5; }
        .btn-detail:hover { background: #4f46e5; color: white; }

        /* PAGINATION */
        .pagination-wrapper { display: flex; justify-content: center; gap: 6px; margin-top: 24px; flex-wrap: wrap; }
        .page-btn { padding: 6px 14px; border-radius: 10px; text-decoration: none; font-size: 0.75rem; font-weight: 500; background: white; border: 1px solid #e2e8f0; color: #475569; transition: all 0.3s; }
        .page-btn:hover { background: #ff6b35; border-color: #ff6b35; color: white; }
        .page-active { background: #ff6b35; border-color: #ff6b35; color: white; }

        /* DESKTOP */
        @media (min-width: 992px) {
            .main-content { margin-left: 280px; padding: 24px 32px; max-width: calc(100% - 280px); }
            .sidebar { left: 0; }
            .hamburger-btn { display: none; }
            .page-title h1 { font-size: 1.5rem; }
            .page-title p { display: block; }
            .grade-grid { gap: 20px; }
        }

        /* TABLET */
        @media (min-width: 768px) and (max-width: 991px) {
            .main-content { padding: 20px; max-width: 100%; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
            .grade-grid { grid-template-columns: repeat(2, 2fr); gap: 16px; }
            .date-badge { display: inline-flex; }
        }

        /* MOBILE - Tampilan Progress Bar (lebih bagus dari grid) */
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
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card { padding: 12px; }
            .stat-value { font-size: 1.3rem; }
            .stat-icon { width: 32px; height: 32px; font-size: 0.9rem; }
            
            /* Mobile: Gunakan Progress Bar List */
            .grade-grid { display: none; }
            .grade-progress-list { display: block; }
            
            .filter-chips { justify-content: center; }
            .chip { padding: 5px 12px; font-size: 0.7rem; }
            .btn-icon span { display: none; }
            .btn-icon { padding: 5px 8px; }
        }

        @media (max-width: 480px) {
            .stat-value { font-size: 1.1rem; }
            .hamburger-btn { width: 36px; height: 36px; }
            .grade-progress-name { font-size: 0.7rem; }
        }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header text-center">
        <img src="assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">
        <h4>K3 TBSM</h4>
        <p>Panel Guru / Admin</p>
    </div>
    <ul class="nav-menu">
        <li class="nav-item"><a href="index.php" class="nav-link-custom"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
        <li class="nav-item"><a href="monitoring.php" class="nav-link-custom"><i class="fas fa-users"></i><span>Monitoring Siswa</span></a></li>
        <li class="nav-item"><a href="pretest.php" class="nav-link-custom active"><i class="fas fa-file-alt"></i><span>Nilai Pre-test</span></a></li>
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
                <h1><i class="fas fa-chart-line me-2" style="color: #ff6b35;"></i> Nilai Pre-test & Post-test</h1>
                <p>Kelola dan pantau hasil ujian siswa TBSM</p>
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

    <!-- STATISTIK CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <h4>Pre-test</h4>
                <div class="stat-icon pre"><i class="fas fa-chart-line"></i></div>
            </div>
            <div class="stat-value"><?php echo round($stat_pre_test['avg'] ?? 0); ?></div>
            <div class="stat-detail"><span>📊 Rata-rata</span><span>📝 <?php echo $stat_pre_test['total'] ?? 0; ?> siswa</span></div>
            <div class="stat-detail"><span>⬇️ Min: <?php echo $stat_pre_test['min'] ?? 0; ?></span><span>⬆️ Max: <?php echo $stat_pre_test['max'] ?? 0; ?></span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Post-test</h4>
                <div class="stat-icon post"><i class="fas fa-chart-simple"></i></div>
            </div>
            <div class="stat-value"><?php echo round($stat_post_test['avg'] ?? 0); ?></div>
            <div class="stat-detail"><span>📊 Rata-rata</span><span>📝 <?php echo $stat_post_test['total'] ?? 0; ?> siswa</span></div>
            <div class="stat-detail"><span>⬇️ Min: <?php echo $stat_post_test['min'] ?? 0; ?></span><span>⬆️ Max: <?php echo $stat_post_test['max'] ?? 0; ?></span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Total Peserta</h4>
                <div class="stat-icon total"><i class="fas fa-users"></i></div>
            </div>
            <div class="stat-value"><?php echo ($stat_pre_test['total'] ?? 0) + ($stat_post_test['total'] ?? 0); ?></div>
            <div class="stat-detail"><span>✅ Pre: <?php echo $stat_pre_test['total'] ?? 0; ?></span><span>🎯 Post: <?php echo $stat_post_test['total'] ?? 0; ?></span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Nilai Tertinggi</h4>
                <div class="stat-icon top"><i class="fas fa-crown"></i></div>
            </div>
            <div class="stat-value"><?php echo max($stat_pre_test['max'] ?? 0, $stat_post_test['max'] ?? 0); ?></div>
            <div class="stat-detail"><span>🏆 Pre: <?php echo $stat_pre_test['max'] ?? 0; ?></span><span>⭐ Post: <?php echo $stat_post_test['max'] ?? 0; ?></span></div>
        </div>
    </div>

    <!-- GRADE CARD - TAMPILAN BAGUS -->
    <?php 
    $grades = [
        ['letter' => 'A', 'range' => '90-100', 'color' => '#10b981', 'count' => $distribusi['A (90-100)']],
        ['letter' => 'B', 'range' => '75-89', 'color' => '#3b82f6', 'count' => $distribusi['B (75-89)']],
        ['letter' => 'C', 'range' => '60-74', 'color' => '#f59e0b', 'count' => $distribusi['C (60-74)']],
        ['letter' => 'D', 'range' => '&lt;60', 'color' => '#ef4444', 'count' => $distribusi['D (<60)']]
    ];
    ?>
    <div class="grade-card">
        <div class="grade-header">
            <h3><i class="fas fa-chart-simple"></i> Distribusi Nilai Siswa</h3>
            <div class="grade-stats">
                <span class="total-badge"><i class="fas fa-users me-1"></i> Total: <?php echo $total_nilai; ?> nilai</span>
            </div>
        </div>
        
        <!-- Desktop & Tablet: Grid Cards -->
        <div class="grade-grid">
            <?php foreach($grades as $g): 
                $persen = $total_nilai > 0 ? round(($g['count'] / $total_nilai) * 100) : 0;
            ?>
            <div class="grade-item-card">
                <div class="grade-letter <?php echo $g['letter']; ?>"><?php echo $g['letter']; ?></div>
                <div class="grade-range"><?php echo $g['range']; ?></div>
                <div class="grade-count-card <?php echo $g['letter']; ?>"><?php echo $g['count']; ?></div>
                <div class="grade-percent"><?php echo $persen; ?>%</div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Mobile: Progress Bar List -->
        <div class="grade-progress-list">
            <?php foreach($grades as $g): 
                $persen = $total_nilai > 0 ? round(($g['count'] / $total_nilai) * 100) : 0;
            ?>
            <div class="grade-progress-item">
                <div class="grade-progress-header">
                    <span class="grade-progress-name <?php echo $g['letter']; ?>">
                        <strong>Grade <?php echo $g['letter']; ?></strong> (<?php echo $g['range']; ?>)
                    </span>
                    <span class="grade-progress-count"><?php echo $g['count']; ?> siswa (<?php echo $persen; ?>%)</span>
                </div>
                <div class="grade-progress-bar-bg">
                    <div class="grade-progress-bar-fill" style="width: <?php echo $persen; ?>%; background: <?php echo $g['color']; ?>;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- FILTER SECTION -->
    <div class="filter-card">
        <div class="filter-chips">
            <a href="?status=submit" class="chip <?php echo $jenis_test == '' ? 'active' : ''; ?>" onclick="filterByJenis('')">
                <i class="fas fa-layer-group"></i> Semua Test
            </a>
            <a href="?status=pre_test" class="chip <?php echo $jenis_test == 'pre_test' ? 'active' : ''; ?>" onclick="filterByJenis('pre_test')">
                <i class="fas fa-file-alt"></i> Pre-test
            </a>
            <a href="?status=post_test" class="chip <?php echo $jenis_test == 'post_test' ? 'active' : ''; ?>" onclick="filterByJenis('post_test')">
                <i class="fas fa-chart-simple"></i> Post-test
            </a>
        </div>
        
        <form method="GET" action="" id="filterForm">
            <div class="row g-3">
                <div class="col-12 col-md-5">
                    <div class="search-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Cari berdasarkan NIS atau nama siswa..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select name="kelas" class="filter-select-custom">
                        <option value="">Semua Kelas</option>
                        <?php while($k = mysqli_fetch_assoc($kelas_list)) { ?>
                        <option value="<?php echo $k['kelas']; ?>" <?php echo $kelas_filter == $k['kelas'] ? 'selected' : ''; ?>><?php echo $k['kelas']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-3 col-md-2">
                    <button type="submit" class="btn-primary-custom"><i class="fas fa-search me-2"></i> Filter</button>
                </div>
                <div class="col-3 col-md-2">
                    <a href="pretest.php" class="btn-secondary-custom"><i class="fas fa-sync-alt me-2"></i> Reset</a>
                </div>
                <input type="hidden" name="jenis_test" id="jenisInput" value="<?php echo $jenis_test; ?>">
                <input type="hidden" name="page" id="pageInput" value="1">
            </div>
        </form>
        
        <div class="info-text">
            <i class="fas fa-info-circle me-1"></i> Menampilkan <?php echo $total_data; ?> data nilai | Filter: <?php echo $filter_active; ?>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIS</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Test</th>
                    <th>Nilai</th>
                    <th>Grade</th>
                    <th>Tgl</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = $offset + 1;
                if(mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)) { 
                        $nilai = $row['nilai'];
                        if($nilai >= 90) { $grade = 'A'; $grade_class = 'A'; }
                        elseif($nilai >= 75) { $grade = 'B'; $grade_class = 'B'; }
                        elseif($nilai >= 60) { $grade = 'C'; $grade_class = 'C'; }
                        else { $grade = 'D'; $grade_class = 'D'; }
                        $jenis_label = $row['jenis_test'] == 'pre_test' ? 'Pre' : 'Post';
                        $jenis_class = $row['jenis_test'] == 'pre_test' ? 'pre' : 'post';
                ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo $row['nis_nip']; ?></td>
                    <td><?php echo $row['nama_lengkap']; ?></td>
                    <td><span class="badge-test-type badge-pre"><?php echo $row['kelas'] ?: '-'; ?></span></td>
                    <td><span class="badge-test-type <?php echo $jenis_class == 'pre' ? 'badge-pre' : 'badge-post'; ?>"><?php echo $jenis_label; ?></span></td>
                    <td><span class="badge-grade badge-<?php echo $grade_class; ?>"><?php echo $nilai; ?></span></td>
                    <td><span class="badge-grade badge-<?php echo $grade_class; ?>"><?php echo $grade; ?></span></td>
                    <td><small><?php echo date('d/m', strtotime($row['tanggal'])); ?></small></td>
                    <td><a href="detail_siswa.php?id=<?php echo $row['user_id']; ?>" class="btn-icon btn-detail"><i class="fas fa-eye"></i><span> Detail</span></a></td>
                </tr>
                <?php } } else { ?>
                <tr><td colspan="9" class="text-center py-4"><i class="fas fa-chart-line fa-2x mb-2 text-muted opacity-25"></i><p class="small text-muted">Belum ada data nilai test</p></td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINATION -->
    <?php if($total_pages > 1): ?>
    <div class="pagination-wrapper">
        <?php if($page > 1): ?>
        <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($kelas_filter); ?>&jenis_test=<?php echo $jenis_test; ?>" class="page-btn"><i class="fas fa-chevron-left"></i> Prev</a>
        <?php endif; ?>
        <?php for($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
            <?php if($i == $page): ?>
            <span class="page-btn page-active"><?php echo $i; ?></span>
            <?php else: ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($kelas_filter); ?>&jenis_test=<?php echo $jenis_test; ?>" class="page-btn"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if($page < $total_pages): ?>
        <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($kelas_filter); ?>&jenis_test=<?php echo $jenis_test; ?>" class="page-btn">Next <i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<script>
    function filterByJenis(jenis) {
        document.getElementById('jenisInput').value = jenis;
        document.getElementById('pageInput').value = 1;
        document.getElementById('filterForm').submit();
    }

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