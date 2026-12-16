<?php
// =====================================================================
// pages/master.php?t=nama_tabel
// Halaman CRUD umum untuk tabel yang terdaftar di includes/master_config.php
//   GET  ?t=...                 -> daftar data (READ) + cari + filter
//   GET  ?t=...&form=1[&id=..]  -> form tambah / ubah
//   POST aksi=simpan            -> INSERT atau UPDATE
//   POST aksi=hapus             -> DELETE
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/master_config.php';
wajib_login();

$t = $_GET['t'] ?? '';
if (!isset($MASTER[$t])) halaman_error('Tabel tidak dikenal.', 404);
$cfg   = $MASTER[$t];
$pk    = $cfg['pk'];
$kolom = $cfg['kolom'];
$boleh_tulis = empty($cfg['hanya_baca']) && punya_peran(...$cfg['tulis']);
$dasar = 'pages/master.php?t=' . $t;

// Ambil pilihan untuk semua kolom bertipe select (dipakai di form dan tabel)
$opsi_kolom = [];
foreach ($kolom as $nama => $k) {
    if ($k['tipe'] === 'select') $opsi_kolom[$nama] = opsi($k['sql']);
}

// ----------------------------- VALIDASI -----------------------------
// Mengubah input form menjadi nilai siap simpan. Error dikumpulkan di $errors.
function ambil_nilai($nama, $k, $opsi_kolom, &$errors)
{
    $v = trim($_POST[$nama] ?? '');
    if ($k['tipe'] === 'bool') return isset($_POST[$nama]) ? 1 : 0;
    if ($v === '') {
        if (!empty($k['wajib'])) $errors[] = $k['label'] . ' wajib diisi.';
        return null;
    }
    switch ($k['tipe']) {
        case 'number':
            if (!preg_match('/^-?\d+$/', $v)) $errors[] = $k['label'] . ' harus berupa angka.';
            break;
        case 'year':
            if (!preg_match('/^(19|20)\d{2}$/', $v)) $errors[] = $k['label'] . ' harus tahun 4 digit.';
            break;
        case 'date':
            $d = DateTime::createFromFormat('Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v) $errors[] = $k['label'] . ' bukan tanggal yang valid.';
            break;
        case 'enum':
            if (!in_array($v, $k['nilai'], true)) $errors[] = $k['label'] . ' tidak valid.';
            break;
        case 'select':
            if (!isset($opsi_kolom[$nama][$v])) $errors[] = $k['label'] . ' tidak valid.';
            break;
        default:
            if (isset($k['maks']) && mb_strlen($v) > $k['maks']) $errors[] = $k['label'] . ' maksimal ' . $k['maks'] . ' karakter.';
    }
    return $v;
}

// ----------------------------- PROSES POST -----------------------------
$errors = [];
$data = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    if (!$boleh_tulis) halaman_error('Anda tidak memiliki hak untuk mengubah data ini.', 403);
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM `$t` WHERE `$pk` = ?")->execute([$_POST['id']]);
            catat_log('Hapus ' . $cfg['judul'] . ' #' . $_POST['id']);
            set_flash('sukses', 'Data dihapus.');
        } catch (PDOException $e) {
            // 23000: masih dirujuk FOREIGN KEY di tabel lain
            set_flash('gagal', $e->getCode() == 23000
                ? 'Data tidak bisa dihapus karena masih dipakai oleh data lain (foreign key).'
                : 'Gagal menghapus: ' . $e->getMessage());
        }
        redirect($dasar);
    }

    if ($aksi === 'simpan') {
        $id_lama = $_POST['id_lama'] ?? '';
        $mode_edit = $id_lama !== '';
        foreach ($kolom as $nama => $k) {
            if ($mode_edit && $nama === $pk) continue;          // PK tidak diubah saat edit
            $data[$nama] = ambil_nilai($nama, $k, $opsi_kolom, $errors);
        }
        if (!$errors) {
            try {
                $nama_kolom = array_keys($data);
                if ($mode_edit) {
                    $set = implode(', ', array_map(function ($c) { return "`$c` = ?"; }, $nama_kolom));
                    $nilai = array_values($data);
                    $nilai[] = $id_lama;
                    $pdo->prepare("UPDATE `$t` SET $set WHERE `$pk` = ?")->execute($nilai);
                    catat_log('Ubah ' . $cfg['judul'] . ' #' . $id_lama);
                } else {
                    $daftar = '`' . implode('`, `', $nama_kolom) . '`';
                    $tanda  = implode(', ', array_fill(0, count($nama_kolom), '?'));
                    $pdo->prepare("INSERT INTO `$t` ($daftar) VALUES ($tanda)")->execute(array_values($data));
                    catat_log('Tambah ' . $cfg['judul']);
                }
                set_flash('sukses', 'Data ' . strtolower($cfg['judul']) . ' disimpan.');
                redirect($dasar);
            } catch (PDOException $e) {
                $errors[] = $e->getCode() == 23000
                    ? 'Data bentrok dengan aturan database (nilai unik sudah dipakai atau relasi tidak valid).'
                    : 'Gagal menyimpan: ' . $e->getMessage();
            }
        }
        $_GET['form'] = 1;
        if ($mode_edit) {
            $_GET['id'] = $id_lama;
            $data[$pk] = $id_lama;
        }
    }
}

