<?php
// =====================================================================
// pages/kegiatan_detail.php
// Mengelola tiga relasi MANY-TO-MANY milik satu kegiatan:
//   dosen_kegiatan (dengan atribut peran_kegiatan), mahasiswa_kegiatan,
//   dan kegiatan_dokumen. Menambah = INSERT pasangan ID, menghapus = DELETE.
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT k.*, jk.nama_jenis, ps.nama_prodi FROM kegiatan k
                     JOIN jenis_kegiatan jk ON jk.id_jenis_kegiatan = k.id_jenis_kegiatan
                     JOIN program_studi ps  ON ps.id_prodi = k.id_prodi
                     WHERE k.id_kegiatan = ?");
$st->execute([$id]);
$keg = $st->fetch();
if (!$keg) halaman_error('Kegiatan tidak ditemukan.', 404);
$boleh_ubah = punya_peran('Dosen', 'Tendik', 'Kaprodi');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_ubah) {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';
    try {
        switch ($aksi) {
            case 'tambah_dosen':
                $pdo->prepare("INSERT INTO dosen_kegiatan (nidn, id_kegiatan, peran_kegiatan) VALUES (?, ?, ?)")
                    ->execute([$_POST['nidn'], $id, trim($_POST['peran_kegiatan']) ?: null]);
                break;
            case 'hapus_dosen':
                $pdo->prepare("DELETE FROM dosen_kegiatan WHERE nidn = ? AND id_kegiatan = ?")->execute([$_POST['nidn'], $id]);
                break;
            case 'tambah_mhs':
                $pdo->prepare("INSERT INTO mahasiswa_kegiatan (nim, id_kegiatan) VALUES (?, ?)")->execute([$_POST['nim'], $id]);
                break;
            case 'hapus_mhs':
                $pdo->prepare("DELETE FROM mahasiswa_kegiatan WHERE nim = ? AND id_kegiatan = ?")->execute([$_POST['nim'], $id]);
                break;
            case 'tambah_dok':
                $pdo->prepare("INSERT INTO kegiatan_dokumen (id_kegiatan, id_dokumen) VALUES (?, ?)")->execute([$id, (int) $_POST['id_dokumen']]);
                break;
            case 'hapus_dok':
                $pdo->prepare("DELETE FROM kegiatan_dokumen WHERE id_kegiatan = ? AND id_dokumen = ?")->execute([$id, (int) $_POST['id_dokumen']]);
                break;
        }
        set_flash('sukses', 'Data kegiatan diperbarui.');
    } catch (PDOException $e) {
        set_flash('gagal', $e->getCode() == 23000 ? 'Data sudah terdaftar atau tidak valid.' : 'Gagal: ' . $e->getMessage());
    }
    redirect('pages/kegiatan_detail.php?id=' . $id);
}

