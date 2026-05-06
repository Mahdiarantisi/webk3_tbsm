<?php
include '../config/database.php';
$title = 'SOP Bengkel';
$page_title = 'Standar Operasional Prosedur Bengkel';
include '../includes/sidebar_siswa.php';

// Ambil semua SOP dari database
$sop_query = mysqli_query($conn, "SELECT * FROM sop_bengkel ORDER BY id ASC");
$total_sop = mysqli_num_rows($sop_query);

// Kategori SOP berdasarkan alat
$kategori_sop = [
    'alat' => ['icon' => 'fas fa-tools', 'color' => '#ff6b35', 'label' => 'Penggunaan Alat'],
    'perawatan' => ['icon' => 'fas fa-oil-can', 'color' => '#2196f3', 'label' => 'Perawatan Motor'],
    'limbah' => ['icon' => 'fas fa-trash-alt', 'color' => '#4caf50', 'label' => 'Penanganan Limbah'],
    'umum' => ['icon' => 'fas fa-clipboard-list', 'color' => '#9c27b0', 'label' => 'Prosedur Umum']
];

// Hitung SOP per kategori
$alat_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM sop_bengkel WHERE alat_terkait IS NOT NULL AND alat_terkait != ''"))['total'];
$perawatan_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM sop_bengkel WHERE judul LIKE '%perawatan%' OR judul LIKE '%servis%'"))['total'];
$limbah_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM sop_bengkel WHERE judul LIKE '%limbah%' OR judul LIKE '%oli%'"))['total'];
$umum_count = $total_sop - ($alat_count + $perawatan_count + $limbah_count);

// Reset pointer
mysqli_data_seek($sop_query, 0);
?>