// ----------------------------- MODE FORM -----------------------------
$mode_form = isset($_GET['form']) && $boleh_tulis;
$id_edit = $_GET['id'] ?? '';
if ($mode_form && $id_edit !== '' && !$data) {
    $st = $pdo->prepare("SELECT * FROM `$t` WHERE `$pk` = ?");
    $st->execute([$id_edit]);
    $data = $st->fetch();
    if (!$data) halaman_error('Data tidak ditemukan.', 404);
}

// ----------------------------- MODE DAFTAR -----------------------------
$cari = trim($_GET['cari'] ?? '');
$f = $_GET['f'] ?? '';
$tampil = isset($cfg['tampil']) ? $cfg['tampil'] : array_keys($kolom);
$baris = [];
$pg = ['total_data' => 0, 'hal' => 1, 'per_hal' => 10, 'total_hal' => 1, 'offset' => 0];
$urut = null;

if (!$mode_form) {
    $where = [];
    $params = [];
    $kolom_teks = [];
    foreach ($kolom as $nama => $k) {
        if (in_array($k['tipe'], ['text', 'textarea', 'enum'])) $kolom_teks[] = "`$nama`";
    }
    if ($cari !== '' && $kolom_teks) {
        $where[] = "CONCAT_WS(' ', " . implode(', ', $kolom_teks) . ") LIKE ?";
        $params[] = "%$cari%";
    }
    if ($f !== '' && !empty($cfg['filter'])) {
        $where[] = "`{$cfg['filter']}` = ?";
        $params[] = $f;
    }
    $sql_where = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    // Hitung total baris untuk pagination
    $st_cnt = $pdo->prepare("SELECT COUNT(*) FROM `$t`" . $sql_where);
    $st_cnt->execute($params);
    $pg = baca_halaman($st_cnt->fetchColumn(), 10);

    // Whitelist kolom yang boleh diurutkan berdasarkan daftar $tampil
    $peta_urut = [];
    foreach ($tampil as $nama) {
        $peta_urut[$nama] = "`$nama`";
    }
    $urut = baca_urut($peta_urut, $tampil[0], 'ASC');
    $order_sql = $urut['kustom'] ? $urut['order_by'] : $cfg['urut'];

    $sql = "SELECT * FROM `$t`" . $sql_where . " ORDER BY $order_sql LIMIT {$pg['per_hal']} OFFSET {$pg['offset']}";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $baris = $st->fetchAll();
}

// Menampilkan satu nilai sel sesuai tipenya
function tampil_nilai($nama, $nilai, $k, $opsi_kolom)
{
    if ($nilai === null || $nilai === '') return '<span class="teks-redup">-</span>';
    switch ($k['tipe']) {
        case 'select':   return e(isset($opsi_kolom[$nama][$nilai]) ? $opsi_kolom[$nama][$nilai] : $nilai);
        case 'date':     return tgl($nilai);
        case 'bool':     return $nilai ? 'Ya' : 'Tidak';
        case 'enum':     return in_array($nama, ['status', 'tingkat']) ? badge($nilai) : e($nilai);
        case 'textarea': return e(mb_strimwidth($nilai, 0, 110, '…'));
        default:         return e($nilai);
    }
}

$judul_halaman = $cfg['judul'];
$menu_aktif = $cfg['menu'];
include __DIR__ . '/../includes/header.php';
?>
<?php if ($cfg['menu'] === 'referensi'): ?>
    <p><a href="<?= url('pages/referensi.php') ?>">← Data referensi</a></p>
<?php endif; ?>

