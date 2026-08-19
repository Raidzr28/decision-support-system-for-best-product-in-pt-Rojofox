<?php
// ============================================================
// includes/data.php — Data & logika SMART via MySQL
// ============================================================
require_once __DIR__ . '/db.php';

// ------------------------------------------------------------
// Keterangan Skala Perputaran (sesuai dokumen DATA_ALTERNATIF)
// Rumus: Perputaran = (Stok / Terjual) × 60 hari
// Skala:  <10 hari  → 5 (Sangat Cepat)
//        10–30 hari → 4 (Cepat)
//        31–60 hari → 3 (Sedang)
//        61–90 hari → 2 (Lambat)
//         >90 hari  → 1 (Sangat Lambat)
// ------------------------------------------------------------
function hitungPerputaran(int $stok, int $terjual): float {
    if ($terjual === 0) return 9999;
    return round(($stok / $terjual) * 60, 2);
}

function hitungSkala(float $hari): int {
    if ($hari < 10)  return 5;
    if ($hari <= 30) return 4;
    if ($hari <= 60) return 3;
    if ($hari <= 90) return 2;
    return 1;
}

function labelSkala(int $skala): string {
    return match($skala) {
        5 => 'Sangat Cepat',
        4 => 'Cepat',
        3 => 'Sedang',
        2 => 'Lambat',
        default => 'Sangat Lambat',
    };
}

// ------------------------------------------------------------
// Produk
// ------------------------------------------------------------
function getProducts(): array {
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT no, kode, nama, harga, modal, margin,
                terjual, total_margin, stok, perputaran, skala, retur
         FROM products
         ORDER BY no ASC'
    );
    $rows = $stmt->fetchAll();

    // Hitung ulang perputaran & skala secara otomatis dari rumus
    foreach ($rows as &$p) {
        $p['perputaran'] = hitungPerputaran((int)$p['stok'], (int)$p['terjual']);
        $p['skala']      = hitungSkala($p['perputaran']);
        $p['skala_label'] = labelSkala($p['skala']);
    }
    unset($p);

    return $rows;
}

// ------------------------------------------------------------
// Bobot kriteria SMART (tetap statis — bisa dipindah ke tabel
// jika nantinya ingin dikonfigurasi lewat UI admin)
// ------------------------------------------------------------
function getWeights(): array {
    return [
        'K01' => ['nama' => 'Jumlah Terjual',    'bobot' => 0.35, 'tipe' => 'benefit'],
        'K02' => ['nama' => 'Total Margin',      'bobot' => 0.30, 'tipe' => 'benefit'],
        'K03' => ['nama' => 'Stok Tersisa',      'bobot' => 0.10, 'tipe' => 'cost'],
        'K04' => ['nama' => 'Skala Perputaran',  'bobot' => 0.15, 'tipe' => 'benefit'],
        'K05' => ['nama' => 'Jumlah Retur',      'bobot' => 0.10, 'tipe' => 'cost'],
    ];
}

// ------------------------------------------------------------
// Kalkulasi SMART — Metode Asli (Min-Max Normalization)
//
// Alur per kriteria:
//  1. Kumpulkan semua nilai (data alternatif sudah numerik asli)
//  2. Tentukan nilai minimum (Cmin) dan maksimum (Cmax) tiap kriteria
//  3. Normalisasi (utility) tiap alternatif:
//       - Benefit : (Cout - Cmin) / (Cmax - Cmin)
//       - Cost    : (Cmax - Cout) / (Cmax - Cmin)
//  4. Hitung nilai akhir = Σ (normalisasi × bobot)
//
// Catatan:
//  - Tidak ada IQR cap / clamping outlier. Nilai dipakai apa adanya
//    sesuai rumus baku SMART (Edwards, 1977).
//  - K04 (Skala Perputaran) sudah berupa skala 1–5, dinormalisasi
//    sebagai benefit biasa seperti kriteria lainnya.
// ------------------------------------------------------------
function calculateSMART(array $products, array $weights): array {

    // Kunci kriteria → field produk
    $fields = [
        'K01' => 'terjual',
        'K02' => 'total_margin',
        'K03' => 'stok',
        'K04' => 'skala',
        'K05' => 'retur',
    ];

    // 1. Kumpulkan nilai per kriteria
    $vals = [];
    foreach ($fields as $k => $field) {
        $vals[$k] = array_column($products, $field);
    }

    // 2. Tentukan min & max tiap kriteria (Cmin & Cmax)
    $bounds = [];
    foreach ($fields as $k => $field) {
        $bounds[$k] = ['min' => min($vals[$k]), 'max' => max($vals[$k])];
    }

    // 3. Normalisasi min-max & 4. Hitung skor akhir
    $results = [];
    foreach ($products as $i => $p) {
        $score  = 0;
        $detail = [];
        foreach ($weights as $k => $w) {
            $raw   = (float)$p[$fields[$k]];
            $min   = $bounds[$k]['min'];
            $max   = $bounds[$k]['max'];
            $range = $max - $min;

            if ($range == 0) {
                $norm = 1.0;
            } elseif ($w['tipe'] === 'benefit') {
                $norm = ($raw - $min) / $range;
            } else {
                $norm = ($max - $raw) / $range;
            }

            $util   = $norm * $w['bobot'];
            $score += $util;

            $detail[$k] = [
                'raw'    => $raw,
                'min'    => round($min, 2),
                'max'    => round($max, 2),
                'norm'   => round($norm, 4),
                'bobot'  => $w['bobot'],
                'util'   => round($util, 4),
            ];
        }
        $results[] = array_merge($p, ['score' => round($score, 4), 'detail' => $detail]);
    }

    usort($results, fn($a, $b) => $b['score'] <=> $a['score']);
    foreach ($results as $rank => &$r) {
        $r['rank'] = $rank + 1;
    }
    return $results;
}

// ------------------------------------------------------------
// Histori — disimpan di tabel MySQL, bukan history.json
// ------------------------------------------------------------
function getHistory(): array {
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT id, tanggal, user_nama, bobot, top5
         FROM history
         ORDER BY tanggal DESC
         LIMIT 50'
    );
    $rows = $stmt->fetchAll();

    // Decode JSON kolom bobot & top5 agar sama formatnya dengan kode lama
    return array_map(function ($row) {
        $row['bobot'] = json_decode($row['bobot'], true);
        $row['top5']  = json_decode($row['top5'],  true);
        // Alias 'user' agar kode lama (histori.php, hitung.php) tetap jalan
        $row['user']  = $row['user_nama'];
        return $row;
    }, $rows);
}

function saveHistory(array $entry): void {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO history (id, tanggal, user_nama, bobot, top5)
         VALUES (:id, :tanggal, :user_nama, :bobot, :top5)'
    );
    $stmt->execute([
        ':id'        => $entry['id'],
        ':tanggal'   => $entry['tanggal'],
        ':user_nama' => $entry['user'],   // kunci 'user' dari kode lama
        ':bobot'     => json_encode($entry['bobot']),
        ':top5'      => json_encode($entry['top5']),
    ]);

    // Jaga max 50 entri (hapus yang terlama jika sudah lebih)
    $pdo->exec(
        'DELETE FROM history
         WHERE id NOT IN (
             SELECT id FROM (
                 SELECT id FROM history ORDER BY tanggal DESC LIMIT 50
             ) sub
         )'
    );
}

function deleteHistory(string $id): void {
    $pdo  = getDB();
    $stmt = $pdo->prepare('DELETE FROM history WHERE id = ?');
    $stmt->execute([$id]);
}

function clearHistory(): void {
    getDB()->exec('DELETE FROM history');
}
