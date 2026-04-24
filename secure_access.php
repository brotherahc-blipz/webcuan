<?php
session_start();

// === KONFIGURASI ===
define('SECURE_PASSWORD', 'rahasia123'); // Ganti password di sini
define('DEFAULT_REDIRECT', 'domainfinder.php'); // Tujuan default jika tidak ada referrer

// === HANDLE LOGOUT ===
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// === CEK LOGIN ===
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputPass = $_POST['password'] ?? '';
    
    // Verifikasi password
    if ($inputPass === SECURE_PASSWORD) {
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        
        // Redirect cerdas: kembali ke halaman sebelumnya atau ke default
        $redirect = isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER']) 
            ? $_SERVER['HTTP_REFERER'] 
            : DEFAULT_REDIRECT;
            
        header('Location: ' . $redirect);
        exit;
    } else {
        $error = 'Password salah. Silakan coba lagi.';
    }
}

// === JIKA SUDAH LOGIN, LANJUTKAN SCRIPT UTAMA ===
if (isset($_SESSION['logged_in'])) {
    // Tidak perlu output apapun. File yang meng-include ini akan lanjut berjalan.
    return; 
}

// === JIKA BELUM LOGIN, TAMPILKAN FORM PREMIUM & Hentikan Eksekusi ===
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autentikasi | TeknoKita</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0f172a;
            --card: rgba(30, 41, 59, 0.75);
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --text: #f8fafc;
            --text-muted: #94a3b8;
            --border: rgba(255,255,255,0.12);
            --error: #ef4444;
            --error-bg: rgba(239, 68, 68, 0.15);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 50% 50%, #1e1b4b 0%, var(--bg) 100%);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .auth-container {
            background: var(--card);
            backdrop-filter: blur(16px);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 40px 32px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            text-align: center;
            animation: slideUp 0.4s ease-out;
        }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        
        .logo {
            width: 56px; height: 56px;
            background: linear-gradient(135deg, var(--primary), #8b5cf6);
            border-radius: 14px;
            margin: 0 auto 20px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 1.4rem; color: white;
            box-shadow: 0 0 20px rgba(99,102,241,0.4);
        }
        h2 { margin-bottom: 8px; font-weight: 700; font-size: 1.5rem; letter-spacing: -0.5px; }
        p.subtitle { color: var(--text-muted); margin-bottom: 28px; font-size: 0.95rem; }
        
        .form-group { margin-bottom: 20px; text-align: left; }
        label { display: block; margin-bottom: 8px; font-size: 0.85rem; color: var(--text-muted); font-weight: 500; }
        input[type="password"] {
            width: 100%; padding: 14px 16px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--border);
            border-radius: 10px; color: white;
            font-size: 1rem; transition: all 0.25s ease;
        }
        input[type="password"]:focus {
            outline: none; border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.25);
        }
        
        .btn-login {
            width: 100%; padding: 14px;
            background: linear-gradient(135deg, var(--primary), #8b5cf6);
            border: none; border-radius: 10px;
            color: white; font-weight: 600; font-size: 1rem;
            cursor: pointer; transition: all 0.25s ease; margin-top: 8px;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(99,102,241,0.35); }
        .btn-login:active { transform: translateY(0); }
        
        .error-msg {
            background: var(--error-bg); border: 1px solid var(--error);
            color: var(--error); padding: 12px 16px;
            border-radius: 10px; font-size: 0.9rem;
            margin-bottom: 20px; display: none;
            animation: fadeIn 0.3s ease;
        }
        .error-msg.show { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
        
        .footer-link { margin-top: 24px; font-size: 0.85rem; color: var(--text-muted); }
        .footer-link a { color: var(--primary); text-decoration: none; font-weight: 500; }
        .footer-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="logo">TK</div>
        <h2>Autentikasi Diperlukan</h2>
        <p class="subtitle">Masukkan password untuk mengakses panel admin</p>
        
        <div class="error-msg <?= isset($error) ? 'show' : '' ?>"><?= htmlspecialchars($error ?? '') ?></div>
        
        <form method="post" autocomplete="off">
            <div class="form-group">
                <label for="password">Password Akses</label>
                <input type="password" id="password" name="password" placeholder="••••••••••" required autofocus>
            </div>
            <button type="submit" class="btn-login">Masuk Sekarang</button>
        </form>
        
        <div class="footer-link">
            Kembali ke <a href="index.html">Beranda</a> | <a href="?action=logout">Logout</a>
        </div>
    </div>
</body>
</html>
<?php
exit; // Hentikan eksekusi agar script utama tidak berjalan saat belum login
?>