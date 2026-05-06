<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$nama_guru = $_SESSION['nama'];

// Proses update status laporan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $laporan_id = mysqli_real_escape_string($conn, $_POST['laporan_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan'] ?? '');
    
    $update = "UPDATE laporan_insiden SET status = '$status'";
    if ($catatan != '') {
        $update .= ", tindakan_pencegahan = CONCAT(IFNULL(tindakan_pencegahan, ''), '\n\n📌 ' , '$catatan')";
    }
    $update .= " WHERE id = '$laporan_id'";
    
    if (mysqli_query($conn, $update)) {
        $success = "Status laporan berhasil diperbarui!";
    } else {
        $error = "Gagal memperbarui status laporan!";
    }
}

// Pagination
$limit = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter status
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

// Query untuk count total
$count_query = "SELECT COUNT(*) as total FROM laporan_insiden l JOIN users u ON l.user_id = u.id WHERE u.role = 'siswa'";
if ($status_filter != '' && $status_filter != 'all') {
    $count_query .= " AND l.status = '$status_filter'";
}
$total_result = mysqli_fetch_assoc(mysqli_query($conn, $count_query));
$total_data = $total_result['total'];
$total_pages = ceil($total_data / $limit);

// Query ambil laporan
$query = "
    SELECT l.*, u.nama_lengkap, u.nis_nip, u.kelas 
    FROM laporan_insiden l 
    JOIN users u ON l.user_id = u.id 
    WHERE u.role = 'siswa'
";
if ($status_filter != '' && $status_filter != 'all') {
    $query .= " AND l.status = '$status_filter'";
}
$query .= " ORDER BY l.created_at DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

// Statistik laporan
$stat_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden"))['total'];
$stat_baru = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'laporan'"))['total'];
$stat_diproses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'diproses'"))['total'];
$stat_selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE status = 'selesai'"))['total'];

// Hitung notifikasi
$notif_jobsheet = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE status = 'submit'"))['total'];
$notif_laporan = $stat_baru;

