<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';

$historyAll = getHistory();
$user       = $_SESSION['user'] ?? ['nama' => 'Administrator'];
$pj         = htmlspecialchars($_GET['pj'] ?? $user['nama']);

// ── Cetak satu sesi saja (?id=...) atau seluruh riwayat ──────────────────────
$filterId = $_GET['id'] ?? null;
if ($filterId !== null) {
    $found = null; $foundIdx = null;
    foreach ($historyAll as $i => $h) {
        if ($h['id'] === $filterId) { $found = $h; $foundIdx = $i; break; }
    }
    $history       = $found !== null ? [$found] : [];
    $sesiNumberMap = $found !== null ? [0 => count($historyAll) - $foundIdx] : [];
} else {
    $history       = $historyAll;
    $sesiNumberMap = [];
    foreach ($historyAll as $i => $h) $sesiNumberMap[$i] = count($historyAll) - $i;
}
$isSingle = $filterId !== null && !empty($history);

$bulan_id = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$hari_id  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$ts       = time() + (7 * 3600);
$waktuCetak = $hari_id[gmdate('w',$ts)] . ', ' . gmdate('j',$ts) . ' ' . $bulan_id[(int)gmdate('n',$ts)] . ' ' . gmdate('Y',$ts) . ' — Pukul ' . gmdate('H:i',$ts) . ' WIB';

$kNames     = ['K01'=>'Terjual','K02'=>'Margin','K03'=>'Stok','K04'=>'Perputaran','K05'=>'Retur'];
$rankIcons  = [1=>'🥇',2=>'🥈',3=>'🥉',4=>'④',5=>'⑤'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak Riwayat SMART — Rojo Fox</title>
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

/* ── HISTORY ENTRIES ── */
.body-section { padding: 20px 36px; }

.history-entry {
    border: 1px solid var(--gray-200); border-radius: 10px;
    margin-bottom: 16px; overflow: hidden;
    page-break-inside: avoid;
}
.history-entry:last-child { margin-bottom: 0; }

.entry-header {
    background: linear-gradient(90deg, var(--dark) 0%, #2D2D44 100%);
    padding: 10px 16px;
    display: flex; align-items: center; gap: 16px;
}
.entry-num { font-size: 13px; font-weight: 700; color: #fff; }
.entry-date { font-size: 11px; color: rgba(255,255,255,.7); }
.entry-date i { color: var(--orange); margin-right: 4px; }
.entry-user { font-size: 11px; color: rgba(255,255,255,.7); margin-left: auto; }
.entry-user i { color: var(--orange); margin-right: 4px; }

.entry-body { display: grid; grid-template-columns: auto 1fr; gap: 0; }

.entry-bobot {
    padding: 12px 16px;
    background: var(--orange-lt);
    border-right: 1px solid #FFD5C0;
    display: flex; flex-direction: column; gap: 6px;
    justify-content: center; min-width: 130px;
}
.entry-bobot-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--gray-500); margin-bottom: 4px; }
.bobot-item { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
.bobot-item .k-name { font-size: 11px; color: var(--gray-700); }
.bobot-item .k-val  { font-size: 12px; font-weight: 800; color: var(--orange); }

.entry-top5 { padding: 12px 16px; }
.entry-top5-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--gray-500); margin-bottom: 8px; }

