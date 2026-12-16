<?php
// =====================================================================
// pages/penelitian_anggota.php
// Relasi MANY-TO-MANY dosen <-> penelitian (tabel anggota_penelitian),
// dengan atribut relasi posisi_peneliti (Ketua / Anggota).
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM penelitian WHERE id_penelitian = ?");
$st->execute([$id]);
$pen = $st->fetch();
if (!$pen) halaman_error('Penelitian tidak ditemukan.', 404);
$boleh_ubah = punya_peran('Dosen', 'Kaprodi', 'Tendik');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_ubah) {
    cek_csrf();
    try {
        if (($_POST['aksi'] ?? '') === 'tambah') {
            $posisi = in_array($_POST['posisi'] ?? '', ['Ketua', 'Anggota']) ? $_POST['posisi'] : 'Anggota';
            $pdo->prepare("INSERT INTO anggota_penelitian (nidn, id_penelitian, posisi_peneliti) VALUES (?, ?, ?)")
                ->execute([$_POST['nidn'], $id, $posisi]);
        } else {
            $pdo->prepare("DELETE FROM anggota_penelitian WHERE nidn = ? AND id_penelitian = ?")->execute([$_POST['nidn'], $id]);
        }
        set_flash('sukses', 'Anggota penelitian diperbarui.');
    } catch (PDOException $e) {
        set_flash('gagal', 'Dosen tersebut sudah terdaftar atau data tidak valid.');
    }
    redirect('pages/penelitian_anggota.php?id=' . $id);
}

$st = $pdo->prepare("SELECT d.nidn, d.nama, ap.posisi_peneliti FROM anggota_penelitian ap
                     JOIN dosen d ON d.nidn = ap.nidn WHERE ap.id_penelitian = ?
                     ORDER BY ap.posisi_peneliti = 'Ketua' DESC, d.nama");
$st->execute([$id]);
$anggota = $st->fetchAll();
$opsi_dosen = opsi("SELECT nidn, CONCAT(nama, ' (', nidn, ')') FROM dosen
                    WHERE nidn NOT IN (SELECT nidn FROM anggota_penelitian WHERE id_penelitian = ?) ORDER BY nama", [$id]);

$judul_halaman = 'Anggota Penelitian';
$menu_aktif = 'm_penelitian';
include __DIR__ . '/../includes/header.php';
?>
<p><a href="<?= url('pages/master.php?t=penelitian') ?>">← Daftar penelitian</a></p>
<div class="card card-sempit">
    <h2><?= e($pen['judul']) ?></h2>
    <p class="teks-redup">Tahun <?= e($pen['tahun']) ?> · <?= e($pen['sumber_dana'] ?: '-') ?></p>
    <table class="tabel">
        <thead><tr><th>NIDN</th><th>Nama</th><th>Posisi</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($anggota as $a): ?>
            <tr>
                <td><?= e($a['nidn']) ?></td><td><?= e($a['nama']) ?></td><td><?= e($a['posisi_peneliti']) ?></td>
                <td><?php if ($boleh_ubah): ?>
                    <form method="post" class="inline" data-konfirmasi="Keluarkan dosen ini dari penelitian?">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="nidn" value="<?= e($a['nidn']) ?>">
                        <button class="btn-ikon" title="Hapus">✕</button>
                    </form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$anggota): ?><tr><td colspan="4" class="kosong">Belum ada anggota.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <?php if ($boleh_ubah && $opsi_dosen): ?>
        <form method="post" class="form-baris">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
            <select name="nidn" required><?= cetak_opsi($opsi_dosen, null, '- Pilih dosen -') ?></select>
            <select name="posisi"><option>Anggota</option><option>Ketua</option></select>
            <button class="btn btn-kecil">Tambah</button>
        </form>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
