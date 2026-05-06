<?php
include '../config/database.php';
$title = 'Dashboard';
$page_title = 'Dashboard Siswa';
include '../includes/sidebar_siswa.php';

// Ambil statistik kuis dari Google Form
$kuis_query = mysqli_query($conn, "SELECT nilai FROM nilai_test WHERE user_id = '$user_id' AND jenis_test = 'kuis_google' ORDER BY id DESC LIMIT 1");
$sudah_kuis = mysqli_num_rows($kuis_query) > 0;
$nilai_kuis = mysqli_fetch_assoc($kuis_query)['nilai'] ?? 0;

// Ambil statistik jobsheet
$jobsheet_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM jobsheet_tbsm WHERE user_id = '$user_id'");
$jobsheet_total = mysqli_fetch_assoc($jobsheet_query)['total'];

// Ambil status kuis aktif
$kuis_aktif_query = mysqli_query($conn, "SELECT * FROM daftar_kuis WHERE status = 'aktif' LIMIT 1");
$ada_kuis_aktif = mysqli_num_rows($kuis_aktif_query) > 0;
$kuis_aktif = mysqli_fetch_assoc($kuis_aktif_query);

// ==================== PROGRESS BELAJAR ====================
// Target yang harus dicapai
$target_materi = 5;      // Minimal baca 5 materi
$target_sop = 4;         // Minimal baca 4 SOP
$target_kuis = 1;        // Minimal mengerjakan kuis 1x
$target_jobsheet = 3;    // Minimal submit 3 jobsheet

// Ambil jumlah materi yang sudah dibaca
$materi_dibaca = 0;
$sop_dibaca = 0;

// Cek jika ada tabel progres (opsional)
$progress_check = mysqli_query($conn, "SHOW TABLES LIKE 'progres_belajar'");
if(mysqli_num_rows($progress_check) > 0) {
    $progress_query = mysqli_query($conn, "SELECT * FROM progres_belajar WHERE user_id = '$user_id'");
    $progress_data = mysqli_fetch_assoc($progress_query);
    if($progress_data) {
        $materi_dibaca = $progress_data['materi_dibaca'] ?? 0;
        $sop_dibaca = $progress_data['sop_dibaca'] ?? 0;
    }
}

// Alternatif hitung dari aktivitas
if($materi_dibaca == 0) {
    $materi_dibaca = min($target_materi, floor($jobsheet_total / 2));
    $sop_dibaca = min($target_sop, $jobsheet_total);
}

$kuis_selesai = $sudah_kuis ? 1 : 0;
$jobsheet_selesai = min($jobsheet_total, $target_jobsheet);

// Hitung persentase per kategori
$progress_materi = min(100, round(($materi_dibaca / $target_materi) * 100));
$progress_sop = min(100, round(($sop_dibaca / $target_sop) * 100));
$progress_kuis = $kuis_selesai * 100;
$progress_jobsheet = min(100, round(($jobsheet_selesai / $target_jobsheet) * 100));

// Total progress (rata-rata)
$total_progress = round(($progress_materi + $progress_sop + $progress_kuis + $progress_jobsheet) / 4);

// Tentukan level berdasarkan progress
if ($total_progress >= 80) {
    $level = "Expert Mechanic";
    $level_icon = "🏆";
    $level_color = "#ffd700";
    $level_bg = "rgba(255, 215, 0, 0.15)";
} elseif ($total_progress >= 60) {
    $level = "Advanced Mechanic";
    $level_icon = "⭐";
    $level_color = "#ff9800";
    $level_bg = "rgba(255, 152, 0, 0.15)";
} elseif ($total_progress >= 40) {
    $level = "Intermediate Mechanic";
    $level_icon = "🔧";
    $level_color = "#2196f3";
    $level_bg = "rgba(33, 150, 243, 0.15)";
} elseif ($total_progress >= 20) {
    $level = "Beginner Mechanic";
    $level_icon = "📖";
    $level_color = "#4caf50";
    $level_bg = "rgba(76, 175, 80, 0.15)";
} else {
    $level = "New Student";
    $level_icon = "🌱";
    $level_color = "#9e9e9e";
    $level_bg = "rgba(158, 158, 158, 0.15)";
}