.top5-table { width: 100%; border-collapse: collapse; }
.top5-table th { font-size: 10px; font-weight: 700; color: var(--gray-500); text-align: left; padding: 4px 8px 6px; border-bottom: 1px solid var(--gray-200); }
.top5-table td { font-size: 11.5px; padding: 5px 8px; vertical-align: middle; }
.top5-table tr:not(:last-child) td { border-bottom: 1px solid var(--gray-200); }
.top5-table tr:nth-child(even) td { background: var(--gray-50); }
.rank-icon { font-size: 15px; }
.kode-badge { background: var(--orange-lt); color: var(--orange); font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 4px; border: 1px solid #FFD5C0; }
.score-chip { background: var(--dark); color: #fff; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 20px; }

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
    body { background: #fff; }
    .toolbar { display: none !important; }
    .page-wrap { max-width: 100%; margin: 0; box-shadow: none; border-radius: 0; }
    .body-section { padding: 16px 28px; }
    .kop { padding: 20px 28px 16px; }
    .doc-title-bar { padding: 12px 28px; }
    .footer-section { padding: 16px 28px 24px; }
    .history-entry { margin-bottom: 12px; }
    @page { margin: 10mm; size: A4 portrait; }
}
</style>
</head>
<body>

<div class="toolbar">
    <h2><i class="fas fa-file-lines" style="color:var(--orange);margin-right:8px"></i>
        Preview Cetak <?= $isSingle ? 'Sesi Perhitungan #' . $sesiNumberMap[0] : 'Riwayat Perhitungan SMART' ?>
    </h2>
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
        <h1><i class="fas fa-clock-rotate-left" style="color:var(--orange);margin-right:8px"></i>
            <?= $isSingle
                ? 'Laporan Sesi Perhitungan SMART — Sesi #' . $sesiNumberMap[0]
                : 'Laporan Riwayat Perhitungan SMART — ' . count($history) . ' Sesi' ?>
        </h1>
        <div class="waktu">
            <strong><?= $waktuCetak ?></strong>
            Dicetak oleh: <?= $pj ?>
        </div>
    </div>

    <!-- HISTORY -->
    <div class="body-section">
        <?php if (empty($history)): ?>
        <p style="text-align:center;color:var(--gray-500);padding:40px 0">
            <?= $filterId !== null ? 'Sesi riwayat tidak ditemukan.' : 'Belum ada riwayat perhitungan.' ?>
        </p>
        <?php else: ?>
        <?php foreach ($history as $idx => $h): ?>
        <div class="history-entry">
            <div class="entry-header">
                <span class="entry-num"><i class="fas fa-chart-bar" style="color:var(--orange)"></i> Sesi Perhitungan #<?= $sesiNumberMap[$idx] ?></span>
                <span class="entry-date"><i class="fas fa-clock"></i><?= date('d M Y, H:i', strtotime($h['tanggal'])) ?></span>
                <span class="entry-user"><i class="fas fa-user"></i><?= htmlspecialchars($h['user']) ?></span>
            </div>
            <div class="entry-body">
                <!-- BOBOT -->
                <div class="entry-bobot">
                    <div class="entry-bobot-title">Bobot Kriteria</div>
                    <?php foreach($h['bobot'] as $k => $b): ?>
                    <div class="bobot-item">
                        <span class="k-name"><?= $kNames[$k] ?? $k ?></span>
                        <span class="k-val"><?= $b ?>%</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <!-- TOP 5 -->
                <div class="entry-top5">
                    <div class="entry-top5-title">Top 5 Hasil Saat Itu</div>
                    <table class="top5-table">
                        <thead>
                            <tr>
                                <th style="width:32px">Rank</th>
                                <th style="width:70px">Kode</th>
                                <th>Nama Produk</th>
                                <th style="width:60px;text-align:right">Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($h['top5'] as $ri => $r): ?>
                            <tr>
                                <td><span class="rank-icon"><?= ['🥇','🥈','🥉','④','⑤'][$ri] ?? ($ri+1) ?></span></td>
                                <td><span class="kode-badge"><?= htmlspecialchars($r['kode']) ?></span></td>
                                <td style="font-weight:600"><?= htmlspecialchars($r['nama']) ?></td>
                                <td style="text-align:right"><span class="score-chip"><?= $r['score'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- FOOTER -->
    <div class="footer-section">
        <div class="catatan-waktu">
            <div class="cw-label"><i class="fas fa-calendar-days" style="color:var(--orange);margin-right:4px"></i> Dicetak Pada</div>
            <div class="cw-val"><?= $waktuCetak ?></div>
            <div class="cw-sub">Total <?= count($history) ?> sesi · Sistem SMART DSS · PT Rojofox</div>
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
