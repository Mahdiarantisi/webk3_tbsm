<?php
include '../config/database.php';

// Pastikan session sudah ada dan user login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];  // ← PASTIKAN INI ADA

// ========== PROSES HAPUS LAPORAN ==========
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    
    // Debug: cek apakah user_id ada
    if (empty($user_id)) {
        $_SESSION['toast_error'] = "❌ Session error! Silakan login ulang.";
        header("Location: ../login.php");
        exit();
    }
    
    // Cek apakah laporan milik siswa yang login
    $check = mysqli_query($conn, "SELECT id FROM laporan_insiden WHERE id = '$id' AND user_id = '$user_id'");
    
    if (mysqli_num_rows($check) > 0) {
        $delete = mysqli_query($conn, "DELETE FROM laporan_insiden WHERE id = '$id' AND user_id = '$user_id'");
        if ($delete) {
            $_SESSION['toast_success'] = "✅ Laporan berhasil dihapus!";
        } else {
            $_SESSION['toast_error'] = "❌ Gagal menghapus laporan: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['toast_error'] = "❌ Akses ditolak! Laporan tidak ditemukan atau bukan milik Anda.";
    }
    header("Location: laporan_insiden.php");
    exit();
}

// ========== PROSES EDIT LAPORAN ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_laporan'])) {
    $id = mysqli_real_escape_string($conn, $_POST['laporan_id']);
    $judul_laporan = mysqli_real_escape_string($conn, $_POST['judul_laporan']);
    $lokasi_kejadian = mysqli_real_escape_string($conn, $_POST['lokasi_kejadian']);
    $deskripsi_kejadian = mysqli_real_escape_string($conn, $_POST['deskripsi_kejadian']);
    $penyebab = mysqli_real_escape_string($conn, $_POST['penyebab']);
    $tindakan_pencegahan = mysqli_real_escape_string($conn, $_POST['tindakan_pencegahan']);
    $tanggal_kejadian = mysqli_real_escape_string($conn, $_POST['tanggal_kejadian']);
    
    $check = mysqli_query($conn, "SELECT id FROM laporan_insiden WHERE id = '$id' AND user_id = '$user_id'");
    if (mysqli_num_rows($check) > 0) {
        $update = mysqli_query($conn, "UPDATE laporan_insiden SET 
            judul_laporan = '$judul_laporan',
            lokasi_kejadian = '$lokasi_kejadian',
            deskripsi_kejadian = '$deskripsi_kejadian',
            penyebab = '$penyebab',
            tindakan_pencegahan = '$tindakan_pencegahan',
            tanggal_kejadian = '$tanggal_kejadian'
            WHERE id = '$id' AND user_id = '$user_id'");
        
        if ($update) {
            $_SESSION['toast_success'] = "✅ Laporan berhasil diupdate!";
        } else {
            $_SESSION['toast_error'] = "❌ Gagal mengupdate laporan!";
        }
    } else {
        $_SESSION['toast_error'] = "❌ Akses ditolak!";
    }
    header("Location: laporan_insiden.php");
    exit();
}

// ========== PROSES SUBMIT LAPORAN BARU ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_laporan'])) {
    $judul_laporan = mysqli_real_escape_string($conn, $_POST['judul_laporan']);
    $lokasi_kejadian = mysqli_real_escape_string($conn, $_POST['lokasi_kejadian']);
    $deskripsi_kejadian = mysqli_real_escape_string($conn, $_POST['deskripsi_kejadian']);
    $penyebab = mysqli_real_escape_string($conn, $_POST['penyebab']);
    $tindakan_pencegahan = mysqli_real_escape_string($conn, $_POST['tindakan_pencegahan']);
    $tanggal_kejadian = mysqli_real_escape_string($conn, $_POST['tanggal_kejadian']);
    
    $query = "INSERT INTO laporan_insiden (user_id, judul_laporan, lokasi_kejadian, deskripsi_kejadian, penyebab, tindakan_pencegahan, tanggal_kejadian, status) 
              VALUES ('$user_id', '$judul_laporan', '$lokasi_kejadian', '$deskripsi_kejadian', '$penyebab', '$tindakan_pencegahan', '$tanggal_kejadian', 'laporan')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['toast_success'] = "✅ Laporan insiden berhasil dikirim ke guru!";
        header("Location: laporan_insiden.php");
        exit();
    } else {
        $_SESSION['toast_error'] = "❌ Gagal mengirim laporan: " . mysqli_error($conn);
        header("Location: laporan_insiden.php");
        exit();
    }
}

