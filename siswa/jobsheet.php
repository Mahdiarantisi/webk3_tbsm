<?php
include '../config/database.php';
$title = 'Jobsheet Digital';
$page_title = 'Jobsheet Digital Praktik TBSM';
include '../includes/sidebar_siswa.php';

// ========== PROSES DELETE JOBSHEET ==========
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    
    $query_foto = mysqli_query($conn, "SELECT foto_sebelum, foto_sesudah FROM jobsheet_tbsm WHERE id = '$id' AND user_id = '$user_id'");
    $foto_data = mysqli_fetch_assoc($query_foto);
    
    if ($foto_data['foto_sebelum'] && file_exists("../uploads/jobsheet/" . $foto_data['foto_sebelum'])) {
        unlink("../uploads/jobsheet/" . $foto_data['foto_sebelum']);
    }
    if ($foto_data['foto_sesudah'] && file_exists("../uploads/jobsheet/" . $foto_data['foto_sesudah'])) {
        unlink("../uploads/jobsheet/" . $foto_data['foto_sesudah']);
    }
    
    $query = "DELETE FROM jobsheet_tbsm WHERE id = '$id' AND user_id = '$user_id'";
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('✅ Jobsheet berhasil dihapus!'); window.location.href='jobsheet.php';</script>";
    } else {
        echo "<script>alert('❌ Gagal menghapus jobsheet!');</script>";
    }
}

// ========== PROSES EDIT JOBSHEET ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_jobsheet'])) {
    $id = mysqli_real_escape_string($conn, $_POST['jobsheet_id']);
    $judul_praktik = mysqli_real_escape_string($conn, $_POST['judul_praktik']);
    $komponen_motor = mysqli_real_escape_string($conn, $_POST['komponen_motor']);
    $langkah_kerja = mysqli_real_escape_string($conn, $_POST['langkah_kerja']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
    
    $foto_sebelum = $_POST['foto_sebelum_lama'];
    if (isset($_FILES['foto_sebelum']) && $_FILES['foto_sebelum']['error'] == 0) {
        $target_dir = "../uploads/jobsheet/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        if ($foto_sebelum && file_exists($target_dir . $foto_sebelum)) unlink($target_dir . $foto_sebelum);
        $ext = pathinfo($_FILES['foto_sebelum']['name'], PATHINFO_EXTENSION);
        $foto_sebelum = time() . '_before_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['foto_sebelum']['tmp_name'], $target_dir . $foto_sebelum);
    }
    
    $foto_sesudah = $_POST['foto_sesudah_lama'];
    if (isset($_FILES['foto_sesudah']) && $_FILES['foto_sesudah']['error'] == 0) {
        $target_dir = "../uploads/jobsheet/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        if ($foto_sesudah && file_exists($target_dir . $foto_sesudah)) unlink($target_dir . $foto_sesudah);
        $ext = pathinfo($_FILES['foto_sesudah']['name'], PATHINFO_EXTENSION);
        $foto_sesudah = time() . '_after_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['foto_sesudah']['tmp_name'], $target_dir . $foto_sesudah);
    }
    
    $query = "UPDATE jobsheet_tbsm SET judul_praktik='$judul_praktik', komponen_motor='$komponen_motor', langkah_kerja='$langkah_kerja', foto_sebelum='$foto_sebelum', foto_sesudah='$foto_sesudah', catatan='$catatan' WHERE id='$id' AND user_id='$user_id'";
    
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('✅ Jobsheet berhasil diupdate!'); window.location.href='jobsheet.php';</script>";
    }
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = mysqli_real_escape_string($conn, $_GET['edit']);
    $edit_query = mysqli_query($conn, "SELECT * FROM jobsheet_tbsm WHERE id='$edit_id' AND user_id='$user_id'");
    $edit_data = mysqli_fetch_assoc($edit_query);
}