<style>
    /* Hero Section */
    .hero-sop {
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        border-radius: 25px;
        padding: 30px;
        margin-bottom: 30px;
        position: relative;
        overflow: hidden;
    }
    
    .hero-sop::before {
        content: '';
        position: absolute;
        top: -30%;
        right: -10%;
        width: 60%;
        height: 160%;
        background: radial-gradient(circle, rgba(255,107,53,0.15) 0%, transparent 70%);
        pointer-events: none;
    }
    
    .hero-sop h2 {
        font-size: clamp(1.5rem, 5vw, 2rem);
        font-weight: 800;
    }
    
    /* Search Box */
    .search-box-sop {
        background: white;
        border-radius: 60px;
        padding: 5px 5px 5px 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .search-box-sop input {
        border: none;
        padding: 12px 0;
        font-size: 0.95rem;
        width: 100%;
    }
    
    .search-box-sop input:focus {
        outline: none;
    }
    
    .search-box-sop button {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        border: none;
        padding: 10px 25px;
        border-radius: 50px;
        color: white;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .search-box-sop button:hover {
        transform: scale(1.05);
    }
    
    /* Filter Chips */
    .filter-chip-sop {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: white;
        border-radius: 50px;
        cursor: pointer;
        transition: all 0.3s;
        font-weight: 500;
        font-size: 0.9rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    .filter-chip-sop:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
    
    .filter-chip-sop.active {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        color: white;
    }
    
    .filter-chip-sop.active i {
        color: white !important;
    }
    
    /* SOP Card Premium */
    .sop-card {
        background: white;
        border-radius: 24px;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        height: 100%;
        cursor: pointer;
        position: relative;
    }
    
    .sop-card:hover {
        transform: translateY(-12px);
        box-shadow: 0 25px 50px rgba(0,0,0,0.15);
    }
    
    .sop-header {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        padding: 20px;
        position: relative;
        overflow: hidden;
    }
    
    .sop-header::after {
        content: '';
        position: absolute;
        bottom: -20px;
        left: 0;
        right: 0;
        height: 40px;
        background: white;
        border-radius: 50% 50% 0 0;
    }
    
    .sop-icon {
        width: 55px;
        height: 55px;
        background: rgba(255,255,255,0.2);
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        color: white;
        backdrop-filter: blur(10px);
    }
    
    .badge-alat {
        position: absolute;
        top: 15px;
        right: 15px;
        background: rgba(255,255,255,0.2);
        backdrop-filter: blur(10px);
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        color: white;
    }
    
    .sop-content {
        padding: 20px;
    }
    
    .sop-title {
        font-weight: 800;
        font-size: 1.1rem;
        line-height: 1.4;
        margin-bottom: 10px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .sop-desc {
        color: #6c757d;
        font-size: 0.8rem;
        line-height: 1.5;
        margin-bottom: 15px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .sop-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 15px;
        border-top: 1px solid #f0f0f0;
        margin-top: 10px;
    }
    
    .btn-sop {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .btn-sop:hover {
        transform: scale(1.05);
    }
    
    .step-count {
        font-size: 0.7rem;
        color: #ff6b35;
    }
    
    /* Modal Premium */
    .modal-sop .modal-content {
        border-radius: 30px;
        overflow: hidden;
        border: none;
    }
    
    .modal-sop .modal-header {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        color: white;
        border: none;
        padding: 25px 30px;
    }
    
    .modal-sop .modal-body {
        padding: 30px;
        max-height: 60vh;
        overflow-y: auto;
    }
    
    .modal-sop .modal-footer {
        padding: 20px 30px;
        background: #f8f9fa;
        border-top: 1px solid #f0f0f0;
    }
    
    .step-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .step-list li {
        display: flex;
        gap: 15px;
        padding: 15px 0;
        border-bottom: 1px solid #f0f0f0;
        align-items: flex-start;
    }
    
    .step-number {
        width: 32px;
        height: 32px;
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 0.9rem;
        flex-shrink: 0;
    }
    
    .step-text {
        flex: 1;
        line-height: 1.5;
        font-size: 0.9rem;
    }
    
    .warning-box {
        background: #fff3e0;
        border-left: 4px solid #ff9800;
        padding: 15px;
        border-radius: 12px;
        margin-top: 20px;
    }
    
    .warning-box i {
        color: #ff9800;
        margin-right: 10px;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 30px;
    }
    
    /* Animations */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(40px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .animate-card {
        animation: fadeInUp 0.6s ease-out forwards;
        opacity: 0;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .hero-sop {
            padding: 20px;
            text-align: center;
        }
        
        .search-box-sop {
            margin-top: 15px;
            padding: 3px 3px 3px 15px;
        }
        
        .search-box-sop button {
            padding: 8px 18px;
            font-size: 0.85rem;
        }
        
        .filter-chip-sop {
            padding: 6px 15px;
            font-size: 0.8rem;
        }
        
        .sop-header {
            padding: 15px;
        }
        
        .sop-icon {
            width: 45px;
            height: 45px;
            font-size: 1.3rem;
        }
        
        .sop-content {
            padding: 15px;
        }
        
        .modal-sop .modal-header {
            padding: 20px;
        }
        
        .modal-sop .modal-body {
            padding: 20px;
        }
    }
    
    @media (max-width: 480px) {
        .filter-chip-sop {
            padding: 5px 12px;
            font-size: 0.75rem;
        }
        
        .sop-title {
            font-size: 0.95rem;
        }
    }
    
    /* Checklist Animation */
    @keyframes checkmark {
        0% { transform: scale(0); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }
    
    .checklist-item {
        transition: all 0.3s;
    }
    
    .checklist-item.completed {
        opacity: 0.7;
    }
    
    .checklist-item.completed .step-number {
        background: #4caf50;
    }
</style>

<!-- Hero Section -->
<div class="hero-sop animate-card" style="animation-delay: 0s;">
    <div class="row align-items-center">
        <div class="col-lg-7 mb-3 mb-lg-0">
            <div class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 mb-3 d-inline-block">
                <i class="fas fa-clipboard-list me-1"></i> Standar Operasional
            </div>
            <h2 class="text-white mb-2">📋 SOP Bengkel TBSM</h2>
            <p class="text-white opacity-75 mb-0">Panduan prosedur keselamatan kerja di bengkel sepeda motor. Ikuti setiap langkah dengan teliti untuk mencegah kecelakaan kerja.</p>
        </div>
        <div class="col-lg-5">
            <div class="search-box-sop">
                <div class="d-flex align-items-center">
                    <i class="fas fa-search text-muted me-2"></i>
                    <input type="text" id="searchInputSOP" class="flex-grow-1" placeholder="Cari SOP bengkel...">
                    <button onclick="searchSOP()"><i class="fas fa-search"></i> Cari</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistik & Filter -->
<div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
    <div>
        <h5 class="fw-bold mb-1">
            <i class="fas fa-tasks me-2" style="color: #ff6b35;"></i> 
            Semua SOP Bengkel
        </h5>
        <p class="text-muted small mb-0"><?php echo $total_sop; ?> prosedur standar untuk keselamatanmu</p>
    </div>
    <div class="mt-2 mt-sm-0">
        <div class="d-flex gap-2 flex-wrap">
            <div class="filter-chip-sop active" data-filter="all" onclick="filterSOP('all')">
                <i class="fas fa-layer-group"></i> Semua
                <span class="ms-1 bg-white bg-opacity-25 rounded-pill px-2 py-0 small"><?php echo $total_sop; ?></span>
            </div>
            <div class="filter-chip-sop" data-filter="alat" onclick="filterSOP('alat')">
                <i class="fas fa-tools"></i> Alat
                <span class="ms-1 bg-white bg-opacity-25 rounded-pill px-2 py-0 small"><?php echo $alat_count; ?></span>
            </div>
            <div class="filter-chip-sop" data-filter="perawatan" onclick="filterSOP('perawatan')">
                <i class="fas fa-oil-can"></i> Perawatan
                <span class="ms-1 bg-white bg-opacity-25 rounded-pill px-2 py-0 small"><?php echo $perawatan_count; ?></span>
            </div>
            <div class="filter-chip-sop" data-filter="limbah" onclick="filterSOP('limbah')">
                <i class="fas fa-trash-alt"></i> Limbah
                <span class="ms-1 bg-white bg-opacity-25 rounded-pill px-2 py-0 small"><?php echo $limbah_count; ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Daftar SOP Grid -->
<div class="row g-4" id="sopGrid">
    <?php if($total_sop > 0): ?>
        <?php 
        $counter = 0;
        while($sop = mysqli_fetch_assoc($sop_query)): 
            // Tentukan kategori berdasarkan judul/konten
            $kategori = 'umum';
            if(strpos(strtolower($sop['judul']), 'dongkrak') !== false || strpos(strtolower($sop['judul']), 'kunci') !== false || strpos(strtolower($sop['judul']), 'kompresor') !== false) {
                $kategori = 'alat';
            } elseif(strpos(strtolower($sop['judul']), 'oli') !== false || strpos(strtolower($sop['judul']), 'limbah') !== false) {
                $kategori = 'limbah';
            } elseif(strpos(strtolower($sop['judul']), 'servis') !== false || strpos(strtolower($sop['judul']), 'perawatan') !== false) {
                $kategori = 'perawatan';
            }
            
            $kategori_data = $kategori_sop[$kategori] ?? $kategori_sop['umum'];
            $langkah_array = explode("\n", $sop['langkah_langkah']);
            $step_count = count(array_filter($langkah_array, function($step) { return trim($step) != ''; }));
            $desc_preview = strlen($sop['deskripsi']) > 80 ? substr($sop['deskripsi'], 0, 80) . '...' : $sop['deskripsi'];
        ?>
        <div class="col-sm-6 col-lg-4 sop-grid-item" data-kategori="<?php echo $kategori; ?>" data-title="<?php echo strtolower($sop['judul']); ?>" data-desc="<?php echo strtolower($sop['deskripsi']); ?>">
            <div class="sop-card animate-card" style="animation-delay: <?php echo $counter * 0.05; ?>s;" onclick='openSOP(<?php echo json_encode($sop); ?>, "<?php echo $kategori; ?>")'>
                <div class="sop-header" style="background: linear-gradient(135deg, <?php echo $kategori_data['color']; ?>, <?php echo $kategori_data['color']; ?>dd);">
                    <div class="d-flex align-items-center gap-3">
                        <div class="sop-icon">
                            <i class="<?php echo $kategori_data['icon']; ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="badge-alat">
                                <i class="fas fa-tag me-1"></i> <?php echo $kategori_data['label']; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="sop-content">
                    <h5 class="sop-title"><?php echo htmlspecialchars($sop['judul']); ?></h5>
                    <p class="sop-desc"><?php echo $desc_preview; ?></p>
                    <div class="sop-footer">
                        <div class="step-count">
                            <i class="fas fa-list-ol me-1"></i> <?php echo $step_count; ?> Langkah
                        </div>
                        <button class="btn-sop">
                            <i class="fas fa-eye me-1"></i> Lihat SOP
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php 
        $counter++;
        endwhile; 
        ?>
    <?php else: ?>
        <div class="col-12">
            <div class="empty-state">
                <i class="fas fa-clipboard-list fa-4x text-muted opacity-25 mb-3"></i>
                <h5 class="text-muted">Belum Ada SOP</h5>
                <p class="small text-muted">Prosedur operasional standar akan segera ditambahkan.<br>Silakan cek kembali nanti.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Empty Search Result -->
<div id="emptySearchSOP" class="empty-state" style="display: none;">
    <i class="fas fa-search fa-4x text-muted opacity-25 mb-3"></i>
    <h5 class="text-muted">SOP Tidak Ditemukan</h5>
    <p class="small text-muted">Maaf, SOP yang Anda cari tidak tersedia.<br>Coba gunakan kata kunci lain.</p>
</div>

<!-- Modal Detail SOP Premium -->
<div class="modal fade modal-sop" id="sopModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle p-2" style="background: rgba(255,255,255,0.2);">
                        <i class="fas fa-clipboard-list fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="sopModalTitle"></h5>
                        <small class="opacity-75" id="sopModalKategori"></small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="sopModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Memuat SOP...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Tutup
                </button>
                <button type="button" class="btn rounded-pill px-4" id="downloadSOPBtn" style="background: linear-gradient(135deg, #ff6b35, #ff4757); color: white;">
                    <i class="fas fa-download me-2"></i>Download SOP PDF
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentSOP = null;
    
    // Filter SOP
    function filterSOP(filter) {
        const items = document.querySelectorAll('.sop-grid-item');
        const chips = document.querySelectorAll('.filter-chip-sop');
        
        chips.forEach(chip => chip.classList.remove('active'));
        event.currentTarget.classList.add('active');
        
        items.forEach(item => {
            if(filter === 'all') {
                item.style.display = '';
            } else {
                if(item.dataset.kategori === filter) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            }
        });
    }
    
    // Search SOP
    function searchSOP() {
        const keyword = document.getElementById('searchInputSOP').value.toLowerCase();
        const items = document.querySelectorAll('.sop-grid-item');
        const emptySearch = document.getElementById('emptySearchSOP');
        let hasResult = false;
        
        items.forEach(item => {
            const title = item.dataset.title;
            const desc = item.dataset.desc;
            
            if(title.includes(keyword) || desc.includes(keyword)) {
                item.style.display = '';
                hasResult = true;
            } else {
                item.style.display = 'none';
            }
        });
        
        emptySearch.style.display = hasResult ? 'none' : 'block';
    }
    
    // Search on enter
    document.getElementById('searchInputSOP')?.addEventListener('keypress', function(e) {
        if(e.key === 'Enter') searchSOP();
    });
    
    // Open modal SOP
    function openSOP(sop, kategori) {
        currentSOP = sop;
        
        const kategoriLabels = {
            'alat': 'Penggunaan Alat Bengkel',
            'perawatan': 'Perawatan Sepeda Motor',
            'limbah': 'Penanganan Limbah B3',
            'umum': 'Prosedur Umum K3'
        };
        
        const kategoriIcons = {
            'alat': '🔧',
            'perawatan': '🛵',
            'limbah': '⚠️',
            'umum': '📋'
        };
        
        const modal = new bootstrap.Modal(document.getElementById('sopModal'));
        
        document.getElementById('sopModalTitle').innerHTML = sop.judul;
        document.getElementById('sopModalKategori').innerHTML = `${kategoriIcons[kategori]} ${kategoriLabels[kategori]}`;
        
        // Parse langkah-langkah
        const steps = sop.langkah_langkah.split('\n').filter(step => step.trim() !== '');
        
        let stepsHtml = '<ul class="step-list">';
        steps.forEach((step, index) => {
            stepsHtml += `
                <li class="checklist-item" onclick="toggleChecklist(this)">
                    <div class="step-number">${index + 1}</div>
                    <div class="step-text">${step}</div>
                    <i class="fas fa-circle-check text-success" style="opacity: 0; transition: all 0.3s;"></i>
                </li>
            `;
        });
        stepsHtml += '</ul>';
        
        let alatHtml = '';
        if(sop.alat_terkait && sop.alat_terkait.trim() !== '') {
            const alatList = sop.alat_terkait.split(',').map(a => a.trim());
            alatHtml = `
                <div class="mt-3 mb-3">
                    <h6 class="fw-bold mb-2"><i class="fas fa-tools me-2" style="color: #ff6b35;"></i>Alat yang Dibutuhkan:</h6>
                    <div class="d-flex flex-wrap gap-2">
                        ${alatList.map(alat => `<span class="badge" style="background: #ff6b35; color: white; padding: 5px 12px; border-radius: 20px;">${alat}</span>`).join('')}
                    </div>
                </div>
            `;
        }
        
        let bahayaHtml = '';
        if(sop.bahaya_if_salah && sop.bahaya_if_salah.trim() !== '') {
            bahayaHtml = `
                <div class="warning-box">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>⚠️ Risiko jika salah prosedur:</strong><br>
                    ${sop.bahaya_if_salah}
                </div>
            `;
        }
        
        const bodyHtml = `
            <div class="mb-4">
                <div class="bg-light p-3 rounded-3 mb-3">
                    <i class="fas fa-info-circle me-2" style="color: #ff6b35;"></i>
                    <strong>Deskripsi:</strong> ${sop.deskripsi}
                </div>
                ${alatHtml}
                <h6 class="fw-bold mb-3"><i class="fas fa-list-ol me-2" style="color: #ff6b35;"></i>Langkah-langkah SOP:</h6>
                ${stepsHtml}
                ${bahayaHtml}
            </div>
        `;
        
        document.getElementById('sopModalBody').innerHTML = bodyHtml;
        modal.show();
    }
    
    // Toggle checklist item
    function toggleChecklist(element) {
        element.classList.toggle('completed');
        const checkIcon = element.querySelector('.fa-circle-check');
        if(checkIcon) {
            if(element.classList.contains('completed')) {
                checkIcon.style.opacity = '1';
            } else {
                checkIcon.style.opacity = '0';
            }
        }
    }
    
    // Download SOP as PDF
    document.getElementById('downloadSOPBtn')?.addEventListener('click', function() {
        if(currentSOP) {
            // Create printable content
            const printContent = `
                <html>
                <head>
                    <title>${currentSOP.judul} - K3 TBSM</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 40px; }
                        h1 { color: #ff6b35; }
                        .header { text-align: center; margin-bottom: 30px; }
                        .step { margin-bottom: 15px; padding-left: 30px; }
                        .step-number { font-weight: bold; color: #ff6b35; }
                        .warning { background: #fff3e0; padding: 15px; border-left: 4px solid #ff9800; margin-top: 20px; }
                        hr { margin: 20px 0; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1>${currentSOP.judul}</h1>
                        <p>Standar Operasional Prosedur - K3 TBSM</p>
                    </div>
                    <hr>
                    <h3>Deskripsi</h3>
                    <p>${currentSOP.deskripsi}</p>
                    ${currentSOP.alat_terkait ? `<h3>Alat yang Dibutuhkan</h3><p>${currentSOP.alat_terkait}</p>` : ''}
                    <h3>Langkah-langkah</h3>
                    ${currentSOP.langkah_langkah.split('\n').map((step, i) => `<div class="step"><span class="step-number">${i+1}.</span> ${step}</div>`).join('')}
                    ${currentSOP.bahaya_if_salah ? `<div class="warning"><strong>⚠️ Risiko jika salah prosedur:</strong><br>${currentSOP.bahaya_if_salah}</div>` : ''}
                    <hr>
                    <p style="text-align: center; color: #666; font-size: 12px;">Dokumen ini diunduh dari K3 TBSM - Safety First, Zero Accident</p>
                </body>
                </html>
            `;
            
            const win = window.open();
            win.document.write(printContent);
            win.document.close();
            win.print();
            
            // Show success notification
            alert('✅ SOP siap dicetak/diunduh!');
        }
    });
    
    // Animate cards on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if(entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.animate-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(40px)';
        observer.observe(card);
    });
</script>

<?php include '../includes/footer_siswa.php'; ?>