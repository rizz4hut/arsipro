<?php
// =====================================================================
// includes/master_config.php
// Daftar tabel yang dikelola halaman CRUD umum (pages/master.php).
//
// Kenapa pakai konfigurasi? Tabel-tabel ini strukturnya sederhana
// (satu tabel, tanpa relasi many-to-many), sehingga pola CRUD-nya sama.
// Daripada menulis 21 file yang isinya mirip, cukup tulis SATU halaman
// CRUD lalu jelaskan kolom tiap tabel di sini.
//
// Keamanan: nama tabel dan nama kolom HANYA diambil dari array ini,
// tidak pernah dari input pengguna. Nilai data tetap lewat prepared statement.
//
// Keterangan kunci:
//   judul    : judul halaman
//   pk       : primary key;  pk_auto: true jika AUTO_INCREMENT
//   urut     : ORDER BY
//   menu     : menu sidebar yang disorot
//   tulis    : peran yang boleh tambah/ubah/hapus (Admin Prodi selalu boleh)
//   filter   : kolom select yang muncul sebagai filter di atas tabel
//   kolom    : daftar kolom => [label, tipe, wajib, ...]
//              tipe: text, textarea, number, year, date, enum, select, bool
//   tampil   : kolom yang muncul di tabel daftar
//   tautan   : tombol tambahan per baris (halaman relasi)
// =====================================================================

$OPSI_KRITERIA  = "SELECT id_kriteria, CONCAT('K', no_kriteria, ' · ', nama_kriteria) FROM kriteria_akreditasi ORDER BY no_kriteria";
$OPSI_UNIT      = "SELECT id_unit, nama_unit FROM unit_kerja ORDER BY nama_unit";
$OPSI_PRODI     = "SELECT id_prodi, nama_prodi FROM program_studi ORDER BY id_prodi";
$OPSI_MITRA     = "SELECT id_mitra, nama_mitra FROM mitra ORDER BY nama_mitra";
$OPSI_STANDAR   = "SELECT id_standar, CONCAT(kode_standar, ' · ', nama_standar) FROM standar_spmi ORDER BY kode_standar";
$OPSI_SIKLUS    = "SELECT s.id_siklus, CONCAT(p.nama_prodi, ' · ', s.lembaga, ' ', s.tahun_pengajuan) FROM siklus_akreditasi s JOIN program_studi p ON p.id_prodi = s.id_prodi ORDER BY s.tahun_pengajuan DESC";
$OPSI_AUDITOR   = "SELECT p.id_pengguna, p.username FROM pengguna p JOIN pengguna_peran pp ON pp.id_pengguna = p.id_pengguna JOIN peran r ON r.id_peran = pp.id_peran WHERE r.nama_peran = 'Auditor' ORDER BY p.username";
$OPSI_AUDIT     = "SELECT a.id_audit, CONCAT(a.periode, ' · ', s.kode_standar, ' · ', s.nama_standar) FROM audit_mutu_internal a JOIN standar_spmi s ON s.id_standar = a.id_standar ORDER BY a.periode DESC, s.kode_standar";
$OPSI_TEMUAN    = "SELECT t.id_temuan, CONCAT('#', t.id_temuan, ' · ', a.periode, ' · ', LEFT(t.uraian, 60)) FROM temuan_audit t JOIN audit_mutu_internal a ON a.id_audit = t.id_audit ORDER BY t.id_temuan DESC";
$OPSI_PENELITIAN = "SELECT id_penelitian, CONCAT(tahun, ' · ', LEFT(judul, 70)) FROM penelitian ORDER BY tahun DESC, judul";

