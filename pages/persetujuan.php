<?php
// =====================================================================
// pages/persetujuan.php
// Antrian dokumen yang status terakhirnya Menunggu atau Revisi.
// Dilengkapi pencarian, filter, urutkan, dan pagination.
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_peran('Kaprodi', 'GPM');

$cari     = trim($_GET['cari'] ?? '');
$f_jenis  = $_GET['jenis'] ?? '';
$f_status = $_GET['status'] ?? '';

$where = ["status IN ('Menunggu', 'Revisi')"];
$params = [];
if ($cari !== '') {
    $where[] = "(judul LIKE ? OR pengunggah LIKE ?)";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}
if ($f_jenis !== '') {
    $where[] = "id_jenis_dok = ?";
    $params[] = $f_jenis;
}
if ($f_status !== '' && in_array($f_status, ['Menunggu', 'Revisi'], true)) {
    $where[] = "status = ?";
    $params[] = $f_status;
}

$sql_sub = "SELECT d.id_dokumen, d.id_jenis_dok, d.judul, jd.nama_jenis, p.username AS pengunggah,
                   " . SQL_STATUS_TERAKHIR . " AS status,
                   (SELECT MAX(v.tanggal_unggah) FROM versi_dokumen v WHERE v.id_dokumen = d.id_dokumen) AS unggah_terakhir,
                   (SELECT COUNT(*) FROM klasifikasi_dokumen kd WHERE kd.id_dokumen = d.id_dokumen) AS jml_klasifikasi
            FROM dokumen d
            JOIN jenis_dokumen jd ON jd.id_jenis_dok = d.id_jenis_dok
            JOIN pengguna p ON p.id_pengguna = d.id_pengguna";
$sql_where = " WHERE " . implode(' AND ', $where);

$st_cnt = $pdo->prepare("SELECT COUNT(*) FROM ($sql_sub) x" . $sql_where);
$st_cnt->execute($params);
$pg = baca_halaman($st_cnt->fetchColumn(), 10);

$urut = baca_urut([
    'judul'       => 'judul',
    'jenis'       => 'nama_jenis',
    'pengunggah'  => 'pengunggah',
    'unggah'      => 'unggah_terakhir',
    'klasifikasi' => 'jml_klasifikasi',
    'status'      => 'status',
], 'unggah', 'ASC');

$sql = "SELECT * FROM ($sql_sub) x"
     . $sql_where
     . " ORDER BY {$urut['order_by']}, id_dokumen DESC"
     . " LIMIT {$pg['per_hal']} OFFSET {$pg['offset']}";
$st = $pdo->prepare($sql);
$st->execute($params);
$daftar = $st->fetchAll();

$opsi_jenis  = opsi("SELECT id_jenis_dok, nama_jenis FROM jenis_dokumen ORDER BY nama_jenis");
$opsi_status = ['Menunggu' => 'Menunggu', 'Revisi' => 'Revisi'];

$judul_halaman = 'Persetujuan Dokumen';
$menu_aktif = 'persetujuan';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Antrian persetujuan <span class="teks-redup">(<?= $pg['total_data'] ?>)</span></h2>
    <p class="teks-kecil teks-redup">Dokumen berstatus Menunggu atau Revisi. Buka detail untuk memeriksa file dan klasifikasinya sebelum memberi keputusan.</p>
    <form class="filter" method="get">
        <input type="hidden" name="per_hal" value="<?= $pg['per_hal'] ?>">
        <input type="search" name="cari" placeholder="Cari judul atau pengunggah..." value="<?= e($cari) ?>">
        <select name="jenis"><?= cetak_opsi($opsi_jenis, $f_jenis, 'Semua jenis') ?></select>
        <select name="status"><?= cetak_opsi($opsi_status, $f_status, 'Menunggu & Revisi') ?></select>
        <button class="btn btn-garis" type="submit">Terapkan</button>
        <a class="btn btn-teks" href="<?= url('pages/persetujuan.php') ?>">Reset</a>
    </form>
    <div class="tabel-wrap">
        <table class="tabel">
            <thead><tr>
                <?= th_urut('Judul', 'judul', $urut) ?>
                <?= th_urut('Jenis', 'jenis', $urut) ?>
                <?= th_urut('Pengunggah', 'pengunggah', $urut) ?>
                <?= th_urut('Unggahan terakhir', 'unggah', $urut) ?>
                <?= th_urut('Klasifikasi', 'klasifikasi', $urut) ?>
                <?= th_urut('Status', 'status', $urut) ?>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($daftar as $d): ?>
                <tr>
                    <td><?= e($d['judul']) ?></td>
                    <td><?= e($d['nama_jenis']) ?></td>
                    <td><?= e($d['pengunggah']) ?></td>
                    <td><?= tgl($d['unggah_terakhir'], true) ?></td>
                    <td><?= $d['jml_klasifikasi'] ?: '<span class="teks-merah">Belum</span>' ?></td>
                    <td><?= badge($d['status']) ?></td>
                    <td><a class="btn btn-kecil" href="<?= url('pages/dokumen_detail.php?id=' . $d['id_dokumen']) ?>">Periksa</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="7" class="kosong">Tidak ada dokumen yang menunggu.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination($pg); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
