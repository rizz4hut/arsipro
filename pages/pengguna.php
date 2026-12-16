<?php
// =====================================================================
// pages/pengguna.php  (khusus Admin Prodi)
// Daftar pengguna beserta perannya. GROUP_CONCAT menggabungkan banyak
// peran (relasi many-to-many) menjadi satu teks per pengguna.
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_peran('Admin Prodi');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    cek_csrf();
    $id = (int) $_POST['id'];
    if ($id === $_SESSION['id_pengguna']) {
        set_flash('gagal', 'Anda tidak bisa menghapus akun sendiri.');
    } else {
        try {
            $pdo->prepare("DELETE FROM pengguna_peran WHERE id_pengguna = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna = ?")->execute([$id]);
            set_flash('sukses', 'Pengguna dihapus.');
        } catch (PDOException $e) {
            set_flash('gagal', 'Pengguna sudah memiliki riwayat (dokumen, persetujuan, audit, atau log). Nonaktifkan saja akunnya.');
        }
    }
    redirect('pages/pengguna.php');
}

$cari     = trim($_GET['cari'] ?? '');
$f_peran  = $_GET['peran'] ?? '';
$f_status = $_GET['status'] ?? '';

$where = [];
$params = [];
if ($cari !== '') {
    $where[] = "(p.username LIKE ? OR p.email LIKE ? OR d.nama LIKE ?)";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}
if ($f_peran !== '') {
    $where[] = "EXISTS (SELECT 1 FROM pengguna_peran pp2 WHERE pp2.id_pengguna = p.id_pengguna AND pp2.id_peran = ?)";
    $params[] = $f_peran;
}
if ($f_status !== '' && in_array($f_status, ['0', '1'], true)) {
    $where[] = "p.status_aktif = ?";
    $params[] = (int) $f_status;
}
$sql_where = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st_cnt = $pdo->prepare("SELECT COUNT(*) FROM pengguna p LEFT JOIN dosen d ON d.nidn = p.nidn" . $sql_where);
$st_cnt->execute($params);
$pg = baca_halaman($st_cnt->fetchColumn(), 10);

$urut = baca_urut([
    'id'       => 'p.id_pengguna',
    'username' => 'p.username',
    'email'    => 'p.email',
    'dosen'    => 'd.nama',
    'status'   => 'p.status_aktif',
], 'id', 'ASC');

$sql = "SELECT p.id_pengguna, p.username, p.email, p.status_aktif, d.nama AS nama_dosen,
               GROUP_CONCAT(r.nama_peran ORDER BY r.id_peran SEPARATOR ', ') AS peran
        FROM pengguna p
        LEFT JOIN dosen d          ON d.nidn = p.nidn
        LEFT JOIN pengguna_peran pp ON pp.id_pengguna = p.id_pengguna
        LEFT JOIN peran r          ON r.id_peran = pp.id_peran"
     . $sql_where
     . " GROUP BY p.id_pengguna, p.username, p.email, p.status_aktif, d.nama"
     . " ORDER BY {$urut['order_by']}, p.id_pengguna ASC"
     . " LIMIT {$pg['per_hal']} OFFSET {$pg['offset']}";
$st = $pdo->prepare($sql);
$st->execute($params);
$daftar = $st->fetchAll();

$opsi_peran  = opsi("SELECT id_peran, nama_peran FROM peran ORDER BY id_peran");
$opsi_status = ['1' => 'Aktif', '0' => 'Nonaktif'];

$judul_halaman = 'Pengguna & Peran';
$menu_aktif = 'pengguna';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-kepala">
        <h2>Pengguna <span class="teks-redup">(<?= $pg['total_data'] ?>)</span></h2>
        <a class="btn" href="<?= url('pages/pengguna_form.php') ?>">+ Tambah pengguna</a>
    </div>
    <form class="filter" method="get">
        <input type="hidden" name="per_hal" value="<?= $pg['per_hal'] ?>">
        <input type="search" name="cari" placeholder="Cari username, email, atau dosen..." value="<?= e($cari) ?>">
        <select name="peran"><?= cetak_opsi($opsi_peran, $f_peran, 'Semua peran') ?></select>
        <select name="status"><?= cetak_opsi($opsi_status, $f_status, 'Semua status') ?></select>
        <button class="btn btn-garis" type="submit">Terapkan</button>
        <a class="btn btn-teks" href="<?= url('pages/pengguna.php') ?>">Reset</a>
    </form>
    <div class="tabel-wrap">
        <table class="tabel">
            <thead><tr>
                <?= th_urut('Username', 'username', $urut) ?>
                <?= th_urut('Email', 'email', $urut) ?>
                <?= th_urut('Dosen terkait', 'dosen', $urut) ?>
                <th>Peran</th>
                <?= th_urut('Status', 'status', $urut) ?>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($daftar as $u): ?>
                <tr>
                    <td><strong><?= e($u['username']) ?></strong></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['nama_dosen'] ?: '-') ?></td>
                    <td><?= e($u['peran'] ?: '-') ?></td>
                    <td><?= badge($u['status_aktif'] ? 'Aktif' : 'Nonaktif') ?></td>
                    <td class="nowrap">
                        <a class="btn btn-kecil btn-garis" href="<?= url('pages/pengguna_form.php?id=' . $u['id_pengguna']) ?>">Ubah</a>
                        <form method="post" class="inline" data-konfirmasi="Hapus pengguna ini?">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= $u['id_pengguna'] ?>">
                            <button class="btn btn-kecil btn-bahaya">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="6" class="kosong">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination($pg); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
