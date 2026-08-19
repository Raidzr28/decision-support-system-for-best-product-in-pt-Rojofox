<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';
$page = 'home';
include 'includes/layout.php';

$products = getProducts();
$weights  = getWeights();
$results  = calculateSMART($products, $weights);
$medalClass = ['gold','silver','bronze'];

$totalProducts  = count($products);
$totalMarginAll = array_sum(array_column($products, 'total_margin'));
$maxScore       = max(array_column($results, 'score'));
$avgScore       = round(array_sum(array_column($results, 'score')) / count($results) / $maxScore * 100, 1);

// Normalisasi skor semua produk ke skala 0-100 — HARUS sebelum array_slice
foreach ($results as &$r) {
    $r['score100'] = round($r['score'] / $maxScore * 100, 1);
}
unset($r);

// Ambil top3 SETELAH score100 tersedia di semua elemen
$top3 = array_slice($results, 0, 3);

// Distribusi kategori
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

// Medal FA icons
$medalIcons = [
    '<i class="fas fa-medal" style="color:#f59e0b;font-size:20px"></i>',
    '<i class="fas fa-medal" style="color:#94a3b8;font-size:20px"></i>',
    '<i class="fas fa-medal" style="color:#cd7f32;font-size:20px"></i>',
];
?>

<?php if(isset($_SESSION['akses_ditolak'])): ?>
<div class="alert alert-error" style="margin-bottom:16px">
    <i class="fas fa-lock"></i> <b>Akses Ditolak:</b> <?= htmlspecialchars($_SESSION['akses_ditolak']) ?>
</div>
<?php unset($_SESSION['akses_ditolak']); endif; ?>

<!-- HERO -->
<div class="hero-banner">
    <div class="hero-deco"><i class="fas fa-paw"></i></div>
    <span class="hero-tag"><i class="fas fa-star"></i> SMART METHOD DSS</span>
    <h2>Selamat Datang, <?= htmlspecialchars($_SESSION['user']['nama']) ?>!</h2>
    <p>Sistem Pendukung Keputusan berbasis metode SMART untuk menentukan produk penjualan tertinggi PT Rojofox secara objektif &amp; terukur.</p>
    <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap">
        <a href="hitung.php" class="btn btn-primary" style="background:rgba(255,255,255,.25);border:none;color:#fff">
            <i class="fas fa-chart-bar"></i> Mulai Perhitungan
        </a>
        <a href="tutorial.php" class="btn btn-primary" style="background:rgba(255,255,255,.1);border:1.5px solid rgba(255,255,255,.4);color:#fff">
            <i class="fas fa-book-open"></i> Lihat Tutorial
        </a>
    </div>
</div>

<!-- STATS -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-box"></i></div>
        <div>
            <div class="stat-value"><?= $totalProducts ?></div>
            <div class="stat-label">Total Produk</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-chart-line"></i></div>
        <div style="min-width:0;flex:1">
            <div class="stat-value" style="font-size:clamp(14px,2.2vw,22px);word-break:break-all;letter-spacing:-.5px">Rp<?= number_format($totalMarginAll,0,',','.') ?></div>
            <div class="stat-label">Total Margin Akumulasi</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-star"></i></div>
        <div>
            <div class="stat-value"><?= $avgScore ?>%</div>
            <div class="stat-label">Rata-rata Skor SMART</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-trophy"></i></div>
        <div>
            <div class="stat-value"><?= $top3[0]['kode'] ?></div>
            <div class="stat-label">Produk Terbaik Saat Ini</div>
        </div>
    </div>
</div>

<!-- PODIUM -->
<div style="margin-bottom:8px;display:flex;align-items:center;justify-content:space-between">
    <h3 style="font-size:16px;font-weight:700"><i class="fas fa-trophy" style="color:var(--orange-1)"></i> Top 3 Produk Terbaik</h3>
    <a href="hitung.php" class="btn btn-ghost btn-sm">Lihat Semua <i class="fas fa-arrow-right"></i></a>
</div>
<div class="podium" style="margin-bottom:24px">
    <?php foreach($top3 as $i => $r): ?>
    <div class="podium-card <?= $medalClass[$i] ?>">
        <span class="podium-medal"><?= $medalIcons[$i] ?></span>
        <div class="podium-rank">Peringkat #<?= $r['rank'] ?></div>
        <div class="podium-name"><?= htmlspecialchars($r['nama']) ?></div>
        <div class="podium-code"><?= $r['kode'] ?></div>
        <div class="podium-score"><?= $r['score100'] ?>%</div>
        <div class="podium-score-label">Nilai SMART</div>
        <div style="margin-top:12px">
            <div class="progress-bar"><div class="progress-fill" style="width:<?= $r['score100'] ?>%"></div></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- SHORTCUT KE VISUALISASI -->
