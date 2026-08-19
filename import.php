<?php
require_once 'includes/auth.php';
requireLogin();
requireRole('Admin');
require_once 'includes/db.php';

$page = 'import';

// ── Handle file download (template) ──────────────────────────────────────────
if (isset($_GET['download_template'])) {
    $file = __DIR__ . '/assets/template/DATA_ALTERNATIF_TEMPLATE.xlsx';
    if (file_exists($file)) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="DATA_ALTERNATIF_TEMPLATE.xlsx"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
    die('Template tidak ditemukan.');
}

// ── Shared: validate one product row & compute auto fields ──────────────────
function validateProductRow($rowNum, $no, $kode, $nama, $harga, $modal, $terjual, $stok, $retur, array &$seenKodes): array {
    $kode    = trim((string)$kode);
    $nama    = trim((string)$nama);
    $no      = (int)$no;
    $harga   = (int)round((float)$harga);
    $modal   = (int)round((float)$modal);
    $terjual = (int)round((float)$terjual);
    $stok    = (int)round((float)$stok);
    $retur   = (int)round((float)$retur);

    $rowErrors = [];
    if (!$kode)           $rowErrors[] = "Kode Produk kosong";
    if (!$nama)           $rowErrors[] = "Nama Produk kosong";
    if ($harga <= 0)      $rowErrors[] = "Harga Jual harus > 0";
    if ($modal <= 0)      $rowErrors[] = "Modal harus > 0";
    if ($harga <= $modal) $rowErrors[] = "Harga Jual harus lebih besar dari Modal";
    if ($terjual < 0)     $rowErrors[] = "Terjual tidak boleh negatif";
    if ($stok < 0)        $rowErrors[] = "Stok tidak boleh negatif";
    if ($retur < 0)       $rowErrors[] = "Retur tidak boleh negatif";
    if ($kode !== '' && isset($seenKodes[$kode])) $rowErrors[] = "Kode Produk '$kode' duplikat";

    if (!empty($rowErrors)) {
        return ['ok' => false, 'error' => "Baris $rowNum" . ($kode !== '' ? " [$kode]" : '') . ": " . implode(', ', $rowErrors)];
    }
    $seenKodes[$kode] = true;

    $margin       = $harga - $modal;
    $total_margin = $margin * $terjual;
    $perputaran   = ($terjual > 0) ? (int)round(($stok / $terjual) * 60) : 9999;
    if      ($perputaran < 10)  $skala = 5;
    elseif  ($perputaran <= 30) $skala = 4;
    elseif  ($perputaran <= 60) $skala = 3;
    elseif  ($perputaran <= 90) $skala = 2;
    else                         $skala = 1;

    return ['ok' => true, 'data' => compact('no','kode','nama','harga','modal','margin',
                           'terjual','total_margin','stok','perputaran','skala','retur')];
}

