<?php
require_once 'config.php';
session_start();

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Not: Basitlik adına düz metin şifre kontrolü yapılıyor. 
    // Üretim aşamasında password_verify() kullanılmalıdır.
    if ($user && $password === $user['password']) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        header('Location: index.php');
        exit;
    } else {
        $error = "Geçersiz kullanıcı adı veya şifre!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem | Giriş Paneli</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            background: var(--bg-dark);
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            padding: 3rem;
            background: var(--bg-card);
            backdrop-filter: blur(25px);
            border: 1px solid var(--glass-border);
            border-radius: 30px;
            box-shadow: var(--card-shadow);
            text-align: center;
            animation: fadeIn 0.8s ease;
        }
        .logo-box {
            margin-bottom: 2.5rem;
        }
        .logo-box img {
            max-width: 180px;
            filter: drop-shadow(0 0 10px rgba(255,255,255,0.1));
        }
        .login-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }
        .login-subtitle {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 2.5rem;
        }
        .input-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }
        .input-group label {
            display: block;
            margin-bottom: 0.6rem;
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-left: 5px;
        }
        .input-box {
            position: relative;
        }
        .input-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
        .input-box input {
            width: 100%;
            padding: 1rem 1rem 1rem 2.8rem;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--glass-border);
            border-radius: 15px;
            color: var(--text-main);
            outline: none;
            transition: var(--transition);
        }
        .input-box input:focus {
            border-color: var(--accent-blue);
            background: rgba(255,255,255,0.1);
        }
        .btn-login {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-cyan));
            color: white;
            border: none;
            border-radius: 15px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 1rem;
        }
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.4);
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--accent-danger);
            padding: 0.8rem;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
    </style>
</head>
<body class="<?php echo (isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'light') ? 'light-mode' : ''; ?>">
    
    <div class="login-card">
        <div class="logo-box">
            <!-- Logonuzun boyutu ve duruşu iç panelle uyumlu olacak şekilde ayarlandı -->
            <h1 style="font-weight: 800; color: var(--accent-blue); margin-bottom: 5px;">SİSTEM</h1>
            <div style="height: 3px; width: 40px; background: var(--accent-cyan); margin: 0 auto; border-radius: 2px;"></div>
        </div>
        
        <h2 class="login-title">Hoş Geldiniz</h2>
        <p class="login-subtitle">Kritik Ekipman Yönetim Sistemi</p>

        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fas fa-circle-exclamation"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Kullanıcı Adı</label>
                <div class="input-box">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="Kullanıcı Adı" required autofocus>
                </div>
            </div>

            <div class="input-group">
                <label>Şifre</label>
                <div class="input-box">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="••••••" required>
                </div>
            </div>

            <button type="submit" class="btn-login">
                SİSTEME GİRİŞ YAP
            </button>
        </form>

        <div style="margin-top: 2rem; font-size: 0.75rem; color: var(--text-muted);">
            © 2024 Ekipman Kontrol Portalı
        </div>
    </div>

</body>
</html>
