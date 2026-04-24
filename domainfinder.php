<?php
// Handle Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_start();
    session_destroy();
    header('Location: secure_access.php');
    exit;
}

// Autentikasi
include 'secure_access.php';

// Fungsi Scan Subdomain Stabil dengan cURL
function getSubdomains($domain) {
    $ch = curl_init();
    $url = 'https://crt.sh/?q=%.' . urlencode($domain) . '&output=json';
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: TeknoKita-SubdomainFinder/1.0']);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        return ['error' => 'Gagal menghubungi server CRT.sh. Periksa koneksi atau coba beberapa saat lagi.'];
    }

    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        return ['error' => 'Format respons server tidak valid.'];
    }

    $subs = [];
    // Batasi 500 hasil agar tidak timeout pada domain besar
    $limit = min(count($data), 500);
    for ($i = 0; $i < $limit; $i++) {
        $name = trim($data[$i]['name_value'] ?? '', '*. ');
        if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9-]*\.[a-zA-Z0-9.-]+$/', $name)) {
            $subs[] = $name;
        }
    }

    return array_values(array_unique($subs));
}

$domain = isset($_GET['domain']) ? trim($_GET['domain']) : '';
$subdomains = [];
$scan_time = 0;
$has_error = false;
$error_msg = '';
$scan_status = 'idle';

