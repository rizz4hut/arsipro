<?php
// =====================================================================
// config/database.php
// Koneksi PHP ke MySQL menggunakan PDO.
// Website memakai USER KHUSUS (bukan root) sesuai ketentuan no. 8.
// User ini dibuat oleh file 03_laporan_view_trigger_user.sql.
// =====================================================================

$db_host = 'localhost';
$db_name = 'arsip_digital_prodi';
$db_user = 'user_arsip_prodi';
$db_pass = 'GantiPassword2026!';   // samakan dengan password di file SQL 03

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass
    );
    // Kalau query gagal, PDO melempar exception (lebih mudah dilacak)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Hasil query berupa array asosiatif: $baris['judul']
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // Prepared statement asli dari MySQL (lebih aman dari SQL injection)
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()));
}
