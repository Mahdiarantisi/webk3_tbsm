<?php
include '../config/database.php';
$title = 'Database Alat & APD';
$page_title = 'Database Alat & APD Bengkel TBSM';
include '../includes/sidebar_siswa.php';

// Ambil semua alat & APD dari database
$alat_query = mysqli_query($conn, "SELECT * FROM alat_apd ORDER BY 
    CASE jenis 
        WHEN 'apd' THEN 1 
        WHEN 'alat_utama' THEN 2 
        WHEN 'alat_bantu' THEN 3 
    END, id ASC");
$total_alat = mysqli_num_rows($alat_query);

// Hitung statistik per jenis
$apd_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM alat_apd WHERE jenis = 'apd'"))['total'];
$alat_utama_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM alat_apd WHERE jenis = 'alat_utama'"))['total'];
$alat_bantu_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM alat_apd WHERE jenis = 'alat_bantu'"))['total'];

// Array emoji dan background untuk setiap alat
$alat_detail = [
    'Helm Bengkel' => ['emoji' => '⛑️', 'bg' => 'linear-gradient(135deg, #ff6b35, #ff4757)'],
    'Sarung Tangan Mekanik' => ['emoji' => '🧤', 'bg' => 'linear-gradient(135deg, #4caf50, #45a049)'],
    'Kacamata Safety' => ['emoji' => '🥽', 'bg' => 'linear-gradient(135deg, #2196f3, #1976d2)'],
    'Masker Debu' => ['emoji' => '😷', 'bg' => 'linear-gradient(135deg, #9c27b0, #7b1fa2)'],
    'Sepatu Safety' => ['emoji' => '👞', 'bg' => 'linear-gradient(135deg, #ff9800, #f57c00)'],
    'Jas Lab/Bengkel' => ['emoji' => '🥼', 'bg' => 'linear-gradient(135deg, #00bcd4, #0097a7)'],
    'Dongkrak Motor Hidrolik' => ['emoji' => '🔧', 'bg' => 'linear-gradient(135deg, #ff6b35, #ff4757)'],
    'Kunci Shock' => ['emoji' => '🔧', 'bg' => 'linear-gradient(135deg, #ff6b35, #ff4757)'],
    'Obeng' => ['emoji' => '🪛', 'bg' => 'linear-gradient(135deg, #ff6b35, #ff4757)'],
    'Tang Kombinasi' => ['emoji' => '🔧', 'bg' => 'linear-gradient(135deg, #ff6b35, #ff4757)'],
    'Kompresor Angin' => ['emoji' => '💨', 'bg' => 'linear-gradient(135deg, #2196f3, #1976d2)'],
    'Kunci Inggris' => ['emoji' => '🔧', 'bg' => 'linear-gradient(135deg, #ff6b35, #ff4757)'],
    'Lampu Kerja' => ['emoji' => '💡', 'bg' => 'linear-gradient(135deg, #ffc107, #ff9800)'],
    'Kain Lap' => ['emoji' => '🧽', 'bg' => 'linear-gradient(135deg, #9e9e9e, #757575)'],
    'Bak Penampung Oli' => ['emoji' => '🛢️', 'bg' => 'linear-gradient(135deg, #795548, #5d4037)'],
    'Ganjelan Roda' => ['emoji' => '🔄', 'bg' => 'linear-gradient(135deg, #607d8b, #455a64)'],
];
?>

<style>
    /* Hero Section */
    .hero-alat {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 28px;
        padding: 35px;
        margin-bottom: 35px;
        position: relative;
        overflow: hidden;
    }
    .hero-alat::before {
        content: '';
        position: absolute;
        top: -30%;
        right: -10%;
        width: 60%;
        height: 160%;
        background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
        pointer-events: none;
    }
    .hero-alat h2 { font-size: clamp(1.5rem, 5vw, 2rem); font-weight: 800; }
    
    /* Search Box */
    .search-box-alat {
        background: white;
        border-radius: 60px;
        padding: 5px 5px 5px 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    .search-box-alat input {
        border: none;
        padding: 12px 0;
        font-size: 0.95rem;
        width: 100%;
    }
    .search-box-alat input:focus { outline: none; }
    .search-box-alat button {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        border: none;
        padding: 10px 25px;
        border-radius: 50px;
        color: white;
        font-weight: 600;
        transition: all 0.3s;
    }
    .search-box-alat button:hover { transform: scale(1.05); }
    
    /* Stats Card */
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
    
    /* Filter Chips */
    .filter-chip-alat {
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
    .filter-chip-alat:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
    .filter-chip-alat.active { background: linear-gradient(135deg, #ff6b35, #ff4757); color: white; }
    
    /* Alat Card Premium */
    .alat-card {
        background: white;
        border-radius: 24px;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        height: 100%;
        cursor: pointer;
    }
    .alat-card:hover { transform: translateY(-8px); box-shadow: 0 25px 45px rgba(0,0,0,0.15); }
    
    /* Area Gambar Alat */
    .alat-image {
        height: 160px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }
    .alat-image::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 30px;
        background: linear-gradient(to top, rgba(0,0,0,0.1), transparent);
        pointer-events: none;
    }
    
    /* Emoji Besar */
    .alat-emoji {
        font-size: 5rem;
        filter: drop-shadow(0 8px 20px rgba(0,0,0,0.2));
        transition: all 0.3s;
        animation: float 3s ease-in-out infinite;
    }
    .alat-card:hover .alat-emoji {
        transform: scale(1.1);
        filter: drop-shadow(0 12px 25px rgba(0,0,0,0.3));
    }
    
    /* Badge Jenis */
    .badge-jenis {
        position: absolute;
        top: 12px;
        right: 12px;
        background: rgba(0,0,0,0.5);
        backdrop-filter: blur(8px);
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        color: white;
        font-weight: 600;
        z-index: 2;
    }
    
    /* Floating Animation */
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-8px); }
        100% { transform: translateY(0px); }
    }
    
    .alat-body { padding: 20px; }
    .alat-title { 
        font-weight: 800; 
        font-size: 1rem; 
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .alat-fungsi {
        color: #6c757d;
        font-size: 0.75rem;
        line-height: 1.5;
        margin-bottom: 12px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .risk-badge {
        background: #fee2e2;
        color: #dc2626;
        padding: 5px 10px;
        border-radius: 10px;
        font-size: 0.65rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    /* Modal Premium dengan Emoji Besar */
    .modal-alat .modal-content {
        border-radius: 30px;
        overflow: hidden;
        border: none;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
    }
    .modal-alat .modal-header {
        color: white;
        border: none;
        padding: 20px 25px;
        flex-shrink: 0;
    }
    .modal-alat .modal-header.apd { background: linear-gradient(135deg, #4caf50, #45a049); }
    .modal-alat .modal-header.alat_utama { background: linear-gradient(135deg, #ff6b35, #ff4757); }
    .modal-alat .modal-header.alat_bantu { background: linear-gradient(135deg, #2196f3, #1976d2); }
    .modal-alat .modal-body {
        padding: 25px;
        overflow-y: auto;
        flex: 1;
        max-height: calc(90vh - 140px);
    }
    .modal-alat .modal-footer {
        padding: 15px 25px;
        background: #f8f9fa;
        border-top: 1px solid #f0f0f0;
        flex-shrink: 0;
    }
    
    .modal-emoji {
        text-align: center;
        margin-bottom: 20px;
    }
    .modal-emoji span {
        font-size: 5rem;
        background: #f8f9fa;
        display: inline-block;
        padding: 20px;
        border-radius: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        animation: float 3s ease-in-out infinite;
    }
    
    .info-detail {
        background: #f8f9fa;
        border-radius: 16px;
        padding: 15px;
        margin-bottom: 15px;
    }
    .info-detail-label {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #ff6b35;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .risk-box {
        background: #fee2e2;
        border-left: 4px solid #dc2626;
        padding: 15px;
        border-radius: 16px;
        margin-top: 15px;
    }
    
    /* Empty State */
    .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 30px; }
    
    /* Animations */
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    .fade-in-up { animation: fadeInUp 0.6s ease-out forwards; }
    
    @media (max-width: 768px) {
        .hero-alat { padding: 25px; text-align: center; }
        .filter-chip-alat { padding: 6px 16px; font-size: 0.75rem; }
        .alat-image { height: 130px; }
        .alat-emoji { font-size: 3.5rem; }
        .modal-emoji span { font-size: 3.5rem; padding: 15px; }
    }
</style>

<!-- Hero Section -->
<div class="hero-alat fade-in-up" style="animation-delay: 0s;">
    <div class="row align-items-center">
        <div class="col-lg-7 mb-3 mb-lg-0">
            <div class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 mb-3 d-inline-block">
                <i class="fas fa-tools me-1"></i> Referensi Lengkap
            </div>
            <h2 class="text-white mb-2">🔧 Database Alat & APD</h2>
            <p class="text-white opacity-75 mb-0">Pelajari nama, fungsi, cara penggunaan aman, dan risiko setiap alat bengkel serta APD yang wajib digunakan oleh mekanik.</p>
        </div>
        <div class="col-lg-5">
            <div class="search-box-alat">
                <div class="d-flex align-items-center">
                    <i class="fas fa-search text-muted me-2"></i>
                    <input type="text" id="searchInputAlat" class="flex-grow-1" placeholder="Cari alat atau APD...">
                    <button onclick="searchAlat()"><i class="fas fa-search"></i> Cari</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4 fade-in-up" style="animation-delay: 0.1s;">
    <div class="col-md-3 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Total Item</p><h2 class="mb-0 fw-bold"><?php echo $total_alat; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #ff6b35, #ff4757);"><i class="fas fa-tools fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">APD</p><h2 class="mb-0 fw-bold"><?php echo $apd_count; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #4caf50, #45a049);"><i class="fas fa-hard-hat fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Alat Utama</p><h2 class="mb-0 fw-bold"><?php echo $alat_utama_count; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #ff9800, #f57c00);"><i class="fas fa-wrench fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-premium">
            <div class="d-flex justify-content-between align-items-center">
                <div><p class="text-muted mb-1 small">Alat Bantu</p><h2 class="mb-0 fw-bold"><?php echo $alat_bantu_count; ?></h2></div>
                <div class="stat-icon-premium" style="background: linear-gradient(135deg, #2196f3, #1976d2);"><i class="fas fa-hand-tools fa-xl text-white"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Chips -->
<div class="d-flex justify-content-between align-items-center flex-wrap mb-4 fade-in-up" style="animation-delay: 0.15s;">
    <h5 class="fw-bold mb-0"><i class="fas fa-filter me-2" style="color: #ff6b35;"></i>Filter Kategori</h5>
    <div class="d-flex gap-2 flex-wrap mt-2 mt-sm-0">
        <div class="filter-chip-alat active" data-filter="all" onclick="filterAlat('all')"><i class="fas fa-layer-group"></i> Semua</div>
        <div class="filter-chip-alat" data-filter="apd" onclick="filterAlat('apd')"><i class="fas fa-hard-hat"></i> APD</div>
        <div class="filter-chip-alat" data-filter="alat_utama" onclick="filterAlat('alat_utama')"><i class="fas fa-wrench"></i> Alat Utama</div>
        <div class="filter-chip-alat" data-filter="alat_bantu" onclick="filterAlat('alat_bantu')"><i class="fas fa-hand-tools"></i> Alat Bantu</div>
    </div>
</div>

<!-- Daftar Alat & APD Grid -->
<div class="row g-4 fade-in-up" style="animation-delay: 0.2s;">
    <?php if($total_alat > 0): ?>
        <?php 
        mysqli_data_seek($alat_query, 0);
        while($alat = mysqli_fetch_assoc($alat_query)): 
            $jenis = $alat['jenis'];
            $jenis_label = $jenis == 'apd' ? 'APD' : ($jenis == 'alat_utama' ? 'Alat Utama' : 'Alat Bantu');
            $nama_alat = $alat['nama_alat'];
            $detail = isset($alat_detail[$nama_alat]) ? $alat_detail[$nama_alat] : ['emoji' => '🔧', 'bg' => 'linear-gradient(135deg, #ff6b35, #ff4757)'];
            $bg_color = $detail['bg'];
            
            // Warna background berdasarkan jenis
            if($jenis == 'apd') $bg_color = 'linear-gradient(135deg, #4caf50, #45a049)';
            elseif($jenis == 'alat_utama') $bg_color = 'linear-gradient(135deg, #ff6b35, #ff4757)';
            else $bg_color = 'linear-gradient(135deg, #2196f3, #1976d2)';
        ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 alat-item" data-jenis="<?php echo $jenis; ?>" data-nama="<?php echo strtolower($nama_alat); ?>" data-fungsi="<?php echo strtolower($alat['fungsi']); ?>">
            <div class="alat-card" onclick='openDetail(<?php echo json_encode($alat); ?>, "<?php echo $jenis; ?>", "<?php echo $detail['emoji']; ?>")'>
                <div class="alat-image" style="background: <?php echo $bg_color; ?>;">
                    <div class="alat-emoji"><?php echo $detail['emoji']; ?></div>
                    <div class="badge-jenis"><i class="fas fa-tag me-1"></i> <?php echo $jenis_label; ?></div>
                </div>
                <div class="alat-body">
                    <h5 class="alat-title"><?php echo htmlspecialchars($nama_alat); ?></h5>
                    <p class="alat-fungsi"><?php echo htmlspecialchars(substr($alat['fungsi'], 0, 65)); ?>...</p>
                    <div class="risk-badge"><i class="fas fa-exclamation-triangle"></i> <?php echo substr($alat['risiko_salah_pakai'], 0, 35); ?>...</div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="empty-state">
                <i class="fas fa-tools fa-4x text-muted opacity-25 mb-3"></i>
                <h5 class="text-muted">Belum Ada Data Alat & APD</h5>
                <p class="small text-muted">Database alat dan APD akan segera ditambahkan oleh guru.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Empty Search Result -->
<div id="emptySearchAlat" class="empty-state" style="display: none;">
    <i class="fas fa-search fa-4x text-muted opacity-25 mb-3"></i>
    <h5 class="text-muted">Alat/APD Tidak Ditemukan</h5>
    <p class="small text-muted">Maaf, alat atau APD yang Anda cari tidak tersedia.<br>Coba gunakan kata kunci lain.</p>
</div>

<!-- Modal Detail Alat -->
<div class="modal fade modal-alat" id="alatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" id="modalHeader">
                <div class="d-flex align-items-center gap-2">
                    <i id="modalIcon" class="fas fa-tools fa-lg"></i>
                    <h5 class="modal-title fw-bold" id="modalTitle"></h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="modal-emoji" id="modalEmoji"></div>
                <div class="info-detail">
                    <div class="info-detail-label"><i class="fas fa-info-circle me-1"></i> FUNGSI</div>
                    <p id="modalFungsi"></p>
                </div>
                <div class="info-detail">
                    <div class="info-detail-label"><i class="fas fa-check-circle me-1"></i> CARA PENGGUNAAN AMAN</div>
                    <p id="modalCaraAman"></p>
                </div>
                <div class="risk-box">
                    <div class="info-detail-label" style="color: #dc2626;"><i class="fas fa-exclamation-triangle me-1"></i> RISIKO JIKA SALAH PAKAI</div>
                    <p id="modalRisiko" style="margin-bottom: 0;"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Filter alat berdasarkan kategori
    function filterAlat(filter) {
        const items = document.querySelectorAll('.alat-item');
        const chips = document.querySelectorAll('.filter-chip-alat');
        
        chips.forEach(chip => chip.classList.remove('active'));
        event.currentTarget.classList.add('active');
        
        items.forEach(item => {
            if(filter === 'all') {
                item.style.display = '';
            } else {
                if(item.dataset.jenis === filter) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            }
        });
        
        document.getElementById('emptySearchAlat').style.display = 'none';
    }
    
    // Search alat
    function searchAlat() {
        const keyword = document.getElementById('searchInputAlat').value.toLowerCase();
        const items = document.querySelectorAll('.alat-item');
        const emptySearch = document.getElementById('emptySearchAlat');
        let hasResult = false;
        
        items.forEach(item => {
            const nama = item.dataset.nama;
            const fungsi = item.dataset.fungsi;
            
            if(nama.includes(keyword) || fungsi.includes(keyword)) {
                item.style.display = '';
                hasResult = true;
            } else {
                item.style.display = 'none';
            }
        });
        
        emptySearch.style.display = hasResult ? 'none' : 'block';
    }
    
    document.getElementById('searchInputAlat')?.addEventListener('keypress', function(e) {
        if(e.key === 'Enter') searchAlat();
    });
    
    // Open modal detail dengan emoji besar
    function openDetail(alat, jenis, emoji) {
        const modal = new bootstrap.Modal(document.getElementById('alatModal'));
        
        const modalHeader = document.getElementById('modalHeader');
        modalHeader.classList.remove('apd', 'alat_utama', 'alat_bantu');
        if(jenis === 'apd') {
            modalHeader.classList.add('apd');
            document.getElementById('modalIcon').className = 'fas fa-hard-hat fa-lg';
        } else if(jenis === 'alat_utama') {
            modalHeader.classList.add('alat_utama');
            document.getElementById('modalIcon').className = 'fas fa-wrench fa-lg';
        } else {
            modalHeader.classList.add('alat_bantu');
            document.getElementById('modalIcon').className = 'fas fa-hand-tools fa-lg';
        }
        
        document.getElementById('modalTitle').innerHTML = alat.nama_alat;
        document.getElementById('modalFungsi').innerHTML = alat.fungsi;
        document.getElementById('modalCaraAman').innerHTML = alat.cara_penggunaan_aman;
        document.getElementById('modalRisiko').innerHTML = alat.risiko_salah_pakai;
        document.getElementById('modalEmoji').innerHTML = `<span>${emoji}</span>`;
        
        modal.show();
    }
    
    // Animate on scroll
    const observer = new IntersectionObserver((e) => e.forEach(entry => { if(entry.isIntersecting) { entry.target.style.opacity = '1'; entry.target.style.transform = 'translateY(0)'; observer.unobserve(entry.target); } }), { threshold: 0.1 });
    document.querySelectorAll('.fade-in-up').forEach(el => { el.style.opacity = '0'; el.style.transform = 'translateY(30px)'; observer.observe(el); });
</script>

<?php include '../includes/footer_siswa.php'; ?>