// Data untuk chart
$chart_data = [$stat_baru, $stat_diproses, $stat_selesai];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Laporan Insiden - K3 TBSM</title>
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
        .stat-icon.red { background: #fee2e2; color: #ef4444; }
        .stat-icon.orange { background: #fff7ed; color: #f97316; }
        .stat-icon.blue { background: #eef2ff; color: #3b82f6; }
        .stat-icon.green { background: #ecfdf5; color: #10b981; }
        .stat-value { font-size: 1.8rem; font-weight: 800; margin-bottom: 5px; }
        .stat-detail { display: flex; justify-content: space-between; margin-top: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9; font-size: 0.7rem; color: #64748b; }

        /* STATUS CARD */
        .status-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            padding: 20px;
            margin-bottom: 24px;
        }
        .status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .status-header h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .status-header h3 i { color: #ff6b35; }
        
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

        /* LAPORAN GRID */
        .laporan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        .laporan-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eef2ff;
            overflow: hidden;
            transition: all 0.3s;
        }
        .laporan-card:hover { transform: translateY(-4px); box-shadow: 0 15px 30px rgba(0,0,0,0.08); }
        .card-header-laporan {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            padding: 16px;
            color: white;
        }
        .card-header-laporan h5 { font-weight: 700; margin-bottom: 4px; font-size: 0.95rem; }
        .card-header-laporan small { opacity: 0.7; font-size: 0.7rem; }
        .status-badge-laporan {
            float: right;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
        }
        .status-baru { background: #fee2e2; color: #dc2626; }
        .status-diproses { background: #fef3c7; color: #d97706; }
        .status-selesai { background: #dcfce7; color: #166534; }
        .card-body-laporan { padding: 16px; }
        .info-row-laporan {
            display: flex;
            margin-bottom: 10px;
            font-size: 0.75rem;
        }
        .info-label-laporan { width: 85px; color: #64748b; }
        .info-value-laporan { flex: 1; font-weight: 500; }
        .deskripsi-box {
            background: #f8fafc;
            padding: 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin: 10px 0;
            max-height: 120px;
            overflow-y: auto;
        }
        .form-status {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #f1f5f9;
        }
        .form-status select, .form-status textarea {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            width: 100%;
            font-size: 0.75rem;
            margin-bottom: 10px;
        }
        .btn-update-status {
            background: #ff6b35;
            border: none;
            border-radius: 12px;
            padding: 8px;
            color: white;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
            font-size: 0.75rem;
        }
        .btn-update-status:hover { background: #e55a2b; transform: translateY(-2px); }

        /* PAGINATION */
        .pagination-wrapper { display: flex; justify-content: center; gap: 8px; margin-top: 24px; flex-wrap: wrap; }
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
            .laporan-grid { grid-template-columns: 1fr; }
            .filter-chips { justify-content: center; }
            .chip { padding: 5px 12px; font-size: 0.7rem; }
            .info-label-laporan { width: 70px; font-size: 0.7rem; }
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
        <li class="nav-item"><a href="jobsheet_review.php" class="nav-link-custom"><i class="fas fa-tasks"></i><span>Review Jobsheet</span><?php if($notif_jobsheet > 0): ?><span class="nav-badge"><?php echo $notif_jobsheet; ?></span><?php endif; ?></a></li>
        <li class="nav-item"><a href="laporan_insiden.php" class="nav-link-custom active"><i class="fas fa-exclamation-triangle"></i><span>Laporan Insiden</span><?php if($notif_laporan > 0): ?><span class="nav-badge"><?php echo $notif_laporan; ?></span><?php endif; ?></a></li>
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
                <h1><i class="fas fa-exclamation-triangle me-2" style="color: #ff6b35;"></i> Laporan Insiden</h1>
                <p>Kelola dan pantau laporan insiden K3 bengkel</p>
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
                <h4>Total Laporan</h4>
                <div class="stat-icon red"><i class="fas fa-file-alt"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_total; ?></div>
            <div class="stat-detail"><span>📋 Semua laporan</span><span>📝 <?php echo $stat_total; ?> insiden</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Laporan Baru</h4>
                <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_baru; ?></div>
            <div class="stat-detail"><span>⏳ Perlu diproses</span><span>🎯 Segera tindak lanjut</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Sedang Diproses</h4>
                <div class="stat-icon blue"><i class="fas fa-spinner"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_diproses; ?></div>
            <div class="stat-detail"><span>⚙️ Dalam penanganan</span><span>📊 <?php echo $stat_diproses; ?> laporan</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <h4>Selesai</h4>
                <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="stat-value"><?php echo $stat_selesai; ?></div>
            <div class="stat-detail"><span>✅ Selesai ditangani</span><span>🎉 <?php echo $stat_selesai; ?> terselesaikan</span></div>
        </div>
    </div>

    <!-- FILTER CHIPS -->
    <div class="status-card">
        <div class="status-header">
            <h3><i class="fas fa-filter"></i> Filter Status</h3>
            <div class="filter-chips">
                <a href="?status=all" class="chip <?php echo ($status_filter == '' || $status_filter == 'all') ? 'active' : ''; ?>">
                    <i class="fas fa-layer-group"></i> Semua
                </a>
                <a href="?status=laporan" class="chip <?php echo $status_filter == 'laporan' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Baru <?php if($stat_baru > 0): ?><span class="badge bg-danger ms-1"><?php echo $stat_baru; ?></span><?php endif; ?>
                </a>
                <a href="?status=diproses" class="chip <?php echo $status_filter == 'diproses' ? 'active' : ''; ?>">
                    <i class="fas fa-spinner"></i> Diproses
                </a>
                <a href="?status=selesai" class="chip <?php echo $status_filter == 'selesai' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Selesai
                </a>
            </div>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    <?php if(isset($success)): ?>
    <div class="alert-custom alert-success"><i class="fas fa-check-circle me-2"></i> <?php echo $success; ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
    <div class="alert-custom alert-danger"><i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- LAPORAN GRID -->
    <?php if(mysqli_num_rows($result) > 0): ?>
    <div class="laporan-grid">
        <?php while($row = mysqli_fetch_assoc($result)): 
            $status_class = '';
            $status_text = '';
            if($row['status'] == 'laporan') { $status_class = 'status-baru'; $status_text = 'Baru'; }
            elseif($row['status'] == 'diproses') { $status_class = 'status-diproses'; $status_text = 'Diproses'; }
            else { $status_class = 'status-selesai'; $status_text = 'Selesai'; }
        ?>
        <div class="laporan-card">
            <div class="card-header-laporan">
                <div class="status-badge-laporan <?php echo $status_class; ?>">
                    <?php echo $status_text; ?>
                </div>
                <h5><?php echo htmlspecialchars($row['judul_laporan']); ?></h5>
                <small><i class="fas fa-user me-1"></i> <?php echo $row['nama_lengkap']; ?> (<?php echo $row['nis_nip']; ?>)</small>
            </div>
            <div class="card-body-laporan">
                <div class="info-row-laporan">
                    <span class="info-label-laporan"><i class="fas fa-calendar me-1"></i> Tanggal</span>
                    <span class="info-value-laporan"><?php echo date('d/m/Y H:i', strtotime($row['tanggal_kejadian'])); ?></span>
                </div>
                <div class="info-row-laporan">
                    <span class="info-label-laporan"><i class="fas fa-map-marker-alt me-1"></i> Lokasi</span>
                    <span class="info-value-laporan"><?php echo $row['lokasi_kejadian'] ?: '-'; ?></span>
                </div>
                <div class="deskripsi-box">
                    <strong><i class="fas fa-align-left me-1"></i> Deskripsi:</strong>
                    <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($row['deskripsi_kejadian'])); ?></p>
                </div>
                <?php if($row['penyebab']): ?>
                <div class="deskripsi-box" style="background: #fef3c7;">
                    <strong><i class="fas fa-search me-1"></i> Penyebab:</strong>
                    <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($row['penyebab'])); ?></p>
                </div>
                <?php endif; ?>
                <?php if($row['tindakan_pencegahan']): ?>
                <div class="deskripsi-box" style="background: #dbeafe;">
                    <strong><i class="fas fa-shield-alt me-1"></i> Tindakan Pencegahan:</strong>
                    <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($row['tindakan_pencegahan'])); ?></p>
                </div>
                <?php endif; ?>
                
                <form method="POST" class="form-status">
                    <input type="hidden" name="laporan_id" value="<?php echo $row['id']; ?>">
                    <select name="status" class="form-select">
                        <option value="laporan" <?php echo $row['status'] == 'laporan' ? 'selected' : ''; ?>>📋 Baru - Perlu Diproses</option>
                        <option value="diproses" <?php echo $row['status'] == 'diproses' ? 'selected' : ''; ?>>⚙️ Sedang Diproses</option>
                        <option value="selesai" <?php echo $row['status'] == 'selesai' ? 'selected' : ''; ?>>✅ Selesai</option>
                    </select>
                    <textarea name="catatan" class="form-control" rows="2" placeholder="Tambahkan catatan/tindakan (opsional)..."></textarea>
                    <button type="submit" name="update_status" class="btn-update-status">
                        <i class="fas fa-save me-2"></i> Update Status
                    </button>
                </form>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-inbox fa-3x mb-3 text-muted opacity-25"></i>
        <h5 class="text-muted">Tidak ada laporan insiden</h5>
        <p class="small text-muted"><?php echo $status_filter ? 'Tidak ada laporan dengan status tersebut.' : 'Belum ada laporan insiden dari siswa.'; ?></p>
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