// Proses submit jobsheet baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_jobsheet'])) {
    $judul_praktik = mysqli_real_escape_string($conn, $_POST['judul_praktik']);
    $komponen_motor = mysqli_real_escape_string($conn, $_POST['komponen_motor']);
    $langkah_kerja = mysqli_real_escape_string($conn, $_POST['langkah_kerja']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
    
    $foto_sebelum = '';
    if (isset($_FILES['foto_sebelum']) && $_FILES['foto_sebelum']['error'] == 0) {
        $target_dir = "../uploads/jobsheet/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $ext = pathinfo($_FILES['foto_sebelum']['name'], PATHINFO_EXTENSION);
        $foto_sebelum = time() . '_before_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['foto_sebelum']['tmp_name'], $target_dir . $foto_sebelum);
    }
    
    $foto_sesudah = '';
    if (isset($_FILES['foto_sesudah']) && $_FILES['foto_sesudah']['error'] == 0) {
        $target_dir = "../uploads/jobsheet/";
        $ext = pathinfo($_FILES['foto_sesudah']['name'], PATHINFO_EXTENSION);
        $foto_sesudah = time() . '_after_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['foto_sesudah']['tmp_name'], $target_dir . $foto_sesudah);
    }
    
    $query = "INSERT INTO jobsheet_tbsm (user_id, judul_praktik, komponen_motor, langkah_kerja, foto_sebelum, foto_sesudah, catatan, status) VALUES ('$user_id', '$judul_praktik', '$komponen_motor', '$langkah_kerja', '$foto_sebelum', '$foto_sesudah', '$catatan', 'submit')";
    
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('✅ Jobsheet berhasil disubmit!'); window.location.href='jobsheet.php';</script>";
    }
}