// ── Shared: replace/merge products into DB inside a transaction ─────────────
function runImport(array $toInsert, string $mode): array {
    $pdo = getDB();
    $pdo->beginTransaction();
    try {
        $inserted = 0; $updated = 0; $skipped = 0;

        if ($mode === 'replace') {
            $pdo->exec('DELETE FROM products');
        }

        $stmt = $pdo->prepare('
            INSERT INTO products (no,kode,nama,harga,modal,margin,terjual,total_margin,stok,perputaran,skala,retur)
            VALUES (:no,:kode,:nama,:harga,:modal,:margin,:terjual,:total_margin,:stok,:perputaran,:skala,:retur)
            ON DUPLICATE KEY UPDATE
                no=VALUES(no), nama=VALUES(nama), harga=VALUES(harga), modal=VALUES(modal),
                margin=VALUES(margin), terjual=VALUES(terjual), total_margin=VALUES(total_margin),
                stok=VALUES(stok), perputaran=VALUES(perputaran), skala=VALUES(skala), retur=VALUES(retur)
        ');

        foreach ($toInsert as $data) {
            $stmt->execute($data);
            $rows_affected = $stmt->rowCount();
            if ($rows_affected == 2) $updated++;
            elseif ($rows_affected == 1) $inserted++;
            else $skipped++;
        }

        $pdo->commit();
        return [$inserted, $updated, $skipped];
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// ── Handle AJAX import: input manual (JSON rows, no file) ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['manual_rows'])) {
    header('Content-Type: application/json');
    try {
        $rows = json_decode($_POST['manual_rows'], true);
        if (!is_array($rows) || empty($rows)) {
            throw new Exception('Tidak ada data untuk diimport. Tambahkan minimal 1 baris data.');
        }

        $toInsert  = [];
        $errors    = [];
        $seenKodes = [];

        foreach ($rows as $i => $r) {
            $rowNum = $i + 1;
            $kode   = trim((string)($r['kode'] ?? ''));
            $nama   = trim((string)($r['nama'] ?? ''));
            if ($kode === '' && $nama === '') continue; // skip blank row

            $result = validateProductRow(
                $rowNum, $rowNum, $kode, $nama,
                $r['harga'] ?? 0, $r['modal'] ?? 0, $r['terjual'] ?? 0,
                $r['stok'] ?? 0, $r['retur'] ?? 0, $seenKodes
            );
            if ($result['ok']) $toInsert[] = $result['data'];
            else $errors[] = $result['error'];
        }

        if (empty($toInsert)) {
            throw new Exception("Semua baris gagal validasi:\n" . implode("\n", array_slice($errors, 0, 10)));
        }

        $mode = $_POST['import_mode'] ?? 'replace';
        [$inserted, $updated, $skipped] = runImport($toInsert, $mode);

        echo json_encode([
            'success'  => true,
            'inserted' => $inserted,
            'updated'  => $updated,
            'skipped'  => $skipped,
            'errors'   => $errors,
            'total'    => count($toInsert),
            'message'  => "Import berhasil! $inserted produk ditambahkan, $updated diperbarui."
                         . (count($errors) ? ' ' . count($errors) . ' baris dilewati (ada error).' : ''),
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── Handle AJAX import: upload Excel ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    header('Content-Type: application/json');

    $file    = $_FILES['excel_file'];
    $tmpPath = $file['tmp_name'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Upload gagal, coba lagi.']);
        exit;
    }
    if ($ext !== 'xlsx') {
        echo json_encode(['success' => false, 'message' => 'File harus berformat .xlsx']);
        exit;
    }

    // ── Parse Excel via ZipArchive + SimpleXML (no library needed) ─────────
    // Read sheet data using PHP's built-in ZIP + XML (shared strings + sheet)
    try {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) !== true) {
            throw new Exception('File Excel tidak valid atau rusak.');
        }

        // Read shared strings
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml) {
            $ss = simplexml_load_string($ssXml);
            foreach ($ss->si as $si) {
                // Handle both <t> and <r><t> structures
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } else {
                    $val = '';
                    foreach ($si->r as $r) {
                        $val .= (string)$r->t;
                    }
                    $sharedStrings[] = $val;
                }
            }
        }

        // Read sheet1
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (!$sheetXml) {
            throw new Exception('Sheet DATA_ALTERNATIF tidak ditemukan dalam file.');
        }
        $zip->close();

        $sheet = simplexml_load_string($sheetXml);
        $sheet->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rows  = $sheet->xpath('//x:row');

        // Helper: convert Excel column letter to 0-indexed number
        function colToIdx(string $col): int {
            $col = strtoupper(preg_replace('/[0-9]/', '', $col));
            $idx = 0;
            foreach (str_split($col) as $ch) {
                $idx = $idx * 26 + (ord($ch) - 64);
            }
            return $idx - 1;
        }

        // Parse rows into associative array
        // Header row = row 4 (index 3), data starts row 5 (index 4)
        $dataRows = [];
        foreach ($rows as $row) {
            $rowNum = (int)$row['r'];
            if ($rowNum < 5) continue;   // skip header rows 1-4
            if ($rowNum > 104) break;    // max 100 data rows

            $rowData = array_fill(0, 12, null); // 12 columns A-L
            foreach ($row->c as $cell) {
                $ref    = (string)$cell['r'];
                $colIdx = colToIdx(preg_replace('/[0-9]/', '', $ref));
                $type   = (string)$cell['t'];
                $valEl  = $cell->v;

                if ($valEl === null) {
                    $val = null;
                } elseif ($type === 's') {
                    $val = $sharedStrings[(int)$valEl] ?? null;
                } elseif ($type === 'b') {
                    $val = (int)$valEl;
                } else {
                    $val = (string)$valEl;
                }
                if ($colIdx < 12) $rowData[$colIdx] = $val;
            }
            // Skip completely empty rows (no kode and no nama)
            if (empty(trim((string)($rowData[1] ?? ''))) && empty(trim((string)($rowData[2] ?? '')))) {
                continue;
            }
            $dataRows[$rowNum] = $rowData;
        }

        if (empty($dataRows)) {
            throw new Exception('Tidak ada data produk yang ditemukan. Pastikan data dimulai dari baris ke-5.');
        }

        // ── Validate & Build insert data ─────────────────────────────────
        $toInsert  = [];
        $errors    = [];
        $seenKodes = [];

        foreach ($dataRows as $rowNum => $cols) {
            $result = validateProductRow(
                $rowNum, $cols[0] ?? 0, $cols[1] ?? '', $cols[2] ?? '',
                $cols[3] ?? 0, $cols[4] ?? 0, $cols[6] ?? 0, $cols[8] ?? 0, $cols[11] ?? 0,
                $seenKodes
            );
            if ($result['ok']) $toInsert[] = $result['data'];
            else $errors[] = $result['error'];
        }

        if (empty($toInsert)) {
            throw new Exception("Semua baris gagal validasi:\n" . implode("\n", array_slice($errors, 0, 10)));
        }

        // ── Import mode: replace or merge ─────────────────────────────────
        $mode = $_POST['import_mode'] ?? 'replace';
        [$inserted, $updated, $skipped] = runImport($toInsert, $mode);

        echo json_encode([
            'success'  => true,
            'inserted' => $inserted,
            'updated'  => $updated,
            'skipped'  => $skipped,
            'errors'   => $errors,
            'total'    => count($toInsert),
            'message'  => "Import berhasil! $inserted produk ditambahkan, $updated diperbarui."
                         . (count($errors) ? ' ' . count($errors) . ' baris dilewati (ada error).' : ''),
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

include 'includes/layout.php';
?>

<style>
/* ── IMPORT PAGE STYLES ─────────────────────────────────── */
.import-grid {
    display: grid;
    grid-template-columns: 340px 1fr;
    gap: 20px;
    align-items: start;
}
.drop-zone {
    border: 2.5px dashed var(--orange-2);
    border-radius: var(--radius);
    background: var(--orange-ultra);
    padding: 40px 24px;
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
    position: relative;
}
.drop-zone.drag-over {
    background: var(--orange-light);
    border-color: var(--orange-1);
    transform: scale(1.01);
}
.drop-zone.has-file {
    border-style: solid;
    border-color: var(--green);
    background: #f0fdf4;
}
.drop-zone input[type=file] {
    position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
}
.dz-icon { font-size: 44px; color: var(--orange-1); margin-bottom: 12px; display: block; }
.dz-icon.success { color: #16a34a; }
.dz-title { font-size: 15px; font-weight: 700; color: var(--gray-900); margin-bottom: 4px; }
.dz-sub   { font-size: 12px; color: var(--gray-500); }

.import-tabs {
    display: flex; gap: 6px; margin-bottom: 14px; border-bottom: 2px solid var(--gray-200);
}
.import-tab {
    background: none; border: none; cursor: pointer; padding: 8px 14px;
    font-size: 12px; font-weight: 700; color: var(--gray-500);
    border-bottom: 2px solid transparent; margin-bottom: -2px;
    transition: var(--transition);
}
.import-tab:hover  { color: var(--orange-1); }
.import-tab.active { color: var(--orange-1); border-bottom-color: var(--orange-1); }

.manual-table-wrap {
    overflow-x: auto; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm);
}
.manual-table { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 640px; }
.manual-table th {
    background: var(--gray-100); padding: 7px 8px; text-align: left;
    font-size: 11px; color: var(--gray-700); white-space: nowrap;
}
.manual-table td { padding: 4px 6px; border-top: 1px solid var(--gray-200); }
.manual-table input {
    width: 100%; border: 1.5px solid var(--gray-200); border-radius: 6px;
    padding: 5px 7px; font-size: 12px; box-sizing: border-box; font-family: inherit;
}
.manual-table input:focus { outline: none; border-color: var(--orange-2); }
.manual-table .row-no { text-align: center; color: var(--gray-500); font-weight: 700; }
.manual-row-del {
    background: none; border: none; cursor: pointer; color: #dc2626; font-size: 13px; padding: 4px;
}
.manual-row-del:hover { color: #991b1b; }

.mode-option {
    display: flex; align-items: flex-start; gap: 10px;
    padding: 12px 14px; border-radius: var(--radius-sm);
    border: 2px solid var(--gray-200); cursor: pointer;
    transition: var(--transition); margin-bottom: 8px;
}
.mode-option:hover { border-color: var(--orange-2); background: var(--orange-ultra); }
.mode-option.selected { border-color: var(--orange-1); background: var(--orange-light); }
.mode-option input[type=radio] { margin-top: 2px; accent-color: var(--orange-1); }
.mode-label { font-size: 13px; font-weight: 700; color: var(--gray-900); }
.mode-desc  { font-size: 11px; color: var(--gray-500); margin-top: 2px; }

.progress-bar-wrap {
    height: 8px; background: var(--gray-200); border-radius: 4px;
    overflow: hidden; margin: 12px 0;
}
.progress-bar-inner {
    height: 100%; border-radius: 4px;
    background: linear-gradient(90deg, var(--orange-1), var(--orange-2));
    width: 0%; transition: width .4s ease;
}
.result-box {
    border-radius: var(--radius-sm); padding: 14px 16px;
    font-size: 13px; display: none;
}
.result-box.success { background: #f0fdf4; border: 1.5px solid #86efac; color: #14532d; }
.result-box.error   { background: #fff1f2; border: 1.5px solid #fca5a5; color: #7f1d1d; }

.spec-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.spec-table th {
    background: var(--orange-1); color: #fff; padding: 7px 10px;
    text-align: left; font-size: 11px;
}
.spec-table td { padding: 6px 10px; border-bottom: 1px solid var(--gray-200); vertical-align: top; }
.spec-table tr:nth-child(even) td { background: var(--gray-100); }
.spec-table .auto-col { color: var(--gray-500); font-style: italic; }
.col-input { background: #fff7ed; color: var(--orange-1); font-weight: 700;
             padding: 1px 6px; border-radius: 4px; font-size: 10px; }
.col-auto  { background: #f1f5f9; color: #64748b; font-weight: 700;
             padding: 1px 6px; border-radius: 4px; font-size: 10px; }
.col-req   { color: var(--orange-1); font-weight: 700; }

.skala-mini {
    display: inline-flex; gap: 4px; flex-wrap: wrap; margin-top: 8px;
}
.skala-chip {
    font-size: 10px; padding: 2px 8px; border-radius: 20px; font-weight: 700;
}
</style>

<div class="import-grid">

    <!-- LEFT: UPLOAD FORM ─────────────────────────────── -->
    <div>
        <!-- Download template -->
        <div class="card" style="margin-bottom:16px">
            <div class="card-body" style="padding:16px 20px">
                <div style="display:flex;align-items:center;gap:14px">
                    <div style="width:44px;height:44px;background:var(--orange-ultra);border-radius:10px;
                                display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i class="fas fa-file-excel" style="color:var(--orange-1);font-size:22px"></i>
                    </div>
                    <div style="flex:1">
                        <div style="font-size:13px;font-weight:700;color:var(--gray-900);margin-bottom:2px">
                            Template Excel
                        </div>
                        <div style="font-size:11px;color:var(--gray-500)">
                            Unduh template lalu isi data produk, kolom abu-abu dihitung otomatis.
                        </div>
                    </div>
                    <a href="?download_template=1" class="btn btn-primary btn-sm" style="white-space:nowrap">
                        <i class="fas fa-download"></i> Unduh Template
                    </a>
                </div>
            </div>
        </div>

        <!-- Import form -->
        <div class="card" style="margin-bottom:16px">
            <div class="card-header">
                <h3><i class="fas fa-upload" style="color:var(--orange-1)"></i> Import Data Produk</h3>
            </div>
            <div class="card-body" style="padding:16px 20px">

                <!-- Tabs -->
                <div class="import-tabs">
                    <button type="button" class="import-tab active" data-tab="excel">
                        <i class="fas fa-file-excel"></i> Upload Excel
                    </button>
                    <button type="button" class="import-tab" data-tab="manual">
                        <i class="fas fa-keyboard"></i> Input Manual
                    </button>
                </div>

                <!-- Panel: Upload Excel -->
                <div class="import-panel" id="panelExcel">
                    <div class="drop-zone" id="dropZone">
                        <input type="file" id="excelFile" accept=".xlsx">
                        <i class="fas fa-cloud-arrow-up dz-icon" id="dzIcon"></i>
                        <div class="dz-title" id="dzTitle">Klik atau drag & drop file di sini</div>
                        <div class="dz-sub" id="dzSub">Format: .xlsx — maksimum 5 MB</div>
                    </div>
                </div>

                <!-- Panel: Input Manual -->
                <div class="import-panel" id="panelManual" style="display:none">
                    <div class="manual-table-wrap">
                        <table class="manual-table">
                            <thead>
                                <tr>
                                    <th style="width:26px">#</th>
                                    <th style="min-width:90px">Kode <i class="fas fa-asterisk" style="font-size:7px;color:var(--orange-1)"></i></th>
                                    <th style="min-width:150px">Nama Produk</th>
                                    <th style="min-width:100px">Harga Jual</th>
                                    <th style="min-width:100px">Modal</th>
                                    <th style="min-width:80px">Terjual</th>
                                    <th style="min-width:80px">Stok</th>
                                    <th style="min-width:80px">Retur</th>
                                    <th style="width:30px"></th>
                                </tr>
                            </thead>
                            <tbody id="manualTbody"></tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm" id="btnAddRow" style="margin-top:10px">
                        <i class="fas fa-plus"></i> Tambah Baris
                    </button>
                    <div style="font-size:11px;color:var(--gray-500);margin-top:8px">
                        <i class="fas fa-circle-info"></i> Kolom Kode &amp; Nama Produk wajib diisi. Baris kosong akan diabaikan.
                    </div>
                </div>

                <!-- Mode -->
                <div style="margin-top:16px">
                    <div style="font-size:12px;font-weight:700;color:var(--gray-700);margin-bottom:8px">
                        <i class="fas fa-gear" style="color:var(--orange-1)"></i> Mode Import
                    </div>
                    <label class="mode-option selected" id="modeReplace">
                        <input type="radio" name="import_mode" value="replace" checked>
                        <div>
                            <div class="mode-label"><i class="fas fa-rotate" style="color:var(--orange-1)"></i> Ganti Semua Data</div>
                            <div class="mode-desc">Hapus seluruh data produk lama, ganti dengan data baru dari Excel.</div>
                        </div>
                    </label>
                    <label class="mode-option" id="modeMerge">
                        <input type="radio" name="import_mode" value="merge">
                        <div>
                            <div class="mode-label"><i class="fas fa-code-merge" style="color:var(--orange-1)"></i> Gabung / Perbarui</div>
                            <div class="mode-desc">Tambah produk baru, perbarui yang sudah ada (berdasarkan Kode Produk).</div>
                        </div>
                    </label>
                </div>

                <!-- Progress -->
                <div id="progressWrap" style="display:none;margin-top:14px">
                    <div style="font-size:12px;color:var(--gray-500);margin-bottom:4px" id="progressLabel">
                        Memproses file…
                    </div>
                    <div class="progress-bar-wrap">
                        <div class="progress-bar-inner" id="progressBar"></div>
                    </div>
                </div>

                <!-- Result -->
                <div class="result-box" id="resultBox" style="margin-top:12px"></div>

                <button class="btn btn-primary" id="btnImport" style="width:100%;justify-content:center;margin-top:16px" disabled>
                    <i class="fas fa-file-import"></i> Import Sekarang
                </button>
            </div>
        </div>
    </div>

    <!-- RIGHT: SPEC & INFO ────────────────────────────── -->
    <div>
        <div class="card" style="margin-bottom:16px">
            <div class="card-header">
                <h3><i class="fas fa-table-columns" style="color:var(--orange-1)"></i> Spesifikasi Kolom Excel</h3>
                <span style="font-size:11px;color:var(--gray-500)">100 baris data tersedia dalam template</span>
            </div>
            <div class="card-body" style="padding:0 0 4px">
                <table class="spec-table">
                    <thead>
                        <tr>
                            <th style="width:36px">Kol.</th>
                            <th style="width:48px">Tipe</th>
                            <th>Nama Kolom</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-weight:700;color:var(--orange-1)">A</td>
                            <td><span class="col-input">INPUT</span></td>
                            <td class="col-req">No.</td>
                            <td>Nomor urut (1, 2, 3…)</td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--orange-1)">B</td>
                            <td><span class="col-input">INPUT</span></td>
                            <td class="col-req">Kode Produk <i class="fas fa-asterisk" style="font-size:8px;color:var(--orange-1)"></i></td>
                            <td>Unik per produk — dipakai sebagai ID (contoh: AD01)</td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--orange-1)">C</td>
                            <td><span class="col-input">INPUT</span></td>
                            <td class="col-req">Nama Produk</td>
                            <td>Nama lengkap produk (maks. 150 karakter)</td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--orange-1)">D</td>
                            <td><span class="col-input">INPUT</span></td>
                            <td class="col-req">Harga Jual (Rp)</td>
                            <td>Harga jual ke konsumen, dalam Rupiah</td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--orange-1)">E</td>
                            <td><span class="col-input">INPUT</span></td>
                            <td class="col-req">Modal (Rp)</td>
                            <td>Harga modal / beli, harus lebih kecil dari Harga Jual</td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--gray-500)">F</td>
                            <td><span class="col-auto">OTOMATIS</span></td>
                            <td class="auto-col">Margin/unit (Rp)</td>
                            <td class="auto-col">= Harga Jual − Modal &nbsp;<i class="fas fa-lock" style="font-size:10px"></i></td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--orange-1)">G</td>
                            <td><span class="col-input">INPUT</span></td>
                            <td class="col-req">Terjual — K01</td>
                            <td>Unit terjual dalam periode 60 hari <span style="color:#16a34a;font-size:10px">(Benefit)</span></td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--gray-500)">H</td>
                            <td><span class="col-auto">OTOMATIS</span></td>
                            <td class="auto-col">Total Margin — K02</td>
                            <td class="auto-col">= Margin × Terjual &nbsp;<i class="fas fa-lock" style="font-size:10px"></i> <span style="color:#16a34a;font-size:10px">(Benefit)</span></td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--orange-1)">I</td>
                            <td><span class="col-input">INPUT</span></td>
                            <td class="col-req">Stok — K03</td>
                            <td>Sisa stok gudang <span style="color:var(--orange-1);font-size:10px">(Cost)</span></td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--gray-500)">J</td>
                            <td><span class="col-auto">OTOMATIS</span></td>
                            <td class="auto-col">Perputaran (hari)</td>
                            <td class="auto-col">= (Stok ÷ Terjual) × 60 &nbsp;<i class="fas fa-lock" style="font-size:10px"></i></td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--gray-500)">K</td>
                            <td><span class="col-auto">OTOMATIS</span></td>
                            <td class="auto-col">Skala Perputaran — K04</td>
                            <td class="auto-col">1–5 dari hari perputaran &nbsp;<i class="fas fa-lock" style="font-size:10px"></i> <span style="color:#16a34a;font-size:10px">(Benefit)</span></td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;color:var(--orange-1)">L</td>
                            <td><span class="col-input">INPUT</span></td>
                            <td class="col-req">Retur — K05</td>
                            <td>Jumlah unit diretur <span style="color:var(--orange-1);font-size:10px">(Cost)</span></td>
                        </tr>
                    </tbody>
                </table>
                <div style="padding:10px 14px;font-size:11px;color:var(--gray-500)">
                    <i class="fas fa-asterisk" style="color:var(--orange-1);font-size:8px"></i> Kode Produk bersifat unik — digunakan sebagai pengenal saat mode Gabung/Perbarui.
                </div>
            </div>
        </div>

        <!-- Skala card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-rotate" style="color:var(--orange-1)"></i> Keterangan Skala Perputaran (K04)</h3>
                <span style="font-size:11px;color:var(--gray-500)">Rumus: (Stok ÷ Terjual) × 60 hari</span>
            </div>
            <div class="card-body" style="padding:12px 20px">
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <?php
                    $skalaInfo = [
                        5 => ['label'=>'Sangat Cepat','range'=>'< 10 hari', 'color'=>'#16a34a','bg'=>'#dcfce7'],
                        4 => ['label'=>'Cepat',       'range'=>'10–30 hari','color'=>'#65a30d','bg'=>'#ecfccb'],
                        3 => ['label'=>'Sedang',      'range'=>'31–60 hari','color'=>'#d97706','bg'=>'#fef3c7'],
                        2 => ['label'=>'Lambat',      'range'=>'61–90 hari','color'=>'#ea580c','bg'=>'#ffedd5'],
                        1 => ['label'=>'Sangat Lambat','range'=>'> 90 hari','color'=>'#dc2626','bg'=>'#fee2e2'],
                    ];
                    foreach($skalaInfo as $val => $s): ?>
                    <div style="background:<?= $s['bg'] ?>;border-radius:8px;padding:8px 12px;min-width:110px;text-align:center">
                        <div style="font-size:20px;font-weight:800;color:<?= $s['color'] ?>"><?= $val ?></div>
                        <div style="font-size:11px;font-weight:700;color:<?= $s['color'] ?>"><?= $s['label'] ?></div>
                        <div style="font-size:10px;color:var(--gray-500);margin-top:2px"><?= $s['range'] ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const dropZone  = document.getElementById('dropZone');
