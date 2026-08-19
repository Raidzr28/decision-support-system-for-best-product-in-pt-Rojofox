<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';

$products = getProducts();
$weights  = getWeights();

// Custom bobot dari POST (bisa diteruskan dari hitung.php via GET params / session)
$customWeights = $weights;
$useCustom = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bobot'])) {
    $wInput = $_POST['bobot'] ?? [];
    $total  = 0;
    $newW   = [];
    foreach ($weights as $k => $w) {
        $val = floatval(str_replace(',','.',$wInput[$k] ?? $w['bobot']*100));
        $newW[$k] = $val / 100;
        $total += $val;
    }
    if (abs($total - 100) < 0.01) {
        foreach ($newW as $k => $v) $customWeights[$k]['bobot'] = $v;
        $useCustom = true;
    }
}

$results = calculateSMART($products, $customWeights);

// Normalisasi skor ke skala 0-100
$maxScore = max(array_column($results,'score'));
foreach ($results as &$r) {
    $r['score100'] = round($r['score'] / $maxScore * 100, 1);
}
unset($r);

// ── Cakupan cetak: seluruh produk atau hanya satu halaman ───────────────────
$perPage    = 10;
$totalRows  = count($results);
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$cetakMode  = $_POST['cetak_mode'] ?? 'all'; // 'all' | 'page'
$cetakPage  = max(1, min($totalPages, (int)($_POST['cetak_page'] ?? 1)));

if ($cetakMode === 'page') {
    $slice = array_slice($results, ($cetakPage - 1) * $perPage, $perPage);
    if ($cetakPage === 1) {
        $top3      = array_slice($slice, 0, 3);
        $tableRows = array_slice($slice, 3);
    } else {
        $top3      = [];
        $tableRows = $slice;
    }
} else {
    $top3      = array_slice($results, 0, 3);
    $tableRows = array_slice($results, 3);
}

$user = $_SESSION['user'] ?? ['nama' => 'Administrator'];
$penanggungJawab = $_POST['penanggung_jawab'] ?? $user['nama'];

// Waktu Indonesia
$bulan_id = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$hari_id  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$ts       = time() + (7 * 3600); // WIB UTC+7
$hari     = $hari_id[gmdate('w', $ts)];
$tgl      = gmdate('j', $ts);
$bln      = $bulan_id[(int)gmdate('n', $ts)];
$thn      = gmdate('Y', $ts);
$jam      = gmdate('H:i', $ts);
$waktuCetak = "$hari, $tgl $bln $thn — Pukul $jam WIB";

