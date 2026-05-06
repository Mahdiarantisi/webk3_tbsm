<?php
// Mulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Ambil data siswa
$user_id = $_SESSION['user_id'];

// Koneksi ke database (koneksi sudah ada di config, tapi perlu dipanggil)
// Jika file ini di-include dari file yang sudah include config/database.php,
// maka $conn sudah tersedia. Jika tidak, kita perlu include.
if (!isset($conn)) {
    include '../config/database.php';
}

$query_siswa = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$siswa_data = mysqli_fetch_assoc($query_siswa);

if ($siswa_data['role'] != 'siswa') {
    header("Location: ../login.php");
    exit();
}

// Tentukan halaman aktif
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>K3 TBSM - <?php echo $title ?? 'Siswa Area'; ?></title>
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
            background: #f0f2f5;
        }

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
        
        /* SIDEBAR STYLE */
        .sidebar {
            background: linear-gradient(180deg, #0a0e1a 0%, #12172a 100%);
            min-height: 100vh;
            transition: all 0.3s;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            width: 260px;
        }
        .sidebar .nav-link {
            color: #8b93a7;
            padding: 12px 20px;
            border-radius: 12px;
            margin: 5px 10px;
            transition: all 0.3s;
            font-weight: 500;
        }
        .sidebar .nav-link:hover {
            background: rgba(255, 107, 53, 0.15);
            color: #ff6b35;
            transform: translateX(5px);
        }
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            color: white;
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }
        .sidebar .nav-link i {
            width: 25px;
            margin-right: 10px;
        }
        
        /* MAIN CONTENT */
        .content-wrapper {
            padding: 20px;
            min-height: 100vh;
        }
        
        /* TOPBAR */
        .topbar {
            background: white;
            border-radius: 20px;
            padding: 15px 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        }
        
        /* CARD STYLE */
        .card-modern {
            background: white;
            border: none;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            overflow: hidden;
        }
        .card-modern:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        .card-header-modern {
            background: white;
            border-bottom: 2px solid #f0f2f5;
            padding: 20px 25px;
            font-weight: 700;
        }
        .card-body-modern {
            padding: 25px;
        }
        
        /* BADGE */
        .badge-progress {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        /* BUTTON */
        .btn-primary-custom {
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border: none;
            padding: 10px 25px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -280px;
                width: 260px;
                z-index: 1000;
                transition: left 0.3s;
            }
            .sidebar.show {
                left: 0;
            }
            .menu-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0,0,0,0.5);
                z-index: 999;
            }
            .menu-overlay.show {
                display: block;
            }
            .content-wrapper {
                margin-left: 0 !important;
                padding: 15px;
            }
            .topbar {
                padding: 12px 15px;
            }
        }
        
        @media (min-width: 769px) {
            .content-wrapper {
                margin-left: 0px;
            }
        }
        
        /* ANIMATION */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        /* TABLE */
        .table-custom {
            border-radius: 20px;
            overflow: hidden;
        }
        .table-custom thead {
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            color: white;
        }
        .table-custom th {
            padding: 15px;
            font-weight: 600;
        }
        .table-custom td {
            padding: 12px 15px;
            vertical-align: middle;
        }
        
        /* FORM */
        .form-control-custom, .form-select-custom {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 12px 15px;
            transition: all 0.3s;
        }
        .form-control-custom:focus, .form-select-custom:focus {
            border-color: #ff6b35;
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
            outline: none;
        }
        
        /* HAZARD SIMULATION */
        .hazard-image-container {
            position: relative;
            display: inline-block;
        }
        .hazard-point {
            position: absolute;
            width: 30px;
            height: 30px;
            background: rgba(255, 71, 87, 0.8);
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s;
            animation: pulse 1.5s infinite;
        }
        .hazard-point:hover {
            background: #ff4757;
            transform: scale(1.2);
        }
        @keyframes pulse {
            0% { transform: scale(0.9); opacity: 1; }
            70% { transform: scale(1.1); opacity: 0.7; }
            100% { transform: scale(0.9); opacity: 1; }
        }
        
        /* SCROLLBAR */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #ff6b35;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="menu-overlay" id="menuOverlay" onclick="toggleSidebar()"></div>
    
    <div class="container-fluid">
        <div class="row">
            <!-- SIDEBAR -->
            <div class="col-auto px-0 sidebar" id="sidebar">
                <div class="p-3">
                    <div class="text-center mb-4 mt-2">
                        <img src="../assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">
                        <h5 class="text-white mt-2 mb-0">K3 TBSM</h5>
                        <small class="text-white-50">Safety First</small>
                    </div>
                    <hr class="bg-secondary opacity-25">
                    <nav class="nav flex-column">
                        <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="materi_k3.php" class="nav-link <?php echo $current_page == 'materi_k3.php' ? 'active' : ''; ?>">
                            <i class="fas fa-book-open"></i> Materi K3
                        </a>
                        <a href="sop_bengkel.php" class="nav-link <?php echo $current_page == 'sop_bengkel.php' ? 'active' : ''; ?>">
                            <i class="fas fa-clipboard-list"></i> SOP Bengkel
                        </a>
                        <a href="danger.php" class="nav-link <?php echo $current_page == 'danger.php' ? 'active' : ''; ?>">
                            <i class="fas fa-exclamation-triangle"></i> Danger
                        </a>
                        <a href="jobsheet.php" class="nav-link <?php echo $current_page == 'jobsheet.php' ? 'active' : ''; ?>">
                            <i class="fas fa-tasks"></i> Jobsheet Digital
                        </a>
                        <a href="kuis.php" class="nav-link <?php echo $current_page == 'kuis.php' ? 'active' : ''; ?>">
                            <i class="fas fa-file-alt"></i> Kuis
                        </a>
                        <a href="laporan_insiden.php" class="nav-link <?php echo $current_page == 'laporan_insiden.php' ? 'active' : ''; ?>">
                            <i class="fas fa-flag"></i> Laporan Insiden
                        </a>
                        <a href="alat_apd.php" class="nav-link <?php echo $current_page == 'alat_apd.php' ? 'active' : ''; ?>">
                            <i class="fas fa-tools"></i> Alat & APD
                        </a>
                        <hr class="bg-secondary opacity-25">
                        <a href="../logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- MAIN CONTENT -->
            <div class="col">
                <div class="content-wrapper">
                    <!-- TOPBAR -->
                    <div class="topbar d-flex justify-content-between align-items-center flex-wrap">
                        <div class="d-flex align-items-center">
                            <button class="btn btn-link d-md-none p-0 me-3" onclick="toggleSidebar()" style="color: #ff6b35;">
                                <i class="fas fa-bars fa-lg"></i>
                            </button>
                            <h5 class="mb-0 fw-bold"><?php echo $page_title ?? 'Dashboard'; ?></h5>
                        </div>
                        <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
                            <span class="badge-progress">
                                <i class="fas fa-graduation-cap me-1"></i> <?php echo $siswa_data['kelas'] ?? 'TBSM'; ?>
                            </span>
                            <div class="dropdown">
                                <a href="#" class="text-decoration-none d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                                    <div class="bg-gradient rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: linear-gradient(135deg, #ff6b35, #ff4757);">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                    <span class="d-none d-sm-block fw-semibold"><?php echo $siswa_data['nama_lengkap']; ?></span>
                                    <i class="fas fa-chevron-down d-none d-sm-block text-muted small"></i>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i>Profil Saya</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>