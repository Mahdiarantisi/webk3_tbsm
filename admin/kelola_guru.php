<?php
include '../config/database.php';

// Cek login dan role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$nama_guru = $_SESSION['nama'];

// Ambil semua data guru
$guru_query = mysqli_query($conn, "SELECT * FROM users WHERE role = 'guru' ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Kelola Guru - K3 TBSM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* (copy style dari tambah_guru.php atau gunakan style yang sama) */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; overflow-x: hidden; }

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

        .sidebar { position: fixed; left: -280px; top: 0; width: 280px; height: 100%; background: linear-gradient(180deg, #0f1228 0%, #1a1f3a 100%); transition: left 0.3s ease; z-index: 1050; overflow-y: auto; }
        .sidebar.open { left: 0; }
        .sidebar-header { padding: 25px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header .logo-icon { width: 55px; height: 55px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; }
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
        .card-premium { background: white; border-radius: 24px; border: 1px solid #eef2ff; overflow: hidden; }
        .card-header-premium { padding: 18px 24px; border-bottom: 1px solid #f1f5f9; font-weight: 700; display: flex; justify-content: space-between; align-items: center; }
        .table-custom { width: 100%; }
        .table-custom th { padding: 15px 20px; background: #f8fafc; font-weight: 600; font-size: 0.8rem; color: #475569; }
        .table-custom td { padding: 15px 20px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        .btn-action { padding: 6px 12px; border-radius: 10px; font-size: 0.7rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .btn-edit { background: #eef2ff; color: #4f46e5; border: 1px solid #e0e7ff; }
        .btn-edit:hover { background: #4f46e5; color: white; }
        .btn-delete { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        .btn-delete:hover { background: #dc2626; color: white; }
        .btn-add { background: linear-gradient(135deg, #ff6b35, #ff4757); color: white; padding: 10px 20px; border-radius: 40px; text-decoration: none; font-weight: 600; }
        @media (min-width: 992px) { .main-content { margin-left: 280px; } .sidebar { left: 0; } .hamburger-btn { display: none; } }
        @media (max-width: 768px) { .main-content { padding: 16px; } .table-custom th, .table-custom td { padding: 10px 12px; } .admin-info { display: none; } }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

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
                <div class="admin-info"><div class="name"><?php echo $nama_guru; ?></div><div class="role">Administrator</div></div>
            </div>
        </div>
    </div>

    <div class="card-premium">
        <div class="card-header-premium">
            <span><i class="fas fa-chalkboard-user me-2" style="color: #ff6b35;"></i> Daftar Guru</span>
            <a href="tambah_guru.php" class="btn-add"><i class="fas fa-plus me-1"></i> Tambah Guru</a>
        </div>
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <tr><th>NIP</th><th>Nama Lengkap</th><th>Jabatan</th><th>Tanggal Daftar</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($guru_query) > 0): ?>
                        <?php while($guru = mysqli_fetch_assoc($guru_query)): ?>
                        <tr>
                            <td><?php echo $guru['nis_nip']; ?></td>
                            <td><strong><?php echo $guru['nama_lengkap']; ?></strong></td>
                            <td><?php echo $guru['kelas'] ?: 'Guru TBSM'; ?></td>
                            <td><?php echo date('d F Y', strtotime($guru['created_at'])); ?></td>
                            <td>
                                <a href="edit_guru.php?id=<?php echo $guru['id']; ?>" class="btn-action btn-edit"><i class="fas fa-edit"></i> Edit</a>
                                <a href="hapus_guru.php?id=<?php echo $guru['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Yakin ingin menghapus akun guru ini?')"><i class="fas fa-trash"></i> Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada data guru</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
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