<?php
// =====================================================================
// pages/dokumen_detail.php
// Satu halaman untuk mengelola semua data yang terhubung ke SATU dokumen:
//   - versi_dokumen        (entitas lemah, 1:N)
//   - klasifikasi_dokumen  (relasi ternary dokumen-indikator-tahap PPEPP)
//   - kegiatan_dokumen     (relasi M:N dengan kegiatan)
//   - persetujuan_dokumen  (riwayat verifikasi, 1:N)
//   - dokumen_tag          (ditampilkan; diubah lewat form edit)
// Setiap tombol mengirim POST dengan field "aksi" yang berbeda.
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/upload.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT d.*, jd.nama_jenis, p.username AS pengunggah, " . SQL_STATUS_TERAKHIR . " AS status
                     FROM dokumen d
                     JOIN jenis_dokumen jd ON jd.id_jenis_dok = d.id_jenis_dok
                     JOIN pengguna p ON p.id_pengguna = d.id_pengguna
                     WHERE d.id_dokumen = ?");
$st->execute([$id]);
$dok = $st->fetch();
if (!$dok) halaman_error('Dokumen tidak ditemukan.', 404);

$boleh_ubah        = punya_peran('Dosen', 'Tendik', 'GPM', 'Kaprodi');
$boleh_klasifikasi = punya_peran('Tendik', 'GPM', 'Kaprodi');
$boleh_setujui     = punya_peran('Kaprodi', 'GPM');
$kembali = 'pages/dokumen_detail.php?id=' . $id;

// ------------------------------- PROSES POST -------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'upload_versi' && $boleh_ubah) {
            $pesan = simpan_versi_dokumen($pdo, $id, $_FILES['file'] ?? []);
            if ($pesan) {
                set_flash('gagal', $pesan);
            } else {
                catat_log('Unggah versi baru', $id);
                set_flash('sukses', 'Versi baru berhasil diunggah.');
            }

        } elseif ($aksi === 'tambah_klasifikasi' && $boleh_klasifikasi) {
            $sql = "INSERT INTO klasifikasi_dokumen (id_dokumen, id_indikator, id_tahap) VALUES (?, ?, ?)";
            $pdo->prepare($sql)->execute([$id, (int) $_POST['id_indikator'], (int) $_POST['id_tahap']]);
            catat_log('Tambah klasifikasi', $id);
            set_flash('sukses', 'Klasifikasi ditambahkan.');

        } elseif ($aksi === 'hapus_klasifikasi' && $boleh_klasifikasi) {
            $sql = "DELETE FROM klasifikasi_dokumen WHERE id_dokumen = ? AND id_indikator = ? AND id_tahap = ?";
            $pdo->prepare($sql)->execute([$id, (int) $_POST['id_indikator'], (int) $_POST['id_tahap']]);
            catat_log('Hapus klasifikasi', $id);
            set_flash('sukses', 'Klasifikasi dihapus.');

        } elseif ($aksi === 'tautkan_kegiatan' && $boleh_ubah) {
            $pdo->prepare("INSERT INTO kegiatan_dokumen (id_kegiatan, id_dokumen) VALUES (?, ?)")
                ->execute([(int) $_POST['id_kegiatan'], $id]);
            set_flash('sukses', 'Dokumen ditautkan ke kegiatan.');

        } elseif ($aksi === 'lepas_kegiatan' && $boleh_ubah) {
            $pdo->prepare("DELETE FROM kegiatan_dokumen WHERE id_kegiatan = ? AND id_dokumen = ?")
                ->execute([(int) $_POST['id_kegiatan'], $id]);
            set_flash('sukses', 'Tautan kegiatan dilepas.');

        } elseif ($aksi === 'persetujuan' && $boleh_setujui) {
            $status = $_POST['status'] ?? '';
            if (!in_array($status, ['Disetujui', 'Revisi', 'Ditolak'])) {
                throw new RuntimeException('Status persetujuan tidak valid.');
            }
            $catatan = trim($_POST['catatan'] ?? '');
            if ($status !== 'Disetujui' && $catatan === '') {
                throw new RuntimeException('Catatan wajib diisi untuk status Revisi atau Ditolak.');
            }
            $sql = "INSERT INTO persetujuan_dokumen (id_dokumen, id_pengguna, status, catatan, tanggal)
                    VALUES (?, ?, ?, ?, NOW())";
            $pdo->prepare($sql)->execute([$id, $_SESSION['id_pengguna'], $status, $catatan ?: null]);
            catat_log('Persetujuan: ' . $status, $id);
            set_flash('sukses', 'Status dokumen: ' . $status . '.');

        } elseif ($aksi === 'hapus_dokumen' && $boleh_ubah) {
            // Ambil lokasi file dulu, lalu hapus baris dokumen.
            // Versi, klasifikasi, tag, persetujuan ikut terhapus (ON DELETE CASCADE).
            $st = $pdo->prepare("SELECT file_path FROM versi_dokumen WHERE id_dokumen = ?");
            $st->execute([$id]);
            $file_list = $st->fetchAll(PDO::FETCH_COLUMN);
            $pdo->prepare("DELETE FROM dokumen WHERE id_dokumen = ?")->execute([$id]);
            foreach ($file_list as $f) {
                $lokasi = APP_ROOT . '/' . $f;
                if (strpos($f, 'uploads/dokumen/') === 0 && is_file($lokasi)) unlink($lokasi);
            }
            catat_log('Hapus dokumen: ' . $dok['judul']);
            set_flash('sukses', 'Dokumen "' . $dok['judul'] . '" dihapus.');
            redirect('pages/dokumen.php');

        } else {
            set_flash('gagal', 'Aksi tidak dikenal atau Anda tidak memiliki hak akses.');
        }
    } catch (PDOException $e) {   // ditangkap lebih dulu: PDOException adalah turunan RuntimeException
        set_flash('gagal', $e->getCode() == 23000 ? 'Data tersebut sudah ada (duplikat).' : 'Gagal: ' . $e->getMessage());
    } catch (RuntimeException $e) {
        set_flash('gagal', $e->getMessage());
    }
    redirect($kembali);
}

