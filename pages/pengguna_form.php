<?php
// =====================================================================
// pages/pengguna_form.php  (khusus Admin Prodi)
// Tambah / ubah pengguna dan perannya.
// - Password disimpan sebagai hash (password_hash), tidak pernah teks asli.
// - Peran (many-to-many) disimpan dengan cara: hapus semua peran lama,
//   lalu INSERT peran yang dicentang. Dibungkus transaksi.
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_peran('Admin Prodi');

$id = (int) ($_GET['id'] ?? 0);
$mode_edit = $id > 0;
$data = ['username' => '', 'email' => '', 'nidn' => '', 'status_aktif' => 1];
$peran_terpilih = [];
if ($mode_edit) {
    $st = $pdo->prepare("SELECT * FROM pengguna WHERE id_pengguna = ?");
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) halaman_error('Pengguna tidak ditemukan.', 404);
    $st = $pdo->prepare("SELECT id_peran FROM pengguna_peran WHERE id_pengguna = ?");
    $st->execute([$id]);
    $peran_terpilih = $st->fetchAll(PDO::FETCH_COLUMN);
}

$opsi_peran = opsi("SELECT id_peran, nama_peran FROM peran ORDER BY id_peran");
// Dosen yang belum punya akun (relasi 1:1), ditambah dosen milik akun ini sendiri
$opsi_dosen = opsi("SELECT nidn, CONCAT(nama, ' (', nidn, ')') FROM dosen
                    WHERE nidn NOT IN (SELECT nidn FROM pengguna WHERE nidn IS NOT NULL AND id_pengguna <> ?)
                    ORDER BY nama", [$id]);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data['username']     = trim($_POST['username'] ?? '');
    $data['email']        = trim($_POST['email'] ?? '');
    $data['nidn']         = $_POST['nidn'] ?? '';
    $data['status_aktif'] = isset($_POST['status_aktif']) ? 1 : 0;
    $password             = $_POST['password'] ?? '';
    $peran_terpilih       = array_values(array_intersect(array_keys($opsi_peran), (array) ($_POST['peran'] ?? [])));

    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $data['username'])) $errors[] = 'Username 3-50 karakter: huruf, angka, titik, garis bawah, atau strip.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($data['nidn'] !== '' && !isset($opsi_dosen[$data['nidn']])) $errors[] = 'Dosen tidak valid atau sudah punya akun.';
    if (!$mode_edit && strlen($password) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($mode_edit && $password !== '' && strlen($password) < 8) $errors[] = 'Password baru minimal 8 karakter.';
    if (!$peran_terpilih) $errors[] = 'Pilih minimal satu peran.';
    if ($mode_edit && $id === $_SESSION['id_pengguna'] && !$data['status_aktif']) $errors[] = 'Anda tidak bisa menonaktifkan akun sendiri.';

    if (!$errors) {
        $nidn = $data['nidn'] !== '' ? $data['nidn'] : null;
        try {
            $pdo->beginTransaction();
            if ($mode_edit) {
                $pdo->prepare("UPDATE pengguna SET username = ?, email = ?, nidn = ?, status_aktif = ? WHERE id_pengguna = ?")
                    ->execute([$data['username'], $data['email'], $nidn, $data['status_aktif'], $id]);
                if ($password !== '') {
                    $pdo->prepare("UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?")
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                $pdo->prepare("DELETE FROM pengguna_peran WHERE id_pengguna = ?")->execute([$id]);
            } else {
                $pdo->prepare("INSERT INTO pengguna (nidn, username, email, password_hash, status_aktif) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$nidn, $data['username'], $data['email'], password_hash($password, PASSWORD_DEFAULT), $data['status_aktif']]);
                $id = (int) $pdo->lastInsertId();
            }
            $st = $pdo->prepare("INSERT INTO pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)");
            foreach ($peran_terpilih as $id_peran) {
                $st->execute([$id, $id_peran]);
            }
            $pdo->commit();
            catat_log(($mode_edit ? 'Ubah' : 'Tambah') . ' pengguna ' . $data['username']);
            set_flash('sukses', 'Pengguna disimpan.');
            redirect('pages/pengguna.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (!$mode_edit) $id = 0;
            $errors[] = $e->getCode() == 23000 ? 'Username atau email sudah dipakai.' : 'Gagal: ' . $e->getMessage();
        }
    }
}

$judul_halaman = $mode_edit ? 'Ubah Pengguna' : 'Tambah Pengguna';
$menu_aktif = 'pengguna';
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-sempit">
    <h2><?= $judul_halaman ?></h2>
    <?php if ($errors): ?><div class="alert alert-gagal"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
    <form method="post" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-2">
            <label>Username *<input type="text" name="username" required value="<?= e($data['username']) ?>"></label>
            <label>Email *<input type="email" name="email" required value="<?= e($data['email']) ?>"></label>
        </div>
        <label>Akun milik dosen
            <select name="nidn"><?= cetak_opsi($opsi_dosen, $data['nidn'], '- Bukan dosen -') ?></select>
            <span class="teks-kecil teks-redup">Satu dosen hanya boleh memiliki satu akun (relasi 1:1).</span>
        </label>
        <label>Password <?= $mode_edit ? '(kosongkan jika tidak diganti)' : '*' ?>
            <input type="password" name="password" minlength="8" <?= $mode_edit ? '' : 'required' ?> autocomplete="new-password">
        </label>
        <fieldset>
            <legend>Peran *</legend>
            <div class="cek-grid">
                <?php foreach ($opsi_peran as $id_peran => $nama): ?>
                    <label class="cek"><input type="checkbox" name="peran[]" value="<?= $id_peran ?>"
                        <?= in_array($id_peran, $peran_terpilih) ? 'checked' : '' ?>> <?= e($nama) ?></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <label class="cek"><input type="checkbox" name="status_aktif" value="1" <?= $data['status_aktif'] ? 'checked' : '' ?>> Akun aktif</label>
        <div class="form-aksi">
            <button class="btn">Simpan</button>
            <a class="btn btn-teks" href="<?= url('pages/pengguna.php') ?>">Batal</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
