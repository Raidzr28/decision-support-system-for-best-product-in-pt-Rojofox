<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';

$products = getProducts();
$weights  = getWeights();
$results  = calculateSMART($products, $weights);

$totalProducts  = count($products);
$totalMarginAll = array_sum(array_column($products, 'total_margin'));
$maxScore       = max(array_column($results, 'score'));
$avgScore       = round(array_sum(array_column($results, 'score')) / count($results) / $maxScore * 100, 1);

foreach ($results as &$r) {
    $r['score100'] = round($r['score'] / $maxScore * 100, 1);
}
unset($r);

$top3  = array_slice($results, 0, 3);
$top10 = array_slice($results, 0, 10);

// Distribusi kategori (sama seperti index.php)
$categories = ['Charger'=>0,'Kabel'=>0,'Powerbank'=>0,'PhoneHolder'=>0,'Projector'=>0,'Other'=>0];
foreach ($products as $p) {
    $code = substr($p['kode'], 0, 2);
    if      ($code === 'AD') $categories['Charger']++;
    elseif  ($code === 'DC') $categories['Kabel']++;
    elseif  ($code === 'PB') $categories['Powerbank']++;
    elseif  ($code === 'PH') $categories['PhoneHolder']++;
    elseif  ($code === 'PJ') $categories['Projector']++;
    else                     $categories['Other']++;
}

$medalColors = [
    1 => ['bg' => '#fef9c3', 'border' => '#f59e0b', 'icon' => '<i class="fas fa-medal" style="color:#F59E0B;font-size:26px"></i>', 'label' => 'Peringkat 1'],
    2 => ['bg' => '#f1f5f9', 'border' => '#94a3b8', 'icon' => '<i class="fas fa-medal" style="color:#94A3B8;font-size:26px"></i>', 'label' => 'Peringkat 2'],
    3 => ['bg' => '#fff7ed', 'border' => '#cd7f32', 'icon' => '<i class="fas fa-medal" style="color:#CD7F32;font-size:26px"></i>', 'label' => 'Peringkat 3'],
];
$medalIconsSmall = [
    '<i class="fas fa-medal" style="color:#f59e0b;font-size:14px"></i>',
    '<i class="fas fa-medal" style="color:#94a3b8;font-size:14px"></i>',
    '<i class="fas fa-medal" style="color:#cd7f32;font-size:14px"></i>',
];

$user = $_SESSION['user'] ?? ['nama' => 'Administrator'];
$pj   = htmlspecialchars($_GET['pj'] ?? $user['nama']);

