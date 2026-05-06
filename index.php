<?php include 'config/database.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>K3 TBSM | Safety First for Motorcycle Engineering</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        .logo-icon,
        .logo-icon-smk {
            display: inline-block;
            position: relative;
            top: -2px;
        }

        .logo-icon {
            height: 30px;
            vertical-align: middle;
            margin-right: 10px;
        }

        .logo-icon-smk {
            height: 35px;
            vertical-align: middle;
            margin-right: 10px;
        }

        /* Navbar Responsive */
        .navbar {
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(10px);
            padding: 0.8rem 0;
            transition: all 0.3s ease;
        }

        .navbar-brand {
            font-size: clamp(1.2rem, 5vw, 1.5rem);
            font-weight: 800;
        }

        .navbar-brand i {
            color: #ff6b35;
        }

        .nav-btn {
            padding: 6px 18px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            margin: 5px 0;
        }

        /* Hero Section Responsive */
        .hero {
            background: linear-gradient(135deg, #0a0e1a 0%, #1a1f2e 50%, #0d1117 100%);
            position: relative;
            overflow: hidden;
            padding: 100px 0 60px;
        }

        @media (max-width: 768px) {
            .hero {
                padding: 80px 0 40px;
            }
        }

        .hero h1 {
            font-size: clamp(1.8rem, 6vw, 3.5rem);
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff 0%, #ff6b35 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero .badge {
            background: rgba(255, 107, 53, 0.2);
            color: #ff6b35;
            padding: 6px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: clamp(0.75rem, 3vw, 0.85rem);
            display: inline-block;
            margin-bottom: 1rem;
        }

        .hero p {
            font-size: clamp(0.9rem, 4vw, 1.1rem);
        }

        .cta-button {
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 700;
            font-size: clamp(0.9rem, 4vw, 1rem);
            transition: all 0.3s;
            box-shadow: 0 10px 30px rgba(255, 107, 53, 0.3);
        }

        @media (max-width: 576px) {
            .cta-button {
                padding: 10px 20px;
                font-size: 0.85rem;
            }
        }

        /* Stats Section Responsive */
        .stats-section {
            background: white;
            margin-top: -40px;
            position: relative;
            z-index: 10;
            padding: 0 15px;
        }

        @media (max-width: 768px) {
            .stats-section {
                margin-top: -20px;
            }
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            margin-bottom: 15px;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        @media (max-width: 768px) {
            .stat-card {
                padding: 15px;
            }
        }

        .stat-number {
            font-size: clamp(2rem, 6vw, 3rem);
            font-weight: 800;
            color: #ff6b35;
            line-height: 1.2;
        }

        .stat-label {
            font-size: clamp(0.8rem, 3.5vw, 0.9rem);
            color: #6c757d;
            margin-top: 5px;
        }

        /* Features Section Responsive */
        .features {
            padding: 60px 0;
            background: #f8f9fa;
        }

        @media (max-width: 768px) {
            .features {
                padding: 40px 0;
            }
        }

        .section-title {
            text-align: center;
            font-size: clamp(1.5rem, 6vw, 2.5rem);
            font-weight: 800;
            margin-bottom: 1rem;
            padding: 0 15px;
        }

        .section-subtitle {
            text-align: center;
            font-size: clamp(0.85rem, 4vw, 1rem);
            color: #6c757d;
            margin-bottom: 2rem;
            padding: 0 15px;
        }

        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 25px 20px;
            text-align: center;
            transition: all 0.3s;
            height: 100%;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .feature-card:hover {
            transform: translateY(-5px);
        }

        @media (max-width: 768px) {
            .feature-card {
                padding: 20px 15px;
            }
        }

        .feature-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        @media (max-width: 768px) {
            .feature-icon {
                width: 60px;
                height: 60px;
            }
            .feature-icon i {
                font-size: 1.8rem !important;
            }
        }

        .feature-title {
            font-size: clamp(1rem, 4vw, 1.3rem);
            font-weight: 700;
            margin-bottom: 0.8rem;
        }

        .feature-card p {
            font-size: clamp(0.8rem, 3.5vw, 0.9rem);
        }

        /* How It Works Responsive */
        .how-it-works {
            padding: 60px 0;
            background: white;
        }

        @media (max-width: 768px) {
            .how-it-works {
                padding: 40px 0;
            }
        }

        .step-card {
            text-align: center;
            margin-bottom: 30px;
        }

        .step-number {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.3rem;
            font-weight: 800;
            color: white;
        }

        /* Testimonials Responsive */
        .testimonials {
            padding: 60px 0;
            background: linear-gradient(135deg, #0a0e1a 0%, #1a1f2e 100%);
            color: white;
        }

        @media (max-width: 768px) {
            .testimonials {
                padding: 40px 0;
            }
        }

        .testimonial-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            height: 100%;
        }

        @media (max-width: 768px) {
            .testimonial-card {
                padding: 20px;
            }
            .testimonial-card p {
                font-size: 0.9rem;
            }
        }

        /* CTA Bottom Responsive */
        .cta-bottom {
            padding: 60px 0;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            color: white;
            text-align: center;
        }

        @media (max-width: 768px) {
            .cta-bottom {
                padding: 40px 20px;
            }
        }

        .cta-bottom h2 {
            font-size: clamp(1.5rem, 6vw, 2.5rem);
            font-weight: 800;
            margin-bottom: 1rem;
        }

        .cta-bottom p {
            font-size: clamp(0.85rem, 4vw, 1rem);
            padding: 0 15px;
        }

        .cta-bottom .btn-light {
            border-radius: 50px;
            padding: 10px 30px;
            font-weight: 700;
            margin-top: 20px;
            font-size: clamp(0.85rem, 4vw, 1rem);
        }

        /* Footer Responsive */
        .footer {
            background: #0a0e1a;
            color: #8b93a7;
            padding: 40px 0 20px;
        }

        .footer h5 {
            color: white;
            margin-bottom: 1rem;
            font-size: clamp(1rem, 4vw, 1.2rem);
        }

        .footer p, .footer li {
            font-size: clamp(0.8rem, 3.5vw, 0.9rem);
        }

        .social-links a {
            color: #8b93a7;
            font-size: clamp(1.2rem, 5vw, 1.5rem);
            margin-right: 15px;
            transition: all 0.3s;
        }

        .social-links a:hover {
            color: #ff6b35;
        }

        /* Grid System Responsive */
        .row.g-4 {
            --bs-gutter-y: 1rem;
        }

        @media (max-width: 768px) {
            .row.g-4 {
                --bs-gutter-y: 0.8rem;
            }
        }

        img {
            max-width: 100%;
            height: auto;
        }

        /* Touch-friendly improvements */
        @media (max-width: 768px) {
            .btn, .nav-link, .feature-card, .stat-card {
                cursor: pointer;
                -webkit-tap-highlight-color: transparent;
            }
            
            .btn:active, .feature-card:active {
                transform: scale(0.98);
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand text-white" href="#">
            <img src="assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">
            K3<span style="color: #ff6b35;">TBSM</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link text-white" href="#fitur">Fitur</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="#tutorial">Panduan</a></li>
                <li class="nav-item"><a class="nav-link text-white d-lg-none" href="login.php">Login</a></li>
                <li class="nav-item"><a class="nav-link text-white d-lg-none" href="register.php">Daftar</a></li>
                <li class="nav-item ms-lg-3 d-none d-lg-block">
                    <a href="login.php" class="btn btn-outline-light nav-btn me-2">Login</a>
                </li>
                <li class="nav-item d-none d-lg-block">
                    <a href="register.php" class="btn nav-btn" style="background: #ff6b35; color: white; border: none;">Daftar</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero">
    <div class="container hero-content">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="badge">
                    <img src="assets/logo-smk.png" alt="Logo SMK" class="logo-icon-smk">
                    <span>Jurusan TBSM - SMK Pusat Keunggulan</span>
                </div>
                <h1>Jadi Mekanik Handal,<br>Jadi Ahli K3 Dulu!</h1>
                <p class="text-white-50 mb-4">Platform pembelajaran interaktif Keselamatan & Kesehatan Kerja khusus untuk siswa Teknik dan Bisnis Sepeda Motor (TBSM). Siapkan dirimu sebelum praktik di bengkel!</p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="register.php" class="btn cta-button text-white">
                        <i class="fas fa-user-graduate me-2"></i>Mulai Belajar Gratis
                    </a>
                    <a href="#fitur" class="btn btn-outline-light rounded-pill px-4 d-inline-flex align-items-center justify-content-center">
                        <i class="fas fa-play me-2"></i>
                        Lihat Fitur
                    </a>
                </div>
                <div class="mt-4">
                    <small class="text-white-50">
                        <i class="fas fa-check-circle text-success me-1"></i> <span id="stat-siswa">100</span>+ siswa sudah belajar
                        <i class="fas fa-check-circle text-success ms-3 me-1"></i> <span id="stat-mitra">20</span>+ bengkel mitra
                    </small>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="text-center">
                    <i class="fas fa-motorcycle" style="font-size: 15rem; color: rgba(255,107,53,0.2);"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section dengan Animasi Counter -->
<section class="stats-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <i class="fas fa-graduation-cap fa-2x mb-3" style="color: #ff6b35;"></i>
                    <div class="stat-number">
                        <span class="counter" id="counter-siswa" data-target="100">0</span>
                    </div>
                    <p class="stat-label mb-0">Siswa Aktif</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <i class="fas fa-video fa-2x mb-3" style="color: #ff6b35;"></i>
                    <div class="stat-number">
                        <span class="counter" id="counter-video" data-target="25">0</span>
                    </div>
                    <p class="stat-label mb-0">Video Tutorial</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <i class="fas fa-clipboard-list fa-2x mb-3" style="color: #ff6b35;"></i>
                    <div class="stat-number">
                        <span class="counter" id="counter-sop" data-target="15">0</span>
                    </div>
                    <p class="stat-label mb-0">SOP Bengkel</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <i class="fas fa-certificate fa-2x mb-3" style="color: #ff6b35;"></i>
                    <div class="stat-number">
                        <span class="counter" id="counter-sertifikat" data-target="100">0</span><span></span>
                    </div>
                    <p class="stat-label mb-0">Sertifikat K3</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features" id="fitur">
    <div class="container">
        <h2 class="section-title">Fitur Unggulan <span style="color: #ff6b35;">K3 TBSM</span></h2>
        <p class="section-subtitle">Lengkapi pembelajaranmu dengan fitur-fitur interaktif khusus bengkel sepeda motor</p>
        <div class="row g-4">
            <div class="col-sm-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-book-open fa-2x text-white"></i>
                    </div>
                    <h3 class="feature-title">Materi Interaktif</h3>
                    <p class="text-muted">Modul K3, video praktik aman, infografis APD, dan animasi bahaya kerja di bengkel.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clipboard-list fa-2x text-white"></i>
                    </div>
                    <h3 class="feature-title">SOP Bengkel</h3>
                    <p class="text-muted">Standar operasional alat, perawatan motor, penanganan limbah oli, dan checklist praktik.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-exclamation-triangle fa-2x text-white"></i>
                    </div>
                    <h3 class="feature-title">Identifikasi Bahaya</h3>
                    <p class="text-muted">Simulasi bengkel, klik titik berbahaya seperti kabel terbuka atau oli tumpah.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-tasks fa-2x text-white"></i>
                    </div>
                    <h3 class="feature-title">Jobsheet Digital</h3>
                    <p class="text-muted">Form langkah kerja, upload foto/video hasil praktik, langsung dinilai guru.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-file-alt fa-2x text-white"></i>
                    </div>
                    <h3 class="feature-title">Pre-test & Post-test</h3>
                    <p class="text-muted">Soal pilihan ganda dan HOTS analisis kasus kecelakaan, nilai otomatis keluar.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-tools fa-2x text-white"></i>
                    </div>
                    <h3 class="feature-title">Database Alat & APD</h3>
                    <p class="text-muted">Nama alat, fungsi, cara aman pakai, dan risiko jika salah pakai.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="how-it-works" id="tutorial">
    <div class="container">
        <h2 class="section-title">Cara <span style="color: #ff6b35;">Belajar</span></h2>
        <p class="section-subtitle">Ikuti 4 langkah mudah menguasai K3 bengkel sepeda motor</p>
        <div class="row g-4 mt-3">
            <div class="col-6 col-md-3">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <h5 class="fs-6 fs-md-5">Registrasi Akun</h5>
                    <p class="text-muted small">Daftar sebagai siswa TBSM</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="step-card">
                    <div class="step-number">2</div>
                    <h5 class="fs-6 fs-md-5">Pelajari Materi</h5>
                    <p class="text-muted small">Baca modul & tonton video K3</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="step-card">
                    <div class="step-number">3</div>
                    <h5 class="fs-6 fs-md-5">Ikuti Pre-test</h5>
                    <p class="text-muted small">Uji pemahaman sebelum praktik</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="step-card">
                    <div class="step-number">4</div>
                    <h5 class="fs-6 fs-md-5">Dapatkan Sertifikat</h5>
                    <p class="text-muted small">Lulus K3 dan siap praktik aman</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="testimonials">
    <div class="container">
        <h2 class="section-title text-white">Apa Kata <span style="color: #ff6b35;">Mereka?</span></h2>
        <p class="section-subtitle text-white-50">Sudah 100+ siswa menggunakan K3 TBSM</p>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="testimonial-card">
                    <i class="fas fa-quote-left fa-2x mb-3 opacity-50"></i>
                    <p>“Sebelum praktik ganti oli, saya belajar SOP-nya dulu di web ini. Sekarang saya lebih percaya diri dan aman!”</p>
                    <div class="mt-3">
                        <strong>Rizki F.</strong>
                        <div><small class="text-white-50">Siswa XII TBSM</small></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <i class="fas fa-quote-left fa-2x mb-3 opacity-50"></i>
                    <p>“Fitur identifikasi bahaya sangat membantu. Siswa jadi peka terhadap risiko di bengkel.”</p>
                    <div class="mt-3">
                        <strong>Bpk. Bambang</strong>
                        <div><small class="text-white-50">Guru TBSM</small></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <i class="fas fa-quote-left fa-2x mb-3 opacity-50"></i>
                    <p>“Web ini mobile friendly, bisa diakses dari HP. Cocok banget buat anak TBSM zaman now.”</p>
                    <div class="mt-3">
                        <strong>Andre S.</strong>
                        <div><small class="text-white-50">Alumni TBSM</small></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Bottom -->
<section class="cta-bottom">
    <div class="container">
        <h2>Siap Menjadi Mekanik Berbudaya Safety?</h2>
        <p>Daftar sekarang dan dapatkan sertifikat K3 dasar bengkel sepeda motor</p>
        <a href="register.php" class="btn btn-light">
            <i class="fas fa-user-plus me-2"></i>Daftar Sekarang Gratis
        </a>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-md-4">
                <h5><img src="assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">K3 TBSM</h5>
                <p>Platform pembelajaran Keselamatan & Kesehatan Kerja untuk jurusan Teknik dan Bisnis Sepeda Motor SMK.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                    <a href="#"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <h5>Menu</h5>
                <ul class="list-unstyled">
                    <li><a href="#fitur" class="text-decoration-none text-secondary">Fitur</a></li>
                    <li><a href="#tutorial" class="text-decoration-none text-secondary">Panduan</a></li>
                    <li><a href="login.php" class="text-decoration-none text-secondary">Login</a></li>
                    <li><a href="register.php" class="text-decoration-none text-secondary">Daftar</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-3">
                <h5>Kontak</h5>
                <ul class="list-unstyled">
                    <li><i class="fas fa-envelope me-2"></i> https://smkn2-bangkalan.sch.id/</li>
                    <li><i class="fas fa-phone me-2"></i> +62 813-5950-4897</li>
                </ul>
            </div>
            <div class="col-md-3">
                <h5>Partner</h5>
                <ul class="list-unstyled">
                    <li>SMK Pusat Keunggulan</li>
                    <li>Kemnaker RI</li>
                    <li>Astra Honda</li>
                </ul>
            </div>
        </div>
        <hr class="bg-secondary mt-4">
        <div class="text-center">
            <small>&copy; 2026 K3 TBSM - Safety First, Zero Accident | Media Pembelajaran Jurusan TBSM</small>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.style.background = 'rgba(0, 0, 0, 0.98)';
            navbar.style.padding = '0.5rem 0';
        } else {
            navbar.style.background = 'rgba(0, 0, 0, 0.95)';
            navbar.style.padding = '0.8rem 0';
        }
    });

    // Close mobile menu after click
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            const navbarCollapse = document.querySelector('.navbar-collapse');
            if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                new bootstrap.Collapse(navbarCollapse).toggle();
            }
        });
    });

    // ========== ANIMASI COUNTER UNTUK SEMUA STATISTIK ==========
    
    // Fungsi animasi counter
    function animateCounter(element, target, suffix = '') {
        let current = 0;
        const steps = 50;
        const increment = target / steps;
        const duration = 1500;
        const stepTime = duration / steps;
        
        let currentStep = 0;
        const timer = setInterval(() => {
            currentStep++;
            current += increment;
            if (currentStep >= steps) {
                element.innerText = target + suffix;
                clearInterval(timer);
            } else {
                element.innerText = Math.floor(current) + suffix;
            }
        }, stepTime);
    }

    // Cek apakah elemen terlihat di layar
    function isElementInViewport(el) {
        const rect = el.getBoundingClientRect();
        const windowHeight = window.innerHeight || document.documentElement.clientHeight;
        return rect.top <= windowHeight && rect.bottom >= 0;
    }

    // Data counter untuk setiap statistik
    let countersStarted = {
        siswa: false,
        video: false,
        sop: false,
        sertifikat: false
    };

    function startCounters() {
        // Counter Siswa Aktif (target 528)
        const counterSiswa = document.getElementById('counter-siswa');
        if (!countersStarted.siswa && counterSiswa && isElementInViewport(counterSiswa)) {
            countersStarted.siswa = true;
            animateCounter(counterSiswa, 100, '');
        }
        
        // Counter Video Tutorial (target 25)
        const counterVideo = document.getElementById('counter-video');
        if (!countersStarted.video && counterVideo && isElementInViewport(counterVideo)) {
            countersStarted.video = true;
            animateCounter(counterVideo, 25, '');
        }
        
        // Counter SOP Bengkel (target 15)
        const counterSop = document.getElementById('counter-sop');
        if (!countersStarted.sop && counterSop && isElementInViewport(counterSop)) {
            countersStarted.sop = true;
            animateCounter(counterSop, 15, '');
        }
        
        // Counter Sertifikat K3 (target 100)
        const counterSertifikat = document.getElementById('counter-sertifikat');
        if (!countersStarted.sertifikat && counterSertifikat && isElementInViewport(counterSertifikat)) {
            countersStarted.sertifikat = true;
            animateCounter(counterSertifikat, 100, '%');
        }
    }

    // Jalankan saat halaman di-load (delay sedikit)
    setTimeout(startCounters, 500);

    // Jalankan saat scroll
    window.addEventListener('scroll', startCounters);
</script>
</body>
</html>