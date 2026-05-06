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

// Query untuk count total
$count_query = "SELECT COUNT(*) as total FROM users WHERE role = 'siswa'";
if ($search != '') {
    $count_query .= " AND (nis_nip LIKE '%$search%' OR nama_lengkap LIKE '%$search%')";
}
if ($kelas_filter != '') {
    $count_query .= " AND kelas = '$kelas_filter'";
}
$total_result = mysqli_fetch_assoc(mysqli_query($conn, $count_query));
$total_siswa = $total_result['total'];
$total_pages = ceil($total_siswa / $limit);

// Query ambil data siswa (tanpa nilai test)
$query = "
    SELECT 
        u.id, u.nis_nip, u.nama_lengkap, u.kelas, u.created_at,
        COUNT(DISTINCT j.id) as total_jobsheet,
        SUM(CASE WHEN j.status = 'submit' THEN 1 ELSE 0 END) as jobsheet_perlu_dinilai,
        COUNT(DISTINCT l.id) as total_laporan,
        (SELECT nilai FROM nilai_test WHERE user_id = u.id AND jenis_test = 'kuis_google' ORDER BY id DESC LIMIT 1) as nilai_kuis
    FROM users u
    LEFT JOIN jobsheet_tbsm j ON u.id = j.user_id
    LEFT JOIN laporan_insiden l ON u.id = l.user_id
    WHERE u.role = 'siswa'
";
if ($search != '') {
    $query .= " AND (u.nis_nip LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%')";
}
if ($kelas_filter != '') {
    $query .= " AND u.kelas = '$kelas_filter'";
}
$query .= " GROUP BY u.id ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

// Ambil daftar kelas
$kelas_list = mysqli_query($conn, "SELECT DISTINCT kelas FROM users WHERE role = 'siswa' AND kelas IS NOT NULL AND kelas != '' ORDER BY kelas");

// Statistik ringkasan (tanpa test)
$total_siswa_all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'siswa'"))['total'];
$total_jobsheet_all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm"))['total'];
$jobsheet_perlu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'submit'"))['total'];
$total_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden"))['total'];
$siswa_sudah_kuis = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) as total FROM nilai_test WHERE jenis_test = 'kuis_google'"))['total'];

// Hitung notifikasi
$notif_jobsheet = $jobsheet_perlu;
$notif_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'laporan'"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Monitoring Siswa - K3 TBSM</title>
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
        .sidebar-header .logo-icon { width: 55px; height: 55px;  border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; }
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
        .admin-avatar {
            width: 34px;
            height: 34px;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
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
        .stat-icon.blue { background: #eef2ff; color: #4f46e5; }
        .stat-icon.orange { background: #fff7ed; color: #f97316; }
        .stat-icon.green { background: #ecfdf5; color: #10b981; }
        .stat-icon.purple { background: #f5f3ff; color: #8b5cf6; }
        .stat-value { font-size: 1.8rem; font-weight: 800; margin-bottom: 5px; }
        .stat-detail { display: flex; justify-content: space-between; margin-top: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9; font-size: 0.7rem; color: #64748b; }

        /* FILTER SECTION */
        .filter-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            padding: 20px;
            margin-bottom: 24px;
            width: 100%;
        }
        .search-wrapper { position: relative; }
        .search-wrapper i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .search-wrapper input { padding-left: 42px; border-radius: 14px; border: 1px solid #e2e8f0; height: 44px; width: 100%; font-size: 0.85rem; }
        .filter-select-custom { border-radius: 14px; border: 1px solid #e2e8f0; height: 44px; width: 100%; padding: 0 14px; font-size: 0.85rem; background: white; }
        .btn-primary-custom { background: #ff6b35; border: none; border-radius: 14px; height: 44px; color: white; font-weight: 600; width: 100%; transition: all 0.3s; }
        .btn-primary-custom:hover { background: #e55a2b; transform: translateY(-2px); }
        .btn-secondary-custom { background: #f1f5f9; border: none; border-radius: 14px; height: 44px; color: #475569; font-weight: 500; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.3s; }
        .btn-secondary-custom:hover { background: #e2e8f0; }
        .info-text { font-size: 0.7rem; color: #64748b; margin-top: 16px; text-align: center; }

        /* TABLE VIEW */
        .table-wrapper {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            width: 100%;
        }
        .data-table { width: 100%; min-width: 850px; border-collapse: collapse; font-size: 0.8rem; }
        .data-table th { padding: 16px 16px; background: #f8fafc; font-weight: 700; font-size: 0.75rem; color: #475569; border-bottom: 1px solid #eef2ff; text-align: left; }
        .data-table td { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .data-table tr:hover { background: #f8fafc; }
        .badge-kuis-sudah { background: #4caf50; color: white; padding: 4px 12px; border-radius: 30px; font-size: 0.7rem; font-weight: 600; display: inline-block; }
        .badge-kuis-belum { background: #9e9e9e; color: white; padding: 4px 12px; border-radius: 30px; font-size: 0.7rem; font-weight: 600; display: inline-block; }
        .badge-kelas { padding: 4px 12px; border-radius: 30px; font-size: 0.7rem; font-weight: 600; background: #eef2ff; color: #4f46e5; }
        .btn-icon { padding: 6px 14px; border-radius: 10px; font-size: 0.7rem; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.3s; }
        .btn-detail { background: #eef2ff; color: #4f46e5; }
        .btn-detail:hover { background: #4f46e5; color: white; }
        
        .progress-mini { width: 80px; height: 5px; background: #e2e8f0; border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; background: linear-gradient(135deg, #ff6b35, #ff4757); border-radius: 10px; }

        /* PAGINATION */
        .pagination-wrapper { display: flex; justify-content: center; gap: 8px; margin-top: 24px; flex-wrap: wrap; }
        .page-btn { padding: 8px 16px; border-radius: 10px; text-decoration: none; font-size: 0.8rem; font-weight: 500; background: white; border: 1px solid #e2e8f0; color: #475569; transition: all 0.3s; }
        .page-btn:hover { background: #ff6b35; border-color: #ff6b35; color: white; }
        .page-active { background: #ff6b35; border-color: #ff6b35; color: white; }

        /* DESKTOP */
        @media (min-width: 992px) {
            .main-content { margin-left: 280px; padding: 24px 32px; max-width: calc(100% - 280px); }
            .sidebar { left: 0; }
            .hamburger-btn { display: none; }
            .page-title h1 { font-size: 1.5rem; }
            .page-title p { display: block; }
            .stats-grid { gap: 20px; }
        }

        /* TABLET */
        @media (min-width: 768px) and (max-width: 991px) {
            .main-content { padding: 20px; max-width: 100%; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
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
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card { padding: 12px; }
            .stat-value { font-size: 1.3rem; }
            .stat-icon { width: 32px; height: 32px; font-size: 0.9rem; }
        }

        @media (max-width: 480px) {
            .stat-value { font-size: 1.1rem; }
            .hamburger-btn { width: 36px; height: 36px; }
        }
    </style>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        <li class="nav-item"><a href="monitoring.php" class="nav-link-custom active"><i class="fas fa-users"></i><span>Monitoring Siswa</span></a></li>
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
                <h1><i class="fas fa-users me-2" style="color: #ff6b35;"></i> Monitoring Siswa</h1>
                <p>Lihat dan kelola data seluruh siswa TBSM</p>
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
                <h4>Total Siswa</h4>
                <div class="stat-icon blue"><i class="fas fa-user-graduate"></i></div>
            </div>
            <div class="stat-value"><?php echo $total_siswa_all; ?></div>
            <div class="stat-detail"><span>📋 Terdaftar</span><span>🎓 Aktif semua</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Total Jobsheet</h4>
                <div class="stat-icon orange"><i class="fas fa-tasks"></i></div>
            </div>
            <div class="stat-value"><?php echo $total_jobsheet_all; ?></div>
            <div class="stat-detail"><span>📝 Semua jobsheet</span><span>📋 <?php echo $jobsheet_perlu; ?> perlu review</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Jobsheet Perlu Review</h4>
                <div class="stat-icon green"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-value"><?php echo $jobsheet_perlu; ?></div>
            <div class="stat-detail"><span>⏳ Menunggu</span><span>📋 Segera nilai</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Laporan Insiden</h4>
                <div class="stat-icon purple"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
            <div class="stat-value"><?php echo $total_laporan; ?></div>
            <div class="stat-detail"><span>⚠️ Total laporan</span><span>📊 <?php echo $notif_laporan; ?> baru</span></div>
        </div>
    </div>

    <!-- FILTER SECTION -->
    <div class="filter-card">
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
                    <a href="monitoring_siswa.php" class="btn-secondary-custom"><i class="fas fa-sync-alt me-2"></i> Reset</a>
                </div>
                <input type="hidden" name="page" id="pageInput" value="1">
            </div>
        </form>
        
        <div class="info-text">
            <i class="fas fa-info-circle me-1"></i> Menampilkan <?php echo $total_siswa; ?> dari <?php echo $total_siswa_all; ?> siswa
        </div>
    </div>

    <!-- TABLE VIEW -->
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Status Kuis</th>
                    <th>Jobsheet</th>
                    <th>Laporan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = $offset + 1;
                if(mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)) { 
                        $nilai_kuis = $row['nilai_kuis'];
                        $sudah_kuis = !is_null($nilai_kuis);
                ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo $row['nis_nip']; ?></td>
                    <td class="fw-semibold"><?php echo $row['nama_lengkap']; ?></td>
                    <td><span class="badge-kelas"><?php echo $row['kelas'] ?: '-'; ?></span></td>
                    <td>
                        <?php if($sudah_kuis): ?>
                            <span class="badge-kuis-sudah">✅ Sudah (<?php echo $nilai_kuis; ?>)</span>
                        <?php else: ?>
                            <span class="badge-kuis-belum">⏳ Belum</span>
                        <?php endif; ?>
                    </span>
                    <td>
                        <?php echo $row['total_jobsheet']; ?> dikirim
                        <?php if($row['jobsheet_perlu_dinilai'] > 0): ?>
                            <span class="badge bg-warning text-dark ms-1"><?php echo $row['jobsheet_perlu_dinilai']; ?> perlu</span>
                        <?php endif; ?>
                    </span>
                    <td><?php echo $row['total_laporan']; ?> laporan</span>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="detail_siswa.php?id=<?php echo $row['id']; ?>" class="btn-icon btn-detail">
                                <i class="fas fa-eye"></i> Detail
                            </a>
                        </div>
                    </span>
                </tr>
                <?php } } else { ?>
                <tr><td colspan="8" class="text-center py-5">
                    <i class="fas fa-users fa-3x mb-3 text-muted opacity-25"></i>
                    <p class="text-muted">Belum ada data siswa</p>
                    <a href="../register.php" class="btn btn-sm px-4" style="background: #ff6b35; color: white; border-radius: 40px;">+ Tambah Siswa</a>
                  </span></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINATION -->
    <?php if($total_pages > 1): ?>
    <div class="pagination-wrapper">
        <?php if($page > 1): ?>
        <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($kelas_filter); ?>" class="page-btn"><i class="fas fa-chevron-left"></i> Prev</a>
        <?php endif; ?>
        <?php for($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
            <?php if($i == $page): ?>
            <span class="page-btn page-active"><?php echo $i; ?></span>
            <?php else: ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($kelas_filter); ?>" class="page-btn"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if($page < $total_pages): ?>
        <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($kelas_filter); ?>" class="page-btn">Next <i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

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