// Waktu Indonesia
$bulan_id = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$hari_id  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$ts       = time() + (7 * 3600);
$hari     = $hari_id[gmdate('w', $ts)];
$tgl      = gmdate('j', $ts);
$bln      = $bulan_id[(int)gmdate('n', $ts)];
$thn      = gmdate('Y', $ts);
$jam      = gmdate('H:i', $ts);
$waktuCetak = "$hari, $tgl $bln $thn — Pukul $jam WIB";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak Statistik Dashboard — Rojo Fox</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
:root {
    --orange:   #FF6B35;
    --orange-lt:#FFF3EC;
    --dark:     #1A1A2E;
    --gray-50:  #F8F9FA;
    --gray-200: #E2E8F0;
    --gray-500: #64748B;
    --gray-700: #374151;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Source Sans 3', 'Segoe UI', sans-serif; background: #f0f0f0; color: var(--dark); font-size: 13px; }

/* ── TOOLBAR ── */
.toolbar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 999;
    background: var(--dark); padding: 10px 24px;
    display: flex; align-items: center; gap: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,.3);
}
.toolbar h2 { color: #fff; font-size: 15px; flex: 1; }
.btn-print {
    background: var(--orange); color: #fff; border: none;
    padding: 8px 20px; border-radius: 8px; font-size: 14px; font-weight: 700;
    cursor: pointer; display: flex; align-items: center; gap: 7px; transition: background .2s;
}
.btn-print:hover { background: #e65a25; }
.btn-back {
    background: transparent; color: #ccc; border: 1px solid #555;
    padding: 7px 16px; border-radius: 8px; font-size: 13px; font-weight: 600;
    cursor: pointer; text-decoration: none; display: flex; align-items: center; gap: 6px; transition: all .2s;
}
.btn-back:hover { border-color: #fff; color: #fff; }

/* ── PAGE ── */
.page-wrap {
    max-width: 794px; margin: 72px auto 40px;
    background: #fff; box-shadow: 0 4px 30px rgba(0,0,0,.15);
    border-radius: 4px; overflow: hidden;
}

/* ── KOP ── */
.kop { padding: 28px 36px 20px; border-bottom: 4px double var(--orange); position: relative; overflow: hidden; }
.kop::before {
    content: ''; position: absolute; inset: 0;
    background: linear-gradient(135deg, rgba(255,107,53,.04) 0%, transparent 60%);
    pointer-events: none;
}
.kop-inner { display: flex; align-items: flex-start; gap: 20px; }
.kop-logo img { width: 72px; height: auto; display: block; }
.kop-divider { width: 3px; align-self: stretch; background: linear-gradient(to bottom, var(--orange), transparent); border-radius: 2px; margin: 0 4px; }
.kop-text { flex: 1; }
.kop-toko { font-family: 'Playfair Display', Georgia, serif; font-size: 24px; font-weight: 800; color: var(--orange); letter-spacing: -0.5px; line-height: 1.1; margin-bottom: 4px; }
.kop-tagline { font-size: 10px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: var(--gray-500); margin-bottom: 10px; }
.kop-contacts { display: flex; flex-wrap: wrap; gap: 4px 16px; }
.kop-contact-item { font-size: 11px; color: var(--gray-700); display: flex; align-items: center; gap: 5px; }
.kop-address { margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--gray-200); font-size: 10.5px; color: var(--gray-500); line-height: 1.5; display: flex; align-items: flex-start; gap: 6px; }
.kop-address .icon { flex-shrink: 0; color: var(--orange); margin-top: 1px; }

/* ── TITLE BAR ── */
.doc-title-bar { background: linear-gradient(90deg, var(--dark) 0%, #2D2D44 100%); padding: 14px 36px; display: flex; align-items: center; justify-content: space-between; }
.doc-title-bar h1 { font-family: 'Playfair Display', serif; font-size: 16px; color: #fff; font-weight: 700; }
.doc-title-bar .waktu { font-size: 11px; color: rgba(255,255,255,.6); text-align: right; line-height: 1.5; }
.doc-title-bar .waktu strong { color: rgba(255,255,255,.9); display: block; font-size: 12px; }

/* ── BODY ── */
.body-section { padding: 20px 36px; }
.section-title {
    font-family: 'Playfair Display', serif; font-size: 14px; font-weight: 700; color: var(--dark);
    margin-bottom: 14px; display: flex; align-items: center; gap: 8px;
}
.section-title::after { content: ''; flex: 1; height: 1px; background: var(--gray-200); }

/* ── STAT CARDS ── */
.stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 8px; }
.stat-box {
    border: 1.5px solid var(--gray-200); border-radius: 10px; padding: 14px 12px;
    text-align: center; page-break-inside: avoid;
}
.stat-box .icon { font-size: 18px; color: var(--orange); margin-bottom: 6px; }
.stat-box .val { font-size: 17px; font-weight: 800; color: var(--dark); word-break: break-word; }
.stat-box .lbl { font-size: 10px; color: var(--gray-500); margin-top: 3px; }

/* ── TOP 3 CARDS ── */
.top3-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
.top-card {
    border-radius: 12px; padding: 16px 12px; border: 2px solid; text-align: center;
    page-break-inside: avoid;
}
.top-card.rank-1 { background: #fef9c3; border-color: #F59E0B; }
.top-card.rank-2 { background: #f1f5f9; border-color: #94A3B8; }
.top-card.rank-3 { background: #fff7ed; border-color: #CD7F32; }
.card-rank-label { font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; opacity: .7; margin: 4px 0 6px; }
.card-kode { font-size: 11px; font-weight: 700; background: rgba(255,255,255,.7); border-radius: 4px; padding: 1px 6px; display: inline-block; margin-bottom: 6px; }
.card-nama { font-size: 12px; font-weight: 700; line-height: 1.35; margin-bottom: 8px; min-height: 32px; }
.card-score { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 800; }
.card-score-label { font-size: 10px; opacity: .6; }

/* ── BOBOT & KATEGORI ── */
.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.bobot-row { margin-bottom: 10px; }
.bobot-row .top { display: flex; justify-content: space-between; font-size: 11.5px; margin-bottom: 3px; }
.bobot-row .top b { color: var(--orange); }
.bobot-bar-bg { height: 6px; background: var(--gray-200); border-radius: 3px; overflow: hidden; }
.bobot-bar-fill { height: 100%; background: var(--orange); border-radius: 3px; }
.kategori-row { display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid var(--gray-200); font-size: 12px; }
.kategori-row:last-child { border-bottom: none; }
.kategori-badge { background: var(--orange-lt); color: var(--orange); font-weight: 700; font-size: 11px; padding: 1px 9px; border-radius: 20px; }

/* ── TOP 10 TABLE ── */
.rank-table { width: 100%; border-collapse: collapse; }
.rank-table thead th { background: var(--dark); color: #fff; padding: 8px 10px; text-align: left; font-size: 10.5px; font-weight: 700; }
.rank-table thead th:first-child { border-radius: 8px 0 0 0; }
.rank-table thead th:last-child  { border-radius: 0 8px 0 0; }
.rank-table tbody tr { border-bottom: 1px solid var(--gray-200); }
.rank-table tbody tr:last-child { border-bottom: none; }
.rank-table tbody tr:nth-child(odd) { background: var(--gray-50); }
.rank-table tbody td { padding: 7px 10px; font-size: 11.5px; vertical-align: middle; }
.kode-badge { background: var(--orange-lt); color: var(--orange); font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 4px; border: 1px solid #FFD5C0; }
.score-pill-sm { background: var(--dark); color: #fff; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 20px; }

/* ── FOOTER ── */
.footer-section {
    padding: 20px 36px 28px; border-top: 1px solid var(--gray-200);
    display: flex; justify-content: space-between; align-items: flex-end; gap: 20px;
}
.catatan-waktu { background: var(--orange-lt); border: 1px solid #FFD5C0; border-radius: 8px; padding: 10px 16px; }
.catatan-waktu .cw-label { font-size: 10px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; }
.catatan-waktu .cw-val  { font-size: 13px; font-weight: 700; color: var(--dark); }
.catatan-waktu .cw-sub  { font-size: 10px; color: var(--gray-500); margin-top: 1px; }
.ttd-block { text-align: center; }
.ttd-label { font-size: 11px; color: var(--gray-700); margin-bottom: 56px; }
.ttd-name  { font-weight: 700; font-size: 13px; border-top: 2px solid var(--dark); padding-top: 5px; }
.ttd-role  { font-size: 10px; color: var(--gray-500); margin-top: 2px; }

/* ── PRINT ── */
@media print {
    body { background: #fff; font-size: 12px; }
    .toolbar { display: none !important; }
    .page-wrap { max-width: 100%; margin: 0; box-shadow: none; border-radius: 0; }
    .body-section { padding: 16px 28px; }
    .kop { padding: 20px 28px 16px; }
    .doc-title-bar { padding: 12px 28px; }
    .footer-section { padding: 16px 28px 24px; }
    @page { margin: 10mm; size: A4 portrait; }
}
</style>
</head>
<body>

<div class="toolbar">
    <h2><i class="fas fa-file-lines" style="color:var(--orange);margin-right:8px"></i> Preview Cetak Statistik Dashboard</h2>
    <a href="histori.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali</a>
    <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Cetak / Simpan PDF</button>
</div>

<div class="page-wrap">

    <!-- KOP SURAT -->
    <div class="kop">
        <div class="kop-inner">
            <div class="kop-logo">
                <img src="data:image/png;base64,<?= base64_encode(file_get_contents(__DIR__ . '/logo.png')) ?>" alt="Rojo Fox Logo">
            </div>
            <div class="kop-divider"></div>
            <div class="kop-text">
                <div class="kop-toko">Rojo Fox</div>
                <div class="kop-tagline">Sistem Pendukung Keputusan — Analisis Produk SMART</div>
                <div class="kop-contacts">
                    <div class="kop-contact-item"><i class="fab fa-instagram"></i> @rojofox.id</div>
                    <div class="kop-contact-item"><i class="fab fa-tiktok"></i> Rojo Fox</div>
                    <div class="kop-contact-item"><i class="fas fa-store"></i> Rojo Fox Official Store</div>
                </div>
                <div class="kop-address">
                    <span class="icon"><i class="fas fa-location-dot"></i></span>
                    <span>Sedayu City Kelapa Gading, Jl. Boulevard Selatan Blok SCBSA No 62, Rawa Terate, Cakung, Jakarta Timur 13920</span>
                </div>
            </div>
        </div>
    </div>

    <!-- TITLE -->
    <div class="doc-title-bar">
        <h1><i class="fas fa-gauge-high" style="color:var(--orange);margin-right:8px"></i> Laporan Statistik Dashboard</h1>
        <div class="waktu">
            <strong><?= $waktuCetak ?></strong>
            Dicetak oleh: <?= $pj ?>
        </div>
    </div>

    <!-- STAT CARDS -->
    <div class="body-section">
        <div class="section-title"><i class="fas fa-chart-simple" style="color:var(--orange)"></i> Ringkasan Umum</div>
        <div class="stat-grid">
            <div class="stat-box">
                <div class="icon"><i class="fas fa-box"></i></div>
                <div class="val"><?= $totalProducts ?></div>
                <div class="lbl">Total Produk</div>
            </div>
            <div class="stat-box">
                <div class="icon"><i class="fas fa-chart-line"></i></div>
                <div class="val" style="font-size:14px">Rp<?= number_format($totalMarginAll,0,',','.') ?></div>
                <div class="lbl">Total Margin Akumulasi</div>
            </div>
            <div class="stat-box">
                <div class="icon"><i class="fas fa-star"></i></div>
                <div class="val"><?= $avgScore ?>%</div>
                <div class="lbl">Rata-rata Skor SMART</div>
            </div>
            <div class="stat-box">
                <div class="icon"><i class="fas fa-trophy"></i></div>
                <div class="val"><?= htmlspecialchars($top3[0]['kode']) ?></div>
                <div class="lbl">Produk Terbaik Saat Ini</div>
            </div>
        </div>
    </div>

    <!-- TOP 3 -->
    <div class="body-section" style="padding-top:0">
        <div class="section-title"><i class="fas fa-trophy" style="color:#F59E0B"></i> Top 3 Produk Terbaik</div>
        <div class="top3-grid">
            <?php foreach ($top3 as $r):
                $c = $medalColors[$r['rank']];
            ?>
            <div class="top-card rank-<?= $r['rank'] ?>">
                <?= $c['icon'] ?>
                <div class="card-rank-label"><?= $c['label'] ?></div>
                <div class="card-kode"><?= htmlspecialchars($r['kode']) ?></div>
                <div class="card-nama"><?= htmlspecialchars($r['nama']) ?></div>
                <div class="card-score" style="color:<?= $c['border'] ?>"><?= $r['score100'] ?>%</div>
                <div class="card-score-label">Skor SMART</div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- BOBOT & KATEGORI -->
    <div class="body-section" style="padding-top:0">
        <div class="two-col">
            <div>
                <div class="section-title"><i class="fas fa-scale-balanced" style="color:var(--orange)"></i> Bobot Kriteria</div>
                <?php foreach ($weights as $k => $w): ?>
                <div class="bobot-row">
                    <div class="top"><span><?= $w['nama'] ?></span><b><?= round($w['bobot']*100,1) ?>%</b></div>
                    <div class="bobot-bar-bg"><div class="bobot-bar-fill" style="width:<?= $w['bobot']*100 ?>%"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div>
                <div class="section-title"><i class="fas fa-folder-open" style="color:var(--orange)"></i> Kategori Produk</div>
                <?php foreach ($categories as $cat => $cnt): if ($cnt === 0) continue; ?>
                <div class="kategori-row">
                    <span><?= $cat ?></span>
                    <span class="kategori-badge"><?= $cnt ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- TOP 10 TABLE -->
    <div class="body-section" style="padding-top:0">
        <div class="section-title"><i class="fas fa-ranking-star" style="color:var(--orange)"></i> Top 10 Produk</div>
        <table class="rank-table">
            <thead>
                <tr>
                    <th style="width:36px">#</th>
                    <th style="width:70px">Kode</th>
                    <th>Nama Produk</th>
                    <th style="width:60px">Terjual</th>
                    <th style="width:110px">Margin</th>
                    <th style="width:70px">Skor</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top10 as $r): ?>
                <tr>
                    <td><?= $r['rank'] <= 3 ? $medalIconsSmall[$r['rank']-1] : '#' . $r['rank'] ?></td>
                    <td><span class="kode-badge"><?= htmlspecialchars($r['kode']) ?></span></td>
                    <td style="font-weight:600"><?= htmlspecialchars($r['nama']) ?></td>
                    <td><?= number_format($r['terjual'],0,',','.') ?></td>
                    <td>Rp<?= number_format($r['total_margin'],0,',','.') ?></td>
                    <td><span class="score-pill-sm"><?= $r['score100'] ?>%</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- FOOTER -->
    <div class="footer-section">
        <div class="catatan-waktu">
            <div class="cw-label"><i class="fas fa-calendar-days" style="color:var(--orange);margin-right:4px"></i> Dicetak Pada</div>
            <div class="cw-val"><?= $waktuCetak ?></div>
            <div class="cw-sub">Total <?= $totalProducts ?> produk · Sistem SMART DSS · PT Rojofox</div>
        </div>
        <div class="ttd-block">
            <div class="ttd-label">Penanggung Jawab,</div>
            <div class="ttd-name"><?= $pj ?></div>
            <div class="ttd-role">Pengelola Sistem Rojo Fox</div>
        </div>
    </div>

</div>

</body>
</html>