<div style="margin-bottom:8px;display:flex;align-items:center;justify-content:space-between">
    <h3 style="font-size:16px;font-weight:700"><i class="fas fa-chart-pie" style="color:var(--orange-1)"></i> Visualisasi Grafik</h3>
    <a href="grafik.php" class="btn btn-ghost btn-sm">Buka Semua <i class="fas fa-arrow-right"></i></a>
</div>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px">
    <a href="grafik.php?tab=bar" class="card viz-shortcut" style="text-decoration:none;padding:20px;display:flex;flex-direction:column;align-items:center;text-align:center;gap:10px;transition:var(--transition)">
        <div style="width:52px;height:52px;border-radius:14px;background:var(--orange-ultra);display:flex;align-items:center;justify-content:center;font-size:24px;color:var(--orange-1)">
            <i class="fas fa-chart-bar"></i>
        </div>
        <div>
            <div style="font-size:14px;font-weight:700;color:var(--gray-900);margin-bottom:2px">Bar Chart</div>
            <div style="font-size:12px;color:var(--gray-500)">Perbandingan skor SMART peringkat 1–10</div>
        </div>
        <span class="badge badge-top" style="font-size:11px;margin-top:auto">Lihat Grafik →</span>
    </a>
    <a href="grafik.php?tab=scatter" class="card viz-shortcut" style="text-decoration:none;padding:20px;display:flex;flex-direction:column;align-items:center;text-align:center;gap:10px;transition:var(--transition)">
        <div style="width:52px;height:52px;border-radius:14px;background:#fff8f0;display:flex;align-items:center;justify-content:center;font-size:24px;color:#f59e0b">
            <i class="fas fa-circle-dot"></i>
        </div>
        <div>
            <div style="font-size:14px;font-weight:700;color:var(--gray-900);margin-bottom:2px">Scatter Plot</div>
            <div style="font-size:12px;color:var(--gray-500)">Korelasi terjual vs margin seluruh produk</div>
        </div>
        <span class="badge badge-top" style="font-size:11px;margin-top:auto">Lihat Grafik →</span>
    </a>
</div>

<style>
.viz-shortcut:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
    border-color: var(--orange-2);
}
</style>

<!-- TABLE TOP 10 & CRITERIA INFO side by side -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px">

    <!-- TOP 10 -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-ranking-star" style="color:var(--orange-1)"></i> Top 10 Produk</h3>
            <a href="hitung.php" class="btn btn-outline btn-sm">Selengkapnya</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Nama Produk</th>
                        <th>Terjual</th>
                        <th>Margin</th>
                        <th>Skor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach(array_slice($results,0,10) as $r): ?>
                    <tr>
                        <td>
                            <?php if($r['rank']<=3): ?>
                                <?= $medalIcons[$r['rank']-1] ?>
                            <?php else: ?>
                                <span class="badge badge-gray"><?= $r['rank'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-top"><?= $r['kode'] ?></span></td>
                        <td style="max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                            <?= htmlspecialchars($r['nama']) ?>
                        </td>
                        <td><?= $r['terjual'] ?></td>
                        <td>Rp<?= number_format($r['total_margin'],0,',','.') ?></td>
                        <td><span class="score-pill"><?= $r['score100'] ?>%</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- KRITERIA BOBOT -->
    <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-scale-balanced" style="color:var(--orange-1)"></i> Bobot Kriteria</h3>
                <div class="card-icon"><i class="fas fa-clipboard-list"></i></div>
            </div>
            <div class="card-body">
                <?php foreach($weights as $k => $w): ?>
                <div style="margin-bottom:14px">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                        <span style="font-size:12px;font-weight:600;color:var(--gray-700)"><?= $w['nama'] ?></span>
                        <span style="font-size:12px;font-weight:700;color:var(--orange-1)"><?= ($w['bobot']*100) ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width:<?= $w['bobot']*100 ?>%"></div>
                    </div>
                    <span style="font-size:10px;color:var(--gray-500)"><?= $w['tipe']==='benefit'?'↑ Benefit':'↓ Cost' ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-folder-open" style="color:var(--orange-1)"></i> Kategori Produk</h3>
                <div class="card-icon"><i class="fas fa-layer-group"></i></div>
            </div>
            <div class="card-body">
                <?php foreach($categories as $cat => $cnt): if($cnt==0) continue; ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid var(--gray-200)">
                    <span style="font-size:13px;color:var(--gray-700)"><?= $cat ?></span>
                    <span class="badge badge-top"><?= $cnt ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>


<?php include 'includes/layout_end.php'; ?>
