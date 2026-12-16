<?php
// pages/referensi.php - kumpulan tautan ke tabel referensi kecil
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/master_config.php';
wajib_login();

$daftar = ['unit_kerja', 'program_studi', 'peran', 'tahap_ppepp', 'jenis_kegiatan', 'jenis_dokumen', 'tag', 'mitra'];

$judul_halaman = 'Data Referensi';
$menu_aktif = 'referensi';
include __DIR__ . '/../includes/header.php';
?>
<p class="teks-redup">Tabel master yang menjadi acuan pilihan di formulir lain.</p>
<div class="grid-kartu">
    <?php foreach ($daftar as $t):
        $jumlah = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); ?>
        <a class="kartu-tautan" href="<?= url('pages/master.php?t=' . $t) ?>">
            <span class="kartu-judul"><?= e($MASTER[$t]['judul']) ?></span>
            <span class="kartu-angka"><?= $jumlah ?></span>
            <span class="teks-kecil teks-redup">tabel <code><?= $t ?></code></span>
        </a>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
