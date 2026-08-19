<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';

$products = getProducts();
$weights  = getWeights();
$results  = calculateSMART($products, $weights);

$maxScore = max(array_column($results, 'score'));
foreach ($results as &$r) {
    $r['score100'] = round($r['score'] / $maxScore * 100, 1);
}
unset($r);

$top10       = array_slice($results, 0, 10);
$chartLabels = json_encode(array_map(fn($r) => $r['kode'], $top10));
$chartScores = json_encode(array_map(fn($r) => $r['score100'], $top10));
$chartNames  = json_encode(array_map(fn($r) => htmlspecialchars($r['nama']), $top10));

$scatterData = json_encode(array_map(fn($r) => [
    'x'          => (int)$r['terjual'],
    'y'          => (int)$r['total_margin'],
    'r'          => max(5, min(22, round($r['score100'] / 8))),
    'kode'       => $r['kode'],
    'nama'       => htmlspecialchars($r['nama']),
    'score'      => $r['score100'],
    'rank'       => $r['rank'],
    'margin_fmt' => 'Rp' . number_format($r['total_margin'], 0, ',', '.'),
], $results));

$medalIcons = [
    '<i class="fas fa-medal" style="color:#f59e0b;font-size:16px"></i>',
    '<i class="fas fa-medal" style="color:#94a3b8;font-size:16px"></i>',
    '<i class="fas fa-medal" style="color:#cd7f32;font-size:16px"></i>',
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
<title>Cetak Grafik SMART — Rojo Fox</title>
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
.chart-box {
    border: 1px solid var(--gray-200); border-radius: 10px; padding: 16px;
    page-break-inside: avoid; margin-bottom: 10px;
}

/* ── MINI TABLE ── */
.mini-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
.mini-table thead th {
    background: var(--dark); color: #fff; padding: 8px 10px; text-align: left;
    font-size: 10.5px; font-weight: 700;
}
.mini-table thead th:first-child { border-radius: 8px 0 0 0; }
.mini-table thead th:last-child  { border-radius: 0 8px 0 0; }
.mini-table tbody tr { border-bottom: 1px solid var(--gray-200); }
.mini-table tbody tr:last-child { border-bottom: none; }
.mini-table tbody tr:nth-child(odd) { background: var(--gray-50); }
.mini-table tbody td { padding: 7px 10px; font-size: 11.5px; vertical-align: middle; }
.kode-badge { background: var(--orange-lt); color: var(--orange); font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 4px; border: 1px solid #FFD5C0; }
.score-bar-wrap { display: flex; align-items: center; gap: 6px; }
.score-bar-bg { flex: 1; height: 6px; background: var(--gray-200); border-radius: 3px; overflow: hidden; }
.score-bar-fill { height: 100%; border-radius: 3px; background: var(--orange); }
.score-val { font-weight: 700; color: var(--orange); font-size: 11px; min-width: 34px; }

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
    .chart-box { page-break-inside: avoid; }
    @page { margin: 10mm; size: A4 portrait; }
}
</style>
</head>
<body>

<div class="toolbar">
    <h2><i class="fas fa-file-lines" style="color:var(--orange);margin-right:8px"></i> Preview Cetak Grafik SMART</h2>
    <a href="grafik.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali</a>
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
        <h1><i class="fas fa-chart-pie" style="color:var(--orange);margin-right:8px"></i> Laporan Visualisasi Grafik SMART</h1>
        <div class="waktu">
            <strong><?= $waktuCetak ?></strong>
            Dicetak oleh: <?= $pj ?>
        </div>
    </div>

    <!-- BAR CHART -->
    <div class="body-section">
        <div class="section-title"><i class="fas fa-chart-bar" style="color:var(--orange)"></i> Perbandingan Skor SMART — Peringkat 1–10</div>
        <div class="chart-box">
            <div style="position:relative;width:100%;height:260px">
                <canvas id="scoreChart"></canvas>
            </div>
        </div>
        <table class="mini-table">
            <thead>
                <tr><th style="width:36px">#</th><th style="width:70px">Kode</th><th>Nama Produk</th><th style="width:110px">Skor SMART</th></tr>
            </thead>
            <tbody>
                <?php foreach ($top10 as $r): ?>
                <tr>
                    <td><?= $r['rank'] <= 3 ? $medalIcons[$r['rank']-1] : '#' . $r['rank'] ?></td>
                    <td><span class="kode-badge"><?= htmlspecialchars($r['kode']) ?></span></td>
                    <td style="font-weight:600"><?= htmlspecialchars($r['nama']) ?></td>
                    <td>
                        <div class="score-bar-wrap">
                            <div class="score-bar-bg"><div class="score-bar-fill" style="width:<?= $r['score100'] ?>%"></div></div>
                            <span class="score-val"><?= $r['score100'] ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- SCATTER PLOT -->
    <div class="body-section" style="padding-top:0">
        <div class="section-title"><i class="fas fa-circle-dot" style="color:var(--orange)"></i> Scatter Plot: Jumlah Terjual vs Total Margin</div>
        <div class="chart-box">
            <div style="position:relative;width:100%;height:300px">
                <canvas id="scatterChart"></canvas>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer-section">
        <div class="catatan-waktu">
            <div class="cw-label"><i class="fas fa-calendar-days" style="color:var(--orange);margin-right:4px"></i> Dicetak Pada</div>
            <div class="cw-val"><?= $waktuCetak ?></div>
            <div class="cw-sub">Total <?= count($results) ?> produk · Sistem SMART DSS · PT Rojofox</div>
        </div>
        <div class="ttd-block">
            <div class="ttd-label">Penanggung Jawab,</div>
            <div class="ttd-name"><?= $pj ?></div>
            <div class="ttd-role">Pengelola Sistem Rojo Fox</div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
var _barLabels = <?= $chartLabels ?>;
var _barScores = <?= $chartScores ?>;
var _barNames  = <?= $chartNames ?>;
var _scatter   = <?= $scatterData ?>;

var barColors = _barScores.map(function(_, i) {
    return i===0?'#f59e0b':i===1?'#94a3b8':i===2?'#cd7f32':'rgba(255,107,53,0.82)';
});
new Chart(document.getElementById('scoreChart'), {
    type: 'bar',
    data: { labels:_barLabels, datasets:[{ label:'Nilai SMART (%)', data:_barScores,
        backgroundColor:barColors, borderColor:barColors, borderWidth:2, borderRadius:8, borderSkipped:false }] },
    options: {
        responsive:true, maintainAspectRatio:false, animation:false,
        plugins: {
            legend:{display:false},
            tooltip:{ callbacks:{
                title:function(it){return '#'+(it[0].dataIndex+1)+' — '+_barNames[it[0].dataIndex];},
                label:function(it){return 'Skor SMART: '+it.parsed.y+'%';}
            }, backgroundColor:'rgba(33,37,41,.93)', titleFont:{size:13,weight:'700'}, bodyFont:{size:13}, padding:10, cornerRadius:8 }
        },
        scales:{
            x:{grid:{display:false},ticks:{font:{size:11,weight:'600'},color:'#495057'}},
            y:{beginAtZero:true,max:105,grid:{color:'rgba(0,0,0,.06)'},
               ticks:{callback:function(v){return v+'%';},font:{size:10},color:'#adb5bd'}}
        }
    }
});

var top3 = _scatter.filter(function(d){return d.rank<=3;});
var rest = _scatter.filter(function(d){return d.rank>3;});
new Chart(document.getElementById('scatterChart'), {
    type:'bubble',
    data:{datasets:[
        {label:'Top 3',       data:top3,backgroundColor:'rgba(245,158,11,0.78)',borderColor:'#f59e0b',             borderWidth:2  },
        {label:'Produk Lain', data:rest,backgroundColor:'rgba(255,107,53,0.55)',borderColor:'rgba(255,107,53,0.9)',borderWidth:1.5}
    ]},
    options:{
        responsive:true,maintainAspectRatio:false,animation:false,
        plugins:{
            legend:{display:true,position:'top',align:'end',
                labels:{boxWidth:12,boxHeight:12,borderRadius:6,useBorderRadius:true,font:{size:11},color:'#495057'}},
            tooltip:{callbacks:{label:function(it){var d=it.raw;
                return['Peringkat #'+d.rank+'  —  '+d.kode,d.nama,
                       'Terjual   : '+d.x+' unit','Margin    : '+d.margin_fmt,'Skor SMART: '+d.score+'%'];
            }},backgroundColor:'rgba(33,37,41,.93)',titleFont:{size:0},bodyFont:{size:12},padding:12,cornerRadius:10,displayColors:false}
        },
        scales:{
            x:{title:{display:true,text:'Jumlah Terjual (unit)',font:{size:11,weight:'600'},color:'#495057'},
               grid:{color:'rgba(0,0,0,.05)'},ticks:{font:{size:10},color:'#adb5bd'}},
            y:{title:{display:true,text:'Total Margin (Rp)',font:{size:11,weight:'600'},color:'#495057'},
               grid:{color:'rgba(0,0,0,.05)'},
               ticks:{callback:function(v){
                   if(v>=1000000)return'Rp'+(v/1000000).toFixed(0)+'jt';
                   if(v>=1000)return'Rp'+(v/1000).toFixed(0)+'rb';
                   return'Rp'+v;
               },font:{size:10},color:'#adb5bd'}}
        }
    }
});
</script>

</body>
</html>
