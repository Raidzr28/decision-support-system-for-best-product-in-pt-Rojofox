<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/data.php';
$page = 'tutorial';
include 'includes/layout.php';

$weights = getWeights();
?>

<!-- HEADER -->
<div class="hero-banner" style="margin-bottom:24px">
    <span class="hero-tag"><i class="fas fa-book-open"></i> PANDUAN LENGKAP</span>
    <h2>Tutorial Penggunaan Sistem SMART DSS</h2>
    <p>Pelajari cara kerja metode SMART dan cara menggunakan sistem ini secara efektif untuk mendapatkan keputusan terbaik.</p>
</div>

<div style="display:grid;grid-template-columns:240px 1fr;gap:20px;align-items:start">

    <!-- SIDEBAR NAV TUTORIAL -->
    <div style="position:sticky;top:80px">
        <div class="card">
            <div class="card-body" style="padding:16px">
                <p style="font-size:11px;font-weight:700;color:var(--orange-1);text-transform:uppercase;letter-spacing:1px;margin-bottom:12px">Daftar Isi</p>
                <nav style="display:flex;flex-direction:column;gap:4px">
                    <a href="#apa-itu" style="font-size:13px;color:var(--gray-700);text-decoration:none;padding:7px 10px;border-radius:7px;transition:all .2s" onmouseover="this.style.background='var(--orange-ultra)'" onmouseout="this.style.background=''"><i class="fas fa-thumbtack fa-fw"></i> Apa itu SMART?</a>
                    <a href="#kriteria" style="font-size:13px;color:var(--gray-700);text-decoration:none;padding:7px 10px;border-radius:7px;transition:all .2s" onmouseover="this.style.background='var(--orange-ultra)'" onmouseout="this.style.background=''"><i class="fas fa-scale-balanced fa-fw"></i> Kriteria &amp; Bobot</a>
                    <a href="#rumus" style="font-size:13px;color:var(--gray-700);text-decoration:none;padding:7px 10px;border-radius:7px;transition:all .2s" onmouseover="this.style.background='var(--orange-ultra)'" onmouseout="this.style.background=''"><i class="fas fa-square-root-variable fa-fw"></i> Rumus SMART</a>
                    <a href="#langkah" style="font-size:13px;color:var(--gray-700);text-decoration:none;padding:7px 10px;border-radius:7px;transition:all .2s" onmouseover="this.style.background='var(--orange-ultra)'" onmouseout="this.style.background=''"><i class="fas fa-rocket fa-fw"></i> Langkah Penggunaan</a>
                    <a href="#cara-baca" style="font-size:13px;color:var(--gray-700);text-decoration:none;padding:7px 10px;border-radius:7px;transition:all .2s" onmouseover="this.style.background='var(--orange-ultra)'" onmouseout="this.style.background=''"><i class="fas fa-chart-bar fa-fw"></i> Cara Membaca Hasil</a>
                    <a href="#tips" style="font-size:13px;color:var(--gray-700);text-decoration:none;padding:7px 10px;border-radius:7px;transition:all .2s" onmouseover="this.style.background='var(--orange-ultra)'" onmouseout="this.style.background=''"><i class="fas fa-lightbulb fa-fw"></i> Tips Penggunaan</a>
                    <a href="#faq" style="font-size:13px;color:var(--gray-700);text-decoration:none;padding:7px 10px;border-radius:7px;transition:all .2s" onmouseover="this.style.background='var(--orange-ultra)'" onmouseout="this.style.background=''"><i class="fas fa-circle-question fa-fw"></i> FAQ</a>
                </nav>
            </div>
        </div>
    </div>

    <!-- CONTENT -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- APA ITU SMART -->
        <div class="card" id="apa-itu">
            <div class="card-header">
                <h3><i class="fas fa-thumbtack" style="color:var(--orange-1)"></i> Apa itu Metode SMART?</h3>
            </div>
            <div class="card-body">
                <p style="font-size:14px;color:var(--gray-700);line-height:1.7;margin-bottom:14px">
                    <b>SMART</b> (Simple Multi-Attribute Rating Technique) adalah salah satu metode pengambilan keputusan multikriteria (MCDM) yang dikembangkan oleh <b>Edward &amp; Barron (1994)</b>. Metode ini digunakan untuk mengevaluasi sejumlah alternatif berdasarkan beberapa kriteria yang memiliki bobot kepentingan berbeda.
                </p>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-top:16px">
                    <div style="text-align:center;padding:20px;background:var(--orange-ultra);border-radius:var(--radius)">
                        <div style="font-size:36px;margin-bottom:8px;color:var(--orange-1)"><i class="fas fa-bullseye"></i></div>
                        <div style="font-weight:700;font-size:14px;color:var(--gray-900)">Objektif</div>
                        <div style="font-size:12px;color:var(--gray-500);margin-top:4px">Keputusan berdasarkan data terukur, bukan subjektivitas</div>
                    </div>
                    <div style="text-align:center;padding:20px;background:var(--orange-ultra);border-radius:var(--radius)">
                        <div style="font-size:36px;margin-bottom:8px;color:var(--orange-1)"><i class="fas fa-bolt"></i></div>
                        <div style="font-weight:700;font-size:14px;color:var(--gray-900)">Cepat</div>
                        <div style="font-size:12px;color:var(--gray-500);margin-top:4px">Komputasi sederhana, hasil langsung dapat diinterpretasi</div>
                    </div>
                    <div style="text-align:center;padding:20px;background:var(--orange-ultra);border-radius:var(--radius)">
                        <div style="font-size:36px;margin-bottom:8px;color:var(--orange-1)"><i class="fas fa-magnifying-glass"></i></div>
                        <div style="font-weight:700;font-size:14px;color:var(--gray-900)">Transparan</div>
                        <div style="font-size:12px;color:var(--gray-500);margin-top:4px">Proses perhitungan terbuka dan dapat ditelusuri</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KRITERIA & BOBOT -->
        <div class="card" id="kriteria">
            <div class="card-header">
                <h3><i class="fas fa-scale-balanced" style="color:var(--orange-1)"></i> Kriteria &amp; Bobot yang Digunakan</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-info" style="margin-bottom:16px">
                    <i class="fas fa-circle-info"></i> Sistem menggunakan 5 kriteria. Bobot default dapat diubah pada halaman Perhitungan selama total tetap 100%.
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Kriteria</th>
                            <th>Tipe</th>
                            <th>Bobot Default</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($weights as $k => $w): ?>
                        <tr>
                            <td><span class="badge badge-top"><?= $k ?></span></td>
                            <td style="font-weight:600"><?= $w['nama'] ?></td>
                            <td>
                                <span class="badge <?= $w['tipe']==='benefit'?'badge-green':'badge-red' ?>">
                                    <?= $w['tipe']==='benefit'?'↑ Benefit':'↓ Cost' ?>
                                </span>
                            </td>
                            <td style="font-weight:700;color:var(--orange-1)"><?= round($w['bobot']*100) ?>%</td>
                            <td style="font-size:12px;color:var(--gray-500)">
                                <?php
                                $keterangan = [
                                    'K01'=>'Semakin tinggi penjualan, semakin baik (benefit)',
                                    'K02'=>'Total keuntungan dari produk tersebut (benefit)',
                                    'K03'=>'Stok sisa — semakin kecil semakin laku (cost)',
                                    'K04'=>'Dihitung otomatis: (Stok ÷ Terjual) × 60 hari → skala 1–5 (benefit)',
                                    'K05'=>'Jumlah produk dikembalikan pembeli (cost)',
                                ];
                                echo $keterangan[$k];
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RUMUS -->
        <div class="card" id="rumus">
            <div class="card-header">
                <h3><i class="fas fa-square-root-variable" style="color:var(--orange-1)"></i> Rumus &amp; Tahapan SMART</h3>
            </div>
            <div class="card-body">
                <div class="steps">

                    <div class="step-item">
                        <div class="step-num">1</div>
                        <div class="step-content">
                            <h4>Tentukan Kriteria &amp; Bobot</h4>
                            <p>Tetapkan kriteria penilaian dan bobotnya. Total semua bobot harus = 1 (100%). Bobot mencerminkan tingkat kepentingan relatif setiap kriteria.</p>
                            <div class="formula-box">Σ w<sub>j</sub> = 1 &nbsp;(untuk semua kriteria j)</div>
                        </div>
                    </div>

                    <div class="step-item">
                        <div class="step-num">2</div>
                        <div class="step-content">
                            <h4>Normalisasi Min-Max + IQR Cap</h4>
                            <p>Setiap nilai kriteria dinormalisasi ke rentang [0, 1]. Sebelum dinormalisasi, nilai <b>outlier</b> di-clamp terlebih dahulu ke batas IQR (Q1 − 1.5×IQR dan Q3 + 1.5×IQR) agar satu produk ekstrem tidak mendistorsi skor seluruh produk lain.</p>
                            <div class="formula-box">
                                Batas cap: lo = Q1 − 1.5×IQR &nbsp;|&nbsp; hi = Q3 + 1.5×IQR<br>
                                Clamped: x'<sub>ij</sub> = clamp(x<sub>ij</sub>, lo, hi)<br><br>
                                Benefit: n<sub>ij</sub> = (x'<sub>ij</sub> − lo) / (hi − lo)<br>
                                Cost: &nbsp;&nbsp;n<sub>ij</sub> = (hi − x'<sub>ij</sub>) / (hi − lo)<br><br>
                                <span style="font-size:11px;opacity:.8">Catatan: K04 (skala 1–5) menggunakan min-max biasa karena sudah bounded.
                                K05 (Retur) menggunakan batas tetap 0–7 agar gradasi hukuman tetap proporsional.</span>
                            </div>
                        </div>
                    </div>

                    <div class="step-item">
                        <div class="step-num">3</div>
                        <div class="step-content">
                            <h4>Hitung Nilai Utilitas</h4>
                            <p>Kalikan nilai normalisasi setiap kriteria dengan bobotnya, lalu jumlahkan untuk mendapatkan nilai utilitas total (skor SMART) setiap alternatif.</p>
                            <div class="formula-box">
                                V(i) = Σ [ w<sub>j</sub> × n<sub>ij</sub> ]<br><br>
                                Dimana:<br>
                                V(i) = Nilai utilitas alternatif ke-i<br>
                                w<sub>j</sub> = Bobot kriteria ke-j<br>
                                n<sub>ij</sub> = Nilai normalisasi alternatif i pada kriteria j
                            </div>
                        </div>
                    </div>

                    <div class="step-item">
                        <div class="step-num">4</div>
                        <div class="step-content">
                            <h4>Perankingan Hasil</h4>
                            <p>Urutkan alternatif berdasarkan nilai utilitas dari yang terbesar ke terkecil. Alternatif dengan nilai V(i) tertinggi adalah pilihan terbaik.</p>
                            <div class="formula-box">Rank = urutan V(i) dari terbesar → terkecil</div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- LANGKAH PENGGUNAAN -->
        <div class="card" id="langkah">
            <div class="card-header">
                <h3><i class="fas fa-rocket" style="color:var(--orange-1)"></i> Langkah-Langkah Penggunaan Sistem</h3>
            </div>
            <div class="card-body">
                <div class="steps">
                    <div class="step-item">
                        <div class="step-num">1</div>
                        <div class="step-content">
                            <h4>Login ke Sistem</h4>
                            <p>Masuk menggunakan username dan password yang telah diberikan. Sistem mendukung 3 level akun: Administrator, Manager, dan Analyst.</p>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-num">2</div>
                        <div class="step-content">
                            <h4>Buka Halaman Perhitungan</h4>
                            <p>Klik menu <b><i class="fas fa-chart-bar"></i> Perhitungan SMART</b> di sidebar kiri. Sistem otomatis menampilkan hasil ranking default untuk 100 produk PT Rojofox.</p>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-num">3</div>
                        <div class="step-content">
                            <h4>(Opsional) Ubah Bobot Kriteria</h4>
                            <p>Di panel kiri halaman perhitungan, Anda bisa menyesuaikan bobot masing-masing kriteria. Pastikan total bobot = 100%, lalu klik <b>Hitung Ulang</b>.</p>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-num">4</div>
                        <div class="step-content">
                            <h4>Analisis Hasil</h4>
                            <p>Lihat tabel perankingan. Klik tombol <i class="fas fa-magnifying-glass"></i> pada baris produk untuk melihat detail normalisasi dan nilai utilitas per kriteria secara rinci.</p>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-num">5</div>
                        <div class="step-content">
                            <h4>Lihat Riwayat</h4>
                            <p>Setiap kali Anda melakukan perhitungan ulang dengan bobot berbeda, hasilnya otomatis tersimpan di menu <b><i class="fas fa-clock-rotate-left"></i> Histori</b> untuk perbandingan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARA BACA HASIL -->
        <div class="card" id="cara-baca">
            <div class="card-header">
                <h3><i class="fas fa-chart-bar" style="color:var(--orange-1)"></i> Cara Membaca Hasil Perhitungan</h3>
            </div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
                    <div style="background:var(--orange-ultra);border-radius:var(--radius);padding:16px">
                        <div style="font-size:24px;margin-bottom:8px;color:var(--orange-1)"><i class="fas fa-trophy"></i></div>
                        <div style="font-weight:700;margin-bottom:6px">Skor SMART (0–100%)</div>
                        <div style="font-size:13px;color:var(--gray-600)">
                            Skor ditampilkan sebagai <b>persentase relatif</b> terhadap produk dengan skor tertinggi. Produk terbaik = <b>100%</b>, produk lain proporsional di bawahnya. Nilai mentah (0–1) dapat dilihat di modal detail.
                        </div>
                    </div>
                    <div style="background:var(--orange-ultra);border-radius:var(--radius);padding:16px">
                        <div style="font-size:24px;margin-bottom:8px;color:var(--orange-1)"><i class="fas fa-chart-line"></i></div>
                        <div style="font-weight:700;margin-bottom:6px">Progress Bar</div>
                        <div style="font-size:13px;color:var(--gray-600)">
                            Bar oranye menunjukkan persentase skor relatif terhadap skor maksimum (1.0). Semakin panjang = semakin baik.
                        </div>
                    </div>
                    <div style="background:var(--orange-ultra);border-radius:var(--radius);padding:16px">
                        <div style="font-size:24px;margin-bottom:8px;color:var(--orange-1)"><i class="fas fa-tags"></i></div>
                        <div style="font-weight:700;margin-bottom:6px">Badge Warna</div>
                        <div style="font-size:13px;color:var(--gray-600)">
                            <span class="badge badge-green">Hijau</span> = nilai baik &nbsp;|&nbsp;
                            <span class="badge badge-red">Merah</span> = perlu perhatian &nbsp;|&nbsp;
                            <span class="badge badge-gray">Abu</span> = normal
                        </div>
                    </div>
                    <div style="background:var(--orange-ultra);border-radius:var(--radius);padding:16px">
                        <div style="font-size:24px;margin-bottom:8px;color:var(--orange-1)"><i class="fas fa-medal"></i></div>
                        <div style="font-weight:700;margin-bottom:6px">Medali</div>
                        <div style="font-size:13px;color:var(--gray-600)">
                            <i class="fas fa-medal" style="color:#f59e0b"></i> Emas = Rank 1 &nbsp;
                            <i class="fas fa-medal" style="color:#94a3b8"></i> Perak = Rank 2 &nbsp;
                            <i class="fas fa-medal" style="color:#cd7f32"></i> Perunggu = Rank 3.
                            Angka lainnya untuk peringkat berikutnya.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TIPS -->
        <div class="card" id="tips">
            <div class="card-header">
                <h3><i class="fas fa-lightbulb" style="color:var(--orange-1)"></i> Tips Penggunaan Optimal</h3>
            </div>
            <div class="card-body">
                <div style="display:flex;flex-direction:column;gap:12px">
                    <?php
                    $tips = [
                        ['fas fa-bullseye','Fokus pada Tujuan Bisnis','Sesuaikan bobot dengan prioritas bisnis saat ini. Jika sedang promosi penjualan, tingkatkan bobot K01 (Terjual). Jika fokus profitabilitas, tingkatkan K02 (Margin).'],
                        ['fas fa-rotate','Bandingkan Skenario','Gunakan fitur ubah bobot berkali-kali dengan konfigurasi berbeda, lalu bandingkan hasilnya di Histori untuk mendapatkan insight lebih dalam.'],
                        ['fas fa-magnifying-glass','Gunakan Fitur Detail','Klik tombol detail pada setiap produk untuk melihat breakdown nilai per kriteria. Ini membantu identifikasi mengapa suatu produk unggul atau tidak.'],
                        ['fas fa-chart-bar','Perhatikan Normalisasi','Perhatikan nilai normalisasi di detail produk. Nilai 1.0 berarti terbaik di kriteria itu, 0.0 berarti terburuk. Ini memudahkan identifikasi kelemahan produk.'],
                        ['fas fa-scale-balanced','Jangan Lupakan Bobot','Perubahan bobot kecil bisa mempengaruhi ranking signifikan, terutama untuk produk dengan skor berdekatan. Selalu dokumentasikan alasan perubahan bobot.'],
                    ];
                    foreach ($tips as $tip): ?>
                    <div style="display:flex;gap:14px;padding:14px;background:var(--gray-100);border-radius:var(--radius);align-items:flex-start">
                        <span style="font-size:24px;flex-shrink:0;color:var(--orange-1);width:32px;text-align:center;padding-top:2px"><i class="fas <?= $tip[0] ?>"></i></span>
                        <div>
                            <div style="font-weight:700;font-size:14px;margin-bottom:4px"><?= $tip[1] ?></div>
                            <div style="font-size:13px;color:var(--gray-500);line-height:1.6"><?= $tip[2] ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- FAQ -->
        <div class="card" id="faq">
            <div class="card-header">
                <h3><i class="fas fa-circle-question" style="color:var(--orange-1)"></i> Pertanyaan yang Sering Diajukan</h3>
            </div>
            <div class="card-body">
                <?php
                $faqs = [
                    ['Apakah data produk bisa diubah?','Ya! Gunakan menu <b><i class="fas fa-file-import"></i> Import Data</b> di sidebar untuk mengunggah file Excel (.xlsx) berisi data produk terbaru. Format template tersedia untuk diunduh di halaman tersebut. Hak akses import disesuaikan dengan peran akun Anda.'],
                    ['Mengapa total bobot harus tepat 100%?','Metode SMART mengharuskan bobot menggambarkan proporsi kepentingan relatif yang total nilainya harus 1 (100%) agar normalisasi dan perhitungan utilitas valid secara matematis.'],
                    ['Berapa produk yang bisa dihitung?','Saat ini sistem mencakup 100 produk aktif PT Rojofox. Semua dihitung secara bersamaan dalam satu sesi.'],
                    ['Apakah hasil perhitungan tersimpan otomatis?','Ya! Setiap kali Anda menekan "Hitung Ulang", hasil dengan bobot yang digunakan otomatis tersimpan di menu Histori.'],
                    ['Apa bedanya Benefit dan Cost?','Benefit: semakin besar nilainya semakin baik (misal: penjualan). Cost: semakin kecil nilainya semakin baik (misal: stok sisa, retur).'],
                ];
                foreach ($faqs as $i => $faq): ?>
                <div style="margin-bottom:14px;border:1px solid var(--gray-200);border-radius:var(--radius-sm);overflow:hidden">
                    <div style="padding:14px 16px;background:var(--gray-100);font-weight:600;font-size:13px;cursor:pointer;display:flex;justify-content:space-between"
                         onclick="toggleFaq(this)">
                        <span><?= $faq[0] ?></span>
                        <span class="faq-icon"><i class="fas fa-chevron-down"></i></span>
                    </div>
                    <div class="faq-answer" style="padding:14px 16px;font-size:13px;color:var(--gray-600);line-height:1.6;display:none">
                        <?= $faq[1] ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- CTA -->
        <div style="background:linear-gradient(135deg,var(--orange-1),var(--orange-3));border-radius:var(--radius-lg);padding:28px;text-align:center;color:#fff">
            <div style="font-size:40px;margin-bottom:12px"><i class="fas fa-rocket"></i></div>
            <h3 style="font-size:20px;font-weight:800;margin-bottom:8px">Siap Mulai Analisis?</h3>
            <p style="opacity:.85;font-size:13px;margin-bottom:20px">Gunakan sistem SMART untuk menentukan produk penjualan tertinggi PT Rojofox secara akurat.</p>
            <a href="hitung.php" class="btn" style="background:rgba(255,255,255,.25);color:#fff;border:1.5px solid rgba(255,255,255,.4);font-size:14px;padding:12px 28px">
                <i class="fas fa-chart-bar"></i> Mulai Perhitungan Sekarang
            </a>
        </div>

    </div><!-- end content -->
</div>

<script>
function toggleFaq(el) {
    const ans = el.nextElementSibling;
    const icon = el.querySelector('.faq-icon i');
    const visible = ans.style.display !== 'none';
    ans.style.display = visible ? 'none' : 'block';
    icon.className = visible ? 'fas fa-chevron-down' : 'fas fa-chevron-up';
}
</script>

<?php include 'includes/layout_end.php'; ?>
