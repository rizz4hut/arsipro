<?php
// =====================================================================
// pages/dashboard.php
// Ringkasan arsip. Semua angka diambil dari database (bukan angka statis).
// =====================================================================
require_once __DIR__ . '/../includes/init.php';
wajib_login();

// --- Kartu statistik (COUNT) ---
$total_dokumen  = $pdo->query("SELECT COUNT(*) FROM dokumen")->fetchColumn();
$total_kegiatan = $pdo->query("SELECT COUNT(*) FROM kegiatan")->fetchColumn();
$menunggu       = $pdo->query("SELECT COUNT(*) FROM dokumen d
                               WHERE " . SQL_STATUS_TERAKHIR . " IN ('Menunggu','Revisi')")->fetchColumn();
$tl_terbuka     = $pdo->query("SELECT COUNT(*) FROM tindak_lanjut WHERE status <> 'Selesai'")->fetchColumn();

// --- Jumlah dokumen per status persetujuan terakhir (GROUP BY) ---
$per_status = $pdo->query("SELECT status, COUNT(*) AS jumlah FROM (
                              SELECT " . SQL_STATUS_TERAKHIR . " AS status FROM dokumen d
                           ) s GROUP BY status ORDER BY jumlah DESC")->fetchAll();

// --- Kelengkapan bukti per kriteria (LEFT JOIN + COUNT DISTINCT) ---
// Menyertakan id_kriteria agar klik pada grafik bisa membuka filter dokumen terkait.
$per_kriteria = $pdo->query("
    SELECT k.id_kriteria, k.no_kriteria, k.nama_kriteria,
           COUNT(DISTINCT i.id_indikator)  AS jumlah_indikator,
           COUNT(DISTINCT kd.id_indikator) AS indikator_terisi,
           COUNT(DISTINCT kd.id_dokumen)   AS jumlah_dokumen
    FROM kriteria_akreditasi k
    LEFT JOIN indikator_akreditasi i ON i.id_kriteria  = k.id_kriteria
    LEFT JOIN klasifikasi_dokumen kd ON kd.id_indikator = i.id_indikator
    GROUP BY k.id_kriteria, k.no_kriteria, k.nama_kriteria
    ORDER BY k.no_kriteria")->fetchAll();

// --- Distribusi dokumen per tahap PPEPP ---
// Menyertakan id_tahap agar klik pada grafik membuka filter tahap PPEPP.
$per_tahap = $pdo->query("
    SELECT t.id_tahap, t.nama_tahap, COUNT(DISTINCT kd.id_dokumen) AS jumlah
    FROM tahap_ppepp t
    LEFT JOIN klasifikasi_dokumen kd ON kd.id_tahap = t.id_tahap
    GROUP BY t.id_tahap, t.nama_tahap, t.urutan
    ORDER BY t.urutan")->fetchAll();

// --- Siapkan data JSON untuk Chart.js ---
$data_kriteria = [];
foreach ($per_kriteria as $k) {
    $persen = $k['jumlah_indikator'] ? round(100 * $k['indikator_terisi'] / $k['jumlah_indikator'], 1) : 0;
    $data_kriteria[] = [
        'id'        => (int) $k['id_kriteria'],
        'label'     => 'K' . $k['no_kriteria'],
        'nama'      => $k['nama_kriteria'],
        'persen'    => $persen,
        'terisi'    => (int) $k['indikator_terisi'],
        'indikator' => (int) $k['jumlah_indikator'],
        'dokumen'   => (int) $k['jumlah_dokumen'],
    ];
}

$data_tahap = [];
foreach ($per_tahap as $t) {
    $data_tahap[] = [
        'id'     => (int) $t['id_tahap'],
        'label'  => $t['nama_tahap'],
        'jumlah' => (int) $t['jumlah'],
    ];
}

$data_status = [];
foreach ($per_status as $s) {
    $data_status[] = [
        'label'  => $s['status'],
        'jumlah' => (int) $s['jumlah'],
    ];
}

// --- 6 dokumen terbaru ---
$terbaru = $pdo->query("
    SELECT d.id_dokumen, d.judul, jd.nama_jenis, " . SQL_STATUS_TERAKHIR . " AS status,
           (SELECT MAX(v.tanggal_unggah) FROM versi_dokumen v WHERE v.id_dokumen = d.id_dokumen) AS terakhir_unggah
    FROM dokumen d
    JOIN jenis_dokumen jd ON jd.id_jenis_dok = d.id_jenis_dok
    ORDER BY terakhir_unggah DESC, d.id_dokumen DESC
    LIMIT 6")->fetchAll();

$judul_halaman = 'Dashboard';
$menu_aktif = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<p class="teks-redup">Selamat datang, <?= e($_SESSION['nama_tampil']) ?>. Ringkasan pengelolaan arsip Program Studi Pendidikan Ilmu Komputer.</p>

<div class="grid-statistik">
    <div class="stat"><span class="stat-label">Total dokumen</span><span class="stat-angka"><?= $total_dokumen ?></span></div>
    <div class="stat"><span class="stat-label">Total kegiatan</span><span class="stat-angka"><?= $total_kegiatan ?></span></div>
    <div class="stat stat-aksen"><span class="stat-label">Menunggu persetujuan / revisi</span><span class="stat-angka"><?= $menunggu ?></span></div>
    <div class="stat"><span class="stat-label">Tindak lanjut audit terbuka</span><span class="stat-angka"><?= $tl_terbuka ?></span></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-kepala">
            <div>
                <h2>Ketersediaan bukti per kriteria</h2>
                <p class="teks-kecil teks-redup">Persentase indikator yang sudah memiliki minimal satu dokumen. Klik batang grafik untuk melihat dokumen.</p>
            </div>
            <a href="<?= url('pages/laporan.php?r=1') ?>">Lihat laporan</a>
        </div>
        <div class="chart-box chart-box-tinggi">
            <canvas id="chartKriteria"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-kepala">
            <div>
                <h2>Dokumen per tahap PPEPP</h2>
                <p class="teks-kecil teks-redup">Sebaran dokumen pada tiap tahap siklus mutu. Klik batang grafik untuk melihat dokumen.</p>
            </div>
            <a href="<?= url('pages/laporan.php?r=2') ?>">Lihat laporan</a>
        </div>
        <div class="chart-box chart-box-tinggi">
            <canvas id="chartPpepp"></canvas>
        </div>
    </div>
</div>

<div class="grid-dashboard-bawah">
    <div class="card">
        <div class="card-kepala">
            <div>
                <h2>Status persetujuan dokumen</h2>
                <p class="teks-kecil teks-redup">Klik bagian grafik untuk memfilter daftar dokumen.</p>
            </div>
        </div>
        <div class="chart-box chart-box-donat">
            <canvas id="chartStatus"></canvas>
        </div>
        <div class="chip-baris mt">
            <?php foreach ($per_status as $s): ?>
                <a class="chip chip-tautan" href="<?= url('pages/dokumen.php?status=' . urlencode($s['status'])) ?>">
                    <?= badge($s['status']) ?> <strong><?= $s['jumlah'] ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-kepala">
            <h2>Dokumen terbaru</h2>
            <a href="<?= url('pages/dokumen.php') ?>">Semua dokumen</a>
        </div>
        <div class="tabel-wrap">
            <table class="tabel">
                <thead><tr><th>Judul</th><th>Jenis</th><th>Unggahan terakhir</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($terbaru as $d): ?>
                    <tr>
                        <td><a href="<?= url('pages/dokumen_detail.php?id=' . $d['id_dokumen']) ?>"><?= e($d['judul']) ?></a></td>
                        <td><?= e($d['nama_jenis']) ?></td>
                        <td><?= tgl($d['terakhir_unggah'], true) ?></td>
                        <td><?= badge($d['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js lokal (tanpa internet) -->
<script src="<?= url('assets/js/chart.umd.min.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    var baseDokumen = <?= json_encode(url('pages/dokumen.php')) ?>;
    var dataKriteria = <?= json_encode($data_kriteria) ?>;
    var dataTahap = <?= json_encode($data_tahap) ?>;
    var dataStatus = <?= json_encode($data_status) ?>;

    // Pengaturan font bawaan agar sesuai tema ARSIPRO
    Chart.defaults.font.family = "'Inter', 'Segoe UI', Arial, sans-serif";
    Chart.defaults.color = '#26343B';

    // Ubah kursor menjadi pointer saat mengarah ke elemen grafik yang bisa diklik
    function kursorPointer(event, elements) {
        event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
    }

    // 1. Grafik Ketersediaan Bukti per Kriteria (Horizontal Bar)
    var elKriteria = document.getElementById('chartKriteria');
    if (elKriteria && dataKriteria.length) {
        new Chart(elKriteria, {
            type: 'bar',
            data: {
                labels: dataKriteria.map(function (item) { return item.label; }),
                datasets: [{
                    label: 'Indikator terisi (%)',
                    data: dataKriteria.map(function (item) { return item.persen; }),
                    backgroundColor: '#246B68',
                    hoverBackgroundColor: '#173B4D',
                    borderRadius: 6,
                    barThickness: 18
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                onHover: kursorPointer,
                onClick: function (event, elements) {
                    if (!elements.length) return;
                    var item = dataKriteria[elements[0].index];
                    window.location.href = baseDokumen + '?kriteria=' + encodeURIComponent(item.id);
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: function (items) {
                                var item = dataKriteria[items[0].dataIndex];
                                return item.label + ' · ' + item.nama;
                            },
                            label: function (ctx) {
                                var item = dataKriteria[ctx.dataIndex];
                                return ' ' + item.persen + '% (' + item.terisi + '/' + item.indikator + ' indikator) · ' + item.dokumen + ' dokumen';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        min: 0,
                        max: 100,
                        ticks: { callback: function (v) { return v + '%'; } },
                        grid: { color: '#EFF1ED' }
                    },
                    y: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // 2. Grafik Dokumen per Tahap PPEPP (Bar)
    var elPpepp = document.getElementById('chartPpepp');
    if (elPpepp && dataTahap.length) {
        new Chart(elPpepp, {
            type: 'bar',
            data: {
                labels: dataTahap.map(function (item) { return item.label; }),
                datasets: [{
                    label: 'Jumlah dokumen',
                    data: dataTahap.map(function (item) { return item.jumlah; }),
                    backgroundColor: ['#173B4D', '#246B68', '#79A99A', '#D6A45C', '#1B5452'],
                    hoverBackgroundColor: '#112E3C',
                    borderRadius: 6,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                onHover: kursorPointer,
                onClick: function (event, elements) {
                    if (!elements.length) return;
                    var item = dataTahap[elements[0].index];
                    window.location.href = baseDokumen + '?tahap=' + encodeURIComponent(item.id);
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ' ' + ctx.parsed.y + ' dokumen (klik untuk buka daftar)';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#EFF1ED' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // 3. Grafik Status Persetujuan Dokumen (Doughnut)
    var elStatus = document.getElementById('chartStatus');
    if (elStatus && dataStatus.length) {
        var warnaStatus = {
            'Disetujui': '#246B68',
            'Menunggu': '#D6A45C',
            'Revisi': '#E08E45',
            'Ditolak': '#B4483C'
        };
        new Chart(elStatus, {
            type: 'doughnut',
            data: {
                labels: dataStatus.map(function (item) { return item.label; }),
                datasets: [{
                    data: dataStatus.map(function (item) { return item.jumlah; }),
                    backgroundColor: dataStatus.map(function (item) { return warnaStatus[item.label] || '#718087'; }),
                    borderColor: '#FFFFFF',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                onHover: kursorPointer,
                onClick: function (event, elements) {
                    if (!elements.length) return;
                    var item = dataStatus[elements[0].index];
                    window.location.href = baseDokumen + '?status=' + encodeURIComponent(item.label);
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 14 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ' ' + ctx.label + ': ' + ctx.parsed + ' dokumen';
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
