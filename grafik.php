<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';
$page = 'grafik';
include 'includes/layout.php';

$products = getProducts();
$weights  = getWeights();
$results  = calculateSMART($products, $weights);

$maxScore = max(array_column($results, 'score'));
foreach ($results as &$r) {
    $r['score100'] = round($r['score'] / $maxScore * 100, 1);
}
unset($r);

$medalIcons = [
    '<i class="fas fa-medal" style="color:#f59e0b;font-size:16px"></i>',
    '<i class="fas fa-medal" style="color:#94a3b8;font-size:16px"></i>',
    '<i class="fas fa-medal" style="color:#cd7f32;font-size:16px"></i>',
];

// ── Data untuk Chart.js ──────────────────────────────────────────

// Bar chart: Top 10
$top10       = array_slice($results, 0, 10);
$chartLabels = json_encode(array_map(fn($r) => $r['kode'], $top10));
$chartScores = json_encode(array_map(fn($r) => $r['score100'], $top10));
$chartNames  = json_encode(array_map(fn($r) => htmlspecialchars($r['nama']), $top10));

// Scatter/Bubble: semua produk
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

?>

<!-- PAGE HEADER -->
<style>
.chart-tab {
    display:inline-flex; align-items:center; gap:7px;
    padding:9px 18px; border-radius:10px;
    border:1.5px solid var(--gray-300); background:var(--white);
    color:var(--gray-700); font-size:13px; font-weight:600;
    cursor:pointer; transition:var(--transition);
    font-family:'Inter','Segoe UI',sans-serif;
}
.chart-tab:hover { border-color:var(--orange-1); color:var(--orange-1); background:var(--orange-ultra); }
.chart-tab.active {
    background:linear-gradient(135deg,var(--orange-1),var(--orange-2));
    border-color:var(--orange-1); color:#fff;
    box-shadow:0 4px 12px rgba(255,107,53,.28);
}
</style>

<div style="margin-bottom:24px">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
        <div>
            <h2 style="font-size:20px;font-weight:800;color:var(--gray-900);margin-bottom:4px">
                <i class="fas fa-chart-pie" style="color:var(--orange-1)"></i> Visualisasi Grafik
            </h2>
            <p style="font-size:13px;color:var(--gray-500)">Analisis visual perbandingan skor, distribusi, dan korelasi produk secara interaktif</p>
        </div>
        <div style="display:flex;gap:10px">
            <a href="histori.php" class="btn btn-outline btn-sm" title="Cetak grafik dari halaman Riwayat"><i class="fas fa-print"></i> Cetak</a>
            <a href="index.php" class="btn btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
        </div>
    </div>
</div>

<!-- TAB NAV -->
<div style="display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap" id="chartTabs">
    <button class="chart-tab active" data-tab="bar">
        <i class="fas fa-chart-bar"></i> Bar Chart
    </button>
    <button class="chart-tab" data-tab="scatter">
        <i class="fas fa-circle-dot"></i> Scatter Plot
    </button>
</div>