const fileInput = document.getElementById('excelFile');
const btnImport = document.getElementById('btnImport');
const dzIcon    = document.getElementById('dzIcon');
const dzTitle   = document.getElementById('dzTitle');
const dzSub     = document.getElementById('dzSub');
const resultBox = document.getElementById('resultBox');
const progressWrap = document.getElementById('progressWrap');
const progressBar  = document.getElementById('progressBar');
const progressLabel= document.getElementById('progressLabel');

let selectedFile = null;
let activeTab = 'excel';

// ── Mode radio styling ──────────────────────────────────────────────────────
document.querySelectorAll('input[name=import_mode]').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('.mode-option').forEach(el => el.classList.remove('selected'));
        radio.closest('.mode-option').classList.add('selected');
    });
});

// ── Tabs: Upload Excel / Input Manual ───────────────────────────────────────
const panelExcel  = document.getElementById('panelExcel');
const panelManual = document.getElementById('panelManual');

document.querySelectorAll('.import-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        activeTab = tab.dataset.tab;
        document.querySelectorAll('.import-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        panelExcel.style.display  = activeTab === 'excel'  ? '' : 'none';
        panelManual.style.display = activeTab === 'manual' ? '' : 'none';
        resultBox.style.display = 'none';
        updateImportButtonState();
    });
});

