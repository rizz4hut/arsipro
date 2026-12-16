<?php
// =====================================================================
// pages/kegiatan.php  (READ + DELETE kegiatan)
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_login();
$boleh_ubah = punya_peran('Dosen', 'Tendik', 'Kaprodi');

// DELETE: relasi dosen/mahasiswa/dokumen ikut terhapus (ON DELETE CASCADE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus' && $boleh_ubah) {
    cek_csrf();
    $pdo->prepare("DELETE FROM kegiatan WHERE id_kegiatan = ?")->execute([(int) $_POST['id']]);
    catat_log('Hapus kegiatan #' . (int) $_POST['id']);
    set_flash('sukses', 'Kegiatan dihapus.');
    redirect('pages/kegiatan.php');
}

$cari = trim($_GET['cari'] ?? '');
$f_jenis = $_GET['jenis'] ?? '';
$f_tahun = $_GET['tahun'] ?? '';
$where = [];
$params = [];
if ($cari !== '') { $where[] = "(k.nama_kegiatan LIKE ? OR k.tempat LIKE ?)"; $params[] = "%$cari%"; $params[] = "%$cari%"; }
if ($f_jenis !== '') { $where[] = "k.id_jenis_kegiatan = ?"; $params[] = $f_jenis; }
if ($f_tahun !== '') { $where[] = "YEAR(k.tanggal) = ?"; $params[] = $f_tahun; }

$sql_where = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st_cnt = $pdo->prepare("SELECT COUNT(*) FROM kegiatan k" . $sql_where);
$st_cnt->execute($params);
$pg = baca_halaman($st_cnt->fetchColumn(), 10);

$urut = baca_urut([
    'tanggal' => 'k.tanggal',
    'nama'    => 'k.nama_kegiatan',
    'jenis'   => 'jk.nama_jenis',
    'tempat'  => 'k.tempat',
    'dosen'   => 'jml_dosen',
    'mhs'     => 'jml_mhs',
    'dok'     => 'jml_dok',
], 'tanggal', 'DESC');

$sql = "SELECT k.*, jk.nama_jenis,
               (SELECT COUNT(*) FROM dosen_kegiatan dk WHERE dk.id_kegiatan = k.id_kegiatan) AS jml_dosen,
               (SELECT COUNT(*) FROM mahasiswa_kegiatan mk WHERE mk.id_kegiatan = k.id_kegiatan) AS jml_mhs,
               (SELECT COUNT(*) FROM kegiatan_dokumen kd WHERE kd.id_kegiatan = k.id_kegiatan) AS jml_dok
        FROM kegiatan k
        JOIN jenis_kegiatan jk ON jk.id_jenis_kegiatan = k.id_jenis_kegiatan"
     . $sql_where
     . " ORDER BY {$urut['order_by']}, k.id_kegiatan DESC"
     . " LIMIT {$pg['per_hal']} OFFSET {$pg['offset']}";
$st = $pdo->prepare($sql);
$st->execute($params);
$daftar = $st->fetchAll();
$opsi_jenis = opsi("SELECT id_jenis_kegiatan, nama_jenis FROM jenis_kegiatan ORDER BY nama_jenis");
$opsi_tahun = opsi("SELECT DISTINCT YEAR(tanggal) AS thn, YEAR(tanggal) AS lbl FROM kegiatan ORDER BY thn DESC");

$judul_halaman = 'Kegiatan';
$menu_aktif = 'kegiatan';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-kepala">
        <h2>Daftar kegiatan <span class="teks-redup">(<?= $pg['total_data'] ?>)</span></h2>
        <?php if ($boleh_ubah): ?><a class="btn" href="<?= url('pages/kegiatan_form.php') ?>">+ Tambah kegiatan</a><?php endif; ?>
    </div>
    <form class="filter" method="get">
        <input type="hidden" name="per_hal" value="<?= $pg['per_hal'] ?>">
        <input type="search" name="cari" placeholder="Cari nama kegiatan atau tempat..." value="<?= e($cari) ?>">
        <select name="jenis"><?= cetak_opsi($opsi_jenis, $f_jenis, 'Semua jenis') ?></select>
        <select name="tahun"><?= cetak_opsi($opsi_tahun, $f_tahun, 'Semua tahun') ?></select>
        <button class="btn btn-garis">Terapkan</button>
        <a class="btn btn-teks" href="<?= url('pages/kegiatan.php') ?>">Reset</a>
    </form>
    <div class="tabel-wrap">
        <table class="tabel">
            <thead><tr>
                <?= th_urut('Tanggal', 'tanggal', $urut) ?>
                <?= th_urut('Nama kegiatan', 'nama', $urut) ?>
                <?= th_urut('Jenis', 'jenis', $urut) ?>
                <?= th_urut('Tempat', 'tempat', $urut) ?>
                <?= th_urut('Dosen', 'dosen', $urut) ?>
                <?= th_urut('Mhs', 'mhs', $urut) ?>
                <?= th_urut('Dokumen', 'dok', $urut) ?>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($daftar as $k): ?>
                <tr>
                    <td class="nowrap"><?= tgl($k['tanggal']) ?></td>
                    <td><a href="<?= url('pages/kegiatan_detail.php?id=' . $k['id_kegiatan']) ?>"><?= e($k['nama_kegiatan']) ?></a></td>
                    <td><?= e($k['nama_jenis']) ?></td>
                    <td><?= e($k['tempat'] ?: '-') ?></td>
                    <td><?= $k['jml_dosen'] ?></td>
                    <td><?= $k['jml_mhs'] ?></td>
                    <td><?= $k['jml_dok'] ?: '<span class="teks-merah">0</span>' ?></td>
                    <td class="nowrap">
                        <a class="btn btn-kecil btn-garis" href="<?= url('pages/kegiatan_detail.php?id=' . $k['id_kegiatan']) ?>">Detail</a>
                        <?php if ($boleh_ubah): ?>
                            <form method="post" class="inline" data-konfirmasi="Hapus kegiatan ini?">
                                <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= $k['id_kegiatan'] ?>">
                                <button class="btn btn-kecil btn-bahaya">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="8" class="kosong">Tidak ada kegiatan.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination($pg); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
