<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';

$products = getProducts();
$weights  = getWeights();

// Custom bobot dari GET/POST (bobot aktif yang sedang ditampilkan di hitung.php)
$customWeights = $weights;
$wInput = $_GET['bobot'] ?? $_POST['bobot'] ?? [];
if (is_array($wInput)) {
    $total = 0;
    $newW  = [];
    foreach ($weights as $k => $w) {
        $val = floatval(str_replace(',', '.', $wInput[$k] ?? $w['bobot'] * 100));
        $newW[$k] = $val / 100;
        $total += $val;
    }
    if (abs($total - 100) < 0.5) {
        foreach ($newW as $k => $v) $customWeights[$k]['bobot'] = $v;
    }
}

$results = calculateSMART($products, $customWeights);
$maxScore = max(array_column($results, 'score'));
foreach ($results as &$r) {
    $r['score100'] = round($r['score'] / $maxScore * 100, 1);
}
unset($r);

$kode = $_GET['kode'] ?? $_POST['kode'] ?? '';
$product = null;
foreach ($results as $r) {
    if ($r['kode'] === $kode) { $product = $r; break; }
}
if (!$product) {
    die('Produk tidak ditemukan.');
}

$user = $_SESSION['user'] ?? ['nama' => 'Administrator'];
$penanggungJawab = $_GET['penanggung_jawab'] ?? $_POST['penanggung_jawab'] ?? $user['nama'];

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

$medalColors = [
    1 => ['icon' => '<i class="fas fa-medal" style="color:#F59E0B;font-size:26px"></i>', 'bg' => '#fef9c3', 'border' => '#f59e0b'],
    2 => ['icon' => '<i class="fas fa-medal" style="color:#94A3B8;font-size:26px"></i>', 'bg' => '#f1f5f9', 'border' => '#94a3b8'],
    3 => ['icon' => '<i class="fas fa-medal" style="color:#CD7F32;font-size:26px"></i>', 'bg' => '#fff7ed', 'border' => '#cd7f32'],
];
$hero = $medalColors[$product['rank']] ?? ['icon' => '<i class="fas fa-circle-dot" style="color:#FF6B35;font-size:22px"></i>', 'bg' => '#FFF3EC', 'border' => '#FF6B35'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak Detail Produk — Rojo Fox</title>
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
.body-section { padding: 24px 36px; }
.section-title {
    font-family: 'Playfair Display', serif; font-size: 14px; font-weight: 700; color: var(--dark);
    margin-bottom: 16px; display: flex; align-items: center; gap: 8px;
}
.section-title::after { content: ''; flex: 1; height: 1px; background: var(--gray-200); }

/* ── HERO CARD ── */
.hero-card {
    border-radius: 12px; padding: 20px 22px; border: 2px solid <?= $hero['border'] ?>;
    background: <?= $hero['bg'] ?>; display: flex; align-items: center; gap: 20px; margin-bottom: 8px;
}
.hero-icon { flex-shrink: 0; }
.hero-kode { font-size: 11px; font-weight: 700; letter-spacing: 0.5px; background: rgba(255,255,255,.7); border-radius: 4px; padding: 2px 8px; display: inline-block; margin-bottom: 6px; }
.hero-nama { font-family: 'Playfair Display', serif; font-size: 17px; font-weight: 700; color: var(--dark); margin-bottom: 8px; }
.hero-stats { display: flex; gap: 24px; flex-wrap: wrap; }
.hero-stat .s-label { font-size: 10px; color: var(--gray-500); text-transform: uppercase; letter-spacing: .5px; }
.hero-stat .s-val { font-size: 14px; font-weight: 700; color: var(--dark); }
.hero-score { margin-left: auto; text-align: center; flex-shrink: 0; }
.hero-score .sc-val { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 800; color: var(--orange); line-height: 1; }
.hero-score .sc-label { font-size: 10px; color: var(--gray-500); }

/* ── RINCIAN TABLE ── */
.rincian-table { width: 100%; border-collapse: collapse; }
.rincian-table thead th {
    background: var(--dark); color: #fff; padding: 9px 10px; text-align: left;
    font-size: 10.5px; font-weight: 700; letter-spacing: 0.5px;
}
.rincian-table thead th:first-child { border-radius: 8px 0 0 0; }
.rincian-table thead th:last-child  { border-radius: 0 8px 0 0; }
.rincian-table tbody tr { border-bottom: 1px solid var(--gray-200); }
.rincian-table tbody tr:last-child { border-bottom: none; }
.rincian-table tbody tr:nth-child(odd) { background: var(--gray-50); }
.rincian-table tbody td { padding: 9px 10px; font-size: 11.5px; vertical-align: middle; }
.util-val { font-weight: 700; color: var(--orange); }
.bound-info { font-size: 10px; color: var(--gray-500); }

.formula-note {
    font-size: 11px; color: var(--gray-500); margin-bottom: 12px; padding: 10px 14px;
    background: var(--orange-lt); border-radius: 8px; border: 1px solid #FFD5C0;
}
.formula-note b { color: var(--dark); }

.final-score-box {
    margin-top: 14px; padding: 14px 18px; background: var(--orange-lt); border-radius: 10px;
    border: 1px solid #FFD5C0; display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap;
}
.final-score-box .fs-label { font-size: 13px; color: var(--gray-700); }
.final-score-box .fs-val { font-size: 22px; font-weight: 800; color: var(--orange); }
.final-score-box .fs-sub { font-size: 11px; color: var(--gray-500); width: 100%; }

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
    .body-section { padding: 18px 28px; }
    .kop { padding: 20px 28px 16px; }
    .doc-title-bar { padding: 12px 28px; }
    .footer-section { padding: 16px 28px 24px; }
    @page { margin: 10mm; size: A4 portrait; }
}
</style>
</head>
<body>

