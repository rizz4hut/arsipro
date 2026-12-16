<?php
// =====================================================================
// includes/init.php
// Dipanggil di awal SETIAP halaman. Isinya:
//   1. memulai session (untuk login)
//   2. koneksi database
//   3. fungsi-fungsi bantu yang dipakai berulang
// =====================================================================

session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/database.php';

// Beri tahu MySQL siapa yang sedang login, supaya trigger log_aktivitas
// mencatat orang yang benar-benar menambah/mengubah dokumen.
if (isset($_SESSION['id_pengguna'])) {
    $pdo->prepare("SET @id_pengguna_login = ?, @ip_login = ?")
        ->execute([$_SESSION['id_pengguna'], $_SERVER['REMOTE_ADDR'] ?? null]);
}

// ---------------------------------------------------------------------
// BASE_URL: alamat folder aplikasi, misalnya "/arsipro".
// Dihitung otomatis supaya link tetap benar, baik dibuka lewat
// http://localhost/arsipro maupun http://arsipro.test (Laragon).
// ---------------------------------------------------------------------
$app_root   = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$script_dir = str_replace('\\', '/', realpath(dirname($_SERVER['SCRIPT_FILENAME'])));
$sub_folder = substr($script_dir, strlen($app_root));             // '' atau '/pages'
$web_dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
define('BASE_URL', substr($web_dir, 0, strlen($web_dir) - strlen($sub_folder)));
define('APP_ROOT', $app_root);
define('APP_NAME', 'ARSIPRO');

// ---------------------------------------------------------------------
// Fungsi bantu umum
// ---------------------------------------------------------------------

// Mencegah XSS: setiap data yang ditampilkan ke HTML harus lewat e()
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Membuat alamat lengkap, contoh: url('pages/dokumen.php')
function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect($path)
{
    header('Location: ' . url($path));
    exit;
}

// Pesan singkat yang muncul sekali setelah redirect (berhasil / gagal)
function set_flash($jenis, $pesan)
{
    $_SESSION['flash'] = ['jenis' => $jenis, 'pesan' => $pesan];
}

function ambil_flash()
{
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

// Format tanggal Indonesia sederhana: 2026-03-05 -> 05 Mar 2026
function tgl($tanggal, $dengan_jam = false)
{
    if (!$tanggal) return '-';
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tanggal);
    $hasil = date('d', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
    return $dengan_jam ? $hasil . ' ' . date('H:i', $t) : $hasil;
}

// Badge warna untuk status
function badge($status)
{
    $warna = [
        'Disetujui' => 'hijau', 'Selesai' => 'hijau', 'Aktif' => 'hijau',
        'Menunggu' => 'kuning', 'Proses' => 'kuning', 'Berlangsung' => 'kuning', 'Persiapan' => 'kuning', 'Revisi' => 'kuning',
        'Ditolak' => 'merah', 'Belum' => 'merah', 'Mayor' => 'merah', 'Nonaktif' => 'merah',
        'Minor' => 'kuning', 'Observasi' => 'abu',
    ];
    $kelas = isset($warna[$status]) ? $warna[$status] : 'abu';
    return '<span class="badge badge-' . $kelas . '">' . e($status) . '</span>';
}

// ---------------------------------------------------------------------
// CSRF token: mencegah form dikirim dari situs lain
// ---------------------------------------------------------------------
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function cek_csrf()
{
    if (!isset($_POST['csrf']) || !hash_equals(csrf_token(), $_POST['csrf'])) {
        halaman_error('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------------------------------------------------------------------
// Login dan hak akses
// Peran pengguna diambil dari tabel pengguna_peran saat login
// dan disimpan di $_SESSION['peran'] (array nama peran).
// ---------------------------------------------------------------------
function sudah_login()
{
    return isset($_SESSION['id_pengguna']);
}

function wajib_login()
{
    if (!sudah_login()) {
        redirect('login.php');
    }
}

// punya_peran('Kaprodi', 'GPM') -> true jika pengguna punya salah satunya.
// Admin Prodi selalu dianggap punya akses.
function punya_peran(...$daftar_peran)
{
    $milik = isset($_SESSION['peran']) ? $_SESSION['peran'] : [];
    if (in_array('Admin Prodi', $milik)) return true;
    foreach ($daftar_peran as $p) {
        if (in_array($p, $milik)) return true;
    }
    return false;
}

function wajib_peran(...$daftar_peran)
{
    wajib_login();
    if (!punya_peran(...$daftar_peran)) {
        halaman_error('Anda tidak memiliki hak akses ke halaman ini.', 403);
    }
}

// Menyimpan jejak aktivitas ke tabel log_aktivitas
function catat_log($aksi, $id_dokumen = null)
{
    global $pdo;
    if (!sudah_login()) return;
    $sql = "INSERT INTO log_aktivitas (id_pengguna, id_dokumen, aksi, waktu, alamat_ip)
            VALUES (?, ?, ?, NOW(), ?)";
    $pdo->prepare($sql)->execute([
        $_SESSION['id_pengguna'], $id_dokumen, mb_substr($aksi, 0, 100),
        isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
    ]);
}

// Halaman error sederhana
function halaman_error($pesan, $kode = 400)
{
    http_response_code($kode);
    $judul_halaman = 'Terjadi kesalahan';
    $menu_aktif = '';
    if (sudah_login()) {
        include __DIR__ . '/header.php';
        echo '<div class="card"><h2>Tidak dapat diproses</h2><p>' . e($pesan) . '</p>'
           . '<p><a class="btn" href="javascript:history.back()">Kembali</a></p></div>';
        include __DIR__ . '/footer.php';
    } else {
        echo '<p>' . e($pesan) . '</p>';
    }
    exit;
}

// Mengambil daftar pilihan <select> dalam bentuk [id => label]
function opsi($sql, $params = [])
{
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $hasil = [];
    foreach ($st->fetchAll(PDO::FETCH_NUM) as $b) {
        $hasil[$b[0]] = $b[1];
    }
    return $hasil;
}

// Mencetak <option> untuk <select>
function cetak_opsi($daftar, $terpilih = null, $teks_kosong = null)
{
    $html = $teks_kosong !== null ? '<option value="">' . e($teks_kosong) . '</option>' : '';
    foreach ($daftar as $id => $label) {
        $sel = ((string) $id === (string) $terpilih) ? ' selected' : '';
        $html .= '<option value="' . e($id) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html;
}

// Status persetujuan TERAKHIR sebuah dokumen.
// Dokumen tanpa riwayat persetujuan dianggap "Menunggu".
// Dipakai sebagai potongan SQL di beberapa halaman.
define('SQL_STATUS_TERAKHIR', "COALESCE((
    SELECT pd.status FROM persetujuan_dokumen pd
    WHERE pd.id_dokumen = d.id_dokumen
    ORDER BY pd.tanggal DESC, pd.id_persetujuan DESC LIMIT 1
), 'Menunggu')");

// ---------------------------------------------------------------------
// Fungsi bantu tabel: URL query, pengurutan (sorting), dan halaman (pagination)
// ---------------------------------------------------------------------

// Membuat query string baru dengan mempertahankan parameter GET yang ada
function url_query($ubah = [])
{
    $params = $_GET;
    foreach ($ubah as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return $params ? '?' . http_build_query($params) : '?';
}

// Membaca parameter urut & arah berdasarkan whitelist kolom agar aman dari SQL injection
function baca_urut($peta_kolom, $default_key, $default_arah = 'DESC')
{
    $key = $_GET['urut'] ?? $default_key;
    if (!isset($peta_kolom[$key])) {
        $key = $default_key;
    }
    $arah_req = strtoupper($_GET['arah'] ?? $default_arah);
    $arah = in_array($arah_req, ['ASC', 'DESC'], true) ? $arah_req : $default_arah;
    return [
        'key'      => $key,
        'sql'      => $peta_kolom[$key],
        'arah'     => $arah,
        'order_by' => $peta_kolom[$key] . ' ' . $arah,
        'kustom'   => isset($_GET['urut']) && isset($peta_kolom[$_GET['urut']]),
    ];
}

// Mencetak header kolom <th> yang bisa diklik untuk mengurutkan
function th_urut($label, $key, $urut_aktif, $kelas = '')
{
    $sedang_aktif = ($urut_aktif['key'] === $key);
    $arah_baru = ($sedang_aktif && $urut_aktif['arah'] === 'ASC') ? 'DESC' : 'ASC';
    $ikon = $sedang_aktif ? ($urut_aktif['arah'] === 'ASC' ? '▲' : '▼') : '↕';
    $href = e(url_query(['urut' => $key, 'arah' => $arah_baru, 'hal' => 1]));
    $cls_th = $kelas ? ' class="' . e($kelas) . '"' : '';
    $cls_a = 'th-urut' . ($sedang_aktif ? ' aktif' : '');
    return "<th{$cls_th}><a class=\"{$cls_a}\" href=\"{$href}\">" . e($label) . " <span class=\"urut-ikon\">{$ikon}</span></a></th>";
}

// Menghitung informasi halaman (pagination) dari total baris data
function baca_halaman($total_data, $default_per_hal = 10)
{
    $opsi_per_hal = [10, 25, 50];
    $per_hal = (int) ($_GET['per_hal'] ?? $default_per_hal);
    if (!in_array($per_hal, $opsi_per_hal, true)) {
        $per_hal = $default_per_hal;
    }
    $total_data = max(0, (int) $total_data);
    $total_hal = max(1, (int) ceil($total_data / $per_hal));
    $hal = max(1, min($total_hal, (int) ($_GET['hal'] ?? 1)));
    $offset = ($hal - 1) * $per_hal;
    return [
        'hal'        => $hal,
        'per_hal'    => $per_hal,
        'total_data' => $total_data,
        'total_hal'  => $total_hal,
        'offset'     => $offset,
    ];
}

// Menampilkan bilah informasi jumlah data, pilihan per halaman, dan tombol navigasi halaman
function render_pagination($pg)
{
    $total = $pg['total_data'];
    $dari  = $total ? ($pg['offset'] + 1) : 0;
    $sampai = min($total, $pg['offset'] + $pg['per_hal']);

    echo '<div class="pagination-bar">';
    echo '<div class="pagination-info">Menampilkan <strong>' . $dari . '–' . $sampai . '</strong> dari <strong>' . $total . '</strong> data</div>';

    echo '<div class="pagination-kontrol">';
    // Pilihan jumlah baris per halaman
    echo '<label class="per-hal-label">Baris: <select class="per-hal-select" onchange="window.location.href=this.value">';
    foreach ([10, 25, 50] as $n) {
        $sel = ($pg['per_hal'] === $n) ? ' selected' : '';
        echo '<option value="' . e(url_query(['per_hal' => $n, 'hal' => 1])) . '"' . $sel . '>' . $n . '</option>';
    }
    echo '</select></label>';

    if ($pg['total_hal'] > 1) {
        echo '<nav class="pagination-nav" aria-label="Navigasi halaman">';
        $hal = $pg['hal'];
        $total_hal = $pg['total_hal'];

        if ($hal > 1) {
            echo '<a class="page-btn" href="' . e(url_query(['hal' => $hal - 1])) . '" title="Sebelumnya">‹</a>';
        } else {
            echo '<span class="page-btn nonaktif">‹</span>';
        }

        // Tampilkan maksimal 5 nomor di sekitar halaman aktif
        $mulai = max(1, $hal - 2);
        $akhir = min($total_hal, $hal + 2);
        if ($mulai > 1) {
            echo '<a class="page-btn" href="' . e(url_query(['hal' => 1])) . '">1</a>';
            if ($mulai > 2) echo '<span class="page-dots">…</span>';
        }
        for ($i = $mulai; $i <= $akhir; $i++) {
            if ($i === $hal) {
                echo '<span class="page-btn aktif">' . $i . '</span>';
            } else {
                echo '<a class="page-btn" href="' . e(url_query(['hal' => $i])) . '">' . $i . '</a>';
            }
        }
        if ($akhir < $total_hal) {
            if ($akhir < $total_hal - 1) echo '<span class="page-dots">…</span>';
            echo '<a class="page-btn" href="' . e(url_query(['hal' => $total_hal])) . '">' . $total_hal . '</a>';
        }

        if ($hal < $total_hal) {
            echo '<a class="page-btn" href="' . e(url_query(['hal' => $hal + 1])) . '" title="Berikutnya">›</a>';
        } else {
            echo '<span class="page-btn nonaktif">›</span>';
        }
        echo '</nav>';
    }
    echo '</div></div>';
}
