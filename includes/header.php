<?php
// =====================================================================
// includes/header.php
// Bagian atas setiap halaman: <head>, sidebar, dan navbar.
// Sebelum include file ini, halaman mengisi:
//   $judul_halaman  -> judul di navbar
//   $menu_aktif     -> menu sidebar yang disorot
// =====================================================================

// Daftar menu: [kunci, label, file, ikon, peran yang boleh melihat ([] = semua)]
$menu = [
    ['judul' => 'Utama'],
    ['dashboard', 'Dashboard', 'pages/dashboard.php', '▦', []],
    ['judul' => 'Arsip'],
    ['dokumen', 'Dokumen', 'pages/dokumen.php', '▤', []],
    ['persetujuan', 'Persetujuan', 'pages/persetujuan.php', '✓', ['Kaprodi', 'GPM']],
    ['kegiatan', 'Kegiatan', 'pages/kegiatan.php', '◷', []],
    ['judul' => 'Akreditasi & Mutu'],
    ['m_kriteria_akreditasi', 'Kriteria', 'pages/master.php?t=kriteria_akreditasi', '◆', []],
    ['m_indikator_akreditasi', 'Indikator', 'pages/master.php?t=indikator_akreditasi', '◇', []],
    ['m_standar_spmi', 'Standar SPMI', 'pages/master.php?t=standar_spmi', '▣', []],
    ['m_siklus_akreditasi', 'Siklus Akreditasi', 'pages/master.php?t=siklus_akreditasi', '↻', []],
    ['m_audit_mutu_internal', 'Audit Mutu Internal', 'pages/master.php?t=audit_mutu_internal', '⚑', []],
    ['m_temuan_audit', 'Temuan Audit', 'pages/master.php?t=temuan_audit', '!', []],
    ['m_tindak_lanjut', 'Tindak Lanjut', 'pages/master.php?t=tindak_lanjut', '➜', []],
    ['judul' => 'Tridharma'],
    ['m_penelitian', 'Penelitian', 'pages/master.php?t=penelitian', '✎', []],
    ['m_pengabdian_masyarakat', 'Pengabdian (PkM)', 'pages/master.php?t=pengabdian_masyarakat', '♡', []],
    ['m_luaran_capaian', 'Luaran Capaian', 'pages/master.php?t=luaran_capaian', '★', []],
    ['m_kerja_sama', 'Kerja Sama', 'pages/master.php?t=kerja_sama', '⇄', []],
    ['judul' => 'Laporan'],
    ['laporan', 'Laporan', 'pages/laporan.php', '▥', []],
    ['log', 'Log Aktivitas', 'pages/log.php', '☰', ['GPM', 'Kaprodi', 'Auditor']],
    ['judul' => 'Data Master'],
    ['m_dosen', 'Dosen', 'pages/master.php?t=dosen', '☺', []],
    ['m_mahasiswa', 'Mahasiswa', 'pages/master.php?t=mahasiswa', '☻', []],
    ['referensi', 'Data Referensi', 'pages/referensi.php', '⚙', []],
    ['pengguna', 'Pengguna & Peran', 'pages/pengguna.php', '⚿', ['Admin Prodi']],
];

$flash = ambil_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul_halaman) ?> · <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="<?= url('assets/img/logo.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/ui.css') ?>">
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img class="brand-logo" src="<?= url('assets/img/logo.png') ?>" alt="Logo ARSIPRO">
            <div>
                <div class="brand-nama"><?= APP_NAME ?></div>
                <div class="brand-sub">Arsip Digital Program Studi</div>
            </div>
            <button type="button" class="btn-tutup-sidebar" id="btnTutupSidebar" aria-label="Tutup menu">×</button>
        </div>
        <nav class="menu">
            <?php foreach ($menu as $m): ?>
                <?php if (isset($m['judul'])): ?>
                    <div class="menu-judul"><?= e($m['judul']) ?></div>
                <?php elseif (empty($m[4]) || punya_peran(...$m[4])): ?>
                    <a class="menu-item <?= $menu_aktif === $m[0] ? 'aktif' : '' ?>" href="<?= url($m[2]) ?>">
                        <span class="menu-ikon"><?= $m[3] ?></span><?= e($m[1]) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-kaki">Organized Records, Traceable Evidence.</div>
    </aside>

    <div class="konten">
        <header class="navbar">
            <button class="btn-menu" id="btnMenu" aria-label="Buka menu">☰</button>
            <h1 class="navbar-judul"><?= e($judul_halaman) ?></h1>
            <div class="navbar-user">
                <div class="user-info">
                    <strong><?= e($_SESSION['nama_tampil']) ?></strong>
                    <span><?= e(implode(', ', $_SESSION['peran'])) ?></span>
                </div>
                <a class="btn btn-garis btn-kecil" href="<?= url('logout.php') ?>">Keluar</a>
            </div>
        </header>
        <main class="isi">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['jenis']) ?> alert-interaktif" role="alert">
                    <span class="alert-ikon"><?= $flash['jenis'] === 'sukses' ? '✓' : '!' ?></span>
                    <span class="alert-teks"><?= e($flash['pesan']) ?></span>
                    <button type="button" class="alert-tutup" aria-label="Tutup notifikasi">×</button>
                </div>
            <?php endif; ?>
