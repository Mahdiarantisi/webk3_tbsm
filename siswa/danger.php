<?php
include '../config/database.php';
$title = 'Identifikasi Bahaya';
$page_title = 'Identifikasi Bahaya di Bengkel';
include '../includes/sidebar_siswa.php';

// Ambil data titik bahaya dari database (ambil 3 saja)
$bahaya_query = mysqli_query($conn, "SELECT * FROM identifikasi_bahaya LIMIT 3");
$total_bahaya = mysqli_num_rows($bahaya_query);
?>

<style>
    .hero-bahaya {
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        border-radius: 28px;
        padding: 35px;
        margin-bottom: 35px;
        position: relative;
        overflow: hidden;
    }
    .hero-bahaya::before {
        content: '';
        position: absolute;
        top: -30%;
        right: -10%;
        width: 60%;
        height: 160%;
        background: radial-gradient(circle, rgba(255,107,53,0.15) 0%, transparent 70%);
        pointer-events: none;
    }
    .hero-bahaya h2 { font-size: clamp(1.5rem, 5vw, 2rem); font-weight: 800; }
    
    .score-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        margin-bottom: 25px;
    }
    .score-circle {
        width: 120px;
        height: 120px;
        margin: 0 auto 15px;
        position: relative;
    }
    .score-number {
        font-size: 2rem;
        font-weight: 800;
        background: linear-gradient(135deg, #ff6b35, #ff4757);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }
    
    .workshop-container {
        background: linear-gradient(135deg, #2c3e50, #1a1a2e);
        border-radius: 28px;
        padding: 20px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(0,0,0,0.2);
    }
    .workshop-image {
        position: relative;
        width: 100%;
        border-radius: 20px;
        overflow: hidden;
        background: #e8e4e0;
    }
    .workshop-image svg {
        width: 100%;
        height: auto;
        display: block;
        background: #e8e4e0;
        border-radius: 20px;
    }
    
    /* Area klik untuk objek bahaya */
    .clickable-area {
        cursor: pointer;
        transition: all 0.2s;
    }
    .clickable-area:hover {
        filter: brightness(0.9);
        cursor: pointer;
    }
    .clickable-area.found {
        opacity: 0.6;
        filter: grayscale(0.3);
    }
    
    .hazard-list {
        background: white;
        border-radius: 24px;
        padding: 20px;
        height: 100%;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    }
    .hazard-item {
        padding: 12px;
        border-radius: 16px;
        transition: all 0.3s;
        cursor: pointer;
        margin-bottom: 12px;
        background: #f8f9fa;
        border: 2px solid transparent;
    }
    .hazard-item:hover { transform: translateX(5px); background: #fff3e0; }
    .hazard-item.found {
        background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
        border-left: 4px solid #4caf50;
    }
    .hazard-icon {
        width: 45px;
        height: 45px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }
    .status-badge {
        font-size: 0.7rem;
        padding: 4px 12px;
        border-radius: 20px;
        font-weight: 600;
    }
    .status-found { background: #4caf50; color: white; }
    .status-pending { background: #ff9800; color: white; }
    
    .btn-reset {
        background: #6c757d;
        border: none;
        padding: 10px 20px;
        border-radius: 50px;
        color: white;
        font-weight: 600;
        transition: all 0.3s;
        width: 100%;
    }
    .btn-reset:hover { background: #5a6268; transform: translateY(-2px); }
    
    .modal-bahaya .modal-content { border-radius: 28px; overflow: hidden; border: none; }
    .modal-bahaya .modal-header { background: linear-gradient(135deg, #ff6b35, #ff4757); color: white; border: none; padding: 20px 25px; }
    .solution-box { background: #e8f5e9; border-left: 4px solid #4caf50; padding: 15px; border-radius: 16px; margin-top: 15px; }
    
    .celebration-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.85);
        z-index: 1050;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: fadeIn 0.5s;
    }
    .celebration-card {
        background: white;
        border-radius: 32px;
        padding: 40px;
        text-align: center;
        max-width: 400px;
        animation: bounceIn 0.5s;
    }
    @keyframes bounceIn {
        0% { transform: scale(0.3); opacity: 0; }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); opacity: 1; }
    }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    
    .toast-notification {
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: white;
        border-radius: 16px;
        padding: 12px 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        display: flex;
        align-items: center;
        gap: 12px;
        z-index: 1060;
        animation: slideInRight 0.3s;
    }
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    .fade-in-up { animation: fadeInUp 0.6s ease-out forwards; }
    
    .tooltip-bahaya {
        position: fixed;
        background: #ff6b35;
        color: white;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: bold;
        white-space: nowrap;
        z-index: 150;
        pointer-events: none;
        animation: fadeInUp 0.3s;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    
    @media (max-width: 768px) {
        .hero-bahaya { padding: 25px; text-align: center; }
        .hazard-item { padding: 10px; }
        .hazard-icon { width: 35px !important; height: 35px !important; font-size: 1rem !important; }
        .workshop-container { padding: 10px; }
        .tooltip-bahaya { font-size: 0.6rem; padding: 3px 8px; }
    }
</style>

<!-- Hero Section -->
<div class="hero-bahaya fade-in-up" style="animation-delay: 0s;">
    <div class="row align-items-center">
        <div class="col-lg-8 mb-3 mb-lg-0">
            <div class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 mb-3 d-inline-block">
                <i class="fas fa-exclamation-triangle me-1"></i> Simulasi Interaktif
            </div>
            <h2 class="text-white mb-2">🔍 Identifikasi Bahaya di Bengkel</h2>
            <p class="text-white opacity-75 mb-0">Klik langsung pada area berbahaya di gambar bengkel! Identifikasi potensi bahaya dengan mengklik objek yang sesuai dengan daftar di samping.</p>
        </div>
        <div class="col-lg-4">
            <div class="score-card">
                <div class="score-circle">
                    <svg width="100" height="100" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#e0e0e0" stroke-width="8"/>
                        <circle id="progressCircle" cx="50" cy="50" r="45" fill="none" stroke="url(#gradient)" stroke-width="8" stroke-dasharray="282.74" stroke-dashoffset="282.74" stroke-linecap="round" transform="rotate(-90 50 50)"/>
                        <defs><linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" style="stop-color:#ff6b35"/><stop offset="100%" style="stop-color:#ff4757"/></linearGradient></defs>
                    </svg>
                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                        <div class="score-number" id="scorePercent">0</div>
                        <small class="text-muted">%</small>
                    </div>
                </div>
                <div class="mt-2">
                    <h3 class="mb-0"><span id="foundCount">0</span>/<span id="totalCount"><?php echo $total_bahaya; ?></span></h3>
                    <small class="text-muted">Bahaya Ditemukan</small>
                </div>
                <button class="btn-reset mt-3" onclick="resetGame()">
                    <i class="fas fa-undo-alt me-2"></i>Reset Progress
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 fade-in-up" style="animation-delay: 0.1s;">
    <div class="col-lg-8">
        <div class="workshop-container">
            <div class="workshop-image" id="workshopImage" style="position: relative;">
                <svg viewBox="0 0 800 550" style="width: 100%; height: auto; background: #e8e4e0; border-radius: 20px;">
                    <!-- Background -->
                    <rect width="800" height="550" fill="#d4c9b8" rx="15"/>
                    
                    <!-- Lantai -->
                    <rect x="0" y="380" width="800" height="170" fill="#8d7b68"/>
                    <rect x="0" y="380" width="800" height="8" fill="#6d5b48"/>
                    <line x1="0" y1="420" x2="800" y2="420" stroke="#7a6a58" stroke-width="2" stroke-dasharray="10,5"/>
                    <line x1="0" y1="460" x2="800" y2="460" stroke="#7a6a58" stroke-width="2" stroke-dasharray="10,5"/>
                    <line x1="0" y1="500" x2="800" y2="500" stroke="#7a6a58" stroke-width="2" stroke-dasharray="10,5"/>
                    
                    <!-- Dinding -->
                    <rect x="0" y="0" width="800" height="380" fill="#e8e4e0"/>
                    <rect x="0" y="0" width="800" height="50" fill="#c5b89a"/>
                    
                    <!-- Jendela -->
                    <rect x="580" y="80" width="120" height="100" fill="#a8c8e8" rx="5" stroke="#8b7d6b" stroke-width="4"/>
                    <line x1="640" y1="80" x2="640" y2="180" stroke="#8b7d6b" stroke-width="3"/>
                    <line x1="580" y1="130" x2="700" y2="130" stroke="#8b7d6b" stroke-width="3"/>
                    
                    <!-- Rak Alat -->
                    <rect x="30" y="100" width="130" height="220" fill="#a0522d" rx="8"/>
                    <rect x="35" y="105" width="120" height="8" fill="#6d3b1a"/>
                    <rect x="35" y="145" width="120" height="8" fill="#6d3b1a"/>
                    <rect x="35" y="185" width="120" height="8" fill="#6d3b1a"/>
                    <rect x="35" y="225" width="120" height="8" fill="#6d3b1a"/>
                    <rect x="35" y="265" width="120" height="8" fill="#6d3b1a"/>
                    
                    <!-- Meja Kerja -->
                    <rect x="180" y="340" width="200" height="15" fill="#a0522d" rx="3"/>
                    <rect x="190" y="355" width="15" height="35" fill="#8b6936"/>
                    <rect x="355" y="355" width="15" height="35" fill="#8b6936"/>
                    
                    <!-- Motor di atas meja -->
                    <rect x="220" y="280" width="120" height="60" fill="#ff4444" rx="8"/>
                    <rect x="230" y="270" width="80" height="15" fill="#333" rx="5"/>
                    <rect x="260" y="275" width="40" height="10" fill="#2a2a2a" rx="3"/>
                    <circle cx="240" cy="340" r="25" fill="#333"/>
                    <circle cx="320" cy="340" r="25" fill="#333"/>
                    
                    <!-- OBJEK BAHAYA 1: Kabel Busi Terbuka -->
                    <g class="clickable-area" data-hazard="1" data-name="Kabel Busi Terbuka / Korsleting">
                        <path d="M 280 340 L 280 370 L 295 395" stroke="#ff4757" stroke-width="6" fill="none" stroke-linecap="round"/>
                        <path d="M 280 340 L 280 370 L 295 395" stroke="#ffaa00" stroke-width="2" fill="none" stroke-dasharray="4,4"/>
                        <circle cx="295" cy="395" r="14" fill="#ff4757" stroke="#fff" stroke-width="2"/>
                        <text x="260" y="425" font-size="10" fill="#d32f2f" font-weight="bold">⚠️ KABEL BUSI TERBUKA</text>
                    </g>
                    
                    <!-- OBJEK BAHAYA 2: Oli Tumpah -->
                    <g class="clickable-area" data-hazard="2" data-name="Oli Tumpah di Lantai">
                        <ellipse cx="560" cy="430" rx="55" ry="28" fill="#ff9800" opacity="0.85"/>
                        <ellipse cx="555" cy="425" rx="35" ry="18" fill="#ffcc80" opacity="0.7"/>
                        <text x="530" y="440" font-size="11" fill="#fff" font-weight="bold">💧 OLI TUMPAH</text>
                        <text x="525" y="465" font-size="9" fill="#d32f2f" font-weight="bold">⚠️ Lantai Licin</text>
                    </g>
                    
                    <!-- OBJEK BAHAYA 3: Alat Berserakan -->
                    <g class="clickable-area" data-hazard="3" data-name="Alat Bengkel Berserakan">
                        <rect x="615" y="405" width="16" height="48" fill="#888" transform="rotate(25 623 429)" rx="3"/>
                        <rect x="642" y="410" width="12" height="40" fill="#777" transform="rotate(-15 648 430)" rx="3"/>
                        <rect x="660" y="400" width="22" height="14" fill="#999" rx="3"/>
                        <rect x="620" y="450" width="45" height="8" fill="#888" rx="2"/>
                        <text x="605" y="480" font-size="9" fill="#d32f2f" font-weight="bold">⚠️ ALAT BERSERAKAN</text>
                    </g>
                    
                    <!-- Poster K3 -->
                    <rect x="380" y="60" width="80" height="60" fill="#fff" rx="3" stroke="#333" stroke-width="2"/>
                    <text x="395" y="80" font-size="8" fill="#ff6b35" font-weight="bold">SAFETY</text>
                    <text x="395" y="95" font-size="8" fill="#ff6b35" font-weight="bold">FIRST</text>
                    <text x="395" y="110" font-size="7" fill="#333">Zero Accident</text>
                    
                    <!-- Lampu -->
                    <rect x="390" y="15" width="20" height="15" fill="#ffcc00" rx="5"/>
                    <text x="395" y="28" font-size="9" fill="#fff">💡</text>
                </svg>
            </div>
            <div class="text-center mt-3">
                <small class="text-muted"><i class="fas fa-mouse-pointer me-1"></i> Klik langsung pada area berbahaya di gambar bengkel! (area dengan bingkai merah)</small>
            </div>
        </div>
    </div>
    
    <!-- Hazard List Panel -->
    <div class="col-lg-4">
        <div class="hazard-list fade-in-up" style="animation-delay: 0.2s;">
            <h6 class="fw-bold mb-3"><i class="fas fa-list me-2" style="color: #ff6b35;"></i>Daftar Potensi Bahaya</h6>
            <p class="small text-muted mb-3">Klik pada area yang sesuai di gambar untuk mengidentifikasi bahaya berikut:</p>
            <div id="hazardListContainer">
                <div class="hazard-item" data-id="1" data-name="Kabel Busi Terbuka / Korsleting" data-desc="Kabel busi yang terbuka atau kabel listrik yang terkelupas isolasinya menimbulkan risiko sengatan listrik (tersetrum) dan korsleting. Percikan api dari korsleting dapat memicu kebakaran jika ada bahan mudah terbakar seperti bensin, oli, atau kain lap." data-solution="Segera lapisi kabel yang terbuka dengan isolasi listrik. Jika kerusakan parah, ganti kabel baru. Matikan aliran listrik sebelum melakukan perbaikan. Atur kabel dengan rapi dan jauh dari area kerja. Gunakan sarung tangan isolasi saat bekerja dengan listrik. Sediakan APAR di area bengkel.">
                    <div class="d-flex align-items-center gap-3">
                        <div class="hazard-icon" style="background: rgba(255,71,87,0.1); color: #ff4757;"><span class="fw-bold">1</span></div>
                        <div class="flex-grow-1"><div class="fw-semibold small">Kabel Busi Terbuka / Korsleting</div><div class="text-muted small">Kabel busi terbuka dapat menyebabkan korsleting...</div></div>
                        <div><span class="status-badge status-pending" id="statusBadge_1"><i class="fas fa-clock me-1"></i>Belum</span></div>
                    </div>
                </div>
                <div class="hazard-item" data-id="2" data-name="Oli Tumpah di Lantai" data-desc="Oli bekas yang tumpah di lantai bengkel menyebabkan permukaan licin dan sangat berbahaya. Berisiko menyebabkan teknisi terpeleset, jatuh, dan mengalami cedera seperti patah tulang atau luka serius. Selain itu, oli tumpah juga mencemari lingkungan." data-solution="Segera bersihkan tumpahan oli dengan pasir atau kain lap khusus. Pasang rambu peringatan 'Lantai Licin' di area tersebut. Gunakan sarung tangan saat membersihkan. Buang kain bekas oli ke tempat limbah B3. Pastikan area kering sebelum melanjutkan pekerjaan.">
                    <div class="d-flex align-items-center gap-3">
                        <div class="hazard-icon" style="background: rgba(255,71,87,0.1); color: #ff4757;"><span class="fw-bold">2</span></div>
                        <div class="flex-grow-1"><div class="fw-semibold small">Oli Tumpah di Lantai</div><div class="text-muted small">Oli tumpah membuat lantai licin dan berbahaya...</div></div>
                        <div><span class="status-badge status-pending" id="statusBadge_2"><i class="fas fa-clock me-1"></i>Belum</span></div>
                    </div>
                </div>
                <div class="hazard-item" data-id="3" data-name="Alat Bengkel Berserakan" data-desc="Kunci, obeng, tang, dan alat lain yang diletakkan sembarangan di lantai atau meja kerja menimbulkan bahaya tersandung, tertusuk, atau terpeleset. Alat tajam bisa menyebabkan luka serius. Alat yang berserakan juga memperlambat pekerjaan." data-solution="Gunakan tool box atau papan alat (tool board) untuk menyimpan semua peralatan. Kembalikan alat ke tempatnya setelah digunakan. Bersihkan area kerja sebelum dan sesudah praktik. Lakukan 5S (Seiri, Seiton, Seiso, Seiketsu, Shitsuke) di bengkel. Pastikan lantai selalu bersih dari alat.">
                    <div class="d-flex align-items-center gap-3">
                        <div class="hazard-icon" style="background: rgba(255,71,87,0.1); color: #ff4757;"><span class="fw-bold">3</span></div>
                        <div class="flex-grow-1"><div class="fw-semibold small">Alat Bengkel Berserakan</div><div class="text-muted small">Alat berserakan dapat menyebabkan tersandung...</div></div>
                        <div><span class="status-badge status-pending" id="statusBadge_3"><i class="fas fa-clock me-1"></i>Belum</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Bahaya -->
<div class="modal fade modal-bahaya" id="hazardModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-exclamation-triangle fa-lg"></i>
                    <h5 class="modal-title fw-bold" id="modalTitle"></h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="fw-bold">📝 Deskripsi Bahaya:</label>
                    <p class="text-muted" id="modalDesc"></p>
                </div>
                <div class="solution-box">
                    <i class="fas fa-tools me-2" style="color: #4caf50;"></i>
                    <strong>🛡️ Solusi K3:</strong>
                    <p id="modalSolution" class="mt-2 mb-0"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Tutup
                </button>
                <button type="button" class="btn rounded-pill px-4" id="markFoundBtn" style="background: linear-gradient(135deg, #ff6b35, #ff4757); color: white;">
                    <i class="fas fa-check-circle me-2"></i>Tandai Ditemukan
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1"></script>
<script>
    let foundHazards = JSON.parse(localStorage.getItem('found_hazards') || '[]');
    let currentHazardId = null;
    let totalHazards = 3;
    let currentModalHazard = null;
    
    // Data bahaya lengkap
    const hazardDetails = {
        1: {
            name: 'Kabel Busi Terbuka / Korsleting',
            desc: 'Kabel busi yang terbuka atau kabel listrik yang terkelupas isolasinya menimbulkan risiko sengatan listrik (tersetrum) dan korsleting. Percikan api dari korsleting dapat memicu kebakaran jika ada bahan mudah terbakar seperti bensin, oli, atau kain lap.',
            solution: 'Segera lapisi kabel yang terbuka dengan isolasi listrik. Jika kerusakan parah, ganti kabel baru. Matikan aliran listrik sebelum melakukan perbaikan. Atur kabel dengan rapi dan jauh dari area kerja. Gunakan sarung tangan isolasi saat bekerja dengan listrik. Sediakan APAR di area bengkel.'
        },
        2: {
            name: 'Oli Tumpah di Lantai',
            desc: 'Oli bekas yang tumpah di lantai bengkel menyebabkan permukaan licin dan sangat berbahaya. Berisiko menyebabkan teknisi terpeleset, jatuh, dan mengalami cedera seperti patah tulang atau luka serius. Selain itu, oli tumpah juga mencemari lingkungan.',
            solution: 'Segera bersihkan tumpahan oli dengan pasir atau kain lap khusus. Pasang rambu peringatan "Lantai Licin" di area tersebut. Gunakan sarung tangan saat membersihkan. Buang kain bekas oli ke tempat limbah B3. Pastikan area kering sebelum melanjutkan pekerjaan.'
        },
        3: {
            name: 'Alat Bengkel Berserakan',
            desc: 'Kunci, obeng, tang, dan alat lain yang diletakkan sembarangan di lantai atau meja kerja menimbulkan bahaya tersandung, tertusuk, atau terpeleset. Alat tajam bisa menyebabkan luka serius. Alat yang berserakan juga memperlambat pekerjaan.',
            solution: 'Gunakan tool box atau papan alat (tool board) untuk menyimpan semua peralatan. Kembalikan alat ke tempatnya setelah digunakan. Bersihkan area kerja sebelum dan sesudah praktik. Lakukan 5S (Seiri, Seiton, Seiso, Seiketsu, Shitsuke) di bengkel. Pastikan lantai selalu bersih dari alat.'
        }
    };
    
    function updateUI() {
        const foundCount = foundHazards.length;
        const percent = totalHazards > 0 ? Math.round((foundCount / totalHazards) * 100) : 0;
        
        document.getElementById('foundCount').innerText = foundCount;
        document.getElementById('scorePercent').innerText = percent;
        
        const circumference = 282.74;
        const offset = circumference - (percent / 100) * circumference;
        const circle = document.getElementById('progressCircle');
        if(circle) circle.style.strokeDashoffset = offset;
        
        // Update area klik yang sudah ditemukan
        document.querySelectorAll('.clickable-area').forEach(area => {
            const hazardId = parseInt(area.getAttribute('data-hazard'));
            if(foundHazards.includes(hazardId)) {
                area.classList.add('found');
            } else {
                area.classList.remove('found');
            }
        });
        
        // Update daftar bahaya
        for(let i = 1; i <= 3; i++) {
            const badge = document.getElementById(`statusBadge_${i}`);
            if(foundHazards.includes(i)) {
                if(badge) { 
                    badge.innerHTML = '<i class="fas fa-check-circle me-1"></i>Ditemukan'; 
                    badge.className = 'status-badge status-found';
                }
                // Tambahkan class found ke hazard item
                const items = document.querySelectorAll('.hazard-item');
                items.forEach(item => {
                    if(parseInt(item.dataset.id) === i) {
                        item.classList.add('found');
                    }
                });
            } else {
                if(badge) { 
                    badge.innerHTML = '<i class="fas fa-clock me-1"></i>Belum'; 
                    badge.className = 'status-badge status-pending';
                }
            }
        }
        
        if(foundCount === totalHazards && totalHazards > 0 && !localStorage.getItem('celebration_shown')) {
            showCelebration();
            localStorage.setItem('celebration_shown', 'true');
        }
    }
    
    function markHazardFound(id) {
        if(!foundHazards.includes(id)) {
            foundHazards.push(id);
            localStorage.setItem('found_hazards', JSON.stringify(foundHazards));
            updateUI();
            showToast('✅ Bagus! Bahaya berhasil diidentifikasi!', 'success');
            return true;
        }
        return false;
    }
    
    function resetGame() {
        if(confirm('⚠️ Yakin ingin mereset semua progres? Kamu harus mengidentifikasi ulang semua bahaya.')) {
            foundHazards = [];
            localStorage.removeItem('found_hazards');
            localStorage.removeItem('celebration_shown');
            updateUI();
            showToast('🔄 Progres berhasil direset!', 'info');
        }
    }
    
    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        const icon = type === 'success' ? '✅' : (type === 'info' ? 'ℹ️' : '⚠️');
        toast.innerHTML = `<div class="rounded-circle p-1" style="background: ${type === 'success' ? '#4caf50' : '#2196f3'}20;"><span style="font-size:1.2rem;">${icon}</span></div><span>${message}</span>`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }
    
    function showCelebration() {
        const overlay = document.createElement('div');
        overlay.className = 'celebration-overlay';
        overlay.innerHTML = `
            <div class="celebration-card">
                <i class="fas fa-trophy" style="font-size: 4rem; color: #ffd700;"></i>
                <h3 class="mt-3 fw-bold" style="background: linear-gradient(135deg, #ff6b35, #ff4757); -webkit-background-clip: text; background-clip: text; color: transparent;">Selamat! 🎉</h3>
                <p class="text-muted">Kamu berhasil mengidentifikasi semua<br><strong>${totalHazards} titik bahaya</strong> di bengkel!</p>
                <p class="small text-success">✨ Kamu sekarang lebih peka terhadap risiko K3 ✨</p>
                <button class="btn rounded-pill px-4 mt-2" onclick="this.closest('.celebration-overlay').remove()" style="background: linear-gradient(135deg, #ff6b35, #ff4757); color: white;">
                    <i class="fas fa-check me-2"></i>Lanjut Belajar
                </button>
            </div>
        `;
        document.body.appendChild(overlay);
        
        canvasConfetti({ particleCount: 150, spread: 70, origin: { y: 0.6 } });
        canvasConfetti({ particleCount: 80, spread: 100, origin: { y: 0.7, x: 0.2 }, startVelocity: 25 });
        canvasConfetti({ particleCount: 80, spread: 100, origin: { y: 0.7, x: 0.8 }, startVelocity: 25 });
    }
    
    function showTooltip(event, text) {
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip-bahaya';
        tooltip.innerText = text;
        tooltip.style.left = (event.pageX + 15) + 'px';
        tooltip.style.top = (event.pageY - 30) + 'px';
        document.body.appendChild(tooltip);
        setTimeout(() => tooltip.remove(), 2000);
    }
    
    // Event listener untuk area klik menggunakan delegasi event
    document.querySelector('.workshop-image')?.addEventListener('click', (e) => {
        // Cari elemen .clickable-area yang diklik
        let target = e.target;
        while(target && target !== document.querySelector('.workshop-image')) {
            if(target.classList && target.classList.contains('clickable-area')) {
                const hazardId = parseInt(target.getAttribute('data-hazard'));
                if(hazardId && hazardDetails[hazardId]) {
                    currentHazardId = hazardId;
                    document.getElementById('modalTitle').innerHTML = hazardDetails[hazardId].name;
                    document.getElementById('modalDesc').innerHTML = hazardDetails[hazardId].desc;
                    document.getElementById('modalSolution').innerHTML = hazardDetails[hazardId].solution;
                    new bootstrap.Modal(document.getElementById('hazardModal')).show();
                }
                break;
            }
            target = target.parentNode;
        }
    });
    
    // Hover effect untuk tooltip
    document.querySelector('.workshop-image')?.addEventListener('mouseover', (e) => {
        let target = e.target;
        while(target && target !== document.querySelector('.workshop-image')) {
            if(target.classList && target.classList.contains('clickable-area')) {
                const hazardId = parseInt(target.getAttribute('data-hazard'));
                if(!foundHazards.includes(hazardId)) {
                    showTooltip(e, '⚠️ Klik untuk identifikasi bahaya!');
                }
                break;
            }
            target = target.parentNode;
        }
    });
    
    // Klik pada hazard item di daftar
    document.querySelectorAll('.hazard-item').forEach(item => {
        item.addEventListener('click', (e) => {
            const id = parseInt(item.dataset.id);
            if(hazardDetails[id]) {
                currentHazardId = id;
                document.getElementById('modalTitle').innerHTML = hazardDetails[id].name;
                document.getElementById('modalDesc').innerHTML = hazardDetails[id].desc;
                document.getElementById('modalSolution').innerHTML = hazardDetails[id].solution;
                new bootstrap.Modal(document.getElementById('hazardModal')).show();
            }
        });
    });
    
    // Tombol tandai ditemukan
    document.getElementById('markFoundBtn')?.addEventListener('click', () => {
        if(currentHazardId && markHazardFound(currentHazardId)) {
            bootstrap.Modal.getInstance(document.getElementById('hazardModal'))?.hide();
        } else if(currentHazardId) {
            showToast('⚠️ Bahaya ini sudah pernah ditemukan!', 'info');
        }
    });
    
    // Inisialisasi
    updateUI();
    
    console.log('Halaman siap! Jumlah area klik:', document.querySelectorAll('.clickable-area').length);
</script>

<?php include '../includes/footer_siswa.php'; ?>