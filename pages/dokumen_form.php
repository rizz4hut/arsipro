<?php
// =====================================================================
// pages/dokumen_form.php  (CREATE dan UPDATE metadata dokumen)
// - Tanpa ?id  -> tambah dokumen baru + unggah file versi 1 + tag
// - Dengan ?id -> ubah metadata dokumen
// INSERT dokumen dan INSERT versi pertama dibungkus TRANSAKSI:
// kalau salah satu gagal, semuanya dibatalkan (ROLLBACK).
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/upload.php';
wajib_peran('Dosen', 'Tendik', 'GPM', 'Kaprodi');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$mode_edit = $id > 0;

// Data awal form
$data = ['judul' => '', 'nomor_dokumen' => '', 'id_jenis_dok' => '', 'tahun' => date('Y'), 'deskripsi' => ''];
$tag_terpilih = [];

if ($mode_edit) {
    $st = $pdo->prepare("SELECT * FROM dokumen WHERE id_dokumen = ?");
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) halaman_error('Dokumen tidak ditemukan.', 404);
    $st = $pdo->prepare("SELECT id_tag FROM dokumen_tag WHERE id_dokumen = ?");
    $st->execute([$id]);
    $tag_terpilih = $st->fetchAll(PDO::FETCH_COLUMN);
}

$opsi_jenis = opsi("SELECT id_jenis_dok, nama_jenis FROM jenis_dokumen ORDER BY nama_jenis");
$opsi_tag   = opsi("SELECT id_tag, nama_tag FROM tag ORDER BY nama_tag");
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data['judul']         = trim($_POST['judul'] ?? '');
    $data['nomor_dokumen'] = trim($_POST['nomor_dokumen'] ?? '');
    $data['id_jenis_dok']  = $_POST['id_jenis_dok'] ?? '';
    $data['tahun']         = trim($_POST['tahun'] ?? '');
    $data['deskripsi']     = trim($_POST['deskripsi'] ?? '');
    $tag_terpilih = array_values(array_intersect(array_keys($opsi_tag), (array) ($_POST['tag'] ?? [])));

    // Validasi sisi server
    if ($data['judul'] === '') $errors[] = 'Judul wajib diisi.';
    if (!isset($opsi_jenis[$data['id_jenis_dok']])) $errors[] = 'Pilih jenis dokumen.';
    if (!preg_match('/^(19|20)\d{2}$/', $data['tahun'])) $errors[] = 'Tahun harus 4 digit, misalnya 2026.';
    if (!$mode_edit && (empty($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE)) {
        $errors[] = 'Unggah file dokumen (versi 1).';
    }

    if (!$errors) {
        $nomor = $data['nomor_dokumen'] !== '' ? $data['nomor_dokumen'] : null;
        try {
            $pdo->beginTransaction();
            if ($mode_edit) {
                $sql = "UPDATE dokumen SET judul = ?, nomor_dokumen = ?, id_jenis_dok = ?, tahun = ?, deskripsi = ?
                        WHERE id_dokumen = ?";
                $pdo->prepare($sql)->execute([$data['judul'], $nomor, $data['id_jenis_dok'], $data['tahun'], $data['deskripsi'], $id]);
                // Tag: hapus semua lalu isi ulang (cara paling sederhana untuk relasi M:N)
                $pdo->prepare("DELETE FROM dokumen_tag WHERE id_dokumen = ?")->execute([$id]);
            } else {
                $sql = "INSERT INTO dokumen (id_jenis_dok, id_pengguna, judul, nomor_dokumen, tahun, deskripsi)
                        VALUES (?, ?, ?, ?, ?, ?)";
                $pdo->prepare($sql)->execute([$data['id_jenis_dok'], $_SESSION['id_pengguna'], $data['judul'], $nomor, $data['tahun'], $data['deskripsi']]);
                $id = (int) $pdo->lastInsertId();
                $pesan_upload = simpan_versi_dokumen($pdo, $id, $_FILES['file']);
                if ($pesan_upload) throw new RuntimeException($pesan_upload);
            }
            $st = $pdo->prepare("INSERT INTO dokumen_tag (id_dokumen, id_tag) VALUES (?, ?)");
            foreach ($tag_terpilih as $id_tag) {
                $st->execute([$id, $id_tag]);
            }
            $pdo->commit();

            set_flash('sukses', $mode_edit ? 'Metadata dokumen diperbarui.'
                                           : 'Dokumen ditambahkan. Lanjutkan dengan klasifikasi indikator dan PPEPP.');
            redirect('pages/dokumen_detail.php?id=' . $id);
        } catch (PDOException $e) {   // ditangkap lebih dulu: PDOException adalah turunan RuntimeException
            $pdo->rollBack();
            if (!$mode_edit) $id = 0;
            // 23000 = pelanggaran constraint, misalnya nomor_dokumen UNIQUE
            $errors[] = $e->getCode() == 23000 ? 'Nomor dokumen sudah dipakai dokumen lain.' : 'Gagal menyimpan: ' . $e->getMessage();
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
            if (!$mode_edit) $id = 0;
        }
    }
}

$judul_halaman = $mode_edit ? 'Ubah Dokumen' : 'Tambah Dokumen';
$menu_aktif = 'dokumen';
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-sempit">
    <h2><?= $mode_edit ? 'Ubah metadata dokumen' : 'Tambah dokumen baru' ?></h2>
    <?php if ($errors): ?>
        <div class="alert alert-gagal"><?= implode('<br>', array_map('e', $errors)) ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>
        <label>Judul dokumen *
            <input type="text" name="judul" maxlength="200" required value="<?= e($data['judul']) ?>">
        </label>
        <div class="form-2">
            <label>Jenis dokumen *
                <select name="id_jenis_dok" required><?= cetak_opsi($opsi_jenis, $data['id_jenis_dok'], '- Pilih -') ?></select>
            </label>
            <label>Tahun *
                <input type="number" name="tahun" min="1990" max="2100" required value="<?= e($data['tahun']) ?>">
            </label>
        </div>
        <label>Nomor dokumen
            <input type="text" name="nomor_dokumen" maxlength="50" value="<?= e($data['nomor_dokumen']) ?>" placeholder="Opsional, harus unik">
        </label>
        <label>Deskripsi
            <textarea name="deskripsi" rows="3"><?= e($data['deskripsi']) ?></textarea>
        </label>
        <?php if (!$mode_edit): ?>
            <label>File dokumen (versi 1) *
                <input type="file" name="file" required data-maks="<?= UKURAN_MAKS ?>"
                       accept=".<?= implode(',.', EKSTENSI_BOLEH) ?>">
                <span class="teks-kecil teks-redup">PDF, Word, Excel, PowerPoint, atau gambar. Maksimal 10 MB.</span>
            </label>
        <?php endif; ?>
        <fieldset>
            <legend>Tag</legend>
            <div class="cek-grid">
                <?php foreach ($opsi_tag as $id_tag => $nama): ?>
                    <label class="cek"><input type="checkbox" name="tag[]" value="<?= $id_tag ?>"
                        <?= in_array($id_tag, $tag_terpilih) ? 'checked' : '' ?>> <?= e($nama) ?></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="form-aksi">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn btn-teks" href="<?= url($mode_edit ? 'pages/dokumen_detail.php?id=' . $id : 'pages/dokumen.php') ?>">Batal</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