$jobsheet_query = mysqli_query($conn, "SELECT * FROM jobsheet_tbsm WHERE user_id='$user_id' ORDER BY created_at DESC");
$total_jobsheet = mysqli_num_rows($jobsheet_query);
$menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE user_id='$user_id' AND status='submit'"))['total'];
$dinilai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE user_id='$user_id' AND status='dinilai'"))['total'];
$rata_nilai = round(mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(nilai) as rata FROM jobsheet_tbsm WHERE user_id='$user_id' AND status='dinilai' AND nilai IS NOT NULL"))['rata'] ?? 0);
mysqli_data_seek($jobsheet_query, 0);
?>

<style>
    /* Hero Section Premium */
    .hero-jobsheet {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 28px;
        padding: 35px;
        margin-bottom: 35px;
        position: relative;
        overflow: hidden;
    }
    .hero-jobsheet::before {
        content: '';
        position: absolute;
        top: -30%;
        right: -10%;
        width: 60%;
        height: 160%;
        background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
        pointer-events: none;
    }
    .hero-jobsheet h2 { font-size: clamp(1.5rem, 5vw, 2rem); font-weight: 800; }
    
    /* Stats Card */
    .stat-premium {
        background: white;
        border-radius: 24px;
        padding: 20px;
        transition: all 0.3s;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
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
    .stat-premium:hover { transform: translateY(-5px); box-shadow: 0 20px 35px rgba(0,0,0,0.1); }
    .stat-icon-premium { width: 55px; height: 55px; border-radius: 18px; display: flex; align-items: center; justify-content: center; }
    
    /* Filter Chips */
    .filter-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 24px;
        background: white;
        border-radius: 50px;
        cursor: pointer;
        transition: all 0.3s;
        font-weight: 600;
        font-size: 0.85rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .filter-chip:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
    .filter-chip.active { background: linear-gradient(135deg, #ff6b35, #ff4757); color: white; }
    
    /* Button Add */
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
    
    /* Jobsheet Card Premium */
    .jobsheet-card {
        background: white;
        border-radius: 24px;
        margin-bottom: 24px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        overflow: hidden;
        position: relative;
    }
    .jobsheet-card:hover { transform: translateY(-6px); box-shadow: 0 25px 45px rgba(0,0,0,0.12); }
    
    .card-header-premium {
        background: linear-gradient(135deg, #1a1a2e, #16213e);
        padding: 20px 28px;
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
        letter-spacing: 0.5px;
        backdrop-filter: blur(10px);
    }
    .status-submit { background: rgba(255,152,0,0.9); color: white; }
    .status-dinilai { background: rgba(76,175,80,0.9); color: white; }
    
    /* Action Buttons */
    .action-buttons { display: flex; gap: 10px; }
    .btn-action {
        width: 36px;
        height: 36px;
        border-radius: 12px;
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
    .btn-action.disabled { opacity: 0.4; cursor: not-allowed; pointer-events: none; }
    
    .card-body-premium { padding: 25px 28px; }
    
    /* Info Grid */
    .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 25px; }
    .info-item { background: #f8f9fa; border-radius: 18px; padding: 15px; transition: all 0.3s; }
    .info-item:hover { background: #fff3e0; transform: translateX(5px); }
    .info-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: #ff6b35; font-weight: 700; margin-bottom: 8px; }
    .info-value { font-weight: 600; color: #333; line-height: 1.5; }
    
    /* Steps */
    .steps-container { margin-bottom: 25px; }
    .step-item { display: flex; gap: 15px; padding: 12px 0; border-bottom: 1px solid #f0f0f0; align-items: flex-start; }
    .step-number {
        width: 32px;
        height: 32px;
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 800;
        font-size: 0.85rem;
        flex-shrink: 0;
    }
    .step-text { flex: 1; line-height: 1.5; color: #4a5568; font-size: 0.9rem; }
    
    /* Photo Gallery */
    .photo-gallery { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px; }
    .photo-item {
        background: #f8f9fa;
        border-radius: 20px;
        overflow: hidden;
        text-align: center;
        transition: all 0.3s;
    }
    .photo-item img {
        width: 100%;
        height: 140px;
        object-fit: cover;
        cursor: pointer;
        transition: all 0.3s;
    }
    .photo-item img:hover { transform: scale(1.02); }
    .photo-caption { padding: 10px; font-size: 0.7rem; font-weight: 600; color: #ff6b35; background: white; }
    
    /* Nilai Card */
    .nilai-card {
        background: linear-gradient(135deg, #fff8e1, #ffe0b2);
        border-radius: 20px;
        padding: 18px;
        text-align: center;
    }
    .nilai-angka { font-size: 2.8rem; font-weight: 800; background: linear-gradient(135deg, #ff6b35, #ff4757); -webkit-background-clip: text; background-clip: text; color: transparent; }
    
    /* Komentar Guru */
    .komentar-card {
        background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
        border-radius: 18px;
        padding: 15px 20px;
        margin-top: 15px;
    }
    
    /* Modal Premium */
    .modal-premium .modal-content { border-radius: 32px; overflow: hidden; border: none; max-height: 90vh; display: flex; flex-direction: column; }
    .modal-premium .modal-header { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; padding: 20px 28px; flex-shrink: 0; }
    .modal-premium .modal-body { padding: 28px; overflow-y: auto; flex: 1; }
    .modal-premium .modal-footer { padding: 16px 28px; background: #f8f9fa; border-top: 1px solid #f0f0f0; flex-shrink: 0; }
    .modal-premium .modal-body::-webkit-scrollbar { width: 6px; }
    .modal-premium .modal-body::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
    .modal-premium .modal-body::-webkit-scrollbar-thumb { background: #ff6b35; border-radius: 10px; }
    
    /* Form */
    .form-group { margin-bottom: 22px; }
    .form-group label { font-weight: 700; margin-bottom: 8px; display: block; color: #2d3748; }
    .form-control-premium {
        width: 100%;
        padding: 14px 18px;
        border: 2px solid #e2e8f0;
        border-radius: 18px;
        transition: all 0.3s;
        font-size: 0.9rem;
    }
    .form-control-premium:focus { border-color: #ff6b35; box-shadow: 0 0 0 3px rgba(255,107,53,0.1); outline: none; }
    
    /* Dropzone */
    .dropzone {
        border: 2px dashed #cbd5e0;
        border-radius: 20px;
        padding: 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
        background: #f8fafc;
    }
    .dropzone:hover { border-color: #ff6b35; background: rgba(255,107,53,0.05); }
    .preview-img { width: 80px; height: 80px; object-fit: cover; border-radius: 14px; margin-top: 12px; }
    
    /* Empty State */
    .empty-state { text-align: center; padding: 70px 20px; background: white; border-radius: 32px; }
    
    /* Animations */
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    .fade-in-up { animation: fadeInUp 0.6s ease-out forwards; }
    
    @media (max-width: 768px) {
        .hero-jobsheet { padding: 25px; text-align: center; }
        .card-header-premium { flex-direction: column; text-align: center; }
        .info-grid { grid-template-columns: 1fr; }
        .photo-gallery { grid-template-columns: 1fr; }
        .filter-chip { padding: 6px 16px; font-size: 0.75rem; }
    }
</style>

<!-- Hero Section -->
<div class="hero-jobsheet fade-in-up" style="animation-delay: 0s;">
    <div class="row align-items-center">
        <div class="col-lg-7 mb-3 mb-lg-0">
            <div class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 mb-3 d-inline-block">
                <i class="fas fa-tasks me-1"></i> Laporan Praktik
            </div>
            <h2 class="text-white mb-2">📋 Jobsheet Digital</h2>
            <p class="text-white opacity-75 mb-0">Upload dokumentasi praktik servis sepeda motor. Setiap jobsheet akan dinilai oleh guru sebagai portofolio belajarmu.</p>
        </div>
        <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
            <button class="btn-add-premium" data-bs-toggle="modal" data-bs-target="#addJobsheetModal">
                <i class="fas fa-plus-circle me-2"></i>Buat Jobsheet Baru
            </button>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="row g-4 mb-4 fade-in-up" style="animation-delay: 0.1s;">
    <div class="col-md-3 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Total Jobsheet</p><h2 class="mb-0 fw-bold"><?php echo $total_jobsheet; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #ff6b35, #ff4757);"><i class="fas fa-tasks fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Menunggu</p><h2 class="mb-0 fw-bold"><?php echo $menunggu; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #ff9800, #f57c00);"><i class="fas fa-clock fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Sudah Dinilai</p><h2 class="mb-0 fw-bold"><?php echo $dinilai; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #4caf50, #45a049);"><i class="fas fa-check-circle fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Rata-rata</p><h2 class="mb-0 fw-bold"><?php echo $rata_nilai; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #9c27b0, #7b1fa2);"><i class="fas fa-star fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="d-flex justify-content-between align-items-center flex-wrap mb-4 fade-in-up" style="animation-delay: 0.15s;">
    <h5 class="fw-bold mb-0"><i class="fas fa-history me-2" style="color: #ff6b35;"></i>Riwayat Jobsheet</h5>
    <div class="d-flex gap-2 flex-wrap mt-2 mt-sm-0">
        <div class="filter-chip active" data-filter="all" onclick="filterJobsheet('all')"><i class="fas fa-layer-group"></i> Semua</div>
        <div class="filter-chip" data-filter="submit" onclick="filterJobsheet('submit')"><i class="fas fa-clock"></i> Menunggu</div>
        <div class="filter-chip" data-filter="dinilai" onclick="filterJobsheet('dinilai')"><i class="fas fa-check-circle"></i> Dinilai</div>
    </div>
</div>

<!-- Daftar Jobsheet -->
<div class="fade-in-up" style="animation-delay: 0.2s;">
    <?php if($total_jobsheet > 0): $no = 1; while($jobsheet = mysqli_fetch_assoc($jobsheet_query)): 
        $status_class = $jobsheet['status'] == 'submit' ? 'status-submit' : 'status-dinilai';
        $status_text = $jobsheet['status'] == 'submit' ? 'Menunggu Penilaian' : 'Sudah Dinilai';
        $status_icon = $jobsheet['status'] == 'submit' ? 'fa-clock' : 'fa-check-circle';
        $langkah_array = array_filter(explode("\n", $jobsheet['langkah_kerja']), fn($s) => trim($s) != '');
    ?>
    <div class="jobsheet-card jobsheet-item" data-status="<?php echo $jobsheet['status']; ?>">
        <div class="card-header-premium">
            <div>
                <h6 class="mb-0 fw-bold">#<?php echo $no++; ?> - <?php echo htmlspecialchars($jobsheet['judul_praktik']); ?></h6>
                <small class="opacity-75"><i class="far fa-calendar-alt me-1"></i><?php echo date('d F Y H:i', strtotime($jobsheet['created_at'])); ?></small>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <span class="status-badge <?php echo $status_class; ?>"><i class="fas <?php echo $status_icon; ?> me-1"></i><?php echo $status_text; ?></span>
                <div class="action-buttons">
                    <?php if($jobsheet['status'] == 'submit'): ?>
                        <a href="?edit=<?php echo $jobsheet['id']; ?>" class="btn-action edit" title="Edit Jobsheet"><i class="fas fa-pencil-alt"></i></a>
                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $jobsheet['id']; ?>)" class="btn-action delete" title="Hapus Jobsheet"><i class="fas fa-trash-alt"></i></a>
                    <?php else: ?>
                        <span class="btn-action edit disabled" title="Tidak bisa edit"><i class="fas fa-pencil-alt"></i></span>
                        <span class="btn-action delete disabled" title="Tidak bisa hapus"><i class="fas fa-trash-alt"></i></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="card-body-premium">
            <div class="row">
                <div class="col-lg-7">
                    <div class="info-grid">
                        <div class="info-item"><div class="info-label"><i class="fas fa-motorcycle me-1"></i> KOMPONEN MOTOR</div><div class="info-value"><?php echo htmlspecialchars($jobsheet['komponen_motor'] ?: '-'); ?></div></div>
                        <div class="info-item"><div class="info-label"><i class="fas fa-tasks me-1"></i> TOTAL LANGKAH</div><div class="info-value"><?php echo count($langkah_array); ?> langkah kerja</div></div>
                    </div>
                    
                    <div class="steps-container">
                        <div class="d-flex align-items-center gap-2 mb-3"><i class="fas fa-list-ol" style="color: #ff6b35;"></i><span class="fw-bold">Langkah Kerja</span></div>
                        <?php $step_no = 1; foreach($langkah_array as $step): ?>
                        <div class="step-item"><div class="step-number"><?php echo $step_no++; ?></div><div class="step-text"><?php echo htmlspecialchars(trim($step)); ?></div></div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if($jobsheet['catatan']): ?>
                    <div class="info-item mt-2"><div class="info-label"><i class="fas fa-sticky-note me-1"></i> CATATAN</div><div class="info-value"><?php echo nl2br(htmlspecialchars($jobsheet['catatan'])); ?></div></div>
                    <?php endif; ?>
                    
                    <?php if($jobsheet['komentar_guru']): ?>
                    <div class="komentar-card mt-3"><div class="d-flex align-items-center gap-2 mb-2"><i class="fas fa-chalkboard-user" style="color: #4caf50;"></i><span class="fw-bold">Komentar Guru</span></div><p class="mb-0 small"><?php echo htmlspecialchars($jobsheet['komentar_guru']); ?></p></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-lg-5 mt-4 mt-lg-0">
                    <div class="photo-gallery">
                        <?php if($jobsheet['foto_sebelum']): ?>
                        <div class="photo-item"><img src="../uploads/jobsheet/<?php echo $jobsheet['foto_sebelum']; ?>" onclick="showImage(this.src)"><div class="photo-caption"><i class="fas fa-camera me-1"></i> Sebelum Praktik</div></div>
                        <?php endif; ?>
                        <?php if($jobsheet['foto_sesudah']): ?>
                        <div class="photo-item"><img src="../uploads/jobsheet/<?php echo $jobsheet['foto_sesudah']; ?>" onclick="showImage(this.src)"><div class="photo-caption"><i class="fas fa-check-circle me-1"></i> Sesudah Praktik</div></div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if($jobsheet['status'] == 'dinilai' && $jobsheet['nilai']): ?>
                    <div class="nilai-card"><small class="text-muted">Nilai Praktik</small><div class="nilai-angka"><?php echo $jobsheet['nilai']; ?></div>
                        <div class="progress mt-2" style="height: 6px; border-radius: 10px;"><div class="progress-bar" style="width: <?php echo $jobsheet['nilai']; ?>%; background: linear-gradient(90deg, #ff6b35, #ff4757); border-radius: 10px;"></div></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; else: ?>
    <div class="empty-state"><i class="fas fa-tasks fa-4x text-muted opacity-25 mb-3"></i><h5 class="text-muted">Belum Ada Jobsheet</h5><p class="small text-muted">Kamu belum membuat jobsheet praktik. Yuk buat jobsheet pertamamu!</p><button class="btn-add-premium mt-2" data-bs-toggle="modal" data-bs-target="#addJobsheetModal"><i class="fas fa-plus-circle me-2"></i>Buat Jobsheet Sekarang</button></div>
    <?php endif; ?>
</div>

<!-- Modal Add Jobsheet - DIPERBAIKI -->
<div class="modal fade" id="addJobsheetModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-plus-circle fa-lg"></i>
                    <h5 class="modal-title fw-bold">Tambah Jobsheet Baru</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Judul Praktik <span class="text-danger">*</span></label>
                        <input type="text" name="judul_praktik" class="form-control-premium" placeholder="Contoh: Servis Berkala Sepeda Motor" required>
                    </div>
                    <div class="form-group">
                        <label>Komponen Motor</label>
                        <input type="text" name="komponen_motor" class="form-control-premium" placeholder="Contoh: Sistem Rem, Rantai, Oli Mesin">
                    </div>
                    <div class="form-group">
                        <label>Langkah Kerja <span class="text-danger">*</span></label>
                        <textarea name="langkah_kerja" class="form-control-premium" rows="5" placeholder="1. Persiapkan alat dan bahan&#10;2. Buka komponen yang akan diservis&#10;3. Lakukan perbaikan&#10;4. Pasang kembali komponen&#10;5. Uji coba" required></textarea>
                        <small class="text-muted">Tuliskan langkah-langkah praktik secara berurutan</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Foto Sebelum</label>
                                <div class="dropzone" onclick="document.getElementById('foto_sebelum_input').click()">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                    <p class="mb-0 small">Klik upload foto</p>
                                    <input type="file" id="foto_sebelum_input" name="foto_sebelum" class="d-none" accept="image/*" onchange="previewImage(this, 'preview_before')">
                                </div>
                                <div id="preview_before_container" class="mt-2"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Foto Sesudah</label>
                                <div class="dropzone" onclick="document.getElementById('foto_sesudah_input').click()">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                    <p class="mb-0 small">Klik upload foto</p>
                                    <input type="file" id="foto_sesudah_input" name="foto_sesudah" class="d-none" accept="image/*" onchange="previewImage(this, 'preview_after')">
                                </div>
                                <div id="preview_after_container" class="mt-2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Catatan Tambahan</label>
                        <textarea name="catatan" class="form-control-premium" rows="3" placeholder="Kendala yang dihadapi, dll."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Batal
                    </button>
                    <button type="submit" name="submit_jobsheet" class="btn rounded-pill px-4" style="background: linear-gradient(135deg, #ff6b35, #ff4757); color: white;">
                        <i class="fas fa-paper-plane me-2"></i>Submit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<?php if($edit_data): ?>
<div class="modal fade" id="editJobsheetModal" tabindex="-1" data-bs-backdrop="static" style="display: block;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #2196f3, #1976d2); color: white;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-edit fa-lg"></i>
                    <h5 class="modal-title fw-bold">Edit Jobsheet</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="window.location.href='jobsheet.php'"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="jobsheet_id" value="<?php echo $edit_data['id']; ?>">
                    <input type="hidden" name="foto_sebelum_lama" value="<?php echo $edit_data['foto_sebelum']; ?>">
                    <input type="hidden" name="foto_sesudah_lama" value="<?php echo $edit_data['foto_sesudah']; ?>">
                    <div class="form-group">
                        <label>Judul Praktik</label>
                        <input type="text" name="judul_praktik" class="form-control-premium" value="<?php echo htmlspecialchars($edit_data['judul_praktik']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Komponen Motor</label>
                        <input type="text" name="komponen_motor" class="form-control-premium" value="<?php echo htmlspecialchars($edit_data['komponen_motor']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Langkah Kerja</label>
                        <textarea name="langkah_kerja" class="form-control-premium" rows="5" required><?php echo htmlspecialchars($edit_data['langkah_kerja']); ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Foto Sebelum</label>
                                <?php if($edit_data['foto_sebelum']): ?>
                                <div class="mb-2"><img src="../uploads/jobsheet/<?php echo $edit_data['foto_sebelum']; ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 14px;"></div>
                                <?php endif; ?>
                                <div class="dropzone" onclick="document.getElementById('edit_foto_sebelum').click()">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                    <p class="mb-0 small">Ganti foto</p>
                                    <input type="file" id="edit_foto_sebelum" name="foto_sebelum" class="d-none" accept="image/*">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Foto Sesudah</label>
                                <?php if($edit_data['foto_sesudah']): ?>
                                <div class="mb-2"><img src="../uploads/jobsheet/<?php echo $edit_data['foto_sesudah']; ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 14px;"></div>
                                <?php endif; ?>
                                <div class="dropzone" onclick="document.getElementById('edit_foto_sesudah').click()">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                    <p class="mb-0 small">Ganti foto</p>
                                    <input type="file" id="edit_foto_sesudah" name="foto_sesudah" class="d-none" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="catatan" class="form-control-premium" rows="3"><?php echo htmlspecialchars($edit_data['catatan']); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" onclick="window.location.href='jobsheet.php'">
                        <i class="fas fa-times me-2"></i>Batal
                    </button>
                    <button type="submit" name="edit_jobsheet" class="btn rounded-pill px-4" style="background: linear-gradient(135deg, #2196f3, #1976d2); color: white;">
                        <i class="fas fa-save me-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Image Viewer -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-transparent border-0">
            <div class="text-end mb-2">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <img id="fullImage" src="" style="width: 100%; border-radius: 20px;">
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function filterJobsheet(status) {
        const items = document.querySelectorAll('.jobsheet-item');
        const chips = document.querySelectorAll('.filter-chip');
        chips.forEach(chip => chip.classList.remove('active'));
        event.currentTarget.classList.add('active');
        items.forEach(item => {
            item.style.display = (status === 'all' || item.dataset.status === status) ? 'block' : 'none';
        });
    }
    
    function showImage(src) {
        document.getElementById('fullImage').src = src;
        new bootstrap.Modal(document.getElementById('imageModal')).show();
    }
    
    function previewImage(input, previewId) {
        const container = document.getElementById(previewId + '_container');
        if(input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                container.innerHTML = `<div class="position-relative d-inline-block">
                    <img src="${e.target.result}" class="preview-img">
                    <button type="button" class="position-absolute top-0 end-0 btn btn-sm btn-danger rounded-circle" style="width:20px;height:20px;padding:0;font-size:10px;" onclick="this.parentElement.remove(); document.getElementById('${input.id}').value=''">×</button>
                </div>`;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    function confirmDelete(id) {
        if(confirm('⚠️ Yakin ingin menghapus jobsheet ini?')) {
            window.location.href = '?delete=' + id;
        }
    }
    
    // Animate on scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if(entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    
    document.querySelectorAll('.fade-in-up').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        observer.observe(el);
    });
    
    // Auto open edit modal jika ada parameter edit
    <?php if(isset($_GET['edit']) && $edit_data): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var editModal = new bootstrap.Modal(document.getElementById('editJobsheetModal'));
        editModal.show();
    });
    <?php endif; ?>
</script>

<?php include '../includes/footer_siswa.php'; ?>