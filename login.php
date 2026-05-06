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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);
    
    // PERBAIKAN: menggunakan nis_nip, bukan username
    $query = "SELECT * FROM users WHERE nis_nip = '$username' AND password = '$password'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['nis_nip'];
        $_SESSION['nama'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['kelas'] = $user['kelas'];
        
        if ($user['role'] == 'guru') {
            header("Location: admin/index.php");
        } else {
            header("Location: siswa/index.php");
        }
        exit();
    } else {
        $error = 'NIS/NIP atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Login - K3 TBSM</title>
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

        .login-container {
            width: 100%;
            max-width: 450px;
            margin: auto;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 30px;
            padding: clamp(25px, 6vw, 40px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s;
        }

        .login-card:hover {
            transform: translateY(-5px);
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

        .logo p {
            font-size: clamp(0.7rem, 3vw, 0.85rem);
        }

        .form-group {
            margin-bottom: 20px;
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

        .form-control-custom {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: clamp(0.85rem, 4vw, 1rem);
            transition: all 0.3s;
            -webkit-appearance: none;
            appearance: none;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: #ff6b35;
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
        }

        .btn-login {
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

        .btn-login:active {
            transform: scale(0.98);
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .register-link p {
            font-size: clamp(0.8rem, 4vw, 0.9rem);
        }

        .register-link a {
            color: #ff6b35;
            text-decoration: none;
            font-weight: 600;
        }

        .alert-custom {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .role-badge {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .role-badge span {
            font-size: clamp(0.7rem, 3.5vw, 0.85rem);
            padding: 5px 12px;
            background: #f0f0f0;
            border-radius: 20px;
            color: #666;
        }

        .role-badge span i {
            margin-right: 5px;
            font-size: 0.8rem;
        }

        .demo-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 10px;
            margin-top: 15px;
            text-align: center;
            font-size: 0.7rem;
            color: #666;
        }

        .demo-info i {
            color: #ff6b35;
        }

        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            .form-control-custom {
                padding: 10px 15px 10px 40px;
            }
            .input-group-custom i {
                left: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="logo">
                <img src="assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon">
                <h3>K3 TBSM</h3>
                <p class="text-muted">Safety First, Zero Accident</p>
            </div>

            <div class="role-badge">
                <span><i class="fas fa-user-graduate"></i> Siswa TBSM</span>
            </div>

            <?php if ($error): ?>
                <div class="alert-custom">
                    <i class="fas fa-exclamation-circle"></i> 
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="off">
                <div class="form-group">
                    <label>NIS (Siswa)</label>
                    <div class="input-group-custom">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" class="form-control-custom" placeholder="Contoh: TBSM001 atau 198001012005011001" required autocomplete="off">
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control-custom" placeholder="Masukkan password" required>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt me-2"></i> Login
                </button>
            </form>

            <div class="register-link">
                <p class="mb-0">Belum punya akun? <a href="register.php">Daftar Sekarang</a></p>
            </div>
        </div>
    </div>
</body>
</html>