// SEKARANG BARU INCLUDE SIDEBAR
$title = 'Laporan Insiden';
$page_title = 'Laporan Insiden K3 Bengkel';
include '../includes/sidebar_siswa.php';

// Ambil data laporan untuk edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = mysqli_real_escape_string($conn, $_GET['edit']);
    $edit_query = mysqli_query($conn, "SELECT * FROM laporan_insiden WHERE id = '$edit_id' AND user_id = '$user_id'");
    $edit_data = mysqli_fetch_assoc($edit_query);
}

// Ambil laporan insiden milik siswa
$laporan_query = mysqli_query($conn, "SELECT * FROM laporan_insiden WHERE user_id = '$user_id' ORDER BY created_at DESC");
$total_laporan = mysqli_num_rows($laporan_query);
$diproses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE user_id='$user_id' AND status='laporan'"))['total'];
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_insiden WHERE user_id='$user_id' AND status='selesai'"))['total'];
?>

<!-- SweetAlert CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* Toast Notification */
    .toast-notification {
        position: fixed;
        top: 80px;
        right: 20px;
        min-width: 320px;
        background: white;
        border-radius: 16px;
        padding: 14px 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        z-index: 9999;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideInRight 0.3s ease;
        border-left: 4px solid;
    }
    .toast-notification.success { border-left-color: #4caf50; }
    .toast-notification.error { border-left-color: #f44336; }
    .toast-notification i:first-child { font-size: 1.2rem; }
    .toast-notification.success i:first-child { color: #4caf50; }
    .toast-notification.error i:first-child { color: #f44336; }
    .toast-message { flex: 1; font-size: 0.85rem; color: #333; }
    .toast-close {
        background: none;
        border: none;
        font-size: 1.1rem;
        cursor: pointer;
        color: #999;
        transition: all 0.3s;
    }
    .toast-close:hover { color: #333; }
    
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes fadeOut {
        from { opacity: 1; }
        to { opacity: 0; visibility: hidden; }
    }
    
    .hero-insiden {
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        border-radius: 28px;
        padding: 35px;
        margin-bottom: 35px;
        position: relative;
        overflow: hidden;
    }
    .hero-insiden::before {
        content: '';
        position: absolute;
        top: -30%;
        right: -10%;
        width: 60%;
        height: 160%;
        background: radial-gradient(circle, rgba(255,107,53,0.15) 0%, transparent 70%);
        pointer-events: none;
    }
    .hero-insiden h2 { font-size: clamp(1.5rem, 5vw, 2rem); font-weight: 800; }
    
    .stat-premium {
        background: white;
        border-radius: 24px;
        padding: 20px;
        transition: all 0.3s;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        position: relative;
        overflow: hidden;
    }
    .stat-premium::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, #ff6b35, #ff4757);
        transform: scaleX(0);
        transition: transform 0.3s;
    }
    .stat-premium:hover::after { transform: scaleX(1); }
    .stat-premium:hover { transform: translateY(-5px); box-shadow: 0 20px 35px rgba(0,0,0,0.12); }
    .stat-icon-premium { width: 55px; height: 55px; border-radius: 18px; display: flex; align-items: center; justify-content: center; }
    
    .btn-add-premium {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        border: none;
        padding: 14px 32px;
        border-radius: 50px;
        color: white;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 5px 15px rgba(255,107,53,0.3);
    }
    .btn-add-premium:hover { transform: scale(1.05); box-shadow: 0 10px 25px rgba(255,107,53,0.4); }
    
    .laporan-card {
        background: white;
        border-radius: 24px;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        margin-bottom: 25px;
    }
    .laporan-card:hover { transform: translateY(-6px); box-shadow: 0 25px 45px rgba(0,0,0,0.12); }
    
    .laporan-header {
        background: linear-gradient(135deg, #1a1a2e, #16213e);
        padding: 18px 25px;
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }
    
    .status-badge {
        padding: 6px 18px;
        border-radius: 50px;
        font-size: 0.7rem;
        font-weight: 700;
    }
    .status-laporan { background: rgba(255,152,0,0.9); color: white; }
    .status-diproses { background: rgba(33,150,243,0.9); color: white; }
    .status-selesai { background: rgba(76,175,80,0.9); color: white; }
    
    .laporan-body { padding: 25px; }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }
    .info-item {
        background: #f8f9fa;
        border-radius: 18px;
        padding: 15px;
        transition: all 0.3s;
    }
    .info-item:hover { background: #fff3e0; transform: translateX(5px); }
    .info-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: #ff6b35; font-weight: 700; margin-bottom: 8px; }
    .info-value { font-weight: 600; color: #333; line-height: 1.5; }
    
    .deskripsi-box, .penyebab-box {
        background: #f8f9fa;
        border-radius: 18px;
        padding: 15px;
        margin-bottom: 15px;
    }
    .deskripsi-box h6, .penyebab-box h6 { font-size: 0.8rem; color: #ff6b35; margin-bottom: 8px; }
    .deskripsi-box p, .penyebab-box p { margin-bottom: 0; font-size: 0.9rem; line-height: 1.6; }
    
    .tindakan-box {
        background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
        border-radius: 18px;
        padding: 15px;
        margin-top: 10px;
    }
    
    .action-buttons { display: flex; gap: 8px; }
    .btn-action {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s;
        cursor: pointer;
        border: none;
        text-decoration: none;
    }
    .btn-action.edit { background: rgba(33,150,243,0.15); color: #2196f3; }
    .btn-action.edit:hover { background: #2196f3; color: white; transform: scale(1.05); }
    .btn-action.delete { background: rgba(244,67,54,0.15); color: #f44336; }
    .btn-action.delete:hover { background: #f44336; color: white; transform: scale(1.05); }
    .btn-action.disabled { opacity: 0.5; cursor: not-allowed; pointer-events: none; }
    
    .modal-premium .modal-content {
        border-radius: 30px;
        overflow: hidden;
        border: none;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
    }
    .modal-premium .modal-header {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        color: white;
        border: none;
        padding: 20px 25px;
        flex-shrink: 0;
    }
    .modal-premium .modal-body {
        padding: 25px;
        overflow-y: auto;
        flex: 1;
        max-height: calc(90vh - 140px);
    }
    .modal-premium .modal-footer {
        padding: 15px 25px;
        background: #f8f9fa;
        border-top: 1px solid #f0f0f0;
        flex-shrink: 0;
    }
    .form-group { margin-bottom: 20px; }
    .form-group label { font-weight: 700; margin-bottom: 8px; display: block; color: #2d3748; }
    .form-control-premium {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: 16px;
        transition: all 0.3s;
        font-size: 0.9rem;
    }
    .form-control-premium:focus { border-color: #ff6b35; box-shadow: 0 0 0 3px rgba(255,107,53,0.1); outline: none; }
    
    .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 30px; }
    
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    .fade-in-up { animation: fadeInUp 0.6s ease-out forwards; }
    
    @media (max-width: 768px) {
        .hero-insiden { padding: 25px; text-align: center; }
        .info-grid { grid-template-columns: 1fr; }
        .laporan-header { flex-direction: column; text-align: center; }
    }
</style>

<!-- Hero Section -->
<div class="hero-insiden fade-in-up" style="animation-delay: 0s;">
    <div class="row align-items-center">
        <div class="col-lg-8 mb-3 mb-lg-0">
            <div class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 mb-3 d-inline-block">
                <i class="fas fa-flag me-1"></i> Pelaporan Insiden
            </div>
            <h2 class="text-white mb-2">⚠️ Laporan Insiden K3</h2>
            <p class="text-white opacity-75 mb-0">Laporkan setiap kejadian kecelakaan atau insiden yang terjadi di bengkel. Laporan akan ditindaklanjuti oleh guru untuk pencegahan di masa depan.</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <button class="btn-add-premium" data-bs-toggle="modal" data-bs-target="#addLaporanModal">
                <i class="fas fa-plus-circle me-2"></i>Buat Laporan Baru
            </button>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4 fade-in-up" style="animation-delay: 0.1s;">
    <div class="col-md-4 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Total Laporan</p><h2 class="mb-0 fw-bold"><?php echo $total_laporan; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #ff6b35, #ff4757);"><i class="fas fa-flag fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Diproses</p><h2 class="mb-0 fw-bold"><?php echo $diproses; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #ff9800, #f57c00);"><i class="fas fa-clock fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Selesai</p><h2 class="mb-0 fw-bold"><?php echo $selesai; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #4caf50, #45a049);"><i class="fas fa-check-circle fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Laporan -->
<div class="fade-in-up" style="animation-delay: 0.2s;">
    <?php if($total_laporan > 0): ?>
        <?php while($laporan = mysqli_fetch_assoc($laporan_query)): 
            $status_class = '';
            $status_text = '';
            if($laporan['status'] == 'laporan') {
                $status_class = 'status-laporan';
                $status_text = 'Menunggu Diproses';
            } elseif($laporan['status'] == 'diproses') {
                $status_class = 'status-diproses';
                $status_text = 'Sedang Diproses';
            } else {
                $status_class = 'status-selesai';
                $status_text = 'Selesai';
            }
            $can_edit = ($laporan['status'] == 'laporan');
        ?>
        <div class="laporan-card">
            <div class="laporan-header">
                <div>
                    <h6 class="mb-0 fw-bold">📋 <?php echo htmlspecialchars($laporan['judul_laporan']); ?></h6>
                    <small class="opacity-75"><i class="far fa-calendar-alt me-1"></i><?php echo date('d F Y H:i', strtotime($laporan['created_at'])); ?></small>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="status-badge <?php echo $status_class; ?>">
                        <i class="fas <?php echo $laporan['status'] == 'laporan' ? 'fa-clock' : ($laporan['status'] == 'diproses' ? 'fa-spinner' : 'fa-check-circle'); ?> me-1"></i>
                        <?php echo $status_text; ?>
                    </span>
                    <div class="action-buttons">
                        <?php if($can_edit): ?>
                            <a href="?edit=<?php echo $laporan['id']; ?>" class="btn-action edit"><i class="fas fa-pencil-alt"></i></a>
                            <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $laporan['id']; ?>)" class="btn-action delete"><i class="fas fa-trash-alt"></i></a>
                        <?php else: ?>
                            <span class="btn-action edit disabled"><i class="fas fa-pencil-alt"></i></span>
                            <span class="btn-action delete disabled"><i class="fas fa-trash-alt"></i></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="laporan-body">
                <div class="info-grid">
                    <div class="info-item"><div class="info-label">LOKASI</div><div class="info-value"><?php echo htmlspecialchars($laporan['lokasi_kejadian']); ?></div></div>
                    <div class="info-item"><div class="info-label">TANGGAL KEJADIAN</div><div class="info-value"><?php echo date('d F Y', strtotime($laporan['tanggal_kejadian'])); ?></div></div>
                </div>
                <div class="deskripsi-box"><h6>Deskripsi Kejadian</h6><p><?php echo nl2br(htmlspecialchars($laporan['deskripsi_kejadian'])); ?></p></div>
                <div class="penyebab-box"><h6>Penyebab Kejadian</h6><p><?php echo nl2br(htmlspecialchars($laporan['penyebab'])); ?></p></div>
                <div class="tindakan-box"><h6>Tindakan Pencegahan</h6><p><?php echo nl2br(htmlspecialchars($laporan['tindakan_pencegahan'])); ?></p></div>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-flag fa-4x text-muted opacity-25 mb-3"></i>
            <h5 class="text-muted">Belum Ada Laporan</h5>
            <p class="small text-muted">Kamu belum membuat laporan insiden. Jika terjadi insiden, segera laporkan!</p>
            <button class="btn-add-premium mt-2" data-bs-toggle="modal" data-bs-target="#addLaporanModal">Buat Laporan Sekarang</button>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Add Laporan -->
<div class="modal fade modal-premium" id="addLaporanModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><div class="d-flex align-items-center gap-2"><i class="fas fa-flag fa-lg"></i><h5 class="modal-title fw-bold">Buat Laporan Insiden</h5></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group"><label>Judul Laporan <span class="text-danger">*</span></label><input type="text" name="judul_laporan" class="form-control-premium" placeholder="Contoh: Kecelakaan Kerja di Bengkel" required></div>
                    <div class="row"><div class="col-md-6"><div class="form-group"><label>Lokasi Kejadian <span class="text-danger">*</span></label><input type="text" name="lokasi_kejadian" class="form-control-premium" placeholder="Contoh: Area Servis Motor" required></div></div>
                    <div class="col-md-6"><div class="form-group"><label>Tanggal Kejadian <span class="text-danger">*</span></label><input type="date" name="tanggal_kejadian" class="form-control-premium" required></div></div></div>
                    <div class="form-group"><label>Deskripsi Kejadian <span class="text-danger">*</span></label><textarea name="deskripsi_kejadian" class="form-control-premium" rows="4" placeholder="Ceritakan secara detail..." required></textarea></div>
                    <div class="form-group"><label>Penyebab Kejadian <span class="text-danger">*</span></label><textarea name="penyebab" class="form-control-premium" rows="3" placeholder="Apa yang menyebabkan kejadian ini?" required></textarea></div>
                    <div class="form-group"><label>Tindakan Pencegahan <span class="text-danger">*</span></label><textarea name="tindakan_pencegahan" class="form-control-premium" rows="3" placeholder="Agar kejadian serupa tidak terulang..." required></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button><button type="submit" name="submit_laporan" class="btn rounded-pill px-4" style="background: linear-gradient(135deg, #ff6b35, #ff4757); color: white;">Kirim Laporan</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Laporan -->
<?php if($edit_data): ?>
<div class="modal fade modal-premium" id="editModal" tabindex="-1" data-bs-backdrop="static" style="display: block;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #2196f3, #1976d2);"><div class="d-flex align-items-center gap-2"><i class="fas fa-edit fa-lg"></i><h5 class="modal-title fw-bold">Edit Laporan Insiden</h5></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="window.location.href='laporan_insiden.php'"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="laporan_id" value="<?php echo $edit_data['id']; ?>">
                    <div class="form-group"><label>Judul Laporan</label><input type="text" name="judul_laporan" class="form-control-premium" value="<?php echo htmlspecialchars($edit_data['judul_laporan']); ?>" required></div>
                    <div class="row"><div class="col-md-6"><div class="form-group"><label>Lokasi Kejadian</label><input type="text" name="lokasi_kejadian" class="form-control-premium" value="<?php echo htmlspecialchars($edit_data['lokasi_kejadian']); ?>" required></div></div>
                    <div class="col-md-6"><div class="form-group"><label>Tanggal Kejadian</label><input type="date" name="tanggal_kejadian" class="form-control-premium" value="<?php echo $edit_data['tanggal_kejadian']; ?>" required></div></div></div>
                    <div class="form-group"><label>Deskripsi Kejadian</label><textarea name="deskripsi_kejadian" class="form-control-premium" rows="4" required><?php echo htmlspecialchars($edit_data['deskripsi_kejadian']); ?></textarea></div>
                    <div class="form-group"><label>Penyebab Kejadian</label><textarea name="penyebab" class="form-control-premium" rows="3" required><?php echo htmlspecialchars($edit_data['penyebab']); ?></textarea></div>
                    <div class="form-group"><label>Tindakan Pencegahan</label><textarea name="tindakan_pencegahan" class="form-control-premium" rows="3" required><?php echo htmlspecialchars($edit_data['tindakan_pencegahan']); ?></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light rounded-pill px-4" onclick="window.location.href='laporan_insiden.php'">Batal</button><button type="submit" name="edit_laporan" class="btn rounded-pill px-4" style="background: linear-gradient(135deg, #2196f3, #1976d2); color: white;">Simpan Perubahan</button></div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // Toast notification
    <?php if (isset($_SESSION['toast_success'])): ?>
    showToast('<?php echo $_SESSION['toast_success']; ?>', 'success');
    <?php unset($_SESSION['toast_success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['toast_error'])): ?>
    showToast('<?php echo $_SESSION['toast_error']; ?>', 'error');
    <?php unset($_SESSION['toast_error']); ?>
    <?php endif; ?>
    
    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'toast-notification ' + type;
        toast.innerHTML = `
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
            <span class="toast-message">${message}</span>
            <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            if(toast) {
                toast.style.animation = 'fadeOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }
        }, 4000);
    }
    
    function confirmDelete(id) {
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: "Laporan yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '?delete=' + id;
            }
        });
    }
    
    const observer = new IntersectionObserver((e) => e.forEach(entry => { if(entry.isIntersecting) { entry.target.style.opacity = '1'; entry.target.style.transform = 'translateY(0)'; observer.unobserve(entry.target); } }), { threshold: 0.1 });
    document.querySelectorAll('.fade-in-up').forEach(el => { el.style.opacity = '0'; el.style.transform = 'translateY(30px)'; observer.observe(el); });
    
    <?php if(isset($_GET['edit']) && $edit_data): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
    });
    <?php endif; ?>
</script>

<?php include '../includes/footer_siswa.php'; ?>