<?php
// =====================================================================
// pages/kegiatan_form.php  (CREATE dan UPDATE kegiatan)
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_peran('Dosen', 'Tendik', 'Kaprodi');

$id = (int) ($_GET['id'] ?? 0);
$mode_edit = $id > 0;
$data = ['nama_kegiatan' => '', 'id_jenis_kegiatan' => '', 'id_prodi' => 1, 'tanggal' => date('Y-m-d'), 'tempat' => '', 'deskripsi' => ''];
if ($mode_edit) {
    $st = $pdo->prepare("SELECT * FROM kegiatan WHERE id_kegiatan = ?");
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) halaman_error('Kegiatan tidak ditemukan.', 404);
}
$opsi_jenis = opsi("SELECT id_jenis_kegiatan, nama_jenis FROM jenis_kegiatan ORDER BY nama_jenis");
$opsi_prodi = opsi("SELECT id_prodi, nama_prodi FROM program_studi ORDER BY id_prodi");
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach (['nama_kegiatan', 'id_jenis_kegiatan', 'id_prodi', 'tanggal', 'tempat', 'deskripsi'] as $f) {
        $data[$f] = trim($_POST[$f] ?? '');
    }
    if ($data['nama_kegiatan'] === '') $errors[] = 'Nama kegiatan wajib diisi.';
    if (!isset($opsi_jenis[$data['id_jenis_kegiatan']])) $errors[] = 'Pilih jenis kegiatan.';
    if (!isset($opsi_prodi[$data['id_prodi']])) $errors[] = 'Pilih program studi.';
    $d = DateTime::createFromFormat('Y-m-d', $data['tanggal']);
    if (!$d || $d->format('Y-m-d') !== $data['tanggal']) $errors[] = 'Tanggal tidak valid.';

    if (!$errors) {
        $nilai = [$data['id_jenis_kegiatan'], $data['id_prodi'], $data['nama_kegiatan'], $data['tanggal'],
                  $data['tempat'] ?: null, $data['deskripsi'] ?: null];
        if ($mode_edit) {
            $sql = "UPDATE kegiatan SET id_jenis_kegiatan = ?, id_prodi = ?, nama_kegiatan = ?, tanggal = ?, tempat = ?, deskripsi = ?
                    WHERE id_kegiatan = ?";
            $nilai[] = $id;
            $pdo->prepare($sql)->execute($nilai);
            catat_log('Ubah kegiatan #' . $id);
        } else {
            $sql = "INSERT INTO kegiatan (id_jenis_kegiatan, id_prodi, nama_kegiatan, tanggal, tempat, deskripsi)
                    VALUES (?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute($nilai);
            $id = (int) $pdo->lastInsertId();
            catat_log('Tambah kegiatan #' . $id);
        }
        set_flash('sukses', 'Kegiatan disimpan. Tambahkan dosen, mahasiswa, dan dokumen buktinya.');
        redirect('pages/kegiatan_detail.php?id=' . $id);
    }
}

$judul_halaman = $mode_edit ? 'Ubah Kegiatan' : 'Tambah Kegiatan';
$menu_aktif = 'kegiatan';
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-sempit">
    <h2><?= $judul_halaman ?></h2>
    <?php if ($errors): ?><div class="alert alert-gagal"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Nama kegiatan *
            <input type="text" name="nama_kegiatan" maxlength="150" required value="<?= e($data['nama_kegiatan']) ?>">
        </label>
        <div class="form-2">
            <label>Jenis kegiatan *
                <select name="id_jenis_kegiatan" required><?= cetak_opsi($opsi_jenis, $data['id_jenis_kegiatan'], '- Pilih -') ?></select>
            </label>
            <label>Program studi *
                <select name="id_prodi" required><?= cetak_opsi($opsi_prodi, $data['id_prodi']) ?></select>
            </label>
        </div>
        <div class="form-2">
            <label>Tanggal *
                <input type="date" name="tanggal" required value="<?= e($data['tanggal']) ?>">
            </label>
            <label>Tempat
                <input type="text" name="tempat" maxlength="100" value="<?= e($data['tempat']) ?>">
            </label>
        </div>
        <label>Deskripsi
            <textarea name="deskripsi" rows="3"><?= e($data['deskripsi']) ?></textarea>
        </label>
        <div class="form-aksi">
            <button class="btn">Simpan</button>
            <a class="btn btn-teks" href="<?= url($mode_edit ? 'pages/kegiatan_detail.php?id=' . $id : 'pages/kegiatan.php') ?>">Batal</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
