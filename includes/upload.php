<?php
// =====================================================================
// includes/upload.php
// Menyimpan file yang diunggah ke folder uploads/dokumen/ lalu mencatat
// METADATA-nya ke tabel versi_dokumen. Isi file TIDAK disimpan di database.
// =====================================================================

// Ekstensi yang diizinkan dan batas ukuran (10 MB)
const EKSTENSI_BOLEH = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
const UKURAN_MAKS = 10 * 1024 * 1024;

/**
 * Simpan satu file sebagai versi baru dokumen.
 * Mengembalikan pesan error (string) atau null jika berhasil.
 */
function simpan_versi_dokumen($pdo, $id_dokumen, $file)
{
    // 1. Validasi upload
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return 'File belum dipilih.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Upload gagal (kode ' . $file['error'] . '). Periksa ukuran file.';
    }
    if ($file['size'] > UKURAN_MAKS) {
        return 'Ukuran file maksimal 10 MB.';
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, EKSTENSI_BOLEH)) {
        return 'Jenis file tidak diizinkan. Gunakan: ' . implode(', ', EKSTENSI_BOLEH) . '.';
    }

    // 2. Nomor versi berikutnya = versi terbesar + 1
    $st = $pdo->prepare("SELECT COALESCE(MAX(no_versi), 0) + 1 FROM versi_dokumen WHERE id_dokumen = ?");
    $st->execute([$id_dokumen]);
    $no_versi = (int) $st->fetchColumn();

    // 3. Nama file dibuat oleh sistem (bukan dari nama asli) agar aman
    $nama_file = sprintf('%03d_v%d_%s.%s', $id_dokumen, $no_versi, bin2hex(random_bytes(4)), $ext);
    $path_relatif = 'uploads/dokumen/' . $nama_file;
    $folder = APP_ROOT . '/uploads/dokumen';
    if (!is_dir($folder)) {
        mkdir($folder, 0775, true);
    }
    if (!move_uploaded_file($file['tmp_name'], APP_ROOT . '/' . $path_relatif)) {
        return 'File tidak dapat disimpan ke folder uploads.';
    }

    // 4. Catat metadata versi (checksum SHA-256 untuk memastikan file tidak berubah)
    $sql = "INSERT INTO versi_dokumen (id_dokumen, no_versi, file_path, ukuran, tanggal_unggah, checksum)
            VALUES (?, ?, ?, ?, NOW(), ?)";
    $pdo->prepare($sql)->execute([
        $id_dokumen, $no_versi, $path_relatif, $file['size'],
        hash_file('sha256', APP_ROOT . '/' . $path_relatif),
    ]);
    return null;
}

function ukuran_mudah($byte)
{
    if ($byte === null) return '-';
    if ($byte >= 1048576) return number_format($byte / 1048576, 1, ',', '.') . ' MB';
    return number_format($byte / 1024, 0, ',', '.') . ' KB';
}
