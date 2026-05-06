<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$nama_guru = $_SESSION['nama'];
$error = '';
$success = '';

// Proses tambah guru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_guru'])) {
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $password = md5($_POST['password']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    
    // Validasi NIP sudah ada
    $check = mysqli_query($conn, "SELECT id FROM users WHERE nis_nip = '$nip'");
    if (mysqli_num_rows($check) > 0) {
        $error = 'NIP sudah terdaftar!';
    } else {
        $query = "INSERT INTO users (nis_nip, nama_lengkap, password, role, jurusan, kelas) 
                  VALUES ('$nip', '$nama_lengkap', '$password', 'guru', 'TBSM', '$jabatan')";
        
        if (mysqli_query($conn, $query)) {
            $success = '✅ Akun guru berhasil ditambahkan!';
            echo "<script>setTimeout(function() { window.location.href = 'kelola_guru.php'; }, 2000);</script>";
        } else {
            $error = 'Gagal menambahkan akun guru: ' . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Tambah Guru - K3 TBSM</title>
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

        .sidebar::-webkit-scrollbar { width: 3px; }
        .sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
        .sidebar::-webkit-scrollbar-thumb { background: #ff6b35; border-radius: 10px; }

        .sidebar.open { left: 0; }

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

        .sidebar-header .logo-icon i { font-size: 26px; color: white; }
        .sidebar-header h4 { font-weight: 700; color: white; margin-bottom: 5px; }
        .sidebar-header p { font-size: 12px; opacity: 0.6; margin-bottom: 0; color: white; }

        .nav-menu { padding: 20px 15px; }
        .nav-item { list-style: none; margin-bottom: 8px; }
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
        .nav-link-custom i { width: 24px; font-size: 1.1rem; margin-right: 12px; }
        .nav-link-custom span { flex: 1; }
        .nav-link-custom:hover { background: rgba(255, 107, 53, 0.15); color: #ff6b35; }
        .nav-link-custom.active { background: linear-gradient(135deg, #ff6b35, #ff4757); color: white; box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3); }
        .nav-badge {
            background: #ff4757;
            color: white;
            border-radius: 20px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 600;
            margin-left: auto;
        }
        .nav-divider { height: 1px; background: rgba(255, 255, 255, 0.08); margin: 20px 0; }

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
        .sidebar-overlay.active { display: block; }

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
        .hamburger-btn:hover { background: #ff6b35; border-color: #ff6b35; color: white; }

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

        .admin-info .name { font-weight: 700; font-size: 0.85rem; }
        .admin-info .role { font-size: 0.7rem; color: #64748b; }

        /* Form Card */
        .form-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #eef2ff;
            overflow: hidden;
            max-width: 700px;
            margin: 0 auto;
        }

        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 25px 30px;
            color: white;
        }

        .form-header h3 {
            font-weight: 700;
            margin-bottom: 5px;
        }

        .form-header p {
            opacity: 0.85;
            margin-bottom: 0;
            font-size: 0.85rem;
        }

        .form-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
            color: #1e293b;
        }

        .form-group label .required {
            color: #dc2626;
            margin-left: 3px;
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1rem;
        }

        .form-control-custom {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: #ff6b35;
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
        }

        .form-text-custom {
            display: block;
            margin-top: 5px;
            font-size: 0.7rem;
            color: #64748b;
        }

        .btn-submit {
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border: none;
            padding: 14px 30px;
            border-radius: 50px;
            color: white;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.3s;
            width: 100%;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 107, 53, 0.3);
        }

        .btn-cancel {
            background: white;
            border: 1px solid #e2e8f0;
            padding: 12px 25px;
            border-radius: 50px;
            color: #475569;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }

        .alert-custom {
            padding: 14px 18px;
            border-radius: 16px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-error {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }

        .alert-success {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #16a34a;
        }

        /* Responsive */
        @media (min-width: 992px) {
            .main-content { margin-left: 280px; }
            .sidebar { left: 0; }
            .hamburger-btn { display: none; }
        }

        @media (max-width: 768px) {
            .main-content { padding: 16px; }
            .form-body { padding: 20px; }
            .form-header { padding: 20px; text-align: center; }
            .top-right .date-badge { display: none; }
        }

        @media (max-width: 480px) {
            .admin-info { display: none; }
            .admin-profile { padding: 6px 12px; }
        }
    </style>
</head>
<body>

<!-- OVERLAY -->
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
        <li class="nav-item"><a href="jobsheet_review.php" class="nav-link-custom"><i class="fas fa-tasks"></i><span>Review Jobsheet</span></a></li>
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
        <button class="hamburger-btn" id="hamburgerBtn"><i class="fas fa-bars"></i></button>
        <div class="top-right">
            <div class="date-badge">
                <i class="far fa-calendar-alt me-2 text-primary"></i>
                <?php echo date('l, d F Y'); ?>
            </div>
            <div class="admin-profile">
                <div class="admin-avatar"><i class="fas fa-user-tie"></i></div>
                <div class="admin-info">
                    <div class="name"><?php echo $nama_guru; ?></div>
                    <div class="role">Administrator</div>
                </div>
            </div>
        </div>
    </div>

    <!-- FORM TAMBAH GURU -->
    <div class="form-card">
        <div class="form-header">
            <h3><i class="fas fa-user-plus me-2"></i> Tambah Akun Guru</h3>
            <p>Isi formulir di bawah untuk menambahkan akun guru baru</p>
        </div>
        <div class="form-body">
            <?php if ($error): ?>
                <div class="alert-custom alert-error">
                    <i class="fas fa-exclamation-circle fa-lg"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-custom alert-success">
                    <i class="fas fa-check-circle fa-lg"></i>
                    <span><?php echo $success; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>NIP <span class="required">*</span></label>
                    <div class="input-icon">
                        <i class="fas fa-id-card"></i>
                        <input type="text" name="nip" class="form-control-custom" placeholder="Contoh: 198001012005011001" required>
                    </div>
                    <small class="form-text-custom">Nomor Induk Pegawai (NIP) guru</small>
                </div>

                <div class="form-group">
                    <label>Nama Lengkap <span class="required">*</span></label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" name="nama_lengkap" class="form-control-custom" placeholder="Contoh: Drs. Ahmad Fauzi, M.Pd." required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control-custom" placeholder="Minimal 6 karakter" required>
                    </div>
                    <small class="form-text-custom">Password default untuk login pertama kali</small>
                </div>

                <div class="form-group">
                    <label>Jabatan / Mata Pelajaran</label>
                    <div class="input-icon">
                        <i class="fas fa-chalkboard-user"></i>
                        <select name="jabatan" class="form-control-custom" style="appearance: none; padding-right: 40px;">
                            <option value="Guru TBSM">Guru TBSM</option>
                            <option value="Guru Kejuruan">Guru Kejuruan</option>
                            <option value="Admin K3">Admin K3</option>
                            <option value="Kepala Program">Kepala Program TBSM</option>
                            <option value="Waka Kurikulum">Waka Kurikulum</option>
                        </select>
                    </div>
                    <small class="form-text-custom">Jabatan atau mata pelajaran yang diampu</small>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-6">
                        <a href="kelola_guru.php" class="btn-cancel d-flex justify-content-center align-items-center">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                    <div class="col-6">
                        <button type="submit" name="tambah_guru" class="btn-submit">
                            <i class="fas fa-save me-2"></i> Simpan Guru
                        </button>
                    </div>
                </div>
            </form>

            <hr class="my-4">

            <div class="text-center">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i> 
                    Guru yang ditambahkan akan bisa login dengan NIP dan password yang telah ditentukan.
                </small>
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