<?php
// =====================================================================
// pages/laporan.php
// Empat laporan wajib (JOIN + fungsi agregat). Query-nya sama dengan
// file SQL 03, dan ditampilkan di halaman supaya mudah dijelaskan saat presentasi.
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_login();

$laporan = [
    1 => [
        'judul' => 'Rekap kelengkapan bukti per kriteria',
        'ket'   => 'Jumlah indikator yang sudah memiliki minimal satu dokumen bukti pada setiap kriteria. '
                 . 'Angka ini menunjukkan ketersediaan bukti, bukan penilaian pemenuhan standar akreditasi.',
        'sql'   => "SELECT k.no_kriteria, k.nama_kriteria,
       COUNT(DISTINCT i.id_indikator)  AS jumlah_indikator,
       COUNT(DISTINCT kd.id_indikator) AS indikator_terisi,
       COUNT(DISTINCT kd.id_dokumen)   AS jumlah_dokumen,
       ROUND(100 * COUNT(DISTINCT kd.id_indikator)
             / NULLIF(COUNT(DISTINCT i.id_indikator), 0), 1) AS persen_terisi
FROM kriteria_akreditasi k
LEFT JOIN indikator_akreditasi i ON i.id_kriteria  = k.id_kriteria
LEFT JOIN klasifikasi_dokumen kd ON kd.id_indikator = i.id_indikator
GROUP BY k.id_kriteria, k.no_kriteria, k.nama_kriteria
ORDER BY k.no_kriteria",
    ],
    2 => [
        'judul' => 'Distribusi dokumen per tahap PPEPP',
        'ket'   => 'Jumlah dokumen pada setiap tahap PPEPP, dirinci per jenis dokumen.',
        'sql'   => "SELECT t.urutan, t.nama_tahap, jd.nama_jenis AS jenis_dokumen,
       COUNT(DISTINCT d.id_dokumen) AS jumlah_dokumen
FROM tahap_ppepp t
JOIN klasifikasi_dokumen kd ON kd.id_tahap     = t.id_tahap
JOIN dokumen d              ON d.id_dokumen    = kd.id_dokumen
JOIN jenis_dokumen jd       ON jd.id_jenis_dok = d.id_jenis_dok
GROUP BY t.id_tahap, t.urutan, t.nama_tahap, jd.nama_jenis
ORDER BY t.urutan, jd.nama_jenis",
    ],
    3 => [
        'judul' => 'Rekap keaktifan dosen',
        'ket'   => 'Jumlah kegiatan dan penelitian yang diikuti setiap dosen. Dihitung di subquery terpisah '
                 . 'agar angka tidak berlipat akibat JOIN dua relasi many-to-many sekaligus.',
        'sql'   => "SELECT d.nidn, d.nama,
       COALESCE(k.jml_kegiatan, 0)   AS jumlah_kegiatan,
       COALESCE(p.jml_penelitian, 0) AS jumlah_penelitian,
       COALESCE(k.jml_kegiatan, 0) + COALESCE(p.jml_penelitian, 0) AS total_aktivitas
FROM dosen d
LEFT JOIN (SELECT dk.nidn, COUNT(*) AS jml_kegiatan
           FROM dosen_kegiatan dk JOIN kegiatan kg ON kg.id_kegiatan = dk.id_kegiatan
           GROUP BY dk.nidn) k ON k.nidn = d.nidn
LEFT JOIN (SELECT ap.nidn, COUNT(*) AS jml_penelitian
           FROM anggota_penelitian ap JOIN penelitian pn ON pn.id_penelitian = ap.id_penelitian
           GROUP BY ap.nidn) p ON p.nidn = d.nidn
ORDER BY total_aktivitas DESC, d.nama",
    ],
    4 => [
        'judul' => 'Monitoring audit mutu internal dan tindak lanjut',
        'ket'   => 'Jumlah temuan per audit berdasarkan tingkat, serta status penyelesaian tindak lanjut '
                 . 'dan yang sudah melewati tenggat.',
        'sql'   => "SELECT a.periode, s.kode_standar, s.nama_standar,
       COUNT(DISTINCT tm.id_temuan) AS jumlah_temuan,
       COUNT(DISTINCT CASE WHEN tm.tingkat = 'Mayor' THEN tm.id_temuan END) AS temuan_mayor,
       COUNT(DISTINCT CASE WHEN tm.tingkat = 'Minor' THEN tm.id_temuan END) AS temuan_minor,
       COALESCE(SUM(tl.status = 'Selesai'), 0)  AS tl_selesai,
       COALESCE(SUM(tl.status <> 'Selesai'), 0) AS tl_belum_selesai,
       COALESCE(SUM(tl.status <> 'Selesai' AND tl.tenggat < CURDATE()), 0) AS tl_lewat_tenggat
FROM audit_mutu_internal a
JOIN standar_spmi s        ON s.id_standar = a.id_standar
LEFT JOIN temuan_audit tm  ON tm.id_audit  = a.id_audit
LEFT JOIN tindak_lanjut tl ON tl.id_temuan = tm.id_temuan
GROUP BY a.id_audit, a.periode, s.kode_standar, s.nama_standar
ORDER BY a.periode DESC, s.kode_standar",
    ],
];

$r = (int) ($_GET['r'] ?? 1);
if (!isset($laporan[$r])) $r = 1;
$hasil = $pdo->query($laporan[$r]['sql'])->fetchAll();
$kolom = $hasil ? array_keys($hasil[0]) : [];

// Baris total untuk kolom angka (dijumlahkan di PHP)
$total = [];
foreach ($kolom as $k) {
    if (in_array($k, ['no_kriteria', 'urutan', 'nidn', 'persen_terisi', 'kode_standar'])) continue;
    if ($hasil && is_numeric($hasil[0][$k])) $total[$k] = array_sum(array_column($hasil, $k));
}

$judul_halaman = 'Laporan';
$menu_aktif = 'laporan';
include __DIR__ . '/../includes/header.php';
?>
<div class="tab no-print">
    <?php foreach ($laporan as $no => $l): ?>
        <a class="<?= $no === $r ? 'aktif' : '' ?>" href="<?= url('pages/laporan.php?r=' . $no) ?>"><?= $no ?>. <?= e($l['judul']) ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-kepala">
        <div>
            <h2>Laporan <?= $r ?>: <?= e($laporan[$r]['judul']) ?></h2>
            <p class="teks-kecil teks-redup"><?= e($laporan[$r]['ket']) ?></p>
        </div>
        <button class="btn btn-garis no-print" onclick="window.print()">Cetak</button>
    </div>
    <div class="tabel-wrap">
        <table class="tabel">
            <thead><tr><?php foreach ($kolom as $k): ?><th><?= e(ucwords(str_replace('_', ' ', $k))) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($hasil as $b): ?>
                <tr><?php foreach ($kolom as $k): ?>
                    <td<?= is_numeric($b[$k]) && $k !== 'nidn' ? ' class="angka"' : '' ?>><?= e($b[$k]) ?><?= $k === 'persen_terisi' ? '%' : '' ?></td>
                <?php endforeach; ?></tr>
            <?php endforeach; ?>
            <?php if ($total): ?>
                <tr class="baris-total"><?php foreach ($kolom as $i => $k): ?>
                    <td class="angka"><?= $i === 0 ? 'Total' : (isset($total[$k]) ? $total[$k] : '') ?></td>
                <?php endforeach; ?></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <details class="sql-box no-print">
        <summary>Lihat query SQL</summary>
        <pre><?= e($laporan[$r]['sql']) ?></pre>
    </details>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
