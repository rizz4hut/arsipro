<?php
// index.php - pintu masuk: arahkan ke dashboard atau ke halaman login
require_once __DIR__ . '/includes/init.php';

if (sudah_login()) {
    redirect('pages/dashboard.php');
}
redirect('login.php');
