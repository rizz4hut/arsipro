<?php
// =====================================================================
// login.php
// Alur: ambil pengguna berdasarkan username/email -> cek password
// dengan password_verify() -> cek status aktif -> ambil peran dari
// tabel pengguna_peran (JOIN peran) -> simpan ke session.
// =====================================================================
require_once __DIR__ . '/includes/init.php';

if (sudah_login()) {
    redirect('pages/dashboard.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1. Cari pengguna (JOIN ke dosen untuk menampilkan nama dosen jika ada)
    $sql = "SELECT p.id_pengguna, p.username, p.password_hash, p.status_aktif, d.nama AS nama_dosen
            FROM pengguna p
            LEFT JOIN dosen d ON d.nidn = p.nidn
            WHERE p.username = ? OR p.email = ?
            LIMIT 1";
    $st = $pdo->prepare($sql);
    $st->execute([$username, $username]);
    $user = $st->fetch();

    // 2. Cek password dan status aktif
    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Username atau password salah.';
    } elseif (!$user['status_aktif']) {
        $error = 'Akun ini sudah dinonaktifkan. Hubungi Admin Prodi.';
    } else {
        // 3. Ambil semua peran pengguna (relasi many-to-many)
        $st = $pdo->prepare("SELECT r.nama_peran
                             FROM pengguna_peran pp
                             JOIN peran r ON r.id_peran = pp.id_peran
                             WHERE pp.id_pengguna = ?");
        $st->execute([$user['id_pengguna']]);
        $peran = $st->fetchAll(PDO::FETCH_COLUMN);

        // 4. Simpan ke session
        session_regenerate_id(true);
        $_SESSION['id_pengguna'] = (int) $user['id_pengguna'];
        $_SESSION['username']    = $user['username'];
        $_SESSION['nama_tampil'] = $user['nama_dosen'] ?: $user['username'];
        $_SESSION['peran']       = $peran ?: ['Tanpa peran'];

        catat_log('Login');
        redirect('pages/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk · <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="<?= url('assets/img/logo.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/ui.css') ?>">
</head>
<body class="halaman-login">
<div class="login-wrap">
    <section class="login-panel-kiri">
        <div class="brand brand-besar">
            <img class="brand-logo" src="<?= url('assets/img/logo.png') ?>" alt="Logo ARSIPRO">
            <div>
                <div class="brand-nama"><?= APP_NAME ?></div>
                <div class="brand-sub">Arsip Digital Program Studi</div>
            </div>
        </div>
        <h2>Organized Records,<br>Traceable Evidence.</h2>
        <p>Sistem manajemen arsip digital kegiatan dan dokumen Program Studi Pendidikan Ilmu Komputer,
           dengan klasifikasi 9 kriteria akreditasi dan siklus PPEPP.</p>
        <p class="login-catatan">Tugas Besar Sistem Basis Data</p>
    </section>

    <section class="login-panel-kanan">
        <form method="post" class="login-form" autocomplete="off">
            <h1>Masuk</h1>
            <p class="teks-redup">Gunakan akun yang terdaftar di sistem.</p>
            <?php if ($error): ?>
                <div class="alert alert-gagal"><?= e($error) ?></div>
            <?php endif; ?>
            <?= csrf_field() ?>
            <label>Username atau email
                <input type="text" name="username" value="<?= e($username) ?>" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button type="submit" class="btn btn-penuh">Masuk</button>
            <details class="akun-demo">
                <summary>Daftar akun</summary>
                <p>Password semua akun: <code>password123</code></p>
                <ul>
                    <li><code>admin.prodi</code> — Admin Prodi</li>
                    <li><code>dosen01</code> — Kaprodi + Dosen</li>
                    <li><code>dosen02</code> — GPM + Dosen</li>
                    <li><code>dosen05</code> — Dosen</li>
                    <li><code>tendik.arsip</code> — Tendik</li>
                    <li><code>auditor.ami1</code> — Auditor</li>
                    <li><code>asesor.demo</code> — Asesor (hanya baca)</li>
                </ul>
            </details>
        </form>
    </section>
</div>
</body>
</html>