// ------------------------------- AMBIL DATA -------------------------------
$st = $pdo->prepare("SELECT * FROM versi_dokumen WHERE id_dokumen = ? ORDER BY no_versi DESC");
$st->execute([$id]);
$versi = $st->fetchAll();

$st = $pdo->prepare("SELECT kd.id_indikator, kd.id_tahap, k.no_kriteria, k.nama_kriteria,
                            i.kode_indikator, i.uraian, t.nama_tahap
                     FROM klasifikasi_dokumen kd
                     JOIN indikator_akreditasi i ON i.id_indikator = kd.id_indikator
                     JOIN kriteria_akreditasi k  ON k.id_kriteria  = i.id_kriteria
                     JOIN tahap_ppepp t          ON t.id_tahap     = kd.id_tahap
                     WHERE kd.id_dokumen = ?
                     ORDER BY k.no_kriteria, i.kode_indikator, t.urutan");
$st->execute([$id]);
$klasifikasi = $st->fetchAll();

$st = $pdo->prepare("SELECT t.nama_tag FROM dokumen_tag dt JOIN tag t ON t.id_tag = dt.id_tag
                     WHERE dt.id_dokumen = ? ORDER BY t.nama_tag");
$st->execute([$id]);
$tags = $st->fetchAll(PDO::FETCH_COLUMN);

$st = $pdo->prepare("SELECT k.id_kegiatan, k.nama_kegiatan, k.tanggal
                     FROM kegiatan_dokumen kd JOIN kegiatan k ON k.id_kegiatan = kd.id_kegiatan
                     WHERE kd.id_dokumen = ? ORDER BY k.tanggal DESC");
$st->execute([$id]);
$kegiatan = $st->fetchAll();

$st = $pdo->prepare("SELECT pd.*, p.username FROM persetujuan_dokumen pd
                     JOIN pengguna p ON p.id_pengguna = pd.id_pengguna
                     WHERE pd.id_dokumen = ? ORDER BY pd.tanggal DESC, pd.id_persetujuan DESC");
$st->execute([$id]);
$riwayat = $st->fetchAll();

// Pilihan indikator dikelompokkan per kriteria (untuk <optgroup>)
$indikator = $pdo->query("SELECT i.id_indikator, i.kode_indikator, i.uraian, k.no_kriteria, k.nama_kriteria
                          FROM indikator_akreditasi i JOIN kriteria_akreditasi k ON k.id_kriteria = i.id_kriteria
                          ORDER BY k.no_kriteria, i.kode_indikator")->fetchAll();
$opsi_tahap = opsi("SELECT id_tahap, CONCAT(urutan, '. ', nama_tahap) FROM tahap_ppepp ORDER BY urutan");
$st = $pdo->prepare("SELECT id_kegiatan, CONCAT(DATE_FORMAT(tanggal, '%d-%m-%Y'), ' · ', nama_kegiatan) FROM kegiatan
                     WHERE id_kegiatan NOT IN (SELECT id_kegiatan FROM kegiatan_dokumen WHERE id_dokumen = ?)
                     ORDER BY tanggal DESC");
$st->execute([$id]);
$opsi_kegiatan = [];
foreach ($st->fetchAll(PDO::FETCH_NUM) as $b) $opsi_kegiatan[$b[0]] = $b[1];

$judul_halaman = 'Detail Dokumen';
$menu_aktif = 'dokumen';
include __DIR__ . '/../includes/header.php';

// Cari versi terbaru yang berformat PDF untuk tombol pratinjau cepat di kartu atas
$versi_pdf_terbaru = null;
foreach ($versi as $v_item) {
    if (strtolower(pathinfo($v_item['file_path'], PATHINFO_EXTENSION)) === 'pdf') {
        $versi_pdf_terbaru = $v_item;
        break;
    }
}
?>
<p><a href="<?= url('pages/dokumen.php') ?>">← Kembali ke daftar dokumen</a></p>

<div class="card">
    <div class="card-kepala">
        <div>
            <h2><?= e($dok['judul']) ?></h2>
            <div class="teks-redup"><?= e($dok['nama_jenis']) ?> · <?= e($dok['nomor_dokumen'] ?: 'tanpa nomor') ?> · Tahun <?= e($dok['tahun']) ?></div>
        </div>
        <div class="aksi-kanan">
            <?= badge($dok['status']) ?>
            <?php if ($versi_pdf_terbaru): ?>
                <button type="button" class="btn btn-kecil"
                        data-preview-pdf="<?= e(url('pages/unduh.php?id=' . $id . '&v=' . $versi_pdf_terbaru['no_versi'] . '&preview=1')) ?>"
                        data-unduh-pdf="<?= e(url('pages/unduh.php?id=' . $id . '&v=' . $versi_pdf_terbaru['no_versi'])) ?>"
                        data-preview-judul="<?= e($dok['judul'] . ' (v' . $versi_pdf_terbaru['no_versi'] . ')') ?>">
                    Pratinjau PDF
                </button>
            <?php endif; ?>
            <?php if ($boleh_ubah): ?>
                <a class="btn btn-garis btn-kecil" href="<?= url('pages/dokumen_form.php?id=' . $id) ?>">Ubah metadata</a>
                <form method="post" class="inline" data-konfirmasi="Hapus dokumen ini beserta semua versinya?">
                    <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_dokumen">
                    <button class="btn btn-bahaya btn-kecil">Hapus</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <dl class="detail">
        <dt>Pengunggah</dt><dd><?= e($dok['pengunggah']) ?></dd>
        <dt>Deskripsi</dt><dd><?= nl2br(e($dok['deskripsi'] ?: '-')) ?></dd>
        <dt>Tag</dt><dd><?php foreach ($tags as $t) echo '<span class="tag">#' . e($t) . '</span> '; if (!$tags) echo '-'; ?></dd>
    </dl>
</div>

<div class="grid-2">
    <!-- KLASIFIKASI -->
    <div class="card">
        <h2>Klasifikasi akreditasi & PPEPP</h2>
        <p class="teks-kecil teks-redup">Satu dokumen boleh menjadi bukti untuk beberapa indikator tanpa diunggah ulang.</p>
        <div class="tabel-wrap">
            <table class="tabel">
                <thead><tr><th>Kriteria</th><th>Indikator</th><th>Tahap</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($klasifikasi as $k): ?>
                    <tr>
                        <td>K<?= $k['no_kriteria'] ?></td>
                        <td><strong><?= e($k['kode_indikator']) ?></strong> <span class="teks-kecil"><?= e($k['uraian']) ?></span></td>
                        <td><?= e($k['nama_tahap']) ?></td>
                        <td><?php if ($boleh_klasifikasi): ?>
                            <form method="post" class="inline" data-konfirmasi="Hapus klasifikasi ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="hapus_klasifikasi">
                                <input type="hidden" name="id_indikator" value="<?= $k['id_indikator'] ?>">
                                <input type="hidden" name="id_tahap" value="<?= $k['id_tahap'] ?>">
                                <button class="btn-ikon" title="Hapus">✕</button>
                            </form>
                        <?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$klasifikasi): ?><tr><td colspan="4" class="kosong">Belum diklasifikasikan.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($boleh_klasifikasi): ?>
            <form method="post" class="form-baris">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah_klasifikasi">
                <select name="id_indikator" required>
                    <option value="">- Indikator -</option>
                    <?php $grup = null; foreach ($indikator as $i):
                        if ($grup !== $i['no_kriteria']) {
                            if ($grup !== null) echo '</optgroup>';
                            $grup = $i['no_kriteria'];
                            echo '<optgroup label="K' . $grup . ' · ' . e($i['nama_kriteria']) . '">';
                        } ?>
                        <option value="<?= $i['id_indikator'] ?>"><?= e($i['kode_indikator'] . ' · ' . $i['uraian']) ?></option>
                    <?php endforeach; if ($grup !== null) echo '</optgroup>'; ?>
                </select>
                <select name="id_tahap" required><?= cetak_opsi($opsi_tahap, null, '- Tahap PPEPP -') ?></select>
                <button class="btn btn-kecil">Tambah</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- VERSI (Timeline) -->
    <div class="card">
        <h2>Riwayat versi dokumen</h2>
        <ul class="timeline-daftar">
            <?php foreach ($versi as $idx => $v):
                $ext = strtolower(pathinfo($v['file_path'], PATHINFO_EXTENSION));
                $is_pdf = ($ext === 'pdf');
                $is_terbaru = ($idx === 0);
            ?>
                <li class="timeline-item">
                    <span class="timeline-titik <?= $is_terbaru ? 'titik-teal' : '' ?>"></span>
                    <div class="timeline-badan">
                        <div class="timeline-kepala">
                            <div>
                                <strong>Versi <?= (int) $v['no_versi'] ?></strong>
                                <?php if ($is_terbaru): ?><span class="badge badge-hijau">Terbaru</span><?php endif; ?>
                                <span class="tag"><?= strtoupper(e($ext ?: 'FILE')) ?></span>
                            </div>
                            <span class="teks-kecil teks-redup"><?= tgl($v['tanggal_unggah'], true) ?></span>
                        </div>
                        <div class="teks-kecil teks-redup">
                            Ukuran: <?= ukuran_mudah($v['ukuran']) ?>
                            <?php if (!empty($v['checksum'])): ?>
                                · SHA-256: <code><?= e(substr($v['checksum'], 0, 12)) ?>…</code>
                            <?php endif; ?>
                        </div>
                        <div class="timeline-aksi">
                            <?php if ($is_pdf): ?>
                                <button type="button" class="btn btn-kecil"
                                        data-preview-pdf="<?= e(url('pages/unduh.php?id=' . $id . '&v=' . $v['no_versi'] . '&preview=1')) ?>"
                                        data-unduh-pdf="<?= e(url('pages/unduh.php?id=' . $id . '&v=' . $v['no_versi'])) ?>"
                                        data-preview-judul="<?= e($dok['judul'] . ' (v' . $v['no_versi'] . ')') ?>">
                                    Pratinjau
                                </button>
                            <?php endif; ?>
                            <a class="btn btn-kecil btn-garis" href="<?= url('pages/unduh.php?id=' . $id . '&v=' . $v['no_versi']) ?>">Unduh</a>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
            <?php if (!$versi): ?><li class="teks-redup">Belum ada file yang diunggah.</li><?php endif; ?>
        </ul>
        <?php if ($boleh_ubah): ?>
            <form method="post" enctype="multipart/form-data" class="form-baris">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="upload_versi">
                <input type="file" name="file" required data-maks="<?= UKURAN_MAKS ?>" accept=".<?= implode(',.', EKSTENSI_BOLEH) ?>">
                <button class="btn btn-kecil">Unggah versi baru</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2">
    <!-- PERSETUJUAN (Timeline) -->
    <div class="card">
        <h2>Riwayat persetujuan</h2>
        <?php if ($boleh_setujui): ?>
            <form method="post" class="form">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="persetujuan">
                <div class="form-2">
                    <label>Keputusan
                        <select name="status" required data-wajib-catatan>
                            <option value="Disetujui">Disetujui</option>
                            <option value="Revisi">Perlu revisi</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </label>
                    <label>Catatan
                        <input type="text" name="catatan" placeholder="Opsional untuk status Disetujui">
                    </label>
                </div>
                <button class="btn btn-kecil">Simpan keputusan</button>
            </form>
        <?php endif; ?>
        <ul class="timeline-daftar mt">
            <?php foreach ($riwayat as $r):
                $kelas_titik = match ($r['status']) {
                    'Disetujui' => 'titik-hijau',
                    'Revisi'    => 'titik-kuning',
                    'Ditolak'   => 'titik-merah',
                    default     => '',
                };
            ?>
                <li class="timeline-item">
                    <span class="timeline-titik <?= $kelas_titik ?>"></span>
                    <div class="timeline-badan">
                        <div class="timeline-kepala">
                            <div><?= badge($r['status']) ?> oleh <strong><?= e($r['username']) ?></strong></div>
                            <span class="teks-redup teks-kecil"><?= tgl($r['tanggal'], true) ?></span>
                        </div>
                        <?php if ($r['catatan']): ?>
                            <div class="timeline-catatan"><?= e($r['catatan']) ?></div>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
            <?php if (!$riwayat): ?><li class="teks-redup">Belum ada keputusan. Status dianggap menunggu.</li><?php endif; ?>
        </ul>
    </div>

    <!-- KEGIATAN -->
    <div class="card">
        <h2>Kegiatan terkait</h2>
        <ul class="daftar">
            <?php foreach ($kegiatan as $k): ?>
                <li>
                    <a href="<?= url('pages/kegiatan_detail.php?id=' . $k['id_kegiatan']) ?>"><?= e($k['nama_kegiatan']) ?></a>
                    <span class="teks-redup teks-kecil"><?= tgl($k['tanggal']) ?></span>
                    <?php if ($boleh_ubah): ?>
                        <form method="post" class="inline" data-konfirmasi="Lepas tautan kegiatan ini?">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="lepas_kegiatan">
                            <input type="hidden" name="id_kegiatan" value="<?= $k['id_kegiatan'] ?>">
                            <button class="btn-ikon" title="Lepas">✕</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
            <?php if (!$kegiatan): ?><li class="teks-redup">Tidak terkait kegiatan.</li><?php endif; ?>
        </ul>
        <?php if ($boleh_ubah && $opsi_kegiatan): ?>
            <form method="post" class="form-baris">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="tautkan_kegiatan">
                <select name="id_kegiatan" required><?= cetak_opsi($opsi_kegiatan, null, '- Pilih kegiatan -') ?></select>
                <button class="btn btn-kecil">Tautkan</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