if ($domain) {
    $start_time = microtime(true);
    $result = getSubdomains($domain);
    $scan_time = round(microtime(true) - $start_time, 2);
    $scan_status = 'completed';

    if (isset($result['error'])) {
        $has_error = true;
        $error_msg = $result['error'];
    } else {
        $subdomains = $result;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subdomain Finder | TeknoKita</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        :root {
            --bg: #0f172a;
            --card: rgba(30, 41, 59, 0.75);
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --accent: #8b5cf6;
            --text: #f8fafc;
            --text-muted: #94a3b8;
            --border: rgba(255, 255, 255, 0.12);
            --success: #10b981;
            --error: #ef4444;
            --radius: 14px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 10% 20%, #1e1b4b 0%, var(--bg) 60%);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        header {
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .nav-container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            display: flex; align-items: center; gap: 10px;
            text-decoration: none; color: white; font-weight: 700; font-size: 1.2rem;
        }
        .logo-icon {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 10px; display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; color: white;
        }
        .nav-actions a {
            color: var(--text-muted); text-decoration: none; padding: 8px 14px;
            border-radius: 8px; font-size: 0.9rem; transition: 0.2s;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .nav-actions a:hover { background: rgba(255,255,255,0.05); color: var(--primary); }
        .nav-actions .logout { border: 1px solid var(--border); }
        
        .container { max-width: 1000px; margin: 40px auto; padding: 0 20px; flex: 1; }
        
        .card {
            background: var(--card);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }
        .hero-text { text-align: center; margin-bottom: 30px; }
        .hero-text h1 { font-size: 2rem; margin-bottom: 8px; background: linear-gradient(to right, #fff, #94a3b8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .hero-text p { color: var(--text-muted); font-size: 0.95rem; }

        .search-box {
            display: flex; gap: 12px; margin-bottom: 20px;
        }
        .input-wrapper {
            flex: 1; position: relative;
        }
        .input-wrapper i {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: var(--text-muted); font-size: 1.2rem;
        }
        input[type="text"] {
            width: 100%; padding: 14px 14px 14px 42px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--border);
            border-radius: 10px; color: white; font-size: 1rem; transition: 0.3s;
        }
        input[type="text"]:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99,102,241,0.2); }
        
        .btn {
            padding: 14px 24px; border: none; border-radius: 10px;
            font-weight: 600; cursor: pointer; transition: 0.3s; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--accent)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(99,102,241,0.3); }
        .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        
        .btn-secondary { background: rgba(255,255,255,0.05); border: 1px solid var(--border); color: var(--text-muted); padding: 10px 16px; font-size: 0.85rem; }
        .btn-secondary:hover { background: rgba(255,255,255,0.1); color: white; }

        .stats-bar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 16px; background: rgba(15, 23, 42, 0.5);
            border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem; color: var(--text-muted);
        }
        .stats-bar span { display: flex; align-items: center; gap: 6px; }
        .stats-bar .count { color: var(--primary); font-weight: 700; font-size: 1.1rem; }

        .filter-bar { display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap; }
        .filter-bar input { flex: 1; min-width: 200px; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--border); border-radius: 8px; color: white; }

        .result-list {
            max-height: 400px; overflow-y: auto; padding-right: 5px;
            display: flex; flex-direction: column; gap: 8px;
        }
        .result-item {
            background: rgba(15, 23, 42, 0.5); border: 1px solid var(--border);
            padding: 12px 16px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;
            transition: 0.2s; cursor: pointer;
        }
        .result-item:hover { border-color: var(--primary); background: rgba(99,102,241,0.1); }
        .result-item code { font-family: 'JetBrains Mono', monospace; font-size: 0.9rem; color: #e2e8f0; }
        .copy-icon { color: var(--text-muted); opacity: 0; transition: 0.2s; }
        .result-item:hover .copy-icon { opacity: 1; color: var(--primary); }

        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; display: none; align-items: center; gap: 10px; font-size: 0.95rem; }
        .alert.error { background: rgba(239, 68, 68, 0.15); border: 1px solid var(--error); color: var(--error); display: flex; }
        .alert.loading { background: rgba(99,102,241,0.1); border: 1px solid var(--primary); color: var(--primary); display: flex; justify-content: center; }

        .spinner { width: 18px; height: 18px; border: 2px solid rgba(255,255,255,0.3); border-top-color: currentColor; border-radius: 50%; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .hidden { display: none !important; }

        @media (max-width: 600px) {
            .search-box { flex-direction: column; }
            .stats-bar { flex-direction: column; gap: 8px; text-align: center; }
            .filter-bar { flex-direction: column; }
        }
    </style>
</head>
<body>

<header>
    <div class="nav-container">
        <a href="index.html" class="logo">
            <div class="logo-icon">TK</div>
            <span>Subdomain Finder</span>
        </a>
        <div class="nav-actions">
            <a href="admin.html"><i class="ph ph-gear"></i> Admin</a>
            <a href="?action=logout" class="logout"><i class="ph ph-sign-out"></i> Logout</a>
        </div>
    </div>
</header>

<div class="container">
    <div class="card">
        <div class="hero-text">
            <h1>🔍 Subdomain Scanner</h1>
            <p>Cari subdomain aktif secara real-time via Certificate Transparency Logs</p>
        </div>

        <form method="GET" id="scanForm">
            <div class="search-box">
                <div class="input-wrapper">
                    <i class="ph ph-globe"></i>
                    <input type="text" name="domain" id="domainInput" value="<?= htmlspecialchars($domain) ?>" placeholder="contoh.com" required>
                </div>
                <button type="submit" class="btn btn-primary" id="scanBtn">
                    <i class="ph ph-radar"></i> <span id="btnText">Scan Sekarang</span>
                </button>
            </div>
        </form>

        <!-- Status & Alert -->
        <div id="loadingAlert" class="alert loading hidden">
            <div class="spinner"></div> Memindai domain & mengumpulkan data...
        </div>
        <div id="errorAlert" class="alert error hidden">
            <i class="ph ph-warning-circle"></i> <span id="errorMsg"></span>
        </div>

        <!-- Hasil -->
        <?php if ($domain): ?>
        <div class="result-container">
            <?php if ($has_error): ?>
                <div class="alert error" style="display:flex;">
                    <i class="ph ph-warning-circle"></i> <span><?= htmlspecialchars($error_msg) ?></span>
                </div>
            <?php else: ?>
                <div class="stats-bar">
                    <span><i class="ph ph-check-circle" style="color:var(--success)"></i> <span class="count"><?= count($subdomains) ?></span> Subdomain Ditemukan</span>
                    <span><i class="ph ph-clock"></i> Waktu: <?= $scan_time ?> detik</span>
                </div>

                <div class="filter-bar">
                    <input type="text" id="filterInput" placeholder="🔍 Filter hasil..." onkeyup="filterResults()">
                    <div style="display:flex; gap:8px;">
                        <button class="btn btn-secondary" onclick="copyAll()"><i class="ph ph-copy"></i> Copy All</button>
                        <button class="btn btn-secondary" onclick="exportCSV()"><i class="ph ph-file-csv"></i> CSV</button>
                        <button class="btn btn-secondary" onclick="exportTXT()"><i class="ph ph-file-text"></i> TXT</button>
                    </div>
                </div>

                <div class="result-list" id="resultList">
                    <?php foreach ($subdomains as $sub): ?>
                        <div class="result-item" onclick="copySingle('<?= htmlspecialchars($sub) ?>')">
                            <code><?= htmlspecialchars($sub) ?></code>
                            <i class="ph ph-copy copy-icon"></i>
                        </div>
                    <?php endforeach; ?>
                    <?php if (count($subdomains) === 0): ?>
                        <div style="text-align:center; padding:30px; color:var(--text-muted);">
                            <i class="ph ph-smiley-sad" style="font-size:2rem; margin-bottom:10px; display:block;"></i>
                            Tidak ada subdomain yang ditemukan.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Loading State
    const form = document.getElementById('scanForm');
    const scanBtn = document.getElementById('scanBtn');
    const btnText = document.getElementById('btnText');
    const loadingAlert = document.getElementById('loadingAlert');
    const errorAlert = document.getElementById('errorAlert');

    form.addEventListener('submit', (e) => {
        const domain = document.getElementById('domainInput').value.trim();
        if (!domain) return;
        loadingAlert.classList.remove('hidden');
        errorAlert.classList.add('hidden');
        scanBtn.disabled = true;
        btnText.textContent = 'Memindai...';
    });

    // Filter Results
    function filterResults() {
        const query = document.getElementById('filterInput').value.toLowerCase();
        const items = document.querySelectorAll('.result-item');
        items.forEach(item => {
            const text = item.querySelector('code').textContent.toLowerCase();
            item.style.display = text.includes(query) ? 'flex' : 'none';
        });
    }

    // Copy Functions
    function copySingle(text) {
        navigator.clipboard.writeText(text).then(() => showToast('✅ Subdomain disalin!'));
    }

    function copyAll() {
        const items = Array.from(document.querySelectorAll('.result-item code')).map(el => el.textContent);
        navigator.clipboard.writeText(items.join('\n')).then(() => showToast('✅ Semua subdomain disalin!'));
    }

    function exportCSV() {
        const items = Array.from(document.querySelectorAll('.result-item code')).map(el => el.textContent);
        const csvContent = "data:text/csv;charset=utf-8,Subdomain\n" + items.join("\n");
        downloadFile(csvContent, `subdomain_<?= $domain ?>.csv`);
    }

    function exportTXT() {
        const items = Array.from(document.querySelectorAll('.result-item code')).map(el => el.textContent);
        downloadFile("text/plain;charset=utf-8,\n" + items.join("\n"), `subdomain_<?= $domain ?>.txt`);
    }

    function downloadFile(content, filename) {
        const link = document.createElement("a");
        link.href = content;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        showToast('✅ File berhasil didownload!');
    }

    // Toast Notification
    function showToast(msg) {
        const toast = document.createElement('div');
        toast.style.cssText = `position:fixed;bottom:20px;right:20px;background:var(--card);border:1px solid var(--border);color:white;padding:12px 18px;border-radius:8px;box-shadow:0 8px 20px rgba(0,0,0,0.4);z-index:999;transition:0.3s;opacity:0;transform:translateY(10px);`;
        toast.textContent = msg;
        document.body.appendChild(toast);
        setTimeout(() => { toast.style.opacity = '1'; toast.style.transform = 'translateY(0)'; }, 10);
        setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateY(10px)'; setTimeout(() => toast.remove(), 300); }, 2500);
    }
</script>

</body>
</html>