$MASTER = [

    // ------------------------- AKREDITASI & MUTU -------------------------
    'kriteria_akreditasi' => [
        'judul' => 'Kriteria Akreditasi', 'pk' => 'id_kriteria', 'pk_auto' => true, 'urut' => 'no_kriteria',
        'menu' => 'm_kriteria_akreditasi', 'tulis' => ['GPM', 'Kaprodi'],
        'kolom' => [
            'no_kriteria'   => ['label' => 'No. kriteria', 'tipe' => 'number', 'wajib' => true],
            'nama_kriteria' => ['label' => 'Nama kriteria', 'tipe' => 'text', 'wajib' => true, 'maks' => 150],
        ],
        'catatan' => 'Mengacu pada 9 kriteria IAPSK 3.0 LAMDIK (instrumen akreditasi prodi kependidikan).',
    ],
    'indikator_akreditasi' => [
        'judul' => 'Indikator Akreditasi', 'pk' => 'id_indikator', 'pk_auto' => true, 'urut' => 'id_kriteria, kode_indikator',
        'menu' => 'm_indikator_akreditasi', 'tulis' => ['GPM', 'Kaprodi'], 'filter' => 'id_kriteria',
        'kolom' => [
            'id_kriteria'    => ['label' => 'Kriteria', 'tipe' => 'select', 'sql' => $OPSI_KRITERIA, 'wajib' => true],
            'kode_indikator' => ['label' => 'Kode', 'tipe' => 'text', 'wajib' => true, 'maks' => 20],
            'uraian'         => ['label' => 'Uraian', 'tipe' => 'textarea', 'wajib' => true],
            'jenis_data'     => ['label' => 'Jenis data', 'tipe' => 'enum', 'nilai' => ['Kualitatif', 'Kuantitatif']],
        ],
        'tampil' => ['id_kriteria', 'kode_indikator', 'uraian', 'jenis_data'],
        'catatan' => 'Kode indikator bersifat internal, bukan kode elemen resmi instrumen.',
    ],
    'standar_spmi' => [
        'judul' => 'Standar SPMI', 'pk' => 'id_standar', 'pk_auto' => true, 'urut' => 'kode_standar',
        'menu' => 'm_standar_spmi', 'tulis' => ['GPM', 'Kaprodi'],
        'kolom' => [
            'kode_standar'     => ['label' => 'Kode', 'tipe' => 'text', 'wajib' => true, 'maks' => 20],
            'nama_standar'     => ['label' => 'Nama standar', 'tipe' => 'text', 'wajib' => true, 'maks' => 150],
            'id_unit'          => ['label' => 'Unit penetap', 'tipe' => 'select', 'sql' => $OPSI_UNIT, 'wajib' => true],
            'tahun_ditetapkan' => ['label' => 'Tahun ditetapkan', 'tipe' => 'year'],
        ],
    ],
    'siklus_akreditasi' => [
        'judul' => 'Siklus Akreditasi', 'pk' => 'id_siklus', 'pk_auto' => true, 'urut' => 'tahun_pengajuan DESC',
        'menu' => 'm_siklus_akreditasi', 'tulis' => ['GPM', 'Kaprodi'],
        'kolom' => [
            'id_prodi'        => ['label' => 'Program studi', 'tipe' => 'select', 'sql' => $OPSI_PRODI, 'wajib' => true],
            'lembaga'         => ['label' => 'Lembaga', 'tipe' => 'text', 'wajib' => true, 'maks' => 50],
            'tahun_pengajuan' => ['label' => 'Tahun pengajuan', 'tipe' => 'year', 'wajib' => true],
            'status'          => ['label' => 'Status', 'tipe' => 'enum', 'nilai' => ['Persiapan', 'Diajukan', 'Asesmen', 'Selesai'], 'wajib' => true],
            'peringkat'       => ['label' => 'Peringkat', 'tipe' => 'text', 'maks' => 30],
        ],
        'catatan' => 'Sistem hanya mencatat siklus. Peringkat diisi dari keputusan lembaga akreditasi, tidak dihitung oleh sistem.',
    ],
    'audit_mutu_internal' => [
        'judul' => 'Audit Mutu Internal', 'pk' => 'id_audit', 'pk_auto' => true, 'urut' => 'periode DESC, id_standar',
        'menu' => 'm_audit_mutu_internal', 'tulis' => ['Auditor', 'GPM'], 'filter' => 'id_standar',
        'kolom' => [
            'periode'       => ['label' => 'Periode', 'tipe' => 'text', 'wajib' => true, 'maks' => 20],
            'id_standar'    => ['label' => 'Standar', 'tipe' => 'select', 'sql' => $OPSI_STANDAR, 'wajib' => true],
            'id_siklus'     => ['label' => 'Siklus akreditasi', 'tipe' => 'select', 'sql' => $OPSI_SIKLUS, 'wajib' => true],
            'id_pengguna'   => ['label' => 'Auditor', 'tipe' => 'select', 'sql' => $OPSI_AUDITOR, 'wajib' => true],
            'tanggal_audit' => ['label' => 'Tanggal audit', 'tipe' => 'date', 'wajib' => true],
            'status'        => ['label' => 'Status', 'tipe' => 'enum', 'nilai' => ['Direncanakan', 'Berlangsung', 'Selesai'], 'wajib' => true],
        ],
        'tampil' => ['periode', 'id_standar', 'id_pengguna', 'tanggal_audit', 'status'],
        'tautan' => [['label' => 'Temuan', 'url' => 'pages/master.php?t=temuan_audit&f=']],
    ],
    'temuan_audit' => [
        'judul' => 'Temuan Audit', 'pk' => 'id_temuan', 'pk_auto' => true, 'urut' => 'id_temuan DESC',
        'menu' => 'm_temuan_audit', 'tulis' => ['Auditor', 'GPM'], 'filter' => 'id_audit',
        'kolom' => [
            'id_audit' => ['label' => 'Audit', 'tipe' => 'select', 'sql' => $OPSI_AUDIT, 'wajib' => true],
            'uraian'   => ['label' => 'Uraian temuan', 'tipe' => 'textarea', 'wajib' => true],
            'kategori' => ['label' => 'Kategori', 'tipe' => 'text', 'maks' => 50],
            'tingkat'  => ['label' => 'Tingkat', 'tipe' => 'enum', 'nilai' => ['Mayor', 'Minor', 'Observasi'], 'wajib' => true],
        ],
        'tautan' => [['label' => 'Tindak lanjut', 'url' => 'pages/master.php?t=tindak_lanjut&f=']],
    ],
    'tindak_lanjut' => [
        'judul' => 'Tindak Lanjut Temuan', 'pk' => 'id_tindak_lanjut', 'pk_auto' => true, 'urut' => 'tenggat',
        'menu' => 'm_tindak_lanjut', 'tulis' => ['GPM', 'Kaprodi', 'Auditor'], 'filter' => 'id_temuan',
        'kolom' => [
            'id_temuan' => ['label' => 'Temuan', 'tipe' => 'select', 'sql' => $OPSI_TEMUAN, 'wajib' => true],
            'rencana'   => ['label' => 'Rencana tindak lanjut', 'tipe' => 'textarea', 'wajib' => true],
            'tenggat'   => ['label' => 'Tenggat', 'tipe' => 'date', 'wajib' => true],
            'status'    => ['label' => 'Status', 'tipe' => 'enum', 'nilai' => ['Belum', 'Proses', 'Selesai'], 'wajib' => true],
        ],
    ],

    // ------------------------------ TRIDHARMA ------------------------------
    'penelitian' => [
        'judul' => 'Penelitian', 'pk' => 'id_penelitian', 'pk_auto' => true, 'urut' => 'tahun DESC, judul',
        'menu' => 'm_penelitian', 'tulis' => ['Dosen', 'Kaprodi', 'Tendik'],
        'kolom' => [
            'judul'       => ['label' => 'Judul', 'tipe' => 'text', 'wajib' => true, 'maks' => 200],
            'id_prodi'    => ['label' => 'Program studi', 'tipe' => 'select', 'sql' => $OPSI_PRODI, 'wajib' => true],
            'tahun'       => ['label' => 'Tahun', 'tipe' => 'year', 'wajib' => true],
            'sumber_dana' => ['label' => 'Sumber dana', 'tipe' => 'text', 'maks' => 100],
        ],
        'tautan' => [['label' => 'Anggota', 'url' => 'pages/penelitian_anggota.php?id='],
                     ['label' => 'Luaran', 'url' => 'pages/master.php?t=luaran_capaian&f=']],
    ],
    'pengabdian_masyarakat' => [
        'judul' => 'Pengabdian kepada Masyarakat', 'pk' => 'id_pkm', 'pk_auto' => true, 'urut' => 'tahun DESC, judul',
        'menu' => 'm_pengabdian_masyarakat', 'tulis' => ['Dosen', 'Kaprodi', 'Tendik'],
        'kolom' => [
            'judul'    => ['label' => 'Judul', 'tipe' => 'text', 'wajib' => true, 'maks' => 200],
            'id_prodi' => ['label' => 'Program studi', 'tipe' => 'select', 'sql' => $OPSI_PRODI, 'wajib' => true],
            'tahun'    => ['label' => 'Tahun', 'tipe' => 'year', 'wajib' => true],
            'lokasi'   => ['label' => 'Lokasi', 'tipe' => 'text', 'maks' => 100],
        ],
    ],
    'luaran_capaian' => [
        'judul' => 'Luaran Capaian Penelitian', 'pk' => 'id_luaran', 'pk_auto' => true, 'urut' => 'tahun DESC',
        'menu' => 'm_luaran_capaian', 'tulis' => ['Dosen', 'Kaprodi', 'Tendik'], 'filter' => 'id_penelitian',
        'kolom' => [
            'id_penelitian' => ['label' => 'Penelitian', 'tipe' => 'select', 'sql' => $OPSI_PENELITIAN, 'wajib' => true],
            'judul'         => ['label' => 'Judul luaran', 'tipe' => 'text', 'wajib' => true, 'maks' => 200],
            'jenis_luaran'  => ['label' => 'Jenis luaran', 'tipe' => 'enum', 'wajib' => true,
                                'nilai' => ['Artikel jurnal nasional', 'Artikel jurnal internasional', 'Prosiding seminar', 'Hak cipta', 'Buku ajar', 'Prototipe aplikasi']],
            'tahun'         => ['label' => 'Tahun', 'tipe' => 'year', 'wajib' => true],
        ],
    ],
    'kerja_sama' => [
        'judul' => 'Kerja Sama', 'pk' => 'id_kerjasama', 'pk_auto' => true, 'urut' => 'tanggal_mulai DESC',
        'menu' => 'm_kerja_sama', 'tulis' => ['Kaprodi', 'Tendik'], 'filter' => 'id_mitra',
        'kolom' => [
            'judul'            => ['label' => 'Judul kerja sama', 'tipe' => 'text', 'wajib' => true, 'maks' => 200],
            'id_mitra'         => ['label' => 'Mitra', 'tipe' => 'select', 'sql' => $OPSI_MITRA, 'wajib' => true],
            'id_unit'          => ['label' => 'Unit pelaksana', 'tipe' => 'select', 'sql' => $OPSI_UNIT, 'wajib' => true],
            'tanggal_mulai'    => ['label' => 'Mulai', 'tipe' => 'date', 'wajib' => true],
            'tanggal_berakhir' => ['label' => 'Berakhir', 'tipe' => 'date'],
            'tingkat'          => ['label' => 'Tingkat', 'tipe' => 'enum', 'nilai' => ['Lokal', 'Nasional', 'Internasional'], 'wajib' => true],
        ],
    ],

    // ---------------------------- DATA MASTER ----------------------------
    'dosen' => [
        'judul' => 'Dosen', 'pk' => 'nidn', 'pk_auto' => false, 'urut' => 'nama',
        'menu' => 'm_dosen', 'tulis' => [], 'filter' => 'id_prodi',
        'kolom' => [
            'nidn'               => ['label' => 'NIDN', 'tipe' => 'text', 'wajib' => true, 'maks' => 15],
            'nama'               => ['label' => 'Nama', 'tipe' => 'text', 'wajib' => true, 'maks' => 100],
            'id_prodi'           => ['label' => 'Program studi', 'tipe' => 'select', 'sql' => $OPSI_PRODI, 'wajib' => true],
            'jabatan_fungsional' => ['label' => 'Jabatan fungsional', 'tipe' => 'enum', 'nilai' => ['Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Guru Besar']],
            'email'              => ['label' => 'Email', 'tipe' => 'text', 'maks' => 100],
        ],
    ],
    'mahasiswa' => [
        'judul' => 'Mahasiswa', 'pk' => 'nim', 'pk_auto' => false, 'urut' => 'angkatan DESC, nama',
        'menu' => 'm_mahasiswa', 'tulis' => ['Tendik'], 'filter' => 'id_prodi',
        'kolom' => [
            'nim'      => ['label' => 'NIM', 'tipe' => 'text', 'wajib' => true, 'maks' => 15],
            'nama'     => ['label' => 'Nama', 'tipe' => 'text', 'wajib' => true, 'maks' => 100],
            'id_prodi' => ['label' => 'Program studi', 'tipe' => 'select', 'sql' => $OPSI_PRODI, 'wajib' => true],
            'angkatan' => ['label' => 'Angkatan', 'tipe' => 'year', 'wajib' => true],
            'status'   => ['label' => 'Status', 'tipe' => 'enum', 'nilai' => ['Aktif', 'Cuti', 'Lulus', 'Nonaktif'], 'wajib' => true],
        ],
    ],

    // ------------------- DATA REFERENSI (lihat referensi.php) -------------------
    'unit_kerja' => [
        'judul' => 'Unit Kerja', 'pk' => 'id_unit', 'pk_auto' => true, 'urut' => 'id_unit', 'menu' => 'referensi', 'tulis' => [],
        'kolom' => [
            'nama_unit'  => ['label' => 'Nama unit', 'tipe' => 'text', 'wajib' => true, 'maks' => 100],
            'jenis_unit' => ['label' => 'Jenis unit', 'tipe' => 'text', 'wajib' => true, 'maks' => 50],
        ],
    ],
    'program_studi' => [
        'judul' => 'Program Studi', 'pk' => 'id_prodi', 'pk_auto' => true, 'urut' => 'id_prodi', 'menu' => 'referensi', 'tulis' => [],
        'kolom' => [
            'nama_prodi'        => ['label' => 'Nama prodi', 'tipe' => 'text', 'wajib' => true, 'maks' => 100],
            'id_unit'           => ['label' => 'Unit induk', 'tipe' => 'select', 'sql' => $OPSI_UNIT, 'wajib' => true],
            'jenjang'           => ['label' => 'Jenjang', 'tipe' => 'enum', 'nilai' => ['D3', 'D4', 'S1', 'S2', 'S3'], 'wajib' => true],
            'status_akreditasi' => ['label' => 'Status akreditasi', 'tipe' => 'text', 'maks' => 30],
        ],
    ],
    'peran' => [
        'judul' => 'Peran', 'pk' => 'id_peran', 'pk_auto' => true, 'urut' => 'id_peran', 'menu' => 'referensi', 'tulis' => [],
        'hanya_baca' => true,
        'kolom' => [
            'nama_peran' => ['label' => 'Nama peran', 'tipe' => 'text', 'wajib' => true, 'maks' => 50],
            'deskripsi'  => ['label' => 'Deskripsi', 'tipe' => 'textarea'],
        ],
        'tampil' => ['nama_peran', 'deskripsi'],
        'catatan' => 'Nama peran dipakai langsung oleh kode hak akses, sehingga dikunci (hanya baca). Pemberian peran ke pengguna dilakukan di menu Pengguna & Peran.',
    ],
    'tahap_ppepp' => [
        'judul' => 'Tahap PPEPP', 'pk' => 'id_tahap', 'pk_auto' => true, 'urut' => 'urutan', 'menu' => 'referensi', 'tulis' => [],
        'kolom' => [
            'urutan'     => ['label' => 'Urutan', 'tipe' => 'number', 'wajib' => true],
            'nama_tahap' => ['label' => 'Nama tahap', 'tipe' => 'text', 'wajib' => true, 'maks' => 30],
        ],
    ],
    'jenis_kegiatan' => [
        'judul' => 'Jenis Kegiatan', 'pk' => 'id_jenis_kegiatan', 'pk_auto' => true, 'urut' => 'nama_jenis', 'menu' => 'referensi', 'tulis' => [],
        'kolom' => ['nama_jenis' => ['label' => 'Nama jenis', 'tipe' => 'text', 'wajib' => true, 'maks' => 50]],
    ],
    'jenis_dokumen' => [
        'judul' => 'Jenis Dokumen', 'pk' => 'id_jenis_dok', 'pk_auto' => true, 'urut' => 'nama_jenis', 'menu' => 'referensi', 'tulis' => [],
        'kolom' => ['nama_jenis' => ['label' => 'Nama jenis', 'tipe' => 'text', 'wajib' => true, 'maks' => 50]],
    ],
    'tag' => [
        'judul' => 'Tag Dokumen', 'pk' => 'id_tag', 'pk_auto' => true, 'urut' => 'nama_tag', 'menu' => 'referensi', 'tulis' => ['Tendik', 'GPM'],
        'kolom' => ['nama_tag' => ['label' => 'Nama tag', 'tipe' => 'text', 'wajib' => true, 'maks' => 50]],
    ],
    'mitra' => [
        'judul' => 'Mitra', 'pk' => 'id_mitra', 'pk_auto' => true, 'urut' => 'nama_mitra', 'menu' => 'referensi', 'tulis' => ['Kaprodi', 'Tendik'],
        'kolom' => [
            'nama_mitra'  => ['label' => 'Nama mitra', 'tipe' => 'text', 'wajib' => true, 'maks' => 150],
            'jenis_mitra' => ['label' => 'Jenis mitra', 'tipe' => 'text', 'wajib' => true, 'maks' => 50],
            'alamat'      => ['label' => 'Alamat', 'tipe' => 'textarea'],
        ],
        'tampil' => ['nama_mitra', 'jenis_mitra', 'alamat'],
    ],
];
