<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$admin_nama = $_SESSION['nama'];
$id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : 0;

// Ambil data guru
$query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$id' AND role = 'guru'");
$guru = mysqli_fetch_assoc($query);

if (!$guru) {
    $_SESSION['error'] = "Data guru tidak ditemukan!";
    header("Location: kelola_guru.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_guru'])) {
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $password_baru = $_POST['password_baru'];
    
    // Cek apakah NIP sudah digunakan oleh guru lain
    $check = mysqli_query($conn, "SELECT id FROM users WHERE nis_nip = '$nip' AND id != '$id'");
    if (mysqli_num_rows($check) > 0) {
        $error = 'NIP sudah terdaftar oleh guru lain!';
    } else {
        if (!empty($password_baru)) {
            $password = md5($password_baru);
            $update = mysqli_query($conn, "UPDATE users SET nis_nip = '$nip', nama_lengkap = '$nama_lengkap', password = '$password', kelas = '$jabatan' WHERE id = '$id'");
        } else {
            $update = mysqli_query($conn, "UPDATE users SET nis_nip = '$nip', nama_lengkap = '$nama_lengkap', kelas = '$jabatan' WHERE id = '$id'");
        }
        
        if ($update) {
            $success = '✅ Data guru berhasil diupdate!';
            // Refresh data
            $query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$id' AND role = 'guru'");
            $guru = mysqli_fetch_assoc($query);
            echo "<script>setTimeout(function() { window.location.href = 'kelola_guru.php'; }, 1500);</script>";
        } else {
            $error = 'Gagal mengupdate data guru: ' . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Edit Guru - K3 TBSM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* (gunakan style yang sama seperti halaman admin lainnya) */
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
        .form-card { background: white; border-radius: 24px; border: 1px solid #eef2ff; overflow: hidden; max-width: 700px; margin: 0 auto; }
        .form-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 25px 30px; color: white; }
        .form-header h3 { font-weight: 700; margin-bottom: 5px; }
        .form-body { padding: 30px; }
        .form-group { margin-bottom: 22px; }
        .form-group label { font-weight: 600; margin-bottom: 8px; display: block; color: #1e293b; }
        .input-icon { position: relative; }
        .input-icon i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .form-control-custom { width: 100%; padding: 12px 15px 12px 45px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 0.9rem; transition: all 0.3s; }
        .form-control-custom:focus { outline: none; border-color: #ff6b35; box-shadow: 0 0 0 3px rgba(255,107,53,0.1); }
        .btn-submit { background: linear-gradient(135deg, #ff6b35, #ff4757); border: none; padding: 14px 30px; border-radius: 50px; color: white; font-weight: 700; width: 100%; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255,107,53,0.3); }
        .btn-cancel { background: white; border: 1px solid #e2e8f0; padding: 12px 25px; border-radius: 50px; color: #475569; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-cancel:hover { background: #f1f5f9; }
        .alert-custom { padding: 14px 18px; border-radius: 16px; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; }
        .alert-error { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; }
        .alert-success { background: #dcfce7; border: 1px solid #bbf7d0; color: #16a34a; }
        @media (min-width: 992px) { .main-content { margin-left: 280px; } .sidebar { left: 0; } .hamburger-btn { display: none; } }
        @media (max-width: 768px) { .main-content { padding: 16px; } .form-body { padding: 20px; } .admin-info { display: none; } }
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

    <div class="form-card">
        <div class="form-header">
            <h3><i class="fas fa-edit me-2"></i> Edit Data Guru</h3>
            <p>Ubah informasi akun guru</p>
        </div>
        <div class="form-body">
            <?php if ($error): ?>
                <div class="alert-custom alert-error"><i class="fas fa-exclamation-circle"></i><span><?php echo $error; ?></span></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert-custom alert-success"><i class="fas fa-check-circle"></i><span><?php echo $success; ?></span></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>NIP</label>
                    <div class="input-icon"><i class="fas fa-id-card"></i><input type="text" name="nip" class="form-control-custom" value="<?php echo $guru['nis_nip']; ?>" required></div>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <div class="input-icon"><i class="fas fa-user"></i><input type="text" name="nama_lengkap" class="form-control-custom" value="<?php echo $guru['nama_lengkap']; ?>" required></div>
                </div>
                <div class="form-group">
                    <label>Jabatan</label>
                    <div class="input-icon"><i class="fas fa-chalkboard-user"></i>
                        <select name="jabatan" class="form-control-custom" style="appearance: none;">
                            <option value="Guru TBSM" <?php echo $guru['kelas'] == 'Guru TBSM' ? 'selected' : ''; ?>>Guru TBSM</option>
                            <option value="Guru Kejuruan" <?php echo $guru['kelas'] == 'Guru Kejuruan' ? 'selected' : ''; ?>>Guru Kejuruan</option>
                            <option value="Admin K3" <?php echo $guru['kelas'] == 'Admin K3' ? 'selected' : ''; ?>>Admin K3</option>
                            <option value="Kepala Program" <?php echo $guru['kelas'] == 'Kepala Program' ? 'selected' : ''; ?>>Kepala Program TBSM</option>
                            <option value="Waka Kurikulum" <?php echo $guru['kelas'] == 'Waka Kurikulum' ? 'selected' : ''; ?>>Waka Kurikulum</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password Baru <span class="text-muted">(Kosongkan jika tidak diubah)</span></label>
                    <div class="input-icon"><i class="fas fa-lock"></i><input type="password" name="password_baru" class="form-control-custom" placeholder="Masukkan password baru"></div>
                </div>
                <div class="row g-3 mt-2">
                    <div class="col-6"><a href="kelola_guru.php" class="btn-cancel d-flex justify-content-center"><i class="fas fa-arrow-left"></i> Kembali</a></div>
                    <div class="col-6"><button type="submit" name="edit_guru" class="btn-submit"><i class="fas fa-save me-2"></i> Simpan Perubahan</button></div>
                </div>
            </form>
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