// Hitung sisa yang harus dikerjakan
$sisa_materi = max(0, $target_materi - $materi_dibaca);
$sisa_sop = max(0, $target_sop - $sop_dibaca);
$sisa_kuis = $kuis_selesai == 0 ? 1 : 0;
$sisa_jobsheet = max(0, $target_jobsheet - $jobsheet_selesai);
$total_sisa = $sisa_materi + $sisa_sop + $sisa_kuis + $sisa_jobsheet;

// Status kuis untuk ditampilkan
$status_kuis_text = $sudah_kuis ? "Sudah dikerjakan (Nilai: $nilai_kuis)" : "Belum dikerjakan";
$status_kuis_badge = $sudah_kuis ? 'success' : 'warning';
?>

<!-- Welcome Banner -->
<div class="card-modern mb-4 fade-in">
    <div class="card-body-modern" style="background: linear-gradient(135deg, #ff6b35, #ff4757); color: white;">
        <div class="row align-items-center">
            <div class="col-8">
                <h4 class="mb-1">Halo, <?php echo $siswa_data['nama_lengkap']; ?>! 👋</h4>
                <p class="mb-0 opacity-75">Selamat datang di platform pembelajaran K3 TBSM. Pelajari materi dengan baik agar siap praktik di bengkel!</p>
            </div>
            <div class="col-4 text-end">
                <img src="../assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">
            </div>
        </div>
    </div>
</div>

