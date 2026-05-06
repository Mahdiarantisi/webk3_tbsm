<?php
include '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil data nilai kuis
$query = mysqli_query($conn, "SELECT * FROM nilai_test WHERE user_id = '$user_id' AND jenis_test = 'pre_test' ORDER BY id DESC LIMIT 1");
$nilai_data = mysqli_fetch_assoc($query);

if (!$nilai_data || $nilai_data['nilai'] < 75) {
    die("Maaf, Anda belum memenuhi syarat untuk mendapatkan sertifikat. Nilai minimal 75.");
}

// Ambil data siswa
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$user = mysqli_fetch_assoc($user_query);

$nama = $user['nama_lengkap'];
$nis = $user['nis_nip'];
$kelas = $user['kelas'] ?: 'TBSM';
$nilai = $nilai_data['nilai'];
$tanggal = date('d F Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sertifikat K3 TBSM - <?php echo $nama; ?></title>
    <style>
        @page {
            size: landscape;
            margin: 0;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Times New Roman', 'Georgia', 'Arial', serif;
            margin: 0;
            padding: 0;
            background: #2c3e50;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .certificate {
            width: 1100px;
            height: 780px;
            background: white;
            position: relative;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            margin: 20px auto;
        }
        
        /* Border Luar Emas */
        .gold-border {
            position: absolute;
            top: 15px;
            left: 15px;
            right: 15px;
            bottom: 15px;
            border: 3px solid #d4af37;
            z-index: 1;
        }
        
        /* Border Dalam Putih */
        .inner-border {
            position: absolute;
            top: 22px;
            left: 22px;
            right: 22px;
            bottom: 22px;
            border: 1px solid #d4af37;
            z-index: 1;
        }
        
        /* Background Pattern */
        .bg-pattern {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.03"><path fill="%23d4af37" d="M10,10 L20,5 L30,10 L40,5 L50,10 L60,5 L70,10 L80,5 L90,10 L95,20 L90,30 L95,40 L90,50 L95,60 L90,70 L95,80 L90,90 L80,95 L70,90 L60,95 L50,90 L40,95 L30,90 L20,95 L10,90 L5,80 L10,70 L5,60 L10,50 L5,40 L10,30 L5,20 Z"/></svg>');
            background-repeat: repeat;
            background-size: 30px;
            pointer-events: none;
        }
        
        /* Corner Decorations */
        .corner {
            position: absolute;
            width: 80px;
            height: 80px;
            z-index: 2;
        }
        .corner-tl {
            top: 25px;
            left: 25px;
            border-top: 5px solid #d4af37;
            border-left: 5px solid #d4af37;
        }
        .corner-tr {
            top: 25px;
            right: 25px;
            border-top: 5px solid #d4af37;
            border-right: 5px solid #d4af37;
        }
        .corner-bl {
            bottom: 25px;
            left: 25px;
            border-bottom: 5px solid #d4af37;
            border-left: 5px solid #d4af37;
        }
        .corner-br {
            bottom: 25px;
            right: 25px;
            border-bottom: 5px solid #d4af37;
            border-right: 5px solid #d4af37;
        }
        
        /* Content */
        .content {
            position: relative;
            z-index: 3;
            text-align: center;
            padding: 50px 40px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        /* Logo Area */
        .logo-area {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 30px;
            margin-bottom: 10px;
        }
        .logo-box {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(255,107,53,0.3);
        }
        .logo-box i {
            font-size: 48px;
            color: white;
        }
        
        /* Title */
        .title {
            font-size: 42px;
            font-weight: 800;
            color: #d4af37;
            text-transform: uppercase;
            letter-spacing: 5px;
            margin-bottom: 5px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        .subtitle {
            font-size: 16px;
            color: #666;
            letter-spacing: 3px;
            margin-bottom: 25px;
        }
        .divider {
            width: 150px;
            height: 2px;
            background: linear-gradient(90deg, transparent, #d4af37, #ff6b35, #d4af37, transparent);
            margin: 10px auto;
        }
        
        /* Award Text */
        .award-text {
            font-size: 18px;
            color: #555;
            margin: 20px 0 10px;
            font-style: italic;
        }
        
        /* Recipient */
        .recipient-name {
            font-size: 42px;
            font-weight: 800;
            color: #2c3e50;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 15px 0;
            font-family: 'Georgia', serif;
            border-bottom: 2px solid #d4af37;
            display: inline-block;
            padding-bottom: 10px;
        }
        
        .recipient-details {
            font-size: 14px;
            color: #777;
            margin-bottom: 20px;
        }
        
        /* Description */
        .description {
            font-size: 16px;
            color: #555;
            line-height: 1.8;
            max-width: 80%;
            margin: 20px auto;
        }
        
        /* Score */
        .score-area {
            margin: 15px 0;
        }
        .score-label {
            font-size: 14px;
            color: #888;
            letter-spacing: 2px;
        }
        .score-value {
            font-size: 48px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-top: 5px;
        }
        .score-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            box-shadow: 0 5px 20px rgba(255,107,53,0.3);
        }
        .score-circle span {
            font-size: 36px;
            font-weight: 800;
            color: white;
        }
        
        /* Footer Signatures */
        .signatures {
            display: flex;
            justify-content: center;
            gap: 80px;
            margin: 30px 0 20px;
        }
        .signature {
            text-align: center;
        }
        .signature-line {
            width: 200px;
            border-top: 2px solid #333;
            margin-bottom: 8px;
        }
        .signature-name {
            font-weight: 700;
            font-size: 14px;
        }
        .signature-title {
            font-size: 11px;
            color: #888;
        }
        
        /* Stamp */
        .stamp {
            position: absolute;
            bottom: 80px;
            right: 80px;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 3px solid #d4af37;
            opacity: 0.6;
            display: flex;
            align-items: center;
            justify-content: center;
            transform: rotate(-15deg);
        }
        .stamp span {
            font-size: 14px;
            font-weight: 800;
            color: #d4af37;
            text-transform: uppercase;
            text-align: center;
            line-height: 1.3;
        }
        
        /* Date */
        .date {
            margin-top: 15px;
            font-size: 12px;
            color: #999;
        }
        
        /* Number */
        .cert-number {
            position: absolute;
            bottom: 30px;
            left: 30px;
            font-size: 10px;
            color: #ccc;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="certificate">
        <!-- Decorations -->
        <div class="gold-border"></div>
        <div class="inner-border"></div>
        <div class="bg-pattern"></div>
        
        <div class="corner corner-tl"></div>
        <div class="corner corner-tr"></div>
        <div class="corner corner-bl"></div>
        <div class="corner corner-br"></div>
        
        <div class="content">
            <!-- Logo Area -->
            <div class="logo-area">
                <div class="logo-box">
                    <i class="fas fa-motorcycle"></i>
                </div>
                <div class="logo-box" style="background: linear-gradient(135deg, #d4af37, #ffd700);">
                    <i class="fas fa-hard-hat"></i>
                </div>
                <div class="logo-box" style="background: linear-gradient(135deg, #2c3e50, #1a252f);">
                    <i class="fas fa-tools"></i>
                </div>
            </div>
            
            <!-- Title -->
            <div class="title">SERTIFIKAT K3</div>
            <div class="subtitle">KESELAMATAN & KESEHATAN KERJA</div>
            <div class="divider"></div>
            
            <div class="award-text">
                Diberikan kepada:
            </div>
            
            <!-- Recipient Name -->
            <div class="recipient-name"><?php echo $nama; ?></div>
            
            <div class="recipient-details">
                NIS: <?php echo $nis; ?> &nbsp;|&nbsp; Kelas: <?php echo $kelas; ?>
            </div>
            
            <!-- Description -->
            <div class="description">
                Telah menyelesaikan dan dinyatakan <strong>LULUS</strong> dalam uji kompetensi<br>
                Keselamatan dan Kesehatan Kerja (K3) Bengkel Sepeda Motor<br>
                serta mampu menerapkan prosedur keselamatan di tempat kerja.
            </div>
            
            <!-- Score -->
            <div class="score-area">
                <div class="score-label">NILAI KOMPETENSI</div>
                <div class="score-circle">
                    <span><?php echo $nilai; ?></span>
                </div>
            </div>
            
            <!-- Signatures -->
            <div class="signatures">
                <div class="signature">
                    <div class="signature-line"></div>
                    <div class="signature-name">Bambang Suharto, S.Pd.</div>
                    <div class="signature-title">Kepala Program TBSM</div>
                </div>
                <div class="signature">
                    <div class="signature-line"></div>
                    <div class="signature-name">Drs. H. Moh. Zainuri, M.M.</div>
                    <div class="signature-title">Kepala SMKN 2 Bangkalan</div>
                </div>
            </div>
            
            <!-- Date -->
            <div class="date">
                Dikeluarkan di Bangkalan, <?php echo $tanggal; ?>
            </div>
            
            <!-- Stamp -->
            <div class="stamp">
                <span>LULUS<br>K3</span>
            </div>
            
            <!-- Certificate Number -->
            <div class="cert-number">
                No. Sertifikat: K3/<?php echo date('Y'); ?>/<?php echo str_pad($user_id, 4, '0', STR_PAD_LEFT); ?>
            </div>
        </div>
    </div>
    
    <script>
        // Auto print (untuk save as PDF)
        window.print();
        setTimeout(function() {
            window.close();
        }, 1000);
    </script>
</body>
</html>