<!-- ── TAB: BAR CHART ──────────────────────────────────────── -->
<div class="chart-panel" id="tab-bar">
    <div style="margin-bottom:16px">
        <h3 style="font-size:15px;font-weight:700;margin-bottom:4px">
            <i class="fas fa-chart-bar" style="color:var(--orange-1)"></i> Perbandingan Skor SMART — Peringkat 1–10
        </h3>
        <p style="font-size:12px;color:var(--gray-500)">Nilai SMART dinormalisasi ke skala 0–100%. Peringkat 1 = 100%, produk lain relatif terhadapnya.</p>
    </div>
    <div class="card" style="padding:24px 24px 16px">
        <div style="position:relative;width:100%;height:360px">
            <canvas id="scoreChart"></canvas>
        </div>
    </div>

    <!-- Mini table ringkasan -->
    <div class="card" style="margin-top:16px">
        <div class="card-header">
            <h3><i class="fas fa-list-ol" style="color:var(--orange-1)"></i> Ringkasan Skor Top 10</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Kode</th><th>Nama Produk</th><th>Skor SMART</th><th>Visualisasi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($top10 as $r): ?>
                <tr>
                    <td>
                        <?php if ($r['rank'] <= 3): ?>
                            <?= $medalIcons[$r['rank']-1] ?>
                        <?php else: ?>
                            <span class="badge badge-gray"><?= $r['rank'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-top"><?= $r['kode'] ?></span></td>
                    <td style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($r['nama']) ?></td>
                    <td><span class="score-pill"><?= $r['score100'] ?>%</span></td>
                    <td style="min-width:140px">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width:<?= $r['score100'] ?>%"></div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── TAB: SCATTER PLOT ───────────────────────────────────── -->
<div class="chart-panel" id="tab-scatter" style="display:none">
    <div style="margin-bottom:16px">
        <h3 style="font-size:15px;font-weight:700;margin-bottom:4px">
            <i class="fas fa-circle-dot" style="color:var(--orange-1)"></i> Scatter Plot: Jumlah Terjual vs Total Margin
        </h3>
        <p style="font-size:12px;color:var(--gray-500)">
            Setiap titik = satu produk. Sumbu X = unit terjual, Sumbu Y = total margin (Rp).
            <span style="color:#f59e0b;font-weight:600">●</span> Top 3 &nbsp;
            <span style="color:rgba(255,107,53,0.9);font-weight:600">●</span> Produk lain &nbsp;·&nbsp;
            Ukuran titik proporsional dengan Skor SMART.
        </p>
    </div>
    <div class="card" style="padding:24px 24px 16px">
        <div style="position:relative;width:100%;height:400px">
            <canvas id="scatterChart"></canvas>
        </div>
    </div>

    <!-- Kuadran insight -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-top:16px">
        <div class="card" style="padding:16px;border-left:4px solid #22c55e">
            <div style="font-size:11px;font-weight:700;color:#22c55e;margin-bottom:4px">BINTANG ⭐</div>
            <div style="font-size:12px;color:var(--gray-700)">Terjual tinggi + Margin tinggi → produk paling menguntungkan</div>
        </div>
        <div class="card" style="padding:16px;border-left:4px solid var(--orange-1)">
            <div style="font-size:11px;font-weight:700;color:var(--orange-1);margin-bottom:4px">VOLUME TINGGI</div>
            <div style="font-size:12px;color:var(--gray-700)">Terjual banyak tapi margin rendah → perlu evaluasi harga</div>
        </div>
        <div class="card" style="padding:16px;border-left:4px solid #6366f1">
            <div style="font-size:11px;font-weight:700;color:#6366f1;margin-bottom:4px">MARGIN TINGGI</div>
            <div style="font-size:12px;color:var(--gray-700)">Margin besar tapi penjualan rendah → potensi perlu promosi</div>
        </div>
        <div class="card" style="padding:16px;border-left:4px solid #94a3b8">
            <div style="font-size:11px;font-weight:700;color:#94a3b8;margin-bottom:4px">PERLU PERHATIAN</div>
            <div style="font-size:12px;color:var(--gray-700)">Terjual & margin rendah → evaluasi kelanjutan produk</div>
        </div>
    </div>
</div>



<?php include 'includes/layout_end.php'; ?>

<!-- ── CHART.JS & SCRIPTS — setelah layout selesai ─────────── -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
// ── DATA ───────────────────────────────────────────────────────
var _barLabels  = <?= $chartLabels ?>;
var _barScores  = <?= $chartScores ?>;
var _barNames   = <?= $chartNames ?>;
var _scatter    = <?= $scatterData ?>;

var _charts = { bar: null, scatter: null };

function initBar() {
    if (_charts.bar) { _charts.bar.resize(); return; }
    var colors = _barScores.map(function(_, i) {
        return i===0?'#f59e0b':i===1?'#94a3b8':i===2?'#cd7f32':'rgba(255,107,53,0.82)';
    });
    _charts.bar = new Chart(document.getElementById('scoreChart'), {
        type: 'bar',
        data: { labels:_barLabels, datasets:[{ label:'Nilai SMART (%)', data:_barScores,
            backgroundColor:colors, borderColor:colors, borderWidth:2, borderRadius:8, borderSkipped:false }] },
        options: {
            responsive:true, maintainAspectRatio:false,
            plugins: {
                legend:{display:false},
                tooltip:{ callbacks:{
                    title:function(it){return '#'+(it[0].dataIndex+1)+' — '+_barNames[it[0].dataIndex];},
                    label:function(it){return 'Skor SMART: '+it.parsed.y+'%';}
                }, backgroundColor:'rgba(33,37,41,.93)', titleFont:{size:13,weight:'700'}, bodyFont:{size:13}, padding:10, cornerRadius:8 }
            },
            scales:{
                x:{grid:{display:false},ticks:{font:{size:12,weight:'600'},color:'#495057'}},
                y:{beginAtZero:true,max:105,grid:{color:'rgba(0,0,0,.06)'},
                   ticks:{callback:function(v){return v+'%';},font:{size:11},color:'#adb5bd'}}
            },
            animation:{duration:900,easing:'easeOutQuart'}
        }
    });
}

function initScatter() {
    if (_charts.scatter) { _charts.scatter.resize(); return; }
    var top3=_scatter.filter(function(d){return d.rank<=3;});
    var rest=_scatter.filter(function(d){return d.rank>3;});
    _charts.scatter = new Chart(document.getElementById('scatterChart'), {
        type:'bubble',
        data:{datasets:[
            {label:'Top 3',       data:top3,backgroundColor:'rgba(245,158,11,0.78)',borderColor:'#f59e0b',             borderWidth:2,  hoverBorderWidth:3  },
            {label:'Produk Lain', data:rest,backgroundColor:'rgba(255,107,53,0.55)',borderColor:'rgba(255,107,53,0.9)',borderWidth:1.5,hoverBorderWidth:2.5}
        ]},
        options:{
            responsive:true,maintainAspectRatio:false,
            plugins:{
                legend:{display:true,position:'top',align:'end',
                    labels:{boxWidth:12,boxHeight:12,borderRadius:6,useBorderRadius:true,font:{size:12},color:'#495057'}},
                tooltip:{callbacks:{label:function(it){var d=it.raw;
                    return['Peringkat #'+d.rank+'  —  '+d.kode,d.nama,
                           'Terjual   : '+d.x+' unit','Margin    : '+d.margin_fmt,'Skor SMART: '+d.score+'%'];
                }},backgroundColor:'rgba(33,37,41,.93)',titleFont:{size:0},bodyFont:{size:12.5},padding:12,cornerRadius:10,displayColors:false}
            },
            scales:{
                x:{title:{display:true,text:'Jumlah Terjual (unit)',font:{size:12,weight:'600'},color:'#495057'},
                   grid:{color:'rgba(0,0,0,.05)'},ticks:{font:{size:11},color:'#adb5bd'}},
                y:{title:{display:true,text:'Total Margin (Rp)',font:{size:12,weight:'600'},color:'#495057'},
                   grid:{color:'rgba(0,0,0,.05)'},
                   ticks:{callback:function(v){
                       if(v>=1000000)return'Rp'+(v/1000000).toFixed(0)+'jt';
                       if(v>=1000)return'Rp'+(v/1000).toFixed(0)+'rb';
                       return'Rp'+v;
                   },font:{size:11},color:'#adb5bd'}}
            },
            animation:{duration:1000,easing:'easeOutQuart'}
        }
    });
}

var _initFn = {bar:initBar, scatter:initScatter};

function activateTab(name) {
    document.querySelectorAll('.chart-tab').forEach(function(b){
        b.classList.toggle('active', b.dataset.tab===name);
    });
    document.querySelectorAll('.chart-panel').forEach(function(p){
        p.style.display='none';
    });
    var panel = document.getElementById('tab-'+name);
    if (panel) panel.style.display='block';
    // Tunda 50ms agar browser selesai menghitung tinggi panel sebelum Chart.js
    setTimeout(function(){ if(_initFn[name]) _initFn[name](); }, 50);
}

document.querySelectorAll('.chart-tab').forEach(function(btn){
    btn.addEventListener('click', function(){ activateTab(btn.dataset.tab); });
});

window.addEventListener('load', function(){
    var t = new URLSearchParams(window.location.search).get('tab') || 'bar';
    activateTab(t);
});
</script>
