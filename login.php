<?php
require_once 'includes/auth.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');
    if (login($u, $p)) {
        $_SESSION['show_splash'] = true;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — PT Rojofox SMART DSS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
body { background: none; }
</style>
</head>
<body>
<div class="login-wrap">
    <!-- LEFT PANEL -->
    <div class="login-left">
        <div style="text-align:center">
            <div style="margin-bottom:16px;">
                <img src="logo.png" alt="Rojofox Logo" style="width:72px;height:auto;filter:brightness(0) invert(1);">
            </div>
            <h1>PT Rojofox</h1>
            <p>Sistem Pendukung Keputusan Produk Terlaris menggunakan <strong>Metode SMART</strong></p>
            <div style="margin-top:32px;opacity:.7;font-size:13px">
                <div style="margin-bottom:6px"><i class="fas fa-check-circle"></i> Simple Multi Attribute Rating Technique</div>
                <div style="margin-bottom:6px"><i class="fas fa-chart-column"></i> 100 Produk Teranalisis</div>
                <div><i class="fas fa-trophy"></i> Ranking Otomatis &amp; Transparan</div>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL -->
    <div class="login-right">
        <div class="login-form-wrap fade-in">
            <div style="font-size:32px;margin-bottom:12px;"><i class="fas fa-lock" style="color:var(--orange-1)"></i></div>
            <h2>Masuk ke Sistem</h2>
            <p>Masukkan kredensial akun Anda untuk melanjutkan</p>

            <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control"
                           placeholder="Masukkan username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">
                    <i class="fas fa-rocket"></i> Masuk Sekarang
                </button>
            </form>


<p style="text-align:center;margin-top:20px;font-size:11px;color:var(--gray-500)">
                &copy; 2026 PT Rojofox — Sistem SMART DSS v1.0
            </p>
        </div>
    </div>
</div>
</body>
</html>
