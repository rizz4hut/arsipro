<?php
// =====================================================================
// pages/unduh.php
// Mengunduh file versi dokumen. Lokasi file diambil dari database,
// bukan dari URL, sehingga pengguna tidak bisa membuka file sembarangan.
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_login();

$st = $pdo->prepare("SELECT v.file_path, d.judul FROM versi_dokumen v
                     JOIN dokumen d ON d.id_dokumen = v.id_dokumen
                     WHERE v.id_dokumen = ? AND v.no_versi = ?");
$st->execute([(int) ($_GET['id'] ?? 0), (int) ($_GET['v'] ?? 0)]);
$v = $st->fetch();
if (!$v) halaman_error('Versi dokumen tidak ditemukan.', 404);

$lokasi = APP_ROOT . '/' . $v['file_path'];
if (strpos($v['file_path'], 'uploads/dokumen/') !== 0 || !is_file($lokasi)) {
    halaman_error('File fisik tidak ditemukan. Hanya metadata versi ini yang tersimpan, '
        . 'Unggah versi baru untuk mencoba fitur unduh.', 404);
}

$ext = strtolower(pathinfo($lokasi, PATHINFO_EXTENSION));
$nama = preg_replace('/[^A-Za-z0-9 _-]/', '', $v['judul']) . '_v' . (int) $_GET['v'] . '.' . $ext;
$mode_preview = isset($_GET['preview']) && $_GET['preview'] === '1' && $ext === 'pdf';

catat_log($mode_preview ? 'Pratinjau dokumen' : 'Unduh dokumen', (int) $_GET['id']);
if ($mode_preview) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $nama . '"');
} else {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $nama . '"');
}
header('Content-Length: ' . filesize($lokasi));
readfile($lokasi);
exit;
