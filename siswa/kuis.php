<?php
include '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// Ambil kuis yang aktif
$kuis_aktif_query = mysqli_query($conn, "SELECT * FROM daftar_kuis WHERE status = 'aktif' LIMIT 1");
$ada_kuis_aktif = mysqli_num_rows($kuis_aktif_query) > 0;
$kuis_aktif = mysqli_fetch_assoc($kuis_aktif_query);

// Cek apakah sudah pernah mengerjakan kuis ini (tanpa filter id_kuis)
$sudah_kuis = false;
$nilai_siswa = 0;
if ($ada_kuis_aktif) {
    $nilai_check = mysqli_query($conn, "SELECT nilai FROM nilai_test WHERE user_id = '$user_id' AND jenis_test = 'kuis_google' ORDER BY id DESC LIMIT 1");
    $sudah_kuis = mysqli_num_rows($nilai_check) > 0;
    $nilai_siswa = mysqli_fetch_assoc($nilai_check)['nilai'] ?? 0;
}

$title = 'Kuis K3';
$page_title = 'Kuis Pemahaman K3 TBSM';
include '../includes/sidebar_siswa.php';
?>

<style>
    .hero-kuis {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 28px;
        padding: 35px;
        margin-bottom: 35px;
    }
    .info-card {
        background: white;
        border-radius: 20px;
        padding: 20px;
        margin-bottom: 25px;
        border-left: 4px solid #ff6b35;
    }
    .btn-kuis {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        border: none;
        padding: 14px 40px;
        border-radius: 50px;
        color: white;
        font-weight: 700;
        text-decoration: none;
        display: inline-block;
    }
    .btn-kuis:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(255,107,53,0.4); color: white; }
    .result-card {
        background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
        border-radius: 24px;
        padding: 30px;
        text-align: center;
    }
    .result-score { font-size: 3rem; font-weight: 800; background: linear-gradient(135deg, #ff6b35, #ff4757); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .certificate-btn {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        border: none;
        padding: 12px 25px;
        border-radius: 50px;
        color: white;
        font-weight: 600;
        text-decoration: none;
        display: inline-block;
    }
    
    /* Empty State Style */
    .empty-state-wrapper {
        background: white;
        border-radius: 24px;
        padding: 50px 30px;
        text-align: center;
        border: 1px solid #eef2ff;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }
    .empty-icon {
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
    }
    .empty-icon i {
        font-size: 3.5rem;
        color: #cbd5e1;
    }
    .empty-title {
        font-size: 1.3rem;
        font-weight: 800;
        color: #1e293b;
        margin-bottom: 8px;
    }
    .empty-desc {
        font-size: 0.85rem;
        color: #64748b;
        max-width: 300px;
        margin: 0 auto 20px;
    }
    
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .fade-in-up { animation: fadeInUp 0.6s ease-out forwards; }
</style>

<div class="hero-kuis fade-in-up">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <div class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 mb-3">
                <i class="fas fa-file-alt me-1"></i> Evaluasi Pemahaman
            </div>
            <h2 class="text-white mb-2">📝 Kuis K3 TBSM</h2>
            <p class="text-white opacity-75">Kerjakan kuis berikut untuk menguji pemahamanmu tentang Keselamatan & Kesehatan Kerja di bengkel sepeda motor.</p>
        </div>
    </div>
</div>

<div class="row fade-in-up">
    <div class="col-lg-4">
        <div class="info-card">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-circle p-2" style="background: rgba(33,150,243,0.1);"><i class="fas fa-info-circle" style="color: #2196f3;"></i></div>
                <div><strong>Informasi Kuis</strong><br><small class="text-muted">Kerjakan via Google Form</small></div>
            </div>
            <ul class="small text-muted mb-0 ps-3">
                <li>Kuis dibuat oleh guru via Google Form</li>
                <li>Klik tombol "Kerjakan Kuis" untuk mulai</li>
                <li>Kerjakan soal dengan teliti</li>
                <li>Sertifikat diberikan jika lulus</li>
            </ul>
        </div>

        <?php if($sudah_kuis && $nilai_siswa >= ($kuis_aktif['nilai_minimal'] ?? 75)): ?>
        <div class="info-card" style="border-left-color: #4caf50; background: #e8f5e9;">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-circle p-2" style="background: rgba(76,175,80,0.2);"><i class="fas fa-certificate" style="color: #4caf50;"></i></div>
                <div><strong>Selamat!</strong><br><small class="text-muted">Anda lulus kuis</small></div>
            </div>
            <div class="small text-center">
                <p class="mb-2">Nilai Anda: <strong><?php echo $nilai_siswa; ?></strong></p>
                <a href="certificate.php" target="_blank" class="certificate-btn">
                    <i class="fas fa-download me-2"></i>Download Sertifikat
                </a>
            </div>
        </div>
        <?php elseif($sudah_kuis && $nilai_siswa < ($kuis_aktif['nilai_minimal'] ?? 75)): ?>
        <div class="info-card" style="border-left-color: #f44336; background: #fff3e0;">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-circle p-2" style="background: rgba(244,67,54,0.1);"><i class="fas fa-exclamation-triangle" style="color: #f44336;"></i></div>
                <div><strong>Belum Lulus</strong><br><small class="text-muted">Nilai belum mencapai standar</small></div>
            </div>
            <div class="small">
                <p class="mb-2">Nilai Anda <strong><?php echo $nilai_siswa; ?></strong> belum mencapai minimal.</p>
                <p class="mb-0">Silakan <strong>hubungi guru</strong> untuk informasi lebih lanjut.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <?php if($ada_kuis_aktif): ?>
            <!-- TAMPILAN KETIKA ADA KUIS AKTIF -->
            <div class="info-card mb-3" style="border-left-color: #2196f3; background: linear-gradient(135deg, #e3f2fd, #f3e5f5);">
                <h5 class="mb-1"><i class="fas fa-play-circle me-2" style="color: #2196f3;"></i>Kerjakan Kuis</h5>
                <p class="small mb-3"><strong><?php echo htmlspecialchars($kuis_aktif['judul']); ?></strong><br><?php echo htmlspecialchars($kuis_aktif['deskripsi']); ?></p>
                
                <?php if(!$sudah_kuis): ?>
                    <a href="<?php echo $kuis_aktif['link_google_form']; ?>" target="_blank" class="btn-kuis">
                        <i class="fas fa-external-link-alt me-2"></i> Kerjakan Kuis
                    </a>
                    <small class="text-muted d-block mt-2">* Klik tombol di atas untuk membuka Google Form</small>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i> Anda sudah mengerjakan kuis ini. 
                        Nilai Anda: <strong><?php echo $nilai_siswa; ?></strong>
                    </div>
                    <a href="<?php echo $kuis_aktif['link_google_form']; ?>" target="_blank" class="btn-kuis mt-3">
                        <i class="fas fa-external-link-alt me-2"></i> Lihat Kuis
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if($sudah_kuis): ?>
            <div class="result-card">
                <i class="fas fa-clipboard-list fa-3x" style="color: #ff6b35;"></i>
                <h3 class="mt-2">Hasil Kuis Anda</h3>
                <div class="mt-3">
                    <div class="bg-white rounded-3 p-3">
                        <small class="text-muted">Nilai Kuis</small>
                        <div class="result-score"><?php echo $nilai_siswa; ?></div>
                        <div class="progress mt-2" style="height: 10px; border-radius: 10px;">
                            <div class="progress-bar <?php echo $nilai_siswa >= ($kuis_aktif['nilai_minimal'] ?? 75) ? 'bg-success' : 'bg-danger'; ?>" 
                                 style="width: <?php echo $nilai_siswa; ?>%; border-radius: 10px;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- TAMPILAN EMPTY STATE - BELUM ADA KUIS AKTIF -->
            <div class="empty-state-wrapper">
                <div class="empty-icon">
                    <i class="far fa-file-alt"></i>
                </div>
                <h3 class="empty-title">Belum Ada Kuis Aktif</h3>
                <p class="empty-desc">
                    Belum ada kuis yang tersedia saat ini.<br>
                    Silakan hubungi guru untuk informasi lebih lanjut.
                </p>
                <div class="mt-3">
                    <i class="fas fa-envelope me-2 text-muted"></i>
                    <span class="small text-muted">Hubungi guru melalui WhatsApp atau datang ke ruang guru</span>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    const observer = new IntersectionObserver((e) => e.forEach(entry => { if(entry.isIntersecting) { entry.target.style.opacity = '1'; entry.target.style.transform = 'translateY(0)'; observer.unobserve(entry.target); } }), { threshold: 0.1 });
    document.querySelectorAll('.fade-in-up').forEach(el => { el.style.opacity = '0'; el.style.transform = 'translateY(30px)'; observer.observe(el); });
</script>

<?php include '../includes/footer_siswa.php'; ?>