$medalColors = [
    1 => ['bg' => '#fef9c3', 'border' => '#f59e0b', 'text' => '#78350f', 'icon' => '<i class="fas fa-medal" style="color:#F59E0B;font-size:28px"></i>', 'label' => 'Peringkat 1', 'shine' => '#FCD34D'],
    2 => ['bg' => '#f1f5f9', 'border' => '#94a3b8', 'text' => '#1e293b', 'icon' => '<i class="fas fa-medal" style="color:#94A3B8;font-size:28px"></i>', 'label' => 'Peringkat 2', 'shine' => '#CBD5E1'],
    3 => ['bg' => '#fff7ed', 'border' => '#cd7f32', 'text' => '#7c2d12', 'icon' => '<i class="fas fa-medal" style="color:#CD7F32;font-size:28px"></i>', 'label' => 'Peringkat 3', 'shine' => '#F97316'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak Perhitungan SMART — Rojo Fox</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
:root {
    --orange:   #FF6B35;
    --orange-lt:#FFF3EC;
    --gold:     #F59E0B;
    --silver:   #94A3B8;
    --bronze:   #CD7F32;
    --dark:     #1A1A2E;
    --gray-50:  #F8F9FA;
    --gray-200: #E2E8F0;
    --gray-500: #64748B;
    --gray-700: #374151;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'Source Sans 3', 'Segoe UI', sans-serif;
    background: #f0f0f0;
    color: var(--dark);
    font-size: 13px;
}

/* ── NO-PRINT TOOLBAR ── */
.toolbar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 999;
    background: var(--dark);
    padding: 10px 24px;
    display: flex; align-items: center; gap: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,.3);
}
.toolbar h2 { color: #fff; font-size: 15px; flex: 1; }
.btn-print {
    background: var(--orange); color: #fff; border: none;
    padding: 8px 20px; border-radius: 8px; font-size: 14px; font-weight: 700;
    cursor: pointer; display: flex; align-items: center; gap: 7px;
    transition: background .2s;
}
.btn-print:hover { background: #e65a25; }
.btn-back {
    background: transparent; color: #ccc; border: 1px solid #555;
    padding: 7px 16px; border-radius: 8px; font-size: 13px; font-weight: 600;
    cursor: pointer; text-decoration: none; display: flex; align-items: center; gap: 6px;
    transition: all .2s;
}
.btn-back:hover { border-color: #fff; color: #fff; }

/* ── PAGE WRAP ── */
.page-wrap {
    max-width: 794px;
    margin: 72px auto 40px;
    background: #fff;
    box-shadow: 0 4px 30px rgba(0,0,0,.15);
    border-radius: 4px;
    overflow: hidden;
}

/* ── KOP SURAT ── */
.kop {
    padding: 28px 36px 20px;
    border-bottom: 4px double var(--orange);
    position: relative;
    overflow: hidden;
}
.kop::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0; bottom: 0;
    background: linear-gradient(135deg, rgba(255,107,53,.04) 0%, transparent 60%);
    pointer-events: none;
}
.kop-inner {
    display: flex; align-items: flex-start; gap: 20px;
}
.kop-logo img {
    width: 72px; height: auto;
    display: block;
}
.kop-divider {
    width: 3px; align-self: stretch;
    background: linear-gradient(to bottom, var(--orange), transparent);
    border-radius: 2px; margin: 0 4px;
}
.kop-text { flex: 1; }
.kop-toko {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 24px; font-weight: 800;
    color: var(--orange);
    letter-spacing: -0.5px;
    line-height: 1.1;
    margin-bottom: 4px;
}
.kop-tagline {
    font-size: 10px; font-weight: 600; letter-spacing: 2px;
    text-transform: uppercase; color: var(--gray-500);
    margin-bottom: 10px;
}
.kop-contacts {
    display: flex; flex-wrap: wrap; gap: 4px 16px;
}
.kop-contact-item {
    font-size: 11px; color: var(--gray-700);
    display: flex; align-items: center; gap: 5px;
}
.kop-contact-item .icon {
    font-size: 12px; width: 16px; text-align: center;
}
.kop-address {
    margin-top: 10px; padding-top: 10px;
    border-top: 1px dashed var(--gray-200);
    font-size: 10.5px; color: var(--gray-500); line-height: 1.5;
    display: flex; align-items: flex-start; gap: 6px;
}
.kop-address .icon { flex-shrink: 0; color: var(--orange); margin-top: 1px; }

/* ── JUDUL DOKUMEN ── */
.doc-title-bar {
    background: linear-gradient(90deg, var(--dark) 0%, #2D2D44 100%);
    padding: 14px 36px;
    display: flex; align-items: center; justify-content: space-between;
}
.doc-title-bar h1 {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 17px; color: #fff; font-weight: 700;
    letter-spacing: 0.2px;
}
.doc-title-bar .waktu {
    font-size: 11px; color: rgba(255,255,255,.6);
    text-align: right; line-height: 1.5;
}
.doc-title-bar .waktu strong { color: rgba(255,255,255,.9); display: block; font-size: 12px; }

/* ── BOBOT AKTIF ── */
.bobot-bar {
    padding: 10px 36px;
    background: var(--orange-lt);
    border-bottom: 1px solid #FFD5C0;
    display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
}
.bobot-bar .label { font-size: 11px; font-weight: 700; color: var(--gray-700); }
.bobot-badge {
    background: #fff; border: 1px solid #FFD5C0;
    padding: 2px 9px; border-radius: 20px;
    font-size: 11px; color: var(--gray-700);
}
.bobot-badge b { color: var(--orange); }

/* ── BODY ── */
.body-section { padding: 24px 36px; }
.section-title {
    font-family: 'Playfair Display', serif;
    font-size: 14px; font-weight: 700; color: var(--dark);
    margin-bottom: 16px;
    display: flex; align-items: center; gap: 8px;
}
.section-title::after {
    content: ''; flex: 1; height: 1px; background: var(--gray-200);
}

/* ── TOP 3 CARDS ── */
.top3-grid {
    display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px;
    margin-bottom: 8px;
}
.top-card {
    border-radius: 12px; padding: 18px 14px;
    position: relative; overflow: hidden;
    border: 2px solid;
}
.top-card::before {
    content: ''; position: absolute; top: -20px; right: -20px;
    width: 80px; height: 80px; border-radius: 50%;
    opacity: .12;
}
.top-card.rank-1 { background: #fef9c3; border-color: #F59E0B; }
.top-card.rank-1::before { background: #F59E0B; }
.top-card.rank-2 { background: #f1f5f9; border-color: #94A3B8; }
.top-card.rank-2::before { background: #94A3B8; }
.top-card.rank-3 { background: #fff7ed; border-color: #CD7F32; }
.top-card.rank-3::before { background: #CD7F32; }

.card-rank-badge {
    font-size: 28px; display: block; margin-bottom: 6px; line-height: 1;
}
.card-rank-label {
    font-size: 10px; font-weight: 700; letter-spacing: 1px;
    text-transform: uppercase; opacity: .7; margin-bottom: 6px;
}
.card-kode {
    font-size: 11px; font-weight: 700; letter-spacing: 0.5px;
    background: rgba(255,255,255,.7); border-radius: 4px;
    padding: 1px 6px; display: inline-block; margin-bottom: 7px;
}
.card-nama {
    font-size: 12px; font-weight: 700; line-height: 1.35;
    margin-bottom: 10px; min-height: 32px;
}
.card-score {
    font-family: 'Playfair Display', serif;
    font-size: 28px; font-weight: 800; line-height: 1;
    margin-bottom: 2px;
}
.card-score-label { font-size: 10px; opacity: .6; }
.card-stats {
    margin-top: 12px; padding-top: 10px;
    border-top: 1px solid rgba(0,0,0,.08);
    display: grid; grid-template-columns: 1fr 1fr; gap: 4px 8px;
}
.card-stat { font-size: 10.5px; }
.card-stat .s-label { color: var(--gray-500); font-size: 9.5px; display: block; }
.card-stat .s-val { font-weight: 700; }

/* ── TABLE TOP 4–10 ── */
.rank-table { width: 100%; border-collapse: collapse; }
.rank-table thead th {
    background: var(--dark); color: #fff;
    padding: 9px 10px; text-align: left;
    font-size: 10.5px; font-weight: 700; letter-spacing: 0.5px;
}
.rank-table thead th:first-child { border-radius: 8px 0 0 0; }
.rank-table thead th:last-child  { border-radius: 0 8px 0 0; }
.rank-table tbody tr { border-bottom: 1px solid var(--gray-200); }
.rank-table tbody tr:last-child { border-bottom: none; }
.rank-table tbody tr:nth-child(odd) { background: var(--gray-50); }
.rank-table tbody td { padding: 8px 10px; font-size: 11.5px; vertical-align: middle; }
.rank-badge {
    background: var(--dark); color: #fff;
    border-radius: 6px; padding: 2px 7px;
    font-size: 11px; font-weight: 700; display: inline-block;
}
.score-bar-wrap { display: flex; align-items: center; gap: 6px; }
.score-bar-bg {
    flex: 1; height: 6px; background: var(--gray-200); border-radius: 3px; overflow: hidden;
}
.score-bar-fill { height: 100%; border-radius: 3px; background: var(--orange); }
.score-val { font-weight: 700; color: var(--orange); font-size: 11px; min-width: 34px; }
.margin-val { font-size: 10.5px; }

/* ── FOOTER SECTION ── */
.footer-section {
    padding: 20px 36px 28px;
    border-top: 1px solid var(--gray-200);
    display: flex; justify-content: space-between; align-items: flex-end; gap: 20px;
}
.catatan-waktu {
    background: var(--orange-lt); border: 1px solid #FFD5C0;
    border-radius: 8px; padding: 10px 16px;
}
.catatan-waktu .cw-label { font-size: 10px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; }
.catatan-waktu .cw-val  { font-size: 13px; font-weight: 700; color: var(--dark); }
.catatan-waktu .cw-sub  { font-size: 10px; color: var(--gray-500); margin-top: 1px; }

.ttd-block { text-align: center; }
.ttd-label { font-size: 11px; color: var(--gray-700); margin-bottom: 56px; }
.ttd-name  { font-weight: 700; font-size: 13px; border-top: 2px solid var(--dark); padding-top: 5px; }
.ttd-role  { font-size: 10px; color: var(--gray-500); margin-top: 2px; }

/* ── PRINT STYLES ── */
@media print {
    body { background: #fff; font-size: 12px; }
    .toolbar { display: none !important; }
    .page-wrap { max-width: 100%; margin: 0; box-shadow: none; border-radius: 0; }
    .top3-grid { gap: 10px; }
    .body-section { padding: 18px 28px; }
    .kop { padding: 20px 28px 16px; }
    .doc-title-bar { padding: 12px 28px; }
    .footer-section { padding: 16px 28px 24px; }
    @page { margin: 10mm; size: A4 portrait; }
}
</style>
</head>
<body>

<!-- TOOLBAR (hidden on print) -->
<div class="toolbar">
    <h2><i class="fas fa-file-lines" style="color:var(--orange);margin-right:8px"></i> Preview Cetak Perhitungan SMART</h2>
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
                    <div class="kop-contact-item"><span class="icon"><i class="fab fa-instagram"></i></span> @rojofox.id</div>
                    <div class="kop-contact-item"><span class="icon"><i class="fab fa-tiktok"></i></span> Rojo Fox</div>
                    <div class="kop-contact-item"><span class="icon"><i class="fas fa-store"></i></span> Rojo Fox Official Store</div>
                </div>
                <div class="kop-address">
                    <span class="icon"><i class="fas fa-location-dot"></i></span>
                    <span>Sedayu City Kelapa Gading, Jl. Boulevard Selatan Blok SCBSA No 62, Rawa Terate, Cakung, Jakarta Timur 13920 — RT.1/RW.9, Cakung Bar., Kec. Cakung, Kota Jakarta Timur, DKI Jakarta 13920</span>
                </div>
            </div>
        </div>
    </div>

    <!-- JUDUL DOKUMEN -->
    <div class="doc-title-bar">
        <h1>
            <?= $cetakMode === 'page'
                ? "Laporan Hasil Perhitungan SMART — Halaman $cetakPage dari $totalPages"
                : "Laporan Hasil Perhitungan SMART — $totalRows Produk (Seluruhnya)" ?>
        </h1>
        <div class="waktu">
            <strong><?= $waktuCetak ?></strong>
            Dicetak oleh: <?= htmlspecialchars($penanggungJawab) ?>
        </div>
    </div>

    <!-- BOBOT AKTIF -->
    <div class="bobot-bar">
        <span class="label">Bobot Aktif:</span>
        <?php foreach($customWeights as $k => $w): ?>
        <span class="bobot-badge"><?= $w['nama'] ?>: <b><?= round($w['bobot']*100,1) ?>%</b></span>
        <?php endforeach; ?>
    </div>

    <!-- TOP 3 -->
    <?php if (!empty($top3)): ?>
    <div class="body-section">
        <div class="section-title"><i class="fas fa-trophy" style="color:#F59E0B"></i> Top 3 Produk Terbaik</div>
        <div class="top3-grid">
            <?php foreach($top3 as $r):
                $c = $medalColors[$r['rank']];
            ?>
            <div class="top-card rank-<?= $r['rank'] ?>">
                <span class="card-rank-badge"><?= $c['icon'] ?></span>
                <div class="card-rank-label"><?= $c['label'] ?></div>
                <div class="card-kode"><?= htmlspecialchars($r['kode']) ?></div>
                <div class="card-nama"><?= htmlspecialchars($r['nama']) ?></div>
                <div class="card-score"><?= $r['score100'] ?><span style="font-size:14px">%</span></div>
                <div class="card-score-label">Skor SMART</div>
                <div class="card-stats">
                    <div class="card-stat">
                        <span class="s-label">Terjual</span>
                        <span class="s-val"><?= number_format($r['terjual'],0,',','.') ?> unit</span>
                    </div>
                    <div class="card-stat">
                        <span class="s-label">Retur</span>
                        <span class="s-val"><?= $r['retur'] ?> unit</span>
                    </div>
                    <div class="card-stat" style="grid-column:1/-1">
                        <span class="s-label">Total Margin</span>
                        <span class="s-val">Rp<?= number_format($r['total_margin'],0,',','.') ?></span>
                    </div>
                    <div class="card-stat">
                        <span class="s-label">Stok</span>
                        <span class="s-val"><?= $r['stok'] ?></span>
                    </div>
                    <div class="card-stat">
                        <span class="s-label">Perputaran</span>
                        <span class="s-val"><?= $r['skala_label'] ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- TABEL PERINGKAT LAINNYA -->
    <?php if (!empty($tableRows)): ?>
    <div class="body-section" style="padding-top: 0">
        <div class="section-title">
            <i class="fas fa-list-ol" style="color:var(--orange)"></i>
            <?php if (!empty($top3)): ?>
                Peringkat <?= $top3[0]['rank'] + count($top3) ?> – <?= $top3[0]['rank'] + count($top3) + count($tableRows) - 1 ?> Lainnya
            <?php else: ?>
                Peringkat <?= $tableRows[0]['rank'] ?> – <?= $tableRows[count($tableRows)-1]['rank'] ?>
            <?php endif; ?>
        </div>
        <table class="rank-table">
            <thead>
                <tr>
                    <th style="width:48px">Rank</th>
                    <th style="width:70px">Kode</th>
                    <th>Nama Produk</th>
                    <th style="width:60px">Terjual</th>
                    <th style="width:100px">Total Margin</th>
                    <th style="width:40px">Stok</th>
                    <th style="width:65px">Perputaran</th>
                    <th style="width:38px">Retur</th>
                    <th style="width:110px">Skor SMART</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($tableRows as $r): ?>
                <tr>
                    <td><span class="rank-badge">#<?= $r['rank'] ?></span></td>
                    <td style="font-size:10.5px;font-weight:700;color:var(--orange)"><?= htmlspecialchars($r['kode']) ?></td>
                    <td style="font-weight:600;max-width:160px"><?= htmlspecialchars($r['nama']) ?></td>
                    <td><?= number_format($r['terjual'],0,',','.') ?></td>
                    <td class="margin-val">Rp<?= number_format($r['total_margin'],0,',','.') ?></td>
                    <td><?= $r['stok'] ?></td>
                    <td style="font-size:10.5px"><?= $r['skala_label'] ?></td>
                    <td style="text-align:center"><?= $r['retur'] ?></td>
                    <td>
                        <div class="score-bar-wrap">
                            <div class="score-bar-bg">
                                <div class="score-bar-fill" style="width:<?= $r['score100'] ?>%"></div>
                            </div>
                            <span class="score-val"><?= $r['score100'] ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- FOOTER: CATATAN WAKTU + TTD -->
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

</div><!-- end .page-wrap -->

</body>
</html>