<!-- PROGRESS BELAJAR CARD -->
<div class="card-modern mb-4 fade-in" style="animation-delay: 0.05s;">
    <div class="card-body-modern">
        <div class="row align-items-center">
            <div class="col-md-3 text-center mb-3 mb-md-0">
                <!-- Circular Progress -->
                <div class="position-relative d-inline-block">
                    <svg width="130" height="130" viewBox="0 0 130 130">
                        <defs>
                            <linearGradient id="progressGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" style="stop-color:#ff6b35"/>
                                <stop offset="100%" style="stop-color:#ff4757"/>
                            </linearGradient>
                        </defs>
                        <circle cx="65" cy="65" r="55" fill="none" stroke="#e0e0e0" stroke-width="10"/>
                        <circle cx="65" cy="65" r="55" fill="none" stroke="url(#progressGradient)" 
                                stroke-width="10" stroke-dasharray="345.575" 
                                stroke-dashoffset="<?php echo 345.575 - (345.575 * $total_progress / 100); ?>" 
                                stroke-linecap="round" transform="rotate(-90 65 65)"
                                style="transition: stroke-dashoffset 1s ease;"/>
                    </svg>
                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                        <div class="fs-1 fw-bold" style="color: #ff6b35;"><?php echo $total_progress; ?>%</div>
                        <small class="text-muted">Progress</small>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <h5 class="fw-bold mb-2 mb-md-0">🚀 Progres Belajar Kamu</h5>
                    <div class="px-3 py-1 rounded-pill" style="background: <?php echo $level_bg; ?>; color: <?php echo $level_color; ?>; font-weight: 600; font-size: 0.85rem;">
                        <?php echo $level_icon; ?> <?php echo $level; ?>
                    </div>
                </div>
                
                <!-- Progress Bar Materi -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span><i class="fas fa-book-open me-2" style="color: #ff6b35;"></i> Materi K3</span>
                        <span class="small"><?php echo $progress_materi; ?>% (<?php echo $materi_dibaca; ?>/<?php echo $target_materi; ?>)</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 10px;">
                        <div class="progress-bar" style="width: <?php echo $progress_materi; ?>%; background: linear-gradient(90deg, #ff6b35, #ff4757); border-radius: 10px;"></div>
                    </div>
                </div>
                
                <!-- Progress Bar SOP -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span><i class="fas fa-clipboard-list me-2" style="color: #2196f3;"></i> SOP Bengkel</span>
                        <span class="small"><?php echo $progress_sop; ?>% (<?php echo $sop_dibaca; ?>/<?php echo $target_sop; ?>)</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 10px;">
                        <div class="progress-bar" style="width: <?php echo $progress_sop; ?>%; background: linear-gradient(90deg, #2196f3, #1976d2); border-radius: 10px;"></div>
                    </div>
                </div>
                
                <!-- Progress Bar Kuis Google Form -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span><i class="fab fa-google me-2" style="color: #4caf50;"></i> Kuis Google Form</span>
                        <span class="small"><?php echo $progress_kuis; ?>% (<?php echo $kuis_selesai; ?>/<?php echo $target_kuis; ?>)</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 10px;">
                        <div class="progress-bar" style="width: <?php echo $progress_kuis; ?>%; background: linear-gradient(90deg, #4caf50, #45a049); border-radius: 10px;"></div>
                    </div>
                </div>
                
                <!-- Progress Bar Jobsheet -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span><i class="fas fa-tasks me-2" style="color: #ff9800;"></i> Jobsheet</span>
                        <span class="small"><?php echo $progress_jobsheet; ?>% (<?php echo $jobsheet_selesai; ?>/<?php echo $target_jobsheet; ?>)</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 10px;">
                        <div class="progress-bar" style="width: <?php echo $progress_jobsheet; ?>%; background: linear-gradient(90deg, #ff9800, #f57c00); border-radius: 10px;"></div>
                    </div>
                </div>

                <!-- Info Sisa Tugas -->
                <?php if ($total_progress < 100): ?>
                <div class="alert alert-warning mt-3 py-2 mb-0 small" style="background: #fff3e0; border: none; border-radius: 12px;">
                    <i class="fas fa-info-circle me-1"></i>
                    Selesaikan <strong><?php echo $total_sisa; ?></strong> tugas lagi untuk mendapatkan sertifikat "Ahli K3 Dasar"!
                    <ul class="mb-0 mt-1 ps-3 small">
                        <?php if($sisa_materi > 0): ?><li><?php echo $sisa_materi; ?> materi K3 belum dibaca</li><?php endif; ?>
                        <?php if($sisa_sop > 0): ?><li><?php echo $sisa_sop; ?> SOP belum dipelajari</li><?php endif; ?>
                        <?php if($sisa_kuis > 0): ?><li>Kuis Google Form belum dikerjakan</li><?php endif; ?>
                        <?php if($sisa_jobsheet > 0): ?><li><?php echo $sisa_jobsheet; ?> jobsheet belum disubmit</li><?php endif; ?>
                    </ul>
                </div>
                <?php else: ?>
                <div class="alert alert-success mt-3 py-2 mb-0 small" style="background: #e8f5e9; border: none; border-radius: 12px;">
                    <i class="fas fa-trophy me-1"></i>
                    🎉 Selamat! Kamu sudah mencapai progress 100%! Segera hubungi guru untuk mendapatkan sertifikat "Ahli K3 Dasar"!
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card-modern fade-in" style="animation-delay: 0.1s;">
            <div class="card-body-modern">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Status Kuis</p>
                        <h2 class="mb-0 fw-bold"><?php echo $sudah_kuis ? '✅' : '⏳'; ?></h2>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                        <i class="fab fa-google fa-2x text-warning"></i>
                    </div>
                </div>
                <div class="mt-2">
                    <small class="<?php echo $sudah_kuis ? 'text-success' : 'text-warning'; ?>">
                        <i class="fas <?php echo $sudah_kuis ? 'fa-check-circle' : 'fa-clock'; ?> me-1"></i>
                        <?php echo $status_kuis_text; ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-modern fade-in" style="animation-delay: 0.2s;">
            <div class="card-body-modern">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Nilai Kuis</p>
                        <h2 class="mb-0 fw-bold"><?php echo $sudah_kuis ? $nilai_kuis : '-'; ?></h2>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 p-3">
                        <i class="fas fa-star fa-2x text-success"></i>
                    </div>
                </div>
                <?php if($sudah_kuis && $nilai_kuis >= 75): ?>
                <div class="mt-2">
                    <small class="text-success">
                        <i class="fas fa-trophy me-1"></i> Lulus! 🎉
                    </small>
                </div>
                <?php elseif($sudah_kuis && $nilai_kuis < 75): ?>
                <div class="mt-2">
                    <small class="text-danger">
                        <i class="fas fa-exclamation-triangle me-1"></i> Belum mencapai minimal
                    </small>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-modern fade-in" style="animation-delay: 0.3s;">
            <div class="card-body-modern">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Jobsheet Tersimpan</p>
                        <h2 class="mb-0 fw-bold"><?php echo $jobsheet_total; ?></h2>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 p-3">
                        <i class="fas fa-tasks fa-2x text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Menu Fitur -->
<h5 class="mb-3 fw-bold">📚 Fitur Pembelajaran</h5>
<div class="row g-4">
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card-modern text-center" onclick="location.href='materi_k3.php'" style="cursor: pointer;">
            <div class="card-body-modern">
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px; background: linear-gradient(135deg, #ff6b35, #ff4757);">
                    <i class="fas fa-book-open fa-2x text-white"></i>
                </div>
                <h6 class="fw-bold mb-1">Materi K3</h6>
                <small class="text-muted">Teori & Video</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card-modern text-center" onclick="location.href='sop_bengkel.php'" style="cursor: pointer;">
            <div class="card-body-modern">
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px; background: linear-gradient(135deg, #ff6b35, #ff4757);">
                    <i class="fas fa-clipboard-list fa-2x text-white"></i>
                </div>
                <h6 class="fw-bold mb-1">SOP Bengkel</h6>
                <small class="text-muted">Prosedur Kerja</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card-modern text-center" onclick="location.href='identifikasi_bahaya.php'" style="cursor: pointer;">
            <div class="card-body-modern">
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px; background: linear-gradient(135deg, #ff6b35, #ff4757);">
                    <i class="fas fa-exclamation-triangle fa-2x text-white"></i>
                </div>
                <h6 class="fw-bold mb-1">Identifikasi Bahaya</h6>
                <small class="text-muted">Simulasi Bengkel</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card-modern text-center" onclick="location.href='jobsheet.php'" style="cursor: pointer;">
            <div class="card-body-modern">
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px; background: linear-gradient(135deg, #ff6b35, #ff4757);">
                    <i class="fas fa-tasks fa-2x text-white"></i>
                </div>
                <h6 class="fw-bold mb-1">Jobsheet Digital</h6>
                <small class="text-muted">Praktik & Upload</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card-modern text-center" onclick="location.href='kuis.php'" style="cursor: pointer;">
            <div class="card-body-modern">
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px; background: linear-gradient(135deg, #ff6b35, #ff4757);">
                    <i class="fab fa-google fa-2x text-white"></i>
                </div>
                <h6 class="fw-bold mb-1">Kuis Google Form</h6>
                <small class="text-muted">Evaluasi</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card-modern text-center" onclick="location.href='laporan_insiden.php'" style="cursor: pointer;">
            <div class="card-body-modern">
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px; background: linear-gradient(135deg, #ff6b35, #ff4757);">
                    <i class="fas fa-flag fa-2x text-white"></i>
                </div>
                <h6 class="fw-bold mb-1">Laporan Insiden</h6>
                <small class="text-muted">Pelaporan</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card-modern text-center" onclick="location.href='database_alat_apd.php'" style="cursor: pointer;">
            <div class="card-body-modern">
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px; background: linear-gradient(135deg, #ff6b35, #ff4757);">
                    <i class="fas fa-tools fa-2x text-white"></i>
                </div>
                <h6 class="fw-bold mb-1">Database Alat & APD</h6>
                <small class="text-muted">Info Alat</small>
            </div>
        </div>
    </div>
</div>

<!-- Info Kuis Aktif -->
<?php if($ada_kuis_aktif && !$sudah_kuis): ?>
<div class="card-modern mt-4 bg-light" style="border-left: 4px solid #ff6b35;">
    <div class="card-body-modern">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="rounded-circle p-2" style="background: rgba(255,107,53,0.1);">
                <i class="fab fa-google fa-2x" style="color: #ff6b35;"></i>
            </div>
            <div class="flex-grow-1">
                <h6 class="mb-1 fw-bold">Kuis Aktif: <?php echo htmlspecialchars($kuis_aktif['judul']); ?></h6>
                <p class="small text-muted mb-0"><?php echo htmlspecialchars($kuis_aktif['deskripsi']); ?></p>
            </div>
            <a href="kuis.php" class="btn btn-sm rounded-pill px-4" style="background: #ff6b35; color: white;">
                <i class="fas fa-external-link-alt me-1"></i> Kerjakan Kuis
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Quote -->
<div class="card-modern mt-4 text-center bg-light">
    <div class="card-body-modern">
        <i class="fas fa-quote-left text-muted me-2"></i>
        <span class="text-muted">Keselamatan adalah tanggung jawab kita bersama. Safety first, zero accident!</span>
        <i class="fas fa-quote-right text-muted ms-2"></i>
    </div>
</div>

<?php include '../includes/footer_siswa.php'; ?>