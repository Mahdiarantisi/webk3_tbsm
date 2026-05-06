<?php
include '../config/database.php';
$title = 'Materi K3';
$page_title = 'Materi Keselamatan & Kesehatan Kerja';
include '../includes/sidebar_siswa.php';

// Ambil semua materi dari database
$materi_query = mysqli_query($conn, "SELECT * FROM materi_k3 ORDER BY id ASC");
$total_materi = mysqli_num_rows($materi_query);

// Kategori materi dengan desain lebih keren
$jenis_materi = [
    'teori' => [
        'icon' => 'fas fa-book-open', 
        'color' => '#ff6b35', 
        'bg' => 'linear-gradient(135deg, #ff6b35, #ff4757)',
        'light_bg' => 'rgba(255,107,53,0.1)',
        'label' => 'Teori'
    ],
    'video' => [
        'icon' => 'fas fa-play-circle', 
        'color' => '#2196f3', 
        'bg' => 'linear-gradient(135deg, #2196f3, #1976d2)',
        'light_bg' => 'rgba(33,150,243,0.1)',
        'label' => 'Video'
    ],
    'infografis' => [
        'icon' => 'fas fa-chart-simple', 
        'color' => '#4caf50', 
        'bg' => 'linear-gradient(135deg, #4caf50, #45a049)',
        'light_bg' => 'rgba(76,175,80,0.1)',
        'label' => 'Infografis'
    ]
];

// Statistik
$teori_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM materi_k3 WHERE jenis = 'teori'"))['total'];
$video_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM materi_k3 WHERE jenis = 'video'"))['total'];
$infografis_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM materi_k3 WHERE jenis = 'infografis'"))['total'];

// Reset pointer query
mysqli_data_seek($materi_query, 0);
?>

