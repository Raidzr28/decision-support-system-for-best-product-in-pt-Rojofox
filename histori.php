<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';
$page = 'histori';
include 'includes/layout.php';

// Hapus entri?
if (isset($_GET['hapus'])) {
    deleteHistory($_GET['hapus']);
    header('Location: histori.php?deleted=1');
    exit;
}

// Hapus semua?
if (isset($_POST['hapus_semua'])) {
    clearHistory();
    header('Location: histori.php?cleared=1');
    exit;
}

$history  = getHistory();
$products = getProducts();
$weights  = getWeights();

// Bobot default dipakai untuk opsi cetak "Hasil Perhitungan" & "Detail Produk"
// (bobot kustom di halaman Perhitungan bersifat sementara per-sesi, tidak disimpan).
$hasilResults    = calculateSMART($products, $weights);
$hasilPerPage    = 10;
$hasilTotalRows  = count($hasilResults);
$hasilTotalPages = max(1, (int)ceil($hasilTotalRows / $hasilPerPage));
?>

<div style="display:flex;gap:16px;align-items:center;margin-bottom:20px;flex-wrap:wrap">
    <div>
        <h2 style="font-size:18px;font-weight:700"><i class="fas fa-clock-rotate-left" style="color:var(--orange-1)"></i> Riwayat Perhitungan</h2>
        <p style="font-size:13px;color:var(--gray-500)">Rekaman setiap sesi perhitungan SMART yang pernah dilakukan</p>
    </div>
    <div style="margin-left:auto;display:flex;gap:10px">
        <a href="hitung.php" class="btn btn-primary"><i class="fas fa-chart-bar"></i> Perhitungan Baru</a>
        <button onclick="openCetak()" class="btn btn-outline"><i class="fas fa-print"></i> Cetak</button>
        <?php if(canDeleteHistory() && !empty($history)): ?>
        <form method="POST" onsubmit="return confirm('Hapus semua riwayat?')">
            <button name="hapus_semua" class="btn btn-ghost"><i class="fas fa-trash"></i> Hapus Semua</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($_GET['deleted'])): ?>
<div class="alert alert-success"><i class="fas fa-circle-check"></i> Riwayat berhasil dihapus.</div>
<?php elseif (isset($_GET['cleared'])): ?>
<div class="alert alert-success"><i class="fas fa-circle-check"></i> Semua riwayat berhasil dihapus.</div>
<?php endif; ?>

<?php if (empty($history)): ?>
<div class="card">
    <div class="card-body" style="text-align:center;padding:60px 20px">
        <div style="font-size:60px;margin-bottom:16px;color:var(--gray-300)"><i class="fas fa-inbox"></i></div>
        <h3 style="color:var(--gray-700);margin-bottom:8px">Belum Ada Riwayat</h3>
        <p style="color:var(--gray-500);font-size:13px;margin-bottom:20px">Lakukan perhitungan SMART pertama Anda untuk menyimpan riwayat.</p>
        <a href="hitung.php" class="btn btn-primary"><i class="fas fa-rocket"></i> Mulai Perhitungan</a>
    </div>
</div>

<?php else: ?>

<div style="display:grid;gap:16px">
<?php foreach($history as $idx => $h): ?>
<div class="card">
    <div class="card-header">
        <div style="display:flex;align-items:center;gap:12px">
            <div style="width:42px;height:42px;background:var(--orange-light);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--orange-1)">
                <i class="fas fa-chart-bar"></i>
            </div>
            <div>
                <div style="font-weight:700;font-size:15px">Sesi Perhitungan #<?= count($history) - $idx ?></div>
                <div style="font-size:12px;color:var(--gray-500)">
                    <i class="fas fa-clock"></i> <?= date('d M Y, H:i', strtotime($h['tanggal'])) ?> &nbsp;|&nbsp;
                    <i class="fas fa-user"></i> <?= htmlspecialchars($h['user']) ?>
                </div>
            </div>
        </div>
        <?php if(canDeleteHistory()): ?>
        <div style="display:flex;gap:8px">
            <a href="histori.php?hapus=<?= $h['id'] ?>"
               onclick="return confirm('Hapus riwayat ini?')"
               class="btn btn-ghost btn-sm"><i class="fas fa-trash"></i> Hapus</a>
        </div>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">

            <!-- BOBOT YANG DIGUNAKAN -->
            <div>
                <h4 style="font-size:13px;font-weight:700;margin-bottom:10px;color:var(--gray-700)"><i class="fas fa-scale-balanced"></i> Bobot Kriteria Digunakan</h4>
                <div style="display:flex;flex-wrap:wrap;gap:8px">
                    <?php
                    $kNames = ['K01'=>'Terjual','K02'=>'Margin','K03'=>'Stok','K04'=>'Perputaran','K05'=>'Retur'];
                    foreach($h['bobot'] as $k => $b): ?>
                    <div style="background:var(--orange-ultra);border:1px solid rgba(255,107,53,.15);border-radius:8px;padding:6px 12px;text-align:center">
                        <div style="font-size:10px;color:var(--gray-500);font-weight:600"><?= $kNames[$k]??$k ?></div>
                        <div style="font-size:16px;font-weight:800;color:var(--orange-1)"><?= $b ?>%</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- TOP 5 HASIL -->
            <div>
                <h4 style="font-size:13px;font-weight:700;margin-bottom:10px;color:var(--gray-700)"><i class="fas fa-trophy"></i> Top 5 Hasil Saat Itu</h4>
                <div style="display:flex;flex-direction:column;gap:6px">
                    <?php
                    $rankIcons = [
                        '<i class="fas fa-medal" style="color:#f59e0b;font-size:16px"></i>',
                        '<i class="fas fa-medal" style="color:#94a3b8;font-size:16px"></i>',
                        '<i class="fas fa-medal" style="color:#cd7f32;font-size:16px"></i>',
                        '<i class="fas fa-circle-dot" style="color:var(--gray-400);font-size:14px"></i>',
                        '<i class="fas fa-circle-dot" style="color:var(--gray-400);font-size:14px"></i>',
                    ];
                    foreach ($h['top5'] as $ri => $r):
                    ?>
                    <div style="display:flex;align-items:center;gap:10px;padding:6px 10px;background:var(--gray-100);border-radius:8px">
                        <span style="font-size:16px"><?= $rankIcons[$ri] ?></span>
                        <div>
                            <span style="font-size:12px;font-weight:700;color:var(--gray-900)"><?= htmlspecialchars($r['kode']) ?></span>
                            <span style="font-size:11px;color:var(--gray-500);margin-left:6px">
                                <?= mb_strimwidth(htmlspecialchars($r['nama']), 0, 32, '...') ?>
                            </span>
                        </div>
                        <span class="score-pill" style="margin-left:auto"><?= $r['score'] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<div style="margin-top:16px;padding:12px 16px;background:var(--gray-100);border-radius:var(--radius-sm);font-size:12px;color:var(--gray-500)">
    <i class="fas fa-thumbtack"></i> Menampilkan <?= count($history) ?> riwayat terbaru. Sistem menyimpan maksimal 50 riwayat terakhir.
</div>

<?php endif; ?>

<style>
.report-type-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px; margin-bottom: 18px;
}
.report-type {
    border: 2px solid var(--gray-200); border-radius: var(--radius-sm);
    padding: 14px 12px; cursor: pointer; transition: var(--transition);
    background: var(--white); text-align: center;
}
.report-type:hover { border-color: var(--orange-2); background: var(--orange-ultra); }
.report-type.selected { border-color: var(--orange-1); background: var(--orange-light); }
.report-type-icon {
    width: 38px; height: 38px; border-radius: 10px; margin: 0 auto 8px;
    display: flex; align-items: center; justify-content: center;
    background: var(--orange-ultra); font-size: 16px; color: var(--orange-1);
}
.report-type.selected .report-type-icon { background: var(--orange-1); color: #fff; }
.report-type-title { font-size: 12px; font-weight: 700; color: var(--gray-900); }

.report-subform { display: none; }
.report-subform.active { display: block; }

.mode-choice {
    display: flex; gap: 8px; align-items: flex-start; padding: 10px 12px;
    border: 1.5px solid var(--gray-200); border-radius: 8px; margin-bottom: 8px; cursor: pointer;
}
</style>

<!-- MODAL CETAK -->
<div class="modal-overlay" id="cetakOverlay" onclick="if(event.target===this)closeCetak()" style="display:none">
    <div class="modal" style="max-width:460px">
        <div class="modal-header">
            <h3><i class="fas fa-print" style="color:var(--orange-1)"></i> Cetak Laporan</h3>
            <button class="modal-close" onclick="closeCetak()"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="modal-body">

            <!-- STEP 1: JENIS LAPORAN -->
            <div class="form-group">
                <label class="form-label"><i class="fas fa-file-lines" style="color:var(--orange-1)"></i> Pilih Laporan</label>
                <div class="report-type-grid">
                    <div class="report-type selected" data-type="hasil">
                        <div class="report-type-icon"><i class="fas fa-trophy"></i></div>
                        <div class="report-type-title">Hasil Perhitungan</div>
                    </div>
                    <div class="report-type" data-type="grafik">
                        <div class="report-type-icon"><i class="fas fa-chart-pie"></i></div>
                        <div class="report-type-title">Grafik</div>
                    </div>
                    <div class="report-type" data-type="histori">
                        <div class="report-type-icon"><i class="fas fa-clock-rotate-left"></i></div>
                        <div class="report-type-title">Histori</div>
                    </div>
                    <div class="report-type" data-type="detail">
                        <div class="report-type-icon"><i class="fas fa-magnifying-glass"></i></div>
                        <div class="report-type-title">Detail Produk</div>
                    </div>
                    <div class="report-type" data-type="statistik">
                        <div class="report-type-icon"><i class="fas fa-gauge-high"></i></div>
                        <div class="report-type-title">Statistik Dashboard</div>
                    </div>
                </div>
            </div>

            <!-- STEP 2: SUB-OPSI SESUAI JENIS -->
            <div class="report-subform active" id="subHasil">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-list-check" style="color:var(--orange-1)"></i> Cakupan Data</label>
                    <label class="mode-choice">
                        <input type="radio" name="hasil_mode" value="all" id="modeHasilAll" checked style="margin-top:3px">
                        <span>
                            <span style="display:block;font-size:13px;font-weight:700;color:var(--gray-900)">Cetak Seluruhnya</span>
                            <span style="display:block;font-size:11px;color:var(--gray-500)">Semua <?= $hasilTotalRows ?> produk — Top 3 &amp; tabel peringkat lengkap.</span>
                        </span>
                    </label>
                    <label class="mode-choice" style="margin-bottom:0">
                        <input type="radio" name="hasil_mode" value="page" id="modeHasilPage" style="margin-top:3px">
                        <span>
                            <span style="display:block;font-size:13px;font-weight:700;color:var(--gray-900)">Cetak Per Halaman</span>
                            <span style="display:block;font-size:11px;color:var(--gray-500)">Hanya 10 produk pada halaman yang dipilih.</span>
                        </span>
                    </label>
                </div>
                <div class="form-group" id="hasilPageWrap" style="display:none">
                    <label class="form-label" for="selectHasilPage">Pilih Halaman</label>
                    <select class="form-control" id="selectHasilPage">
                        <?php for ($p = 1; $p <= $hasilTotalPages; $p++): ?>
                        <option value="<?= $p ?>">Halaman <?= $p ?> dari <?= $hasilTotalPages ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <div class="report-subform" id="subGrafik">
                <div style="font-size:12px;color:var(--gray-700);padding:10px 12px;background:var(--gray-100);border-radius:8px">
                    <i class="fas fa-circle-info" style="color:var(--orange-1)"></i>
                    Berisi grafik <b>Bar Chart Top 10</b> dan <b>Scatter Plot</b> lengkap dengan tabel ringkasan.
                </div>
            </div>

            <div class="report-subform" id="subHistori">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-list-check" style="color:var(--orange-1)"></i> Cakupan Data</label>
                    <label class="mode-choice">
                        <input type="radio" name="histori_mode" value="all" id="modeHistoriAll" checked style="margin-top:3px">
                        <span>
                            <span style="display:block;font-size:13px;font-weight:700;color:var(--gray-900)">Cetak Semua Riwayat</span>
                            <span style="display:block;font-size:11px;color:var(--gray-500)">Seluruh <?= count($history) ?> sesi, beserta bobot &amp; Top 5 masing-masing.</span>
                        </span>
                    </label>
                    <label class="mode-choice" style="margin-bottom:0">
                        <input type="radio" name="histori_mode" value="single" id="modeHistoriSingle" style="margin-top:3px">
                        <span>
                            <span style="display:block;font-size:13px;font-weight:700;color:var(--gray-900)">Cetak Satu Sesi (Detail)</span>
                            <span style="display:block;font-size:11px;color:var(--gray-500)">Pilih satu sesi perhitungan untuk dicetak sendiri.</span>
                        </span>
                    </label>
                </div>
                <div class="form-group" id="cetakHistoriSesiWrap" style="display:none">
                    <label class="form-label" for="selectSesiHistori">Pilih Sesi</label>
                    <select class="form-control" id="selectSesiHistori">
                        <?php foreach ($history as $idx => $h): ?>
                        <option value="<?= htmlspecialchars($h['id']) ?>">
                            Sesi #<?= count($history) - $idx ?> — <?= date('d M Y, H:i', strtotime($h['tanggal'])) ?> (<?= htmlspecialchars($h['user']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($history)): ?>
                    <div style="font-size:11px;color:var(--gray-500);margin-top:6px">Belum ada riwayat perhitungan tersimpan.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="report-subform" id="subDetail">
                <div class="form-group">
                    <label class="form-label" for="selectProduk"><i class="fas fa-box" style="color:var(--orange-1)"></i> Pilih Produk</label>
                    <select class="form-control" id="selectProduk">
                        <option value="">— Pilih produk —</option>
                        <?php foreach ($products as $p): ?>
                        <option value="<?= htmlspecialchars($p['kode']) ?>">
                            <?= htmlspecialchars($p['kode']) ?> — <?= htmlspecialchars($p['nama']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($products)): ?>
                    <div style="font-size:11px;color:var(--gray-500);margin-top:6px">Belum ada data produk. Import data terlebih dahulu.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="report-subform" id="subStatistik">
                <div style="font-size:12px;color:var(--gray-700);padding:10px 12px;background:var(--gray-100);border-radius:8px">
                    <i class="fas fa-circle-info" style="color:var(--orange-1)"></i>
                    Berisi ringkasan seperti Dashboard: total produk, total margin, rata-rata skor, <b>Top 3</b>, bobot kriteria, kategori produk, dan <b>Top 10</b>.
                </div>
            </div>

            <!-- STEP 3: PENANGGUNG JAWAB -->
            <div class="form-group">
                <label class="form-label"><i class="fas fa-user-tie" style="color:var(--orange-1)"></i> Nama Penanggung Jawab</label>
                <input type="text" id="pjInput" class="form-control"
                       value="<?= htmlspecialchars($_SESSION['user']['nama'] ?? 'Administrator') ?>"
                       placeholder="Nama penanggung jawab...">
            </div>

            <div style="display:flex;gap:10px;margin-top:20px">
                <button type="button" onclick="bukaCetak()" class="btn btn-primary" style="flex:1;justify-content:center">
                    <i class="fas fa-print"></i> Buka Halaman Cetak
                </button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="closeCetak()">Batal</button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden forms: bobot default dikirim via POST -->
<form id="formHasil" method="POST" action="cetak.php" target="_blank" style="display:none">
    <?php foreach ($weights as $k => $w): ?>
    <input type="hidden" name="bobot[<?= $k ?>]" value="<?= round($w['bobot']*100,1) ?>">
    <?php endforeach; ?>
    <input type="hidden" name="cetak_mode" id="hasilModeField">
    <input type="hidden" name="cetak_page" id="hasilPageField">
    <input type="hidden" name="penanggung_jawab" id="pjHasil">
</form>

<form id="formDetail" method="POST" action="cetak_detail.php" target="_blank" style="display:none">
    <?php foreach ($weights as $k => $w): ?>
    <input type="hidden" name="bobot[<?= $k ?>]" value="<?= round($w['bobot']*100,1) ?>">
    <?php endforeach; ?>
    <input type="hidden" name="kode" id="kodeDetail">
    <input type="hidden" name="penanggung_jawab" id="pjDetail">
</form>

<script>
let selectedReportType = 'hasil';

document.querySelectorAll('.report-type').forEach(el => {
    el.addEventListener('click', () => {
        document.querySelectorAll('.report-type').forEach(t => t.classList.remove('selected'));
        el.classList.add('selected');
        selectedReportType = el.dataset.type;

        document.querySelectorAll('.report-subform').forEach(f => f.classList.remove('active'));
        const labelMap = { hasil: 'subHasil', grafik: 'subGrafik', histori: 'subHistori', detail: 'subDetail', statistik: 'subStatistik' };
        document.getElementById(labelMap[selectedReportType]).classList.add('active');
    });
});

document.querySelectorAll('input[name=hasil_mode]').forEach(radio => {
    radio.addEventListener('change', () => {
        document.getElementById('hasilPageWrap').style.display =
            document.getElementById('modeHasilPage').checked ? 'block' : 'none';
    });
});

const sesiWrap = document.getElementById('cetakHistoriSesiWrap');
document.querySelectorAll('input[name=histori_mode]').forEach(radio => {
    radio.addEventListener('change', () => {
        sesiWrap.style.display = document.getElementById('modeHistoriSingle').checked ? 'block' : 'none';
    });
});

function openCetak() {
    const ov = document.getElementById('cetakOverlay');
    ov.style.display = 'flex';
    setTimeout(() => ov.classList.add('active'), 10);
}
function closeCetak() {
    const ov = document.getElementById('cetakOverlay');
    ov.classList.remove('active');
    setTimeout(() => ov.style.display = 'none', 250);
}

function bukaCetak() {
    const pj = document.getElementById('pjInput').value.trim() || 'Administrator';

    if (selectedReportType === 'hasil') {
        const mode = document.querySelector('input[name=hasil_mode]:checked').value;
        document.getElementById('hasilModeField').value = mode;
        document.getElementById('hasilPageField').value = mode === 'page' ? document.getElementById('selectHasilPage').value : 1;
        document.getElementById('pjHasil').value = pj;
        document.getElementById('formHasil').submit();

    } else if (selectedReportType === 'grafik') {
        window.open('cetak_grafik.php?pj=' + encodeURIComponent(pj), '_blank');

    } else if (selectedReportType === 'histori') {
        const mode = document.querySelector('input[name=histori_mode]:checked').value;
        let url = 'cetak_histori.php?pj=' + encodeURIComponent(pj);
        if (mode === 'single') {
            const id = document.getElementById('selectSesiHistori').value;
            if (!id) { alert('Pilih sesi terlebih dahulu.'); return; }
            url += '&id=' + encodeURIComponent(id);
        }
        window.open(url, '_blank');

    } else if (selectedReportType === 'detail') {
        const kode = document.getElementById('selectProduk').value;
        if (!kode) { alert('Pilih produk terlebih dahulu.'); return; }
        document.getElementById('kodeDetail').value = kode;
        document.getElementById('pjDetail').value = pj;
        document.getElementById('formDetail').submit();

    } else if (selectedReportType === 'statistik') {
        window.open('cetak_statistik.php?pj=' + encodeURIComponent(pj), '_blank');
    }
    closeCetak();
}
</script>

<?php include 'includes/layout_end.php'; ?>