// Data relasi
$st = $pdo->prepare("SELECT d.nidn, d.nama, dk.peran_kegiatan FROM dosen_kegiatan dk
                     JOIN dosen d ON d.nidn = dk.nidn WHERE dk.id_kegiatan = ? ORDER BY d.nama");
$st->execute([$id]);
$dosen = $st->fetchAll();

$st = $pdo->prepare("SELECT m.nim, m.nama, m.angkatan FROM mahasiswa_kegiatan mk
                     JOIN mahasiswa m ON m.nim = mk.nim WHERE mk.id_kegiatan = ? ORDER BY m.nama");
$st->execute([$id]);
$mhs = $st->fetchAll();

$st = $pdo->prepare("SELECT d.id_dokumen, d.judul, jd.nama_jenis, " . SQL_STATUS_TERAKHIR . " AS status
                     FROM kegiatan_dokumen kd
                     JOIN dokumen d ON d.id_dokumen = kd.id_dokumen
                     JOIN jenis_dokumen jd ON jd.id_jenis_dok = d.id_jenis_dok
                     WHERE kd.id_kegiatan = ? ORDER BY d.judul");
$st->execute([$id]);
$dok = $st->fetchAll();

// Pilihan yang BELUM terhubung (NOT IN subquery)
$opsi_dosen = opsi("SELECT nidn, CONCAT(nama, ' (', nidn, ')') FROM dosen
                    WHERE nidn NOT IN (SELECT nidn FROM dosen_kegiatan WHERE id_kegiatan = ?) ORDER BY nama", [$id]);
$opsi_mhs   = opsi("SELECT nim, CONCAT(nama, ' (', nim, ')') FROM mahasiswa
                    WHERE nim NOT IN (SELECT nim FROM mahasiswa_kegiatan WHERE id_kegiatan = ?) ORDER BY nama", [$id]);
$opsi_dok   = opsi("SELECT id_dokumen, judul FROM dokumen
                    WHERE id_dokumen NOT IN (SELECT id_dokumen FROM kegiatan_dokumen WHERE id_kegiatan = ?) ORDER BY judul", [$id]);

$judul_halaman = 'Detail Kegiatan';
$menu_aktif = 'kegiatan';
include __DIR__ . '/../includes/header.php';

// Fungsi kecil untuk tombol hapus relasi
function tombol_hapus($aksi, $nama_field, $nilai)
{
    return '<form method="post" class="inline" data-konfirmasi="Hapus dari kegiatan ini?">' . csrf_field()
         . '<input type="hidden" name="aksi" value="' . $aksi . '">'
         . '<input type="hidden" name="' . $nama_field . '" value="' . e($nilai) . '">'
         . '<button class="btn-ikon" title="Hapus">✕</button></form>';
}
?>
<p><a href="<?= url('pages/kegiatan.php') ?>">← Kembali ke daftar kegiatan</a></p>
<div class="card">
    <div class="card-kepala">
        <div>
            <h2><?= e($keg['nama_kegiatan']) ?></h2>
            <div class="teks-redup"><?= e($keg['nama_jenis']) ?> · <?= tgl($keg['tanggal']) ?> · <?= e($keg['tempat'] ?: '-') ?></div>
        </div>
        <?php if ($boleh_ubah): ?>
            <a class="btn btn-garis btn-kecil" href="<?= url('pages/kegiatan_form.php?id=' . $id) ?>">Ubah kegiatan</a>
        <?php endif; ?>
    </div>
    <dl class="detail">
        <dt>Program studi</dt><dd><?= e($keg['nama_prodi']) ?></dd>
        <dt>Deskripsi</dt><dd><?= nl2br(e($keg['deskripsi'] ?: '-')) ?></dd>
    </dl>
</div>

<div class="grid-3">
    <div class="card">
        <h2>Dosen terlibat (<?= count($dosen) ?>)</h2>
        <ul class="daftar">
            <?php foreach ($dosen as $d): ?>
                <li><?= e($d['nama']) ?> <span class="teks-redup teks-kecil"><?= e($d['peran_kegiatan'] ?: '') ?></span>
                    <?= $boleh_ubah ? tombol_hapus('hapus_dosen', 'nidn', $d['nidn']) : '' ?></li>
            <?php endforeach; ?>
            <?php if (!$dosen): ?><li class="teks-redup">Belum ada.</li><?php endif; ?>
        </ul>
        <?php if ($boleh_ubah && $opsi_dosen): ?>
            <form method="post" class="form-kolom">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah_dosen">
                <select name="nidn" required><?= cetak_opsi($opsi_dosen, null, '- Pilih dosen -') ?></select>
                <input type="text" name="peran_kegiatan" placeholder="Peran (mis. Pemateri)" maxlength="50">
                <button class="btn btn-kecil">Tambah dosen</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Mahasiswa (<?= count($mhs) ?>)</h2>
        <ul class="daftar">
            <?php foreach ($mhs as $m): ?>
                <li><?= e($m['nama']) ?> <span class="teks-redup teks-kecil"><?= e($m['nim']) ?> · <?= e($m['angkatan']) ?></span>
                    <?= $boleh_ubah ? tombol_hapus('hapus_mhs', 'nim', $m['nim']) : '' ?></li>
            <?php endforeach; ?>
            <?php if (!$mhs): ?><li class="teks-redup">Belum ada.</li><?php endif; ?>
        </ul>
        <?php if ($boleh_ubah && $opsi_mhs): ?>
            <form method="post" class="form-kolom">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah_mhs">
                <select name="nim" required><?= cetak_opsi($opsi_mhs, null, '- Pilih mahasiswa -') ?></select>
                <button class="btn btn-kecil">Tambah mahasiswa</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Dokumen bukti (<?= count($dok) ?>)</h2>
        <ul class="daftar">
            <?php foreach ($dok as $d): ?>
                <li><a href="<?= url('pages/dokumen_detail.php?id=' . $d['id_dokumen']) ?>"><?= e($d['judul']) ?></a>
                    <?= badge($d['status']) ?>
                    <?= $boleh_ubah ? tombol_hapus('hapus_dok', 'id_dokumen', $d['id_dokumen']) : '' ?></li>
            <?php endforeach; ?>
            <?php if (!$dok): ?><li class="teks-redup">Belum ada dokumen bukti.</li><?php endif; ?>
        </ul>
        <?php if ($boleh_ubah && $opsi_dok): ?>
            <form method="post" class="form-kolom">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah_dok">
                <select name="id_dokumen" required><?= cetak_opsi($opsi_dok, null, '- Pilih dokumen -') ?></select>
                <button class="btn btn-kecil">Tautkan dokumen</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
