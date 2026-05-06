<?php
include 'config/database.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'guru') {
        header("Location: admin/index.php");
    } else {
        header("Location: siswa/index.php");
    }
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $password = md5($_POST['password']);
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
    
    // Cek apakah NIS sudah terdaftar
    $check = mysqli_query($conn, "SELECT id FROM users WHERE nis_nip = '$nis'");
    if (mysqli_num_rows($check) > 0) {
        $error = 'NIS sudah terdaftar!';
    } else {
        // HANYA SISWA yang bisa mendaftar (role di-hardcode)
        $query = "INSERT INTO users (nis_nip, nama_lengkap, password, role, kelas, jurusan) 
                  VALUES ('$nis', '$nama_lengkap', '$password', 'siswa', '$kelas', 'TBSM')";
        
        if (mysqli_query($conn, $query)) {
            $success = 'Pendaftaran berhasil! Silakan login.';
            echo "<script>setTimeout(function() { window.location.href = 'login.php'; }, 2000);</script>";
        } else {
            $error = 'Pendaftaran gagal: ' . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Daftar - K3 TBSM</title>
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
            background: linear-gradient(135deg, #0a0e1a 0%, #1a1f2e 50%, #0d1117 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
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
        
        .register-container {
            width: 100%;
            max-width: 500px;
            margin: auto;
        }
        .register-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 30px;
            padding: clamp(25px, 6vw, 40px);
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            transition: transform 0.3s;
        }
        .logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .logo i {
            font-size: clamp(2.5rem, 8vw, 3.5rem);
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .logo h3 {
            font-weight: 800;
            margin-top: 10px;
            font-size: clamp(1.3rem, 5vw, 1.8rem);
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            display: block;
            font-size: clamp(0.8rem, 4vw, 0.9rem);
        }
        .input-group-custom {
            position: relative;
        }
        .input-group-custom i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #ff6b35;
            font-size: 1rem;
        }
        .form-control-custom, .form-select-custom {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: clamp(0.85rem, 4vw, 1rem);
            transition: all 0.3s;
            background: white;
        }
        .form-control-custom:focus, .form-select-custom:focus {
            outline: none;
            border-color: #ff6b35;
            box-shadow: 0 0 0 3px rgba(255,107,53,0.1);
        }
        .btn-register {
            width: 100%;
            background: linear-gradient(135deg, #ff6b35, #ff4757);
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 700;
            font-size: clamp(0.9rem, 4vw, 1rem);
            color: white;
            transition: all 0.3s;
            margin-top: 10px;
        }
        .btn-register:active {
            transform: scale(0.98);
        }
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        .login-link a {
            color: #ff6b35;
            text-decoration: none;
            font-weight: 600;
        }
        .alert-custom {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-error {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }
        .alert-success {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #16a34a;
        }
        /* Info Box */
        .info-box {
            background: #e3f2fd;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 20px;
            font-size: 0.8rem;
            color: #1565c0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        @media (max-width: 480px) {
            body { padding: 15px; }
            .form-control-custom, .form-select-custom { padding: 10px 15px 10px 40px; }
            .input-group-custom i { left: 12px; }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="logo">
                <img src="assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">
                <h3>Daftar Akun Siswa</h3>
                <p class="text-muted">Media Pembelajaran K3 TBSM</p>
            </div>

            <!-- INFO: Hanya untuk siswa -->
            <div class="info-box">
                <i class="fas fa-info-circle fa-lg"></i>
                <span>Pendaftaran hanya untuk <strong>SISWA TBSM</strong>. Jika Anda guru, silakan hubungi administrator untuk mendapatkan akun.</span>
            </div>

            <?php if ($error): ?>
                <div class="alert-custom alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-custom alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $success; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>NIS (Nomor Induk Siswa)</label>
                    <div class="input-group-custom">
                        <i class="fas fa-id-card"></i>
                        <input type="text" name="nis" class="form-control-custom" placeholder="Contoh: TBSM001" required>
                    </div>
                    <small class="text-muted">Masukkan NIS yang diberikan oleh sekolah</small>
                </div>

                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <div class="input-group-custom">
                        <i class="fas fa-user"></i>
                        <input type="text" name="nama_lengkap" class="form-control-custom" placeholder="Masukkan nama lengkap" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Kelas</label>
                    <div class="input-group-custom">
                        <i class="fas fa-graduation-cap"></i>
                        <select name="kelas" class="form-select-custom" required>
                            <option value="">Pilih Kelas</option>
                            <option value="X TBSM 1">X TBSM 1</option>
                            <option value="X TBSM 2">X TBSM 2</option>
                            <option value="XI TBSM 1">XI TBSM 1</option>
                            <option value="XI TBSM 2">XI TBSM 2</option>
                            <option value="XII TBSM 1">XII TBSM 1</option>
                            <option value="XII TBSM 2">XII TBSM 2</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control-custom" placeholder="Minimal 6 karakter" required>
                    </div>
                </div>

                <button type="submit" class="btn-register">
                    <i class="fas fa-user-plus me-2"></i> Daftar sebagai Siswa
                </button>
            </form>

            <div class="login-link">
                <p class="mb-0">Sudah punya akun? <a href="login.php">Login di sini</a></p>
            </div>
        </div>
    </div>
</body>
</html>