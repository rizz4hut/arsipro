<?php
// logout.php - mencatat log, lalu menghapus session
require_once __DIR__ . '/includes/init.php';

if (sudah_login()) {
    catat_log('Logout');
}
$_SESSION = [];
session_destroy();
redirect('login.php');
