<?php
// =====================================================================
// pages/dokumen.php  (READ)
// Daftar dokumen dengan pencarian, filter (jenis, kriteria, tahap PPEPP,
// status), pengurutan kolom, dan pagination.
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_login();

$cari     = trim($_GET['cari'] ?? '');
$f_jenis  = $_GET['jenis'] ?? '';
$f_krit   = $_GET['kriteria'] ?? '';
$f_tahap  = $_GET['tahap'] ?? '';
$f_status = $_GET['status'] ?? '';

$where = [];
$params = [];
if ($cari !== '') {
    $where[] = "(d.judul LIKE ? OR d.nomor_dokumen LIKE ?)";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}
if ($f_jenis !== '') {
    $where[] = "d.id_jenis_dok = ?";
    $params[] = $f_jenis;
}
if ($f_krit !== '') {
    // dokumen yang punya klasifikasi ke salah satu indikator di kriteria tsb
    $where[] = "EXISTS (SELECT 1 FROM klasifikasi_dokumen kd
                        JOIN indikator_akreditasi i ON i.id_indikator = kd.id_indikator
                        WHERE kd.id_dokumen = d.id_dokumen AND i.id_kriteria = ?)";
    $params[] = $f_krit;
}
if ($f_tahap !== '') {
    $where[] = "EXISTS (SELECT 1 FROM klasifikasi_dokumen kd
                        WHERE kd.id_dokumen = d.id_dokumen AND kd.id_tahap = ?)";
    $params[] = $f_tahap;
}
if ($f_status !== '') {
    $where[] = SQL_STATUS_TERAKHIR . " = ?";
    $params[] = $f_status;
}

$sql_where = $where ? " WHERE " . implode(' AND ', $where) : '';

// Hitung total data untuk pagination
$st_cnt = $pdo->prepare("SELECT COUNT(*) FROM dokumen d" . $sql_where);
$st_cnt->execute($params);
$pg = baca_halaman($st_cnt->fetchColumn(), 10);

// Pengurutan kolom (whitelist)
$urut = baca_urut([
    'id'          => 'd.id_dokumen',
    'judul'       => 'd.judul',
    'nomor'       => 'd.nomor_dokumen',
    'jenis'       => 'jd.nama_jenis',
    'tahun'       => 'd.tahun',
    'versi'       => 'versi',
    'klasifikasi' => 'jml_klasifikasi',
    'status'      => 'status',
], 'id', 'DESC');

$sql = "SELECT d.id_dokumen, d.judul, d.nomor_dokumen, d.tahun,
               jd.nama_jenis, p.username AS pengunggah,
               " . SQL_STATUS_TERAKHIR . " AS status,
               (SELECT MAX(no_versi) FROM versi_dokumen v WHERE v.id_dokumen = d.id_dokumen) AS versi,
               (SELECT COUNT(*) FROM klasifikasi_dokumen kd WHERE kd.id_dokumen = d.id_dokumen) AS jml_klasifikasi
        FROM dokumen d
        JOIN jenis_dokumen jd ON jd.id_jenis_dok = d.id_jenis_dok
        JOIN pengguna p       ON p.id_pengguna   = d.id_pengguna"
     . $sql_where
     . " ORDER BY {$urut['order_by']}, d.id_dokumen DESC"
     . " LIMIT {$pg['per_hal']} OFFSET {$pg['offset']}";
$st = $pdo->prepare($sql);
$st->execute($params);
$daftar = $st->fetchAll();

$opsi_jenis = opsi("SELECT id_jenis_dok, nama_jenis FROM jenis_dokumen ORDER BY nama_jenis");
$opsi_krit  = opsi("SELECT id_kriteria, CONCAT('K', no_kriteria, ' · ', nama_kriteria) FROM kriteria_akreditasi ORDER BY no_kriteria");
$opsi_tahap = opsi("SELECT id_tahap, nama_tahap FROM tahap_ppepp ORDER BY urutan");
$opsi_status = ['Menunggu' => 'Menunggu', 'Revisi' => 'Revisi', 'Disetujui' => 'Disetujui', 'Ditolak' => 'Ditolak'];

$boleh_tambah = punya_peran('Dosen', 'Tendik', 'GPM', 'Kaprodi');

$judul_halaman = 'Dokumen';
$menu_aktif = 'dokumen';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-kepala">
        <h2>Daftar dokumen <span class="teks-redup">(<?= $pg['total_data'] ?>)</span></h2>
        <?php if ($boleh_tambah): ?>
            <a class="btn" href="<?= url('pages/dokumen_form.php') ?>">+ Tambah dokumen</a>
        <?php endif; ?>
    </div>

    <form class="filter" method="get">
        <input type="hidden" name="per_hal" value="<?= $pg['per_hal'] ?>">
        <input type="search" name="cari" placeholder="Cari judul atau nomor..." value="<?= e($cari) ?>">
        <select name="jenis"><?= cetak_opsi($opsi_jenis, $f_jenis, 'Semua jenis') ?></select>
        <select name="kriteria"><?= cetak_opsi($opsi_krit, $f_krit, 'Semua kriteria') ?></select>
        <select name="tahap"><?= cetak_opsi($opsi_tahap, $f_tahap, 'Semua tahap PPEPP') ?></select>
        <select name="status"><?= cetak_opsi($opsi_status, $f_status, 'Semua status') ?></select>
        <button class="btn btn-garis" type="submit">Terapkan</button>
        <a class="btn btn-teks" href="<?= url('pages/dokumen.php') ?>">Reset</a>
    </form>

    <div class="tabel-wrap">
        <table class="tabel">
            <thead><tr>
                <?= th_urut('Judul', 'judul', $urut) ?>
                <?= th_urut('Nomor', 'nomor', $urut) ?>
                <?= th_urut('Jenis', 'jenis', $urut) ?>
                <?= th_urut('Tahun', 'tahun', $urut) ?>
                <?= th_urut('Versi', 'versi', $urut) ?>
                <?= th_urut('Klasifikasi', 'klasifikasi', $urut) ?>
                <?= th_urut('Status', 'status', $urut) ?>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($daftar as $d): ?>
                <tr>
                    <td><a href="<?= url('pages/dokumen_detail.php?id=' . $d['id_dokumen']) ?>"><?= e($d['judul']) ?></a>
                        <div class="teks-kecil teks-redup">oleh <?= e($d['pengunggah']) ?></div></td>
                    <td class="teks-kecil"><?= e($d['nomor_dokumen'] ?: '-') ?></td>
                    <td><?= e($d['nama_jenis']) ?></td>
                    <td><?= e($d['tahun']) ?></td>
                    <td><?= $d['versi'] ? 'v' . $d['versi'] : '-' ?></td>
                    <td><?= $d['jml_klasifikasi'] ? $d['jml_klasifikasi'] . ' indikator' : '<span class="teks-merah">Belum</span>' ?></td>
                    <td><?= badge($d['status']) ?></td>
                    <td><a class="btn btn-kecil btn-garis" href="<?= url('pages/dokumen_detail.php?id=' . $d['id_dokumen']) ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?>
                <tr><td colspan="8" class="kosong">Tidak ada dokumen yang cocok dengan filter.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination($pg); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
