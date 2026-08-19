<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';
$page = 'hitung';

$products = getProducts();
$weights  = getWeights();

// Custom bobot dari form
$customWeights = $weights;
$useCustom = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hitung'])) {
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

        // Simpan histori
        $results = calculateSMART($products, $customWeights);
        saveHistory([
            'id'      => uniqid(),
            'tanggal' => date('Y-m-d H:i:s'),
            'user'    => $_SESSION['user']['nama'],
            'bobot'   => array_map(fn($w)=>round($w['bobot']*100,1), $customWeights),
            'top5'    => array_slice(array_map(fn($r)=>['kode'=>$r['kode'],'nama'=>$r['nama'],'score'=>$r['score'],'rank'=>$r['rank']], $results), 0, 5),
        ]);
    } else {
        $weightError = "Total bobot harus 100%! Saat ini: {$total}%";
    }
}

$results = calculateSMART($products, $customWeights);

// Normalisasi skor ke skala 0-100
$maxScore = max(array_column($results,'score'));
foreach ($results as &$r) {
    $r['score100'] = round($r['score'] / $maxScore * 100, 1);
}
unset($r);

// Pagination
$perPage = 10;
$totalRows = count($results);
$totalPages = (int)ceil($totalRows / $perPage);
$currentPage = max(1, min($totalPages, (int)($_GET['pg'] ?? 1)));
$offset = ($currentPage - 1) * $perPage;
$pageResults = array_slice($results, $offset, $perPage);

$medalIcons = [
    1 => '<i class="fas fa-medal" style="color:#f59e0b;font-size:18px"></i>',
    2 => '<i class="fas fa-medal" style="color:#94a3b8;font-size:18px"></i>',
    3 => '<i class="fas fa-medal" style="color:#cd7f32;font-size:18px"></i>',
];

include 'includes/layout.php';
?>

<!-- ATUR BOBOT HORIZONTAL -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <h3><i class="fas fa-scale-balanced" style="color:var(--orange-1)"></i> Bobot Kriteria</h3>
        <?php if(canChangeWeights()): ?>
        <span style="font-size:12px;color:var(--gray-500)">Total bobot harus = 100%</span>
        <?php else: ?>
        <span style="font-size:12px;color:var(--gray-500)">
            <i class="fas fa-lock" style="color:#f59e0b"></i> Analyst — bobot hanya bisa dilihat, tidak dapat diubah
        </span>
        <?php endif; ?>
    </div>
    <div class="card-body" style="padding:16px 20px">
        <?php if(canChangeWeights()): ?>
            <?php if (isset($weightError)): ?>
                <div class="alert alert-error" style="margin-bottom:12px"><i class="fas fa-triangle-exclamation"></i> <?= $weightError ?></div>
            <?php endif; ?>
            <?php if ($useCustom): ?>
                <div class="alert alert-success" style="margin-bottom:12px"><i class="fas fa-circle-check"></i> Bobot berhasil diperbarui!</div>
            <?php endif; ?>
            <form method="POST" id="formBobot">
                <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
                    <?php foreach($customWeights as $k => $w): ?>
                    <div style="flex:1;min-width:130px">
                        <div style="margin-bottom:6px">
                            <span class="badge badge-top" style="margin-bottom:4px;display:inline-block"><?= $k ?></span>
                            <div style="font-size:12px;font-weight:600;color:var(--gray-700);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= $w['nama'] ?></div>
                            <div style="font-size:10px;color:<?= $w['tipe']==='benefit'?'#16a34a':'#ea580c' ?>;font-weight:700"><?= $w['tipe']==='benefit'?'↑ Benefit':'↓ Cost' ?></div>
                        </div>
                        <div style="display:flex;align-items:center;gap:6px">
                            <input type="number" name="bobot[<?= $k ?>]" class="form-control bobot-input"
                                   value="<?= round($w['bobot']*100,1) ?>"
                                   min="0" max="100" step="0.1"
                                   style="width:100%;min-width:0">
                            <span style="font-size:13px;font-weight:600;color:var(--gray-500);flex-shrink:0">%</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div style="flex-shrink:0;display:flex;flex-direction:column;gap:8px;align-items:center;padding-left:12px;border-left:2px solid var(--gray-200)">
                        <div style="text-align:center">
                            <div style="font-size:11px;color:var(--gray-500)">Total</div>
                            <div style="font-size:22px;font-weight:800;color:var(--orange-1);line-height:1.1" id="totalBobot">
                                <?= array_sum(array_map(fn($w)=>round($w['bobot']*100,1), $customWeights)) ?>%
                            </div>
                        </div>
                        <button type="submit" name="hitung" class="btn btn-primary" style="white-space:nowrap">
                            <i class="fas fa-rotate"></i> Hitung Ulang
                        </button>
                        <a href="hitung.php" class="btn btn-ghost btn-sm" style="white-space:nowrap;justify-content:center">
                            <i class="fas fa-undo"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <!-- READ-ONLY untuk Analyst -->
            <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
                <?php foreach($customWeights as $k => $w): ?>
                <div style="flex:1;min-width:120px;text-align:center;padding:12px;background:var(--gray-100);border-radius:var(--radius-sm);border:1px solid var(--gray-200)">
                    <span class="badge badge-top" style="margin-bottom:6px;display:inline-block"><?= $k ?></span>
                    <div style="font-size:11px;font-weight:600;color:var(--gray-700);margin-bottom:4px"><?= $w['nama'] ?></div>
                    <div style="font-size:22px;font-weight:800;color:var(--orange-1)"><?= round($w['bobot']*100,1) ?>%</div>
                    <div style="font-size:10px;color:<?= $w['tipe']==='benefit'?'#16a34a':'#ea580c' ?>;font-weight:700;margin-top:2px"><?= $w['tipe']==='benefit'?'↑ Benefit':'↓ Cost' ?></div>
                </div>
                <?php endforeach; ?>
                <div style="padding-left:12px;border-left:2px solid var(--gray-200);font-size:12px;color:var(--gray-500)">
                    <i class="fas fa-circle-info" style="color:#f59e0b"></i><br>
                    Bobot hanya dapat<br>diubah oleh <b>Admin</b><br>atau <b>Manager</b>.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div style="display:flex;gap:20px;flex-wrap:wrap">

    <!-- LEFT: KETERANGAN SKALA -->
    <div style="width:260px;flex-shrink:0">
        <div class="card" style="position:sticky;top:80px">
            <div class="card-header">
                <h3><i class="fas fa-rotate" style="color:var(--orange-1)"></i> Skala Perputaran</h3>
            </div>
            <div class="card-body" style="padding:12px 16px">
                <p style="font-size:11px;color:var(--gray-500);margin-bottom:10px">
                    <i class="fas fa-calculator" style="color:var(--orange-1)"></i>
                    Rumus: (Stok ÷ Terjual) × 60 hari
                </p>
                <div style="display:flex;flex-direction:column;gap:6px">
                    <?php
                    $skalaInfo = [
                        5 => ['label'=>'Sangat Cepat', 'range'=>'< 10 hari',  'color'=>'#16a34a','bg'=>'#dcfce7'],
                        4 => ['label'=>'Cepat',        'range'=>'10–30 hari', 'color'=>'#65a30d','bg'=>'#ecfccb'],
                        3 => ['label'=>'Sedang',       'range'=>'31–60 hari', 'color'=>'#d97706','bg'=>'#fef3c7'],
                        2 => ['label'=>'Lambat',       'range'=>'61–90 hari', 'color'=>'#ea580c','bg'=>'#ffedd5'],
                        1 => ['label'=>'Sangat Lambat','range'=>'> 90 hari',  'color'=>'#dc2626','bg'=>'#fee2e2'],
                    ];
                    foreach($skalaInfo as $val => $s): ?>
                    <div style="display:flex;align-items:center;gap:10px;background:<?= $s['bg'] ?>;border-radius:8px;padding:8px 12px">
                        <span style="font-size:20px;font-weight:800;color:<?= $s['color'] ?>;width:20px;text-align:center;flex-shrink:0"><?= $val ?></span>
                        <div>
                            <div style="font-size:12px;font-weight:700;color:<?= $s['color'] ?>"><?= $s['label'] ?></div>
                            <div style="font-size:10px;color:var(--gray-500)"><?= $s['range'] ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p style="font-size:11px;color:var(--gray-500);margin-top:10px;padding-top:10px;border-top:1px solid var(--gray-200)">
                    Nilai dihitung <b>otomatis</b> dari data stok &amp; terjual. Tidak perlu diinput manual.
                </p>
            </div>
        </div>
    </div>

    <!-- RIGHT: RESULT TABLE -->
    <div style="flex:1;min-width:0">

        <!-- INFO BOBOT AKTIF -->
        <div class="card" style="margin-bottom:16px">
            <div class="card-body" style="padding:14px 20px">
                <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
                    <span style="font-size:13px;font-weight:600;color:var(--gray-700)">Bobot Aktif:</span>
                    <?php foreach($customWeights as $k => $w): ?>
                    <span class="badge badge-top">
                        <?= $w['nama'] ?>: <b><?= round($w['bobot']*100,1) ?>%</b>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- NORMALISASI INFO -->
        <div class="card" style="margin-bottom:16px">
            <div class="card-header">
                <h3><i class="fas fa-ruler-combined" style="color:var(--orange-1)"></i> Nilai Min &amp; Max (Normalisasi SMART)</h3>
                <span style="font-size:12px;color:var(--gray-500)">Cmin &amp; Cmax tiap kriteria untuk normalisasi min-max</span>
            </div>
            <div class="card-body" style="padding:14px 20px">
                <?php
                $fields = ['K01'=>'terjual','K02'=>'total_margin','K03'=>'stok','K04'=>'skala','K05'=>'retur'];
                $boundData = [];
                foreach ($fields as $k => $field) {
                    $arr = array_column($products, $field);
                    $boundData[$k] = ['min'=>min($arr),'max'=>max($arr)];
                }
                ?>
                <div style="display:flex;gap:10px;flex-wrap:wrap">
                <?php foreach($customWeights as $k => $w):
                    $bd = $boundData[$k];
                ?>
                <div style="background:var(--gray-100);border-radius:var(--radius-sm);padding:10px 14px;min-width:140px">
                    <div style="font-size:11px;font-weight:700;color:var(--orange-1);margin-bottom:4px"><?= $k ?>: <?= $w['nama'] ?></div>
                    <div style="font-size:12px;color:var(--gray-700)">Min (Cmin): <b><?= number_format($bd['min'],0,',','.') ?></b></div>
                    <div style="font-size:12px;color:var(--gray-700)">Max (Cmax): <b><?= number_format($bd['max'],0,',','.') ?></b></div>
                    <div style="font-size:10px;color:var(--gray-500);margin-top:3px">
                        <?= $w['tipe']==='benefit' ? '(C − Cmin) / (Cmax − Cmin)' : '(Cmax − C) / (Cmax − Cmin)' ?>
                    </div>
                    <div style="font-size:10px;color:var(--gray-500);margin-top:2px"><?= ucfirst($w['tipe']) ?></div>
                </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- RESULT TABLE -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-bar" style="color:var(--orange-1)"></i> Hasil Perankingan SMART (<?= $totalRows ?> Produk)</h3>
                <div style="display:flex;align-items:center;gap:10px">
                    <div class="search-box" style="width:220px">
                        <span class="search-icon"><i class="fas fa-magnifying-glass"></i></span>
                        <input type="text" id="searchInput" placeholder="Cari produk...">
                    </div>
                    <a href="histori.php" class="btn btn-outline" style="white-space:nowrap;gap:6px" title="Cetak laporan dari halaman Riwayat">
                        <i class="fas fa-print"></i> Cetak
                    </a>
                </div>
            </div>
            <div class="table-wrap">
                <table id="resultTable">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Kode</th>
                            <th>Nama Produk</th>
                            <th title="Jumlah Terjual">K01</th>
                            <th title="Total Margin">K02</th>
                            <th title="Stok">K03</th>
                            <th title="Skala Perputaran">K04</th>
                            <th title="Retur">K05</th>
                            <th>Skor SMART</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pageResults as $r): ?>
                        <tr data-nama="<?= strtolower($r['nama'].' '.$r['kode']) ?>">
                            <td>
                                <?php if(isset($medalIcons[$r['rank']])): ?>
                                    <?= $medalIcons[$r['rank']] ?>
                                <?php else: ?>
                                <span class="badge badge-gray"><?= $r['rank'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-top"><?= $r['kode'] ?></span></td>
                            <td style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:500">
                                <?= htmlspecialchars($r['nama']) ?>
                            </td>
                            <td><?= $r['terjual'] ?></td>
                            <td>Rp<?= number_format($r['total_margin'],0,',','.') ?></td>
                            <td><?= $r['stok'] ?></td>
                            <td>
                                <?php
                                $skalaColors = [5=>'badge-green',4=>'badge-green',3=>'badge-top',2=>'badge-gray',1=>'badge-red'];
                                ?>
                                <span class="badge <?= $skalaColors[$r['skala']] ?? 'badge-gray' ?>"><?= $r['skala'] ?> — <?= $r['skala_label'] ?></span>
                                <div style="font-size:10px;color:var(--gray-500);margin-top:2px"><?= $r['perputaran'] ?> hari</div>
                            </td>
                            <td>
                                <span class="badge <?= $r['retur']>5?'badge-red':'badge-green' ?>"><?= $r['retur'] ?></span>
                            </td>
                            <td>
                                <span class="score-pill"><?= $r['score100'] ?>%</span>
                                <div class="progress-bar" style="margin-top:4px;width:80px">
                                    <div class="progress-fill" style="width:<?= $r['score100'] ?>%"></div>
                                </div>
                            </td>
                            <td>
                                <button class="btn btn-outline btn-sm"
                                        onclick="showDetail(<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>)">
                                    <i class="fas fa-magnifying-glass"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <div style="padding:16px 20px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid var(--gray-200)">
                <span style="font-size:12px;color:var(--gray-500)">
                    Halaman <?= $currentPage ?> dari <?= $totalPages ?> | Total <?= $totalRows ?> produk
                </span>
                <div class="pagination">
                    <?php if($currentPage>1): ?>
                        <a href="?pg=<?= $currentPage-1 ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    <?php
                    $start = max(1, $currentPage-2);
                    $end   = min($totalPages, $start+4);
                    for($i=$start;$i<=$end;$i++):
                    ?>
                        <a href="?pg=<?= $i ?>" class="page-btn <?= $i==$currentPage?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if($currentPage<$totalPages): ?>
                        <a href="?pg=<?= $currentPage+1 ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- DETAIL MODAL -->
<div class="modal-overlay" id="modalOverlay" onclick="if(event.target===this)closeModal()">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalTitle">Detail Perhitungan SMART</h3>
            <button class="modal-close" onclick="closeModal()"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<script>
const weightsInfo = <?= json_encode(array_map(fn($k,$w)=>['key'=>$k,'nama'=>$w['nama'],'bobot'=>$w['bobot'],'tipe'=>$w['tipe']], array_keys($customWeights), $customWeights)) ?>;

function showDetail(r) {
    document.getElementById('modalTitle').textContent = r.kode + ' — ' + r.nama;
    let html = `
    <div class="detail-grid">
        <div class="detail-item">
            <div class="d-label">Peringkat</div>
            <div class="d-value orange">#${r.rank}</div>
        </div>
        <div class="detail-item">
            <div class="d-label">Skor SMART</div>
            <div class="d-value orange">${r.score100}%</div>
        </div>
        <div class="detail-item">
            <div class="d-label">Jumlah Terjual</div>
            <div class="d-value">${r.terjual} unit</div>
        </div>
        <div class="detail-item">
            <div class="d-label">Total Margin</div>
            <div class="d-value" style="font-size:14px">Rp${Number(r.total_margin).toLocaleString('id-ID')}</div>
        </div>
        <div class="detail-item">
            <div class="d-label">Stok Sisa</div>
            <div class="d-value">${r.stok} unit</div>
        </div>
        <div class="detail-item">
            <div class="d-label">Skala Perputaran</div>
            <div class="d-value">${r.skala}/5 <span style="font-size:12px;color:var(--gray-500)">(${r.skala_label})</span></div>
        </div>
        <div class="detail-item">
            <div class="d-label">Perputaran Stok</div>
            <div class="d-value">${r.perputaran} hari</div>
        </div>
    </div>

    <h4 style="font-size:14px;font-weight:700;margin-bottom:12px"><i class="fas fa-ruler-combined"></i> Rincian Normalisasi &amp; Utilitas</h4>
    <div style="font-size:11px;color:var(--gray-500);margin-bottom:8px;padding:8px 10px;background:var(--gray-100);border-radius:6px">
        <i class="fas fa-circle-info" style="color:var(--orange-1)"></i>
        Metode: <b>SMART — Normalisasi Min-Max</b>. Benefit = (C − Cmin) / (Cmax − Cmin), Cost = (Cmax − C) / (Cmax − Cmin). Nilai dipakai apa adanya tanpa cap outlier.
    </div>
    <table style="width:100%;font-size:12px">
        <thead>
            <tr style="background:var(--orange-ultra)">
                <th style="padding:8px;color:var(--orange-1)">Kriteria</th>
                <th style="padding:8px;color:var(--orange-1)">Nilai (C)</th>
                <th style="padding:8px;color:var(--orange-1)">Cmin – Cmax</th>
                <th style="padding:8px;color:var(--orange-1)">Normalisasi</th>
                <th style="padding:8px;color:var(--orange-1)">Bobot</th>
                <th style="padding:8px;color:var(--orange-1)">Utilitas</th>
            </tr>
        </thead>
        <tbody>`;

    const keys = ['K01','K02','K03','K04','K05'];
    keys.forEach(k => {
        const d = r.detail[k];
        const w = weightsInfo.find(x=>x.key===k);
        const boundInfo = k === 'K04'
            ? `${d.min} – ${d.max}`
            : `${Number(d.min).toLocaleString('id-ID')} – ${Number(d.max).toLocaleString('id-ID')}`;
        html += `<tr>
            <td style="padding:8px;font-weight:600">${k}: ${w.nama}</td>
            <td style="padding:8px">${Number(d.raw).toLocaleString('id-ID')}</td>
            <td style="padding:8px;font-size:11px;color:var(--gray-500)">${boundInfo}</td>
            <td style="padding:8px">${d.norm}</td>
            <td style="padding:8px">${(w.bobot*100).toFixed(0)}%</td>
            <td style="padding:8px"><b style="color:var(--orange-1)">${d.util}</b></td>
        </tr>`;
    });

    html += `</tbody></table>
    <div style="margin-top:14px;padding:12px 16px;background:var(--orange-ultra);border-radius:var(--radius-sm)">
        <span style="font-size:13px;color:var(--gray-700)">Skor SMART = </span>
        <span style="font-size:20px;font-weight:800;color:var(--orange-1)">${r.score100}%</span>
        <span style="font-size:11px;color:var(--gray-500);display:block;margin-top:2px">Nilai mentah: ${r.score} &nbsp;|&nbsp; Relatif terhadap produk terbaik</span>
    </div>`;

    document.getElementById('modalBody').innerHTML = html;
    document.getElementById('modalOverlay').classList.add('active');
}

function closeModal() {
    document.getElementById('modalOverlay').classList.remove('active');
}

// Search
document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#resultTable tbody tr').forEach(tr => {
        tr.style.display = tr.dataset.nama.includes(q) ? '' : 'none';
    });
});

// Bobot live total
document.querySelectorAll('.bobot-input').forEach(input => {
    input.addEventListener('input', () => {
        const inputs = document.querySelectorAll('.bobot-input');
        let total = 0;
        inputs.forEach(i => total += parseFloat(i.value)||0);
        const el = document.getElementById('totalBobot');
        el.textContent = total.toFixed(1) + '%';
        el.style.color = Math.abs(total-100)<0.1 ? 'var(--green)' : 'var(--orange-1)';
    });
});
</script>

<?php include 'includes/layout_end.php'; ?>