<div class="toolbar">
    <h2><i class="fas fa-file-lines" style="color:var(--orange);margin-right:8px"></i> Preview Cetak Detail Produk</h2>
    <a href="hitung.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali</a>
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
        <h1><i class="fas fa-magnifying-glass" style="color:var(--orange);margin-right:8px"></i> Detail Perhitungan SMART — <?= htmlspecialchars($product['kode']) ?></h1>
        <div class="waktu">
            <strong><?= $waktuCetak ?></strong>
            Dicetak oleh: <?= htmlspecialchars($penanggungJawab) ?>
        </div>
    </div>

    <div class="body-section">

        <!-- HERO -->
        <div class="hero-card">
            <div class="hero-icon"><?= $hero['icon'] ?></div>
            <div>
                <div class="hero-kode"><?= htmlspecialchars($product['kode']) ?></div>
                <div class="hero-nama"><?= htmlspecialchars($product['nama']) ?></div>
                <div class="hero-stats">
                    <div class="hero-stat"><div class="s-label">Peringkat</div><div class="s-val">#<?= $product['rank'] ?></div></div>
                    <div class="hero-stat"><div class="s-label">Terjual</div><div class="s-val"><?= number_format($product['terjual'],0,',','.') ?> unit</div></div>
                    <div class="hero-stat"><div class="s-label">Total Margin</div><div class="s-val">Rp<?= number_format($product['total_margin'],0,',','.') ?></div></div>
                    <div class="hero-stat"><div class="s-label">Stok</div><div class="s-val"><?= $product['stok'] ?> unit</div></div>
                    <div class="hero-stat"><div class="s-label">Perputaran</div><div class="s-val"><?= $product['perputaran'] ?> hari (<?= $product['skala_label'] ?>)</div></div>
                    <div class="hero-stat"><div class="s-label">Retur</div><div class="s-val"><?= $product['retur'] ?> unit</div></div>
                </div>
            </div>
            <div class="hero-score">
                <div class="sc-val"><?= $product['score100'] ?>%</div>
                <div class="sc-label">Skor SMART</div>
            </div>
        </div>

        <!-- RINCIAN -->
        <div style="margin-top:22px">
            <div class="section-title"><i class="fas fa-ruler-combined" style="color:var(--orange)"></i> Rincian Normalisasi &amp; Utilitas</div>
            <div class="formula-note">
                <i class="fas fa-circle-info"></i>
                Metode: <b>SMART — Normalisasi Min-Max</b>. Benefit = (C − Cmin) / (Cmax − Cmin), Cost = (Cmax − C) / (Cmax − Cmin). Nilai dipakai apa adanya tanpa cap outlier.
            </div>
            <table class="rincian-table">
                <thead>
                    <tr>
                        <th>Kriteria</th>
                        <th>Nilai (C)</th>
                        <th>Cmin – Cmax</th>
                        <th>Normalisasi</th>
                        <th>Bobot</th>
                        <th>Utilitas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customWeights as $k => $w):
                        $d = $product['detail'][$k];
                        $boundInfo = $k === 'K04'
                            ? $d['min'] . ' – ' . $d['max']
                            : number_format($d['min'],0,',','.') . ' – ' . number_format($d['max'],0,',','.');
                    ?>
                    <tr>
                        <td style="font-weight:600"><?= $k ?>: <?= $w['nama'] ?></td>
                        <td><?= number_format($d['raw'],0,',','.') ?></td>
                        <td class="bound-info"><?= $boundInfo ?></td>
                        <td><?= $d['norm'] ?></td>
                        <td><?= round($w['bobot']*100) ?>%</td>
                        <td class="util-val"><?= $d['util'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="final-score-box">
                <span class="fs-label">Skor SMART =</span>
                <span class="fs-val"><?= $product['score100'] ?>%</span>
                <span class="fs-sub">Nilai mentah: <?= $product['score'] ?> &nbsp;|&nbsp; Relatif terhadap produk terbaik (Peringkat #1)</span>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer-section">
        <div class="catatan-waktu">
            <div class="cw-label"><i class="fas fa-calendar-days" style="color:var(--orange);margin-right:4px"></i> Catatan Waktu Perhitungan</div>
            <div class="cw-val"><?= $waktuCetak ?></div>
            <div class="cw-sub">Zona Waktu: WIB (UTC+7) · Metode: SMART (Simple Multi-Attribute Rating Technique)</div>
        </div>
        <div class="ttd-block">
            <div class="ttd-label">Penanggung Jawab,</div>
            <div class="ttd-name"><?= htmlspecialchars($penanggungJawab) ?></div>
            <div class="ttd-role">Pengelola Sistem Rojo Fox</div>
        </div>
    </div>

</div>

</body>
</html>
