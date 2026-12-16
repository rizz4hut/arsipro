<?php
// =====================================================================
// pages/log.php
// Riwayat aktivitas pengguna (tabel log_aktivitas).
// Sebagian log ditulis oleh TRIGGER database (tambah/ubah dokumen),
// sebagian oleh PHP lewat fungsi catat_log().
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_peran('GPM', 'Kaprodi', 'Auditor');

$f_user = $_GET['pengguna'] ?? '';
$cari = trim($_GET['cari'] ?? '');
$where = [];
$params = [];
if ($f_user !== '') { $where[] = 'l.id_pengguna = ?'; $params[] = $f_user; }
if ($cari !== '') { $where[] = '(l.aksi LIKE ? OR d.judul LIKE ?)'; $params[] = "%$cari%"; $params[] = "%$cari%"; }

$sql_where = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st_cnt = $pdo->prepare("SELECT COUNT(*) FROM log_aktivitas l LEFT JOIN dokumen d ON d.id_dokumen = l.id_dokumen" . $sql_where);
$st_cnt->execute($params);
$pg = baca_halaman($st_cnt->fetchColumn(), 25);

$urut = baca_urut([
    'waktu'    => 'l.waktu',
    'pengguna' => 'p.username',
    'aksi'     => 'l.aksi',
    'dokumen'  => 'd.judul',
    'ip'       => 'l.alamat_ip',
], 'waktu', 'DESC');

$st = $pdo->prepare("SELECT l.*, p.username, d.judul
                     FROM log_aktivitas l
                     JOIN pengguna p     ON p.id_pengguna = l.id_pengguna
                     LEFT JOIN dokumen d ON d.id_dokumen = l.id_dokumen"
                  . $sql_where
                  . " ORDER BY {$urut['order_by']}, l.id_log DESC"
                  . " LIMIT {$pg['per_hal']} OFFSET {$pg['offset']}");
$st->execute($params);
$daftar = $st->fetchAll();
$opsi_user = opsi("SELECT id_pengguna, username FROM pengguna ORDER BY username");

$judul_halaman = 'Log Aktivitas';
$menu_aktif = 'log';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Riwayat aktivitas <span class="teks-redup">(<?= $pg['total_data'] ?>)</span></h2>
    <form class="filter" method="get">
        <input type="hidden" name="per_hal" value="<?= $pg['per_hal'] ?>">
        <select name="pengguna"><?= cetak_opsi($opsi_user, $f_user, 'Semua pengguna') ?></select>
        <input type="search" name="cari" placeholder="Cari aksi atau judul dokumen..." value="<?= e($cari) ?>">
        <button class="btn btn-garis">Terapkan</button>
        <a class="btn btn-teks" href="<?= url('pages/log.php') ?>">Reset</a>
    </form>
    <div class="tabel-wrap">
        <table class="tabel">
            <thead><tr>
                <?= th_urut('Waktu', 'waktu', $urut) ?>
                <?= th_urut('Pengguna', 'pengguna', $urut) ?>
                <?= th_urut('Aksi', 'aksi', $urut) ?>
                <?= th_urut('Dokumen', 'dokumen', $urut) ?>
                <?= th_urut('Alamat IP', 'ip', $urut) ?>
            </tr></thead>
            <tbody>
            <?php foreach ($daftar as $l): ?>
                <tr>
                    <td class="nowrap"><?= tgl($l['waktu'], true) ?></td>
                    <td><?= e($l['username']) ?></td>
                    <td><?= e($l['aksi']) ?></td>
                    <td><?= $l['id_dokumen'] ? '<a href="' . url('pages/dokumen_detail.php?id=' . $l['id_dokumen']) . '">' . e($l['judul']) . '</a>' : '-' ?></td>
                    <td class="teks-kecil"><?= e($l['alamat_ip'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="5" class="kosong">Tidak ada catatan aktivitas yang cocok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination($pg); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