<?php if ($mode_form): ?>
    <div class="card card-sempit">
        <h2><?= $id_edit !== '' ? 'Ubah' : 'Tambah' ?> <?= e(strtolower($cfg['judul'])) ?></h2>
        <?php if ($errors): ?><div class="alert alert-gagal"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
        <form method="post" action="<?= url($dasar) ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_lama" value="<?= e($id_edit) ?>">
            <?php foreach ($kolom as $nama => $k):
                $nilai = isset($data[$nama]) ? $data[$nama] : '';
                $wajib = !empty($k['wajib']);
                $kunci = ($nama === $pk && $id_edit !== ''); ?>
                <label><?= e($k['label']) ?><?= $wajib ? ' *' : '' ?>
                    <?php if ($k['tipe'] === 'textarea'): ?>
                        <textarea name="<?= $nama ?>" rows="3" <?= $wajib ? 'required' : '' ?>><?= e($nilai) ?></textarea>
                    <?php elseif ($k['tipe'] === 'select'): ?>
                        <select name="<?= $nama ?>" <?= $wajib ? 'required' : '' ?>><?= cetak_opsi($opsi_kolom[$nama], $nilai, '- Pilih -') ?></select>
                    <?php elseif ($k['tipe'] === 'enum'): ?>
                        <select name="<?= $nama ?>" <?= $wajib ? 'required' : '' ?>><?= cetak_opsi(array_combine($k['nilai'], $k['nilai']), $nilai, '- Pilih -') ?></select>
                    <?php elseif ($k['tipe'] === 'bool'): ?>
                        <input type="checkbox" name="<?= $nama ?>" value="1" <?= $nilai ? 'checked' : '' ?>>
                    <?php else:
                        $tipe_input = ['number' => 'number', 'year' => 'number', 'date' => 'date'];
                        $tp = isset($tipe_input[$k['tipe']]) ? $tipe_input[$k['tipe']] : 'text'; ?>
                        <input type="<?= $tp ?>" name="<?= $nama ?>" value="<?= e($nilai) ?>"
                            <?= isset($k['maks']) ? 'maxlength="' . $k['maks'] . '"' : '' ?>
                            <?= $k['tipe'] === 'year' ? 'min="1990" max="2100"' : '' ?>
                            <?= $wajib ? 'required' : '' ?> <?= $kunci ? 'disabled' : '' ?>>
                        <?php if ($kunci): ?><span class="teks-kecil teks-redup">Primary key tidak dapat diubah.</span><?php endif; ?>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
            <div class="form-aksi">
                <button class="btn">Simpan</button>
                <a class="btn btn-teks" href="<?= url($dasar) ?>">Batal</a>
            </div>
        </form>
    </div>

<?php else: ?>
    <div class="card">
        <div class="card-kepala">
            <h2><?= e($cfg['judul']) ?> <span class="teks-redup">(<?= $pg['total_data'] ?>)</span></h2>
            <?php if ($boleh_tulis): ?>
                <a class="btn" href="<?= url($dasar . '&form=1') ?>">+ Tambah</a>
            <?php endif; ?>
        </div>
        <?php if (!empty($cfg['catatan'])): ?><p class="teks-kecil teks-redup"><?= e($cfg['catatan']) ?></p><?php endif; ?>
        <form class="filter" method="get">
            <input type="hidden" name="t" value="<?= e($t) ?>">
            <input type="hidden" name="per_hal" value="<?= $pg['per_hal'] ?>">
            <input type="search" name="cari" placeholder="Cari..." value="<?= e($cari) ?>">
            <?php if (!empty($cfg['filter'])): ?>
                <select name="f"><?= cetak_opsi($opsi_kolom[$cfg['filter']], $f, 'Semua ' . strtolower($kolom[$cfg['filter']]['label'])) ?></select>
            <?php endif; ?>
            <button class="btn btn-garis">Terapkan</button>
            <a class="btn btn-teks" href="<?= url($dasar) ?>">Reset</a>
        </form>
        <div class="tabel-wrap">
            <table class="tabel">
                <thead><tr>
                    <?php foreach ($tampil as $nama): ?><?= th_urut($kolom[$nama]['label'], $nama, $urut) ?><?php endforeach; ?>
                    <th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($baris as $b): ?>
                    <tr>
                        <?php foreach ($tampil as $nama): ?>
                            <td><?= tampil_nilai($nama, $b[$nama], $kolom[$nama], $opsi_kolom) ?></td>
                        <?php endforeach; ?>
                        <td class="nowrap">
                            <?php if (!empty($cfg['tautan'])): foreach ($cfg['tautan'] as $tl): ?>
                                <a class="btn btn-kecil btn-garis" href="<?= url($tl['url'] . urlencode($b[$pk])) ?>"><?= e($tl['label']) ?></a>
                            <?php endforeach; endif; ?>
                            <?php if ($boleh_tulis): ?>
                                <a class="btn btn-kecil btn-garis" href="<?= url($dasar . '&form=1&id=' . urlencode($b[$pk])) ?>">Ubah</a>
                                <form method="post" action="<?= url($dasar) ?>" class="inline" data-konfirmasi="Hapus data ini?">
                                    <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= e($b[$pk]) ?>">
                                    <button class="btn btn-kecil btn-bahaya">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$baris): ?><tr><td colspan="<?= count($tampil) + 1 ?>" class="kosong">Belum ada data.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php render_pagination($pg); ?>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