<style>
    /* Hero Section */
    .hero-materi {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 25px;
        padding: 30px;
        margin-bottom: 30px;
        position: relative;
        overflow: hidden;
    }
    
    .hero-materi::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -30%;
        width: 80%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
        transform: rotate(15deg);
        pointer-events: none;
    }
    
    .hero-materi h2 {
        font-size: clamp(1.5rem, 5vw, 2rem);
        font-weight: 800;
    }
    
    /* Search Box */
    .search-box {
        background: white;
        border-radius: 60px;
        padding: 5px 5px 5px 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .search-box input {
        border: none;
        padding: 12px 0;
        font-size: 0.95rem;
        width: 100%;
    }
    
    .search-box input:focus {
        outline: none;
    }
    
    .search-box button {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        border: none;
        padding: 10px 25px;
        border-radius: 50px;
        color: white;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .search-box button:hover {
        transform: scale(1.05);
    }
    
    /* Filter Chips */
    .filter-chip {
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
    
    .filter-chip:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
    
    .filter-chip.active {
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        color: white;
    }
    
    .filter-chip.active i {
        color: white !important;
    }
    
    /* Materi Card Premium */
    .materi-card-premium {
        background: white;
        border-radius: 24px;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        height: 100%;
        cursor: pointer;
        position: relative;
    }
    
    .materi-card-premium:hover {
        transform: translateY(-12px);
        box-shadow: 0 25px 50px rgba(0,0,0,0.15);
    }
    
    .card-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        z-index: 10;
    }
    
    .card-badge span {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
        backdrop-filter: blur(10px);
    }
    
    .card-image {
        height: 160px;
        background-size: cover;
        background-position: center;
        position: relative;
        overflow: hidden;
    }
    
    .card-image::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 50%;
        background: linear-gradient(to top, rgba(0,0,0,0.6), transparent);
    }
    
    .card-icon {
        position: absolute;
        bottom: -25px;
        left: 20px;
        width: 55px;
        height: 55px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        color: white;
        z-index: 10;
        box-shadow: 0 10px 20px rgba(0,0,0,0.2);
    }
    
    .card-content {
        padding: 30px 20px 20px;
    }
    
    .card-title {
        font-weight: 800;
        font-size: 1.1rem;
        line-height: 1.4;
        margin-bottom: 10px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .card-excerpt {
        color: #6c757d;
        font-size: 0.8rem;
        line-height: 1.5;
        margin-bottom: 15px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .card-footer-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 15px;
        border-top: 1px solid #f0f0f0;
        margin-top: 10px;
    }
    
    .read-more {
        color: #ff6b35;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s;
    }
    
    .read-more:hover {
        transform: translateX(5px);
        display: inline-block;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 30px;
    }
    
    /* Modal Premium */
    .modal-premium .modal-content {
        border-radius: 30px;
        overflow: hidden;
        border: none;
    }
    
    .modal-premium .modal-header {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        border: none;
        padding: 25px 30px;
    }
    
    .modal-premium .modal-body {
        padding: 30px;
        max-height: 60vh;
        overflow-y: auto;
    }
    
    .modal-premium .modal-footer {
        padding: 20px 30px;
        background: #f8f9fa;
        border-top: 1px solid #f0f0f0;
    }
    
    .video-wrapper {
        position: relative;
        padding-bottom: 56.25%;
        height: 0;
        border-radius: 20px;
        overflow: hidden;
        margin-bottom: 20px;
    }
    
    .video-wrapper iframe {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }
    
    .infografis-img {
        width: 100%;
        border-radius: 20px;
        cursor: pointer;
        transition: transform 0.3s;
    }
    
    .infografis-img:hover {
        transform: scale(1.02);
    }
    
    .content-text {
        line-height: 1.8;
        font-size: 0.95rem;
    }
    
    .content-text p {
        margin-bottom: 1rem;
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
        .hero-materi {
            padding: 20px;
            text-align: center;
        }
        
        .search-box {
            margin-top: 15px;
            padding: 3px 3px 3px 15px;
        }
        
        .search-box button {
            padding: 8px 18px;
            font-size: 0.85rem;
        }
        
        .filter-chip {
            padding: 6px 15px;
            font-size: 0.8rem;
        }
        
        .card-image {
            height: 130px;
        }
        
        .card-icon {
            width: 45px;
            height: 45px;
            font-size: 1.3rem;
            bottom: -20px;
        }
        
        .card-content {
            padding: 25px 15px 15px;
        }
        
        .modal-premium .modal-header {
            padding: 20px;
        }
        
        .modal-premium .modal-body {
            padding: 20px;
        }
    }
    
    @media (max-width: 480px) {
        .filter-chip {
            padding: 5px 12px;
            font-size: 0.75rem;
        }
        
        .card-title {
            font-size: 0.95rem;
        }
    }
    
    /* Loading Skeleton */
    .skeleton-card {
        background: white;
        border-radius: 24px;
        padding: 20px;
        height: 300px;
    }
    
    /* Scrollbar */
    ::-webkit-scrollbar {
        width: 6px;
    }
    
    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    
    ::-webkit-scrollbar-thumb {
        background: #ff6b35;
        border-radius: 10px;
    }
</style>

<!-- Hero Section -->
<div class="hero-materi animate-card" style="animation-delay: 0s;">
    <div class="row align-items-center">
        <div class="col-lg-7 mb-3 mb-lg-0">
            <div class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 mb-3 d-inline-block">
                <i class="fas fa-graduation-cap me-1"></i> Koleksi Materi
            </div>
            <h2 class="text-white mb-2">📚 Perpustakaan K3 TBSM</h2>
            <p class="text-white opacity-75 mb-0">Pelajari berbagai materi Keselamatan & Kesehatan Kerja khusus bengkel sepeda motor. Lengkap dengan teori, video tutorial, dan infografis interaktif.</p>
        </div>
        <div class="col-lg-5">
            <div class="search-box">
                <div class="d-flex align-items-center">
                    <i class="fas fa-search text-muted me-2"></i>
                    <input type="text" id="searchInput" class="flex-grow-1" placeholder="Cari materi K3...">
                    <button onclick="searchMateri()"><i class="fas fa-search"></i> Cari</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistik & Filter -->
<div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
    <div>
        <h5 class="fw-bold mb-1">
            <i class="fas fa-grid-2 me-2" style="color: #ff6b35;"></i> 
            Semua Materi
        </h5>
        <p class="text-muted small mb-0"><?php echo $total_materi; ?> materi tersedia untuk kamu pelajari</p>
    </div>
    <div class="mt-2 mt-sm-0">
        <div class="d-flex gap-2 flex-wrap">
            <div class="filter-chip active" data-filter="all" onclick="filterMateri('all')">
                <i class="fas fa-layer-group"></i> Semua
                <span class="ms-1 bg-white bg-opacity-25 rounded-pill px-2 py-0 small"><?php echo $total_materi; ?></span>
            </div>
            <div class="filter-chip" data-filter="teori" onclick="filterMateri('teori')">
                <i class="fas fa-book-open"></i> Teori
                <span class="ms-1 bg-white bg-opacity-25 rounded-pill px-2 py-0 small"><?php echo $teori_total; ?></span>
            </div>
            <div class="filter-chip" data-filter="video" onclick="filterMateri('video')">
                <i class="fas fa-play-circle"></i> Video
                <span class="ms-1 bg-white bg-opacity-25 rounded-pill px-2 py-0 small"><?php echo $video_total; ?></span>
            </div>
            <div class="filter-chip" data-filter="infografis" onclick="filterMateri('infografis')">
                <i class="fas fa-chart-simple"></i> Infografis
                <span class="ms-1 bg-white bg-opacity-25 rounded-pill px-2 py-0 small"><?php echo $infografis_total; ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Materi Grid -->
<div class="row g-4" id="materiGrid">
    <?php if($total_materi > 0): ?>
        <?php 
        $colors = ['#ff6b35', '#2196f3', '#4caf50', '#9c27b0', '#ff9800', '#e91e63', '#00bcd4', '#795548'];
        $counter = 0;
        while($materi = mysqli_fetch_assoc($materi_query)): 
            $jenis = $materi['jenis'];
            $color = $jenis_materi[$jenis]['color'];
            $bg = $jenis_materi[$jenis]['bg'];
            $icon = $jenis_materi[$jenis]['icon'];
            $label = $jenis_materi[$jenis]['label'];
            $light_bg = $jenis_materi[$jenis]['light_bg'];
            $bg_color = $colors[$counter % count($colors)];
            $konten_preview = strip_tags($materi['konten']);
            $konten_preview = strlen($konten_preview) > 100 ? substr($konten_preview, 0, 100) . '...' : $konten_preview;
        ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 materi-grid-item" data-jenis="<?php echo $jenis; ?>" data-title="<?php echo strtolower($materi['judul']); ?>" data-konten="<?php echo strtolower($konten_preview); ?>">
            <div class="materi-card-premium animate-card" style="animation-delay: <?php echo $counter * 0.05; ?>s;" onclick='openMateri(<?php echo json_encode($materi); ?>, "<?php echo $jenis; ?>")'>
                <div class="card-badge">
                    <span style="background: <?php echo $bg; ?>; color: white;">
                        <i class="<?php echo $icon; ?> me-1"></i> <?php echo $label; ?>
                    </span>
                </div>
                <div class="card-image" style="background: linear-gradient(135deg, <?php echo $color; ?>20, <?php echo $color; ?>40);">
                    <div class="card-icon" style="background: <?php echo $bg; ?>;">
                        <i class="<?php echo $icon; ?>"></i>
                    </div>
                </div>
                <div class="card-content">
                    <h5 class="card-title"><?php echo htmlspecialchars($materi['judul']); ?></h5>
                    <p class="card-excerpt"><?php echo $konten_preview; ?></p>
                    <div class="card-footer-card">
                        <span class="read-more">
                            Baca Selengkapnya <i class="fas fa-arrow-right ms-1"></i>
                        </span>
                        <i class="fas fa-bookmark text-muted opacity-50"></i>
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
                <i class="fas fa-book-open fa-4x text-muted opacity-25 mb-3"></i>
                <h5 class="text-muted">Belum Ada Materi</h5>
                <p class="small text-muted">Materi pembelajaran akan segera ditambahkan oleh guru.<br>Silakan cek kembali nanti.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Empty Search Result -->
<div id="emptySearch" class="empty-state" style="display: none;">
    <i class="fas fa-search fa-4x text-muted opacity-25 mb-3"></i>
    <h5 class="text-muted">Materi Tidak Ditemukan</h5>
    <p class="small text-muted">Maaf, materi yang Anda cari tidak tersedia.<br>Coba gunakan kata kunci lain.</p>
</div>

<!-- Modal Detail Materi Premium -->
<div class="modal fade modal-premium" id="materiModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2" id="modalIconBadge"></div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Memuat materi...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Tutup
                </button>
                <button type="button" class="btn rounded-pill px-4" id="markReadBtn" style="background: linear-gradient(135deg, #ff6b35, #ff4757); color: white;">
                    <i class="fas fa-check-circle me-2"></i>Tandai Sudah Dibaca
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentMateriId = null;
    
    // Filter materi
    function filterMateri(filter) {
        const items = document.querySelectorAll('.materi-grid-item');
        const chips = document.querySelectorAll('.filter-chip');
        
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
    }
    
    // Search materi
    function searchMateri() {
        const keyword = document.getElementById('searchInput').value.toLowerCase();
        const items = document.querySelectorAll('.materi-grid-item');
        const emptySearch = document.getElementById('emptySearch');
        let hasResult = false;
        
        items.forEach(item => {
            const title = item.dataset.title;
            const konten = item.dataset.konten;
            
            if(title.includes(keyword) || konten.includes(keyword)) {
                item.style.display = '';
                hasResult = true;
            } else {
                item.style.display = 'none';
            }
        });
        
        emptySearch.style.display = hasResult ? 'none' : 'block';
    }
    
    // Search on enter
    document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
        if(e.key === 'Enter') searchMateri();
    });
    
    // Open modal materi
    function openMateri(materi, jenis) {
        currentMateriId = materi.id;
        const modal = new bootstrap.Modal(document.getElementById('materiModal'));
        
        const jenisConfig = {
            'teori': { icon: 'fa-book-open', label: 'Materi Teori', color: '#ff6b35' },
            'video': { icon: 'fa-play-circle', label: 'Video Tutorial', color: '#2196f3' },
            'infografis': { icon: 'fa-chart-simple', label: 'Infografis', color: '#4caf50' }
        };
        
        const config = jenisConfig[jenis];
        
        // Update header
        document.getElementById('modalIconBadge').innerHTML = `
            <div class="rounded-circle p-2" style="background: ${config.color}20;">
                <i class="fas ${config.icon}" style="color: ${config.color};"></i>
            </div>
            <div>
                <h5 class="modal-title fw-bold mb-0">${materi.judul}</h5>
                <small class="opacity-75">${config.label} • K3 TBSM</small>
            </div>
        `;
        
        // Generate body content
        let bodyHtml = '';
        
        if(jenis === 'video' && materi.url_media) {
            let videoId = '';
            if(materi.url_media.includes('youtu.be')) {
                videoId = materi.url_media.split('youtu.be/')[1]?.split('?')[0];
            } else if(materi.url_media.includes('youtube.com')) {
                videoId = materi.url_media.split('v=')[1]?.split('&')[0];
            }
            
            if(videoId) {
                bodyHtml = `
                    <div class="video-wrapper">
                        <iframe src="https://www.youtube.com/embed/${videoId}" frameborder="0" allowfullscreen></iframe>
                    </div>
                    <div class="content-text">
                        ${materi.konten.replace(/\n/g, '<br>')}
                    </div>
                `;
            } else {
                bodyHtml = `<div class="content-text">${materi.konten.replace(/\n/g, '<br>')}</div>`;
            }
        } else if(jenis === 'infografis' && materi.url_media) {
            bodyHtml = `
                <div class="text-center mb-4">
                    <img src="../uploads/infografis/${materi.url_media}" class="infografis-img" alt="${materi.judul}" onerror="this.src='https://placehold.co/800x500/f0f0f0/ff6b35?text=Infografis+${encodeURIComponent(materi.judul)}'">
                </div>
                <div class="content-text">
                    ${materi.konten.replace(/\n/g, '<br>')}
                </div>
            `;
        } else {
            bodyHtml = `
                <div class="bg-light p-4 rounded-3 mb-4">
                    <i class="fas fa-quote-left text-muted opacity-50 me-2"></i>
                    <span class="small text-muted">Materi K3 Bengkel Sepeda Motor - Jurusan TBSM</span>
                </div>
                <div class="content-text">
                    ${materi.konten.replace(/\n/g, '<br>')}
                </div>
            `;
        }
        
        document.getElementById('modalBody').innerHTML = bodyHtml;
        modal.show();
    }
    
    // Mark as read
    document.getElementById('markReadBtn')?.addEventListener('click', function() {
        let readMateri = JSON.parse(localStorage.getItem('k3_read_materi') || '[]');
        if(!readMateri.includes(currentMateriId)) {
            readMateri.push(currentMateriId);
            localStorage.setItem('k3_read_materi', JSON.stringify(readMateri));
            
            // Show toast notification
            const toastHtml = `
                <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1055">
                    <div class="toast align-items-center text-white bg-success border-0" role="alert">
                        <div class="d-flex">
                            <div class="toast-body">
                                <i class="fas fa-check-circle me-2"></i> Materi ditandai sudah dibaca!
                            </div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                        </div>
                    </div>
                </div>
            `;
            document.body.insertAdjacentHTML('beforeend', toastHtml);
            const toastEl = document.querySelector('.toast');
            const toast = new bootstrap.Toast(toastEl, { autohide: true, delay: 2000 });
            toast.show();
            toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
        } else {
            alert('📖 Materi ini sudah pernah Anda baca sebelumnya!');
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