// ── Manual input table ───────────────────────────────────────────────────────
const manualTbody = document.getElementById('manualTbody');
const btnAddRow   = document.getElementById('btnAddRow');
let manualRowCount = 0;

function addManualRow() {
    manualRowCount++;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td class="row-no">${manualRowCount}</td>
        <td><input type="text" data-field="kode" placeholder="AD01"></td>
        <td><input type="text" data-field="nama" placeholder="Nama produk"></td>
        <td><input type="number" data-field="harga" min="0" placeholder="0"></td>
        <td><input type="number" data-field="modal" min="0" placeholder="0"></td>
        <td><input type="number" data-field="terjual" min="0" placeholder="0"></td>
        <td><input type="number" data-field="stok" min="0" placeholder="0"></td>
        <td><input type="number" data-field="retur" min="0" placeholder="0"></td>
        <td><button type="button" class="manual-row-del" title="Hapus baris"><i class="fas fa-xmark"></i></button></td>
    `;
    tr.querySelector('.manual-row-del').addEventListener('click', () => {
        tr.remove();
        renumberManualRows();
        updateImportButtonState();
    });
    tr.querySelectorAll('input').forEach(inp => inp.addEventListener('input', () => {
        resultBox.style.display = 'none';
        updateImportButtonState();
    }));
    manualTbody.appendChild(tr);
    updateImportButtonState();
}

function renumberManualRows() {
    manualTbody.querySelectorAll('tr').forEach((tr, i) => {
        tr.querySelector('.row-no').textContent = i + 1;
    });
    manualRowCount = manualTbody.querySelectorAll('tr').length;
}

btnAddRow.addEventListener('click', addManualRow);

// Start with 3 empty rows
for (let i = 0; i < 3; i++) addManualRow();

function getManualRows() {
    const rows = [];
    manualTbody.querySelectorAll('tr').forEach(tr => {
        const row = {};
        tr.querySelectorAll('input').forEach(inp => { row[inp.dataset.field] = inp.value; });
        if (row.kode.trim() !== '' || row.nama.trim() !== '') rows.push(row);
    });
    return rows;
}

function updateImportButtonState() {
    if (activeTab === 'excel') {
        btnImport.disabled = !selectedFile;
    } else {
        btnImport.disabled = getManualRows().length === 0;
    }
}

// ── Drag & Drop ─────────────────────────────────────────────────────────────
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    const f = e.dataTransfer.files[0];
    if (f) setFile(f);
});
fileInput.addEventListener('change', () => {
    if (fileInput.files[0]) setFile(fileInput.files[0]);
});

function setFile(f) {
    if (!f.name.endsWith('.xlsx')) {
        showResult(false, 'File harus berformat .xlsx');
        return;
    }
    if (f.size > 5 * 1024 * 1024) {
        showResult(false, 'Ukuran file maksimum 5 MB.');
        return;
    }
    selectedFile = f;
    dropZone.classList.add('has-file');
    dzIcon.className  = 'fas fa-circle-check dz-icon success';
    dzTitle.textContent = f.name;
    dzSub.textContent   = (f.size / 1024).toFixed(1) + ' KB — Siap diimport';
    resultBox.style.display = 'none';
    updateImportButtonState();
}

// ── Import ──────────────────────────────────────────────────────────────────
btnImport.addEventListener('click', async () => {
    const mode = document.querySelector('input[name=import_mode]:checked').value;
    const fd   = new FormData();

    if (activeTab === 'excel') {
        if (!selectedFile) return;
        fd.append('excel_file', selectedFile);
    } else {
        const rows = getManualRows();
        if (rows.length === 0) return;
        fd.append('manual_rows', JSON.stringify(rows));
    }
    fd.append('import_mode', mode);

    btnImport.disabled = true;
    progressWrap.style.display = 'block';
    resultBox.style.display    = 'none';
    progressBar.style.width    = '10%';
    progressLabel.textContent  = activeTab === 'excel' ? 'Mengupload file…' : 'Memproses data…';

    // Animate progress bar
    let pct = 10;
    const ticker = setInterval(() => {
        pct = Math.min(pct + Math.random() * 12, 85);
        progressBar.style.width = pct + '%';
        if (pct > 40) progressLabel.textContent = 'Memvalidasi data…';
        if (pct > 65) progressLabel.textContent = 'Menyimpan ke database…';
    }, 300);

    try {
        const resp = await fetch('import.php', { method: 'POST', body: fd });
        const data = await resp.json();

        clearInterval(ticker);
        progressBar.style.width = '100%';
        progressLabel.textContent = 'Selesai!';

        setTimeout(() => {
            progressWrap.style.display = 'none';
            btnImport.disabled = false;
            showResult(data.success, data.message, data);
        }, 500);

    } catch(err) {
        clearInterval(ticker);
        progressWrap.style.display = 'none';
        btnImport.disabled = false;
        showResult(false, 'Terjadi kesalahan jaringan: ' + err.message);
    }
});

function showResult(success, msg, data = null) {
    resultBox.style.display = 'block';
    resultBox.className     = 'result-box ' + (success ? 'success' : 'error');

    let html = `<div style="font-weight:700;margin-bottom:6px">
        <i class="fas fa-${success ? 'circle-check' : 'circle-xmark'}"></i> ${msg}
    </div>`;

    if (success && data) {
        html += `<div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:8px;font-size:12px">
            <span><i class="fas fa-plus-circle" style="color:#16a34a"></i> <b>${data.inserted}</b> produk ditambahkan</span>
            <span><i class="fas fa-pen-to-square" style="color:#d97706"></i> <b>${data.updated}</b> diperbarui</span>
            <span><i class="fas fa-list" style="color:#6366f1"></i> <b>${data.total}</b> total diproses</span>
        </div>`;
        if (data.errors && data.errors.length > 0) {
            html += `<details style="margin-top:8px;font-size:11px">
                <summary style="cursor:pointer;color:#92400e"><i class="fas fa-triangle-exclamation"></i> ${data.errors.length} baris dilewati — klik untuk detail</summary>
                <ul style="margin-top:6px;padding-left:16px">
                    ${data.errors.map(e => `<li>${e}</li>`).join('')}
                </ul>
            </details>`;
        }
        html += `<div style="margin-top:10px">
            <a href="hitung.php" class="btn btn-primary btn-sm">
                <i class="fas fa-chart-bar"></i> Lihat Hasil Perhitungan
            </a>
        </div>`;
    }

    resultBox.innerHTML = html;
}
</script>

<?php include 'includes/layout_end.php'; ?>
