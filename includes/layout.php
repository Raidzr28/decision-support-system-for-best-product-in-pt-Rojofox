<?php
// Usage: include 'includes/layout.php'; at top of each page
// Set $page = 'home'|'hitung'|'histori'|'tutorial' before including
$user = $_SESSION['user'] ?? ['nama'=>'Guest','role'=>'Guest'];
$pageLabels = [
    'home'     => ['title'=>'Dashboard','sub'=>'Ringkasan & Overview'],
    'hitung'   => ['title'=>'Perhitungan SMART','sub'=>'Analisis & Perankingan Produk'],
    'grafik'   => ['title'=>'Visualisasi Grafik','sub'=>'Bar Chart, Scatter Plot & Radar Chart'],
    'histori'  => ['title'=>'Histori Perhitungan','sub'=>'Riwayat Analisis Sebelumnya'],
    'import'   => ['title'=>'Import Data Alternatif','sub'=>'Upload Excel & Perbarui Data Produk'],
    'tutorial' => ['title'=>'Tutorial Penggunaan','sub'=>'Panduan Metode SMART'],
];
$cur = $pageLabels[$page ?? 'home'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $cur['title'] ?> — PT Rojofox SMART DSS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
/* FA icon sizing helpers */
.nav-item .fa, .nav-item .fas, .nav-item .far { width:18px; text-align:center; }
.btn .fa, .btn .fas, .btn .far, .btn .fab { margin-right:5px; }
</style>
</head>
<body>
<?php include __DIR__ . '/splash.php'; ?>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="index.php" class="navbar-brand">
        <div class="navbar-logo">
            <img src="logo.png" alt="Rojofox" style="width:22px;height:auto;filter:brightness(0) invert(1);display:block;">
        </div>
        <div>
            <div class="navbar-brand-name">Rojofox</div>
            <div class="navbar-brand-sub">SMART DSS</div>
        </div>
    </a>

    <div class="navbar-nav">
        <a href="index.php"    class="nav-item <?= ($page==='home'   ?'active':'') ?>"><i class="fas fa-house"></i>            <span>Dashboard</span></a>
        <a href="hitung.php"   class="nav-item <?= ($page==='hitung' ?'active':'') ?>"><i class="fas fa-chart-bar"></i>        <span>Perhitungan</span></a>
        <a href="grafik.php"   class="nav-item <?= ($page==='grafik' ?'active':'') ?>"><i class="fas fa-chart-pie"></i>        <span>Grafik</span></a>
        <a href="histori.php"  class="nav-item <?= ($page==='histori'?'active':'') ?>"><i class="fas fa-clock-rotate-left"></i><span>Histori</span></a>
        <?php if(canImport()): ?>
        <a href="import.php"   class="nav-item <?= ($page==='import' ?'active':'') ?>"><i class="fas fa-file-import"></i>      <span>Import Data</span></a>
        <?php endif; ?>
        <a href="tutorial.php" class="nav-item <?= ($page==='tutorial'?'active':'') ?>"><i class="fas fa-book-open"></i>       <span>Tutorial</span></a>
    </div>

    <div class="navbar-user">
        <div class="user-avatar"><?= strtoupper(substr($user['nama'],0,1)) ?></div>
        <div class="navbar-user-info">
            <div class="user-name"><?= htmlspecialchars($user['nama']) ?></div>
            <div class="user-role"><?= htmlspecialchars($user['role']) ?></div>
        </div>
        <?php
        $roleBadgeStyle = match(getUserRole()) {
            'Admin'   => 'background:#FF6B35;color:#fff',
            'Manager' => 'background:#4F8EF7;color:#fff',
            default   => 'background:#34C759;color:#fff',
        };
        ?>
        <span style="<?= $roleBadgeStyle ?>;font-size:10px;font-weight:700;padding:3px 9px;border-radius:20px;letter-spacing:.4px">
            <?= htmlspecialchars(getUserRole()) ?>
        </span>
        <a href="logout.php" class="btn-logout"><i class="fas fa-right-from-bracket"></i> Keluar</a>
    </div>
</nav>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <div>
            <div class="topbar-title"><?= $cur['title'] ?></div>
            <div class="topbar-sub"><?= $cur['sub'] ?></div>
        </div>
        <div class="topbar-actions">
            <span class="badge badge-top"><i class="fas fa-calendar-days"></i> <?= date('d M Y') ?></span>
        </div>
    </div>
    <div class="content fade-in">
