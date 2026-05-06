<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$nama_guru = $_SESSION['nama'];

// Proses penilaian jobsheet
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['beri_nilai'])) {
    $jobsheet_id = mysqli_real_escape_string($conn, $_POST['jobsheet_id']);
    $nilai = mysqli_real_escape_string($conn, $_POST['nilai']);
    $komentar = mysqli_real_escape_string($conn, $_POST['komentar']);
    
    $update = "UPDATE jobsheet_tbsm SET nilai = '$nilai', komentar_guru = '$komentar', status = 'dinilai' WHERE id = '$jobsheet_id'";
    if (mysqli_query($conn, $update)) {
        $success = "Nilai berhasil diberikan!";
    } else {
        $error = "Gagal memberikan nilai!";
    }
}

// Pagination
$limit = 6;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter status
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'submit';

// Query untuk count total
$count_query = "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = '$status_filter'";
$total_result = mysqli_fetch_assoc(mysqli_query($conn, $count_query));
$total_data = $total_result['total'];
$total_pages = ceil($total_data / $limit);

// Query ambil jobsheet
$query = "
    SELECT j.*, u.nama_lengkap, u.nis_nip, u.kelas 
    FROM jobsheet_tbsm j 
    JOIN users u ON j.user_id = u.id 
    WHERE j.status = '$status_filter'
    ORDER BY j.created_at DESC 
    LIMIT $limit OFFSET $offset
";
$result = mysqli_query($conn, $query);

// Statistik jobsheet
$stat_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm"))['total'];
$stat_submit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'submit'"))['total'];
$stat_dinilai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'dinilai'"))['total'];
$stat_avg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(nilai) as avg FROM jobsheet_tbsm WHERE status = 'dinilai'"))['avg'];

// Hitung notifikasi
$notif_jobsheet = $stat_submit;
$notif_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'laporan'"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Review Jobsheet - K3 TBSM</title>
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
        .sidebar-header .logo-icon { width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; }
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
        
        /* TOP NAVIGATION - FIXED TIDAK TURUN */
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
        .nav-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }
        .nav-center {
            flex: 1;
        }
        .nav-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }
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
        
        /* USER PROFILE - SELALU DI KANAN */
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

        /* FILTER CHIPS */
        .filter-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            padding: 20px;
            margin-bottom: 24px;
            width: 100%;
        }
        .filter-chips { display: flex; gap: 12px; flex-wrap: wrap; }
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

        /* JOBSHEET GRID */
        .jobsheet-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        .jobsheet-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            overflow: hidden;
            transition: all 0.3s;
        }
        .jobsheet-card:hover { transform: translateY(-4px); box-shadow: 0 15px 30px rgba(0,0,0,0.08); }
        .card-header-jobsheet {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            padding: 18px;
            color: white;
        }
        .card-header-jobsheet h5 { font-weight: 700; margin-bottom: 4px; font-size: 1rem; }
        .card-header-jobsheet small { opacity: 0.7; font-size: 0.7rem; }
        .status-badge {
            float: right;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .status-submit { background: #fef3c7; color: #d97706; }
        .status-dinilai { background: #dcfce7; color: #166534; }
        .card-body-jobsheet { padding: 18px; }
        .info-row {
            display: flex;
            margin-bottom: 12px;
            font-size: 0.8rem;
        }
        .info-label { width: 100px; color: #64748b; }
        .info-value { flex: 1; font-weight: 500; }
        .langkah-kerja {
            background: #f8fafc;
            padding: 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin: 12px 0;
            max-height: 150px;
            overflow-y: auto;
        }
        .form-nilai {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #f1f5f9;
        }
        .form-nilai input, .form-nilai textarea {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 10px;
            width: 100%;
            font-size: 0.8rem;
        }
        .btn-submit-nilai {
            background: #ff6b35;
            border: none;
            border-radius: 12px;
            padding: 10px;
            color: white;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
        }
        .btn-submit-nilai:hover { background: #e55a2b; transform: translateY(-2px); }

        /* PAGINATION */
        .pagination-wrapper { display: flex; justify-content: center; gap: 8px; margin-top: 20px; flex-wrap: wrap; }
        .page-btn { padding: 8px 16px; border-radius: 10px; text-decoration: none; font-size: 0.8rem; font-weight: 500; background: white; border: 1px solid #e2e8f0; color: #475569; transition: all 0.3s; }
        .page-btn:hover { background: #ff6b35; border-color: #ff6b35; color: white; }
        .page-active { background: #ff6b35; border-color: #ff6b35; color: white; }

        /* ALERT */
        .alert-custom { padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        .empty-state { text-align: center; padding: 50px 20px; background: white; border-radius: 20px; border: 1px solid #eef2ff; }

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
            .jobsheet-grid { grid-template-columns: repeat(2, 1fr); }
            .date-badge { display: inline-flex; }
        }

        /* MOBILE - PROFILE TETAP DI KANAN */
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
            .admin-avatar i { font-size: 0.8rem; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card { padding: 12px; }
            .stat-value { font-size: 1.3rem; }
            .stat-icon { width: 32px; height: 32px; font-size: 0.9rem; }
            .jobsheet-grid { grid-template-columns: 1fr; }
            .info-label { width: 80px; font-size: 0.7rem; }
            .chip { padding: 5px 12px; font-size: 0.7rem; }
        }

        @media (max-width: 480px) {
            .stat-value { font-size: 1.1rem; }
            .hamburger-btn { width: 36px; height: 36px; }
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
        <li class="nav-item"><a href="jobsheet_review.php" class="nav-link-custom active"><i class="fas fa-tasks"></i><span>Review Jobsheet</span><?php if($notif_jobsheet > 0): ?><span class="nav-badge"><?php echo $notif_jobsheet; ?></span><?php endif; ?></a></li>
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

    <!-- TOP NAVIGATION - PROFILE TEPAT DI KANAN -->
    <div class="top-nav">
        <div class="nav-left">
            <button class="hamburger-btn" id="hamburgerBtn"><i class="fas fa-bars"></i></button>
            <div class="page-title">
                <h1><i class="fas fa-tasks me-2" style="color: #ff6b35;"></i> Review Jobsheet</h1>
                <p>Nilai dan beri komentar pada jobsheet siswa</p>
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
                <h4>Total Jobsheet</h4>
                <div class="stat-icon blue"><i class="fas fa-tasks"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_total; ?></div>
            <div class="stat-detail"><span>📋 Semua jobsheet</span><span>📝 <?php echo $stat_total; ?> dikirim</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Perlu Dinilai</h4>
                <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_submit; ?></div>
            <div class="stat-detail"><span>⏳ Menunggu review</span><span>🎯 Segera nilai</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Telah Dinilai</h4>
                <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_dinilai; ?></div>
            <div class="stat-detail"><span>✅ Selesai dinilai</span><span>📊 <?php echo $stat_dinilai; ?> jobsheet</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Rata-rata Nilai</h4>
                <div class="stat-icon purple"><i class="fas fa-chart-line"></i></div>
            </div>
            <div class="stat-value"><?php echo round($stat_avg ?? 0); ?></div>
            <div class="stat-detail"><span>📊 Rata-rata</span><span>🏆 Tertinggi: 100</span></div>
        </div>
    </div>

    <!-- FILTER CHIPS -->
    <div class="filter-card">
        <div class="filter-chips">
            <a href="?status=submit" class="chip <?php echo $status_filter == 'submit' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Perlu Dinilai <?php if($stat_submit > 0): ?><span class="badge bg-danger ms-1"><?php echo $stat_submit; ?></span><?php endif; ?>
            </a>
            <a href="?status=dinilai" class="chip <?php echo $status_filter == 'dinilai' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i> Sudah Dinilai
            </a>
            <a href="?status=all" class="chip <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                <i class="fas fa-layer-group"></i> Semua
            </a>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    <?php if(isset($success)): ?>
    <div class="alert-custom alert-success"><i class="fas fa-check-circle me-2"></i> <?php echo $success; ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
    <div class="alert-custom alert-danger"><i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- JOBSHEET GRID -->
    <?php if(mysqli_num_rows($result) > 0): ?>
    <div class="jobsheet-grid">
        <?php while($row = mysqli_fetch_assoc($result)): ?>
        <div class="jobsheet-card">
            <div class="card-header-jobsheet">
                <div class="status-badge <?php echo $row['status'] == 'submit' ? 'status-submit' : 'status-dinilai'; ?>">
                    <?php echo $row['status'] == 'submit' ? '⏳ Perlu Dinilai' : '✅ Sudah Dinilai'; ?>
                </div>
                <h5><?php echo htmlspecialchars($row['judul_praktik']); ?></h5>
                <small><i class="fas fa-user me-1"></i> <?php echo $row['nama_lengkap']; ?> (<?php echo $row['nis_nip']; ?>)</small>
            </div>
            <div class="card-body-jobsheet">
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-motorcycle me-1"></i> Komponen</div>
                    <div class="info-value"><?php echo $row['komponen_motor'] ?: '-'; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-calendar me-1"></i> Dikirim</div>
                    <div class="info-value"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></div>
                </div>
                <div class="langkah-kerja">
                    <strong><i class="fas fa-list-ol me-1"></i> Langkah Kerja:</strong>
                    <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($row['langkah_kerja'])); ?></p>
                </div>
                <?php if($row['catatan']): ?>
                <div class="langkah-kerja" style="background: #fef3c7;">
                    <strong><i class="fas fa-pencil-alt me-1"></i> Catatan Siswa:</strong>
                    <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($row['catatan'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if($row['status'] == 'submit'): ?>
                <form method="POST" class="form-nilai">
                    <input type="hidden" name="jobsheet_id" value="<?php echo $row['id']; ?>">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nilai (0-100)</label>
                        <input type="number" name="nilai" class="form-control" min="0" max="100" required placeholder="Contoh: 85">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Komentar / Masukan</label>
                        <textarea name="komentar" class="form-control" rows="3" placeholder="Berikan masukan untuk siswa..."></textarea>
                    </div>
                    <button type="submit" name="beri_nilai" class="btn-submit-nilai">
                        <i class="fas fa-check-circle me-2"></i> Beri Nilai
                    </button>
                </form>
                <?php else: ?>
                <div class="form-nilai">
                    <div class="info-row">
                        <div class="info-label"><i class="fas fa-star me-1"></i> Nilai</div>
                        <div class="info-value"><span class="badge bg-success"><?php echo $row['nilai']; ?> / 100</span></div>
                    </div>
                    <?php if($row['komentar_guru']): ?>
                    <div class="langkah-kerja" style="background: #dbeafe;">
                        <strong><i class="fas fa-comment me-1"></i> Komentar Guru:</strong>
                        <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($row['komentar_guru'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-inbox fa-3x mb-3 text-muted opacity-25"></i>
        <h5 class="text-muted">Tidak ada jobsheet</h5>
        <p class="small text-muted"><?php echo $status_filter == 'submit' ? 'Semua jobsheet sudah dinilai!' : 'Belum ada jobsheet yang dikirim siswa.'; ?></p>
        <?php if($status_filter == 'submit'): ?>
        <a href="?status=dinilai" class="btn btn-sm px-4" style="background: #ff6b35; color: white; border-radius: 40px;">Lihat yang sudah dinilai</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- PAGINATION -->
    <?php if($total_pages > 1): ?>
    <div class="pagination-wrapper">
        <?php if($page > 1): ?>
        <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>" class="page-btn"><i class="fas fa-chevron-left"></i> Prev</a>
        <?php endif; ?>
        <?php for($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
            <?php if($i == $page): ?>
            <span class="page-btn page-active"><?php echo $i; ?></span>
            <?php else: ?>
            <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>" class="page-btn"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if($page < $total_pages): ?>
        <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>" class="page-btn">Next <i class="fas fa-chevron-right"></i></a>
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