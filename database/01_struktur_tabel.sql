-- =====================================================================
-- 01_struktur_tabel.sql
-- Sistem Manajemen Arsip Digital Kegiatan dan Dokumen Program Studi
-- 34 tabel (27 entitas + 7 relasi many-to-many), MySQL / MariaDB
--
-- URUTAN PENTING: tabel yang DIRUJUK (induk) dibuat lebih dulu,
-- baru tabel yang MERUJUK (anak). Kalau urutannya terbalik,
-- MySQL akan error karena FOREIGN KEY menunjuk ke tabel yang belum ada.
--
-- Cara pakai: phpMyAdmin > Import > pilih file ini > Go
-- =====================================================================

DROP DATABASE IF EXISTS arsip_digital_prodi;
CREATE DATABASE arsip_digital_prodi
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE arsip_digital_prodi;


-- =====================================================================
-- LAPIS 1: DATA MASTER ORGANISASI (tidak bergantung / hanya ke sesama master)
-- =====================================================================

-- 1. unit_kerja  (tidak punya FK, jadi dibuat paling awal)
CREATE TABLE unit_kerja (
  id_unit     INT AUTO_INCREMENT PRIMARY KEY,
  nama_unit   VARCHAR(100) NOT NULL,
  jenis_unit  VARCHAR(50)  NOT NULL
) ENGINE=InnoDB;

-- 2. program_studi  (relasi 1:N  unit_kerja -> program_studi)
CREATE TABLE program_studi (
  id_prodi          INT AUTO_INCREMENT PRIMARY KEY,
  id_unit           INT NOT NULL,
  nama_prodi        VARCHAR(100) NOT NULL,
  jenjang           ENUM('D3','D4','S1','S2','S3') NOT NULL,
  status_akreditasi VARCHAR(30),
  FOREIGN KEY (id_unit) REFERENCES unit_kerja(id_unit)
) ENGINE=InnoDB;

-- 3. peran
CREATE TABLE peran (
  id_peran    INT AUTO_INCREMENT PRIMARY KEY,
  nama_peran  VARCHAR(50) NOT NULL UNIQUE,
  deskripsi   TEXT
) ENGINE=InnoDB;

-- 4. dosen  (relasi 1:N  program_studi -> dosen)
CREATE TABLE dosen (
  nidn               VARCHAR(15) PRIMARY KEY,
  id_prodi           INT NOT NULL,
  nama               VARCHAR(100) NOT NULL,
  jabatan_fungsional VARCHAR(50),
  email              VARCHAR(100) UNIQUE,
  FOREIGN KEY (id_prodi) REFERENCES program_studi(id_prodi)
) ENGINE=InnoDB;

-- 5. mahasiswa  (relasi 1:N  program_studi -> mahasiswa)
CREATE TABLE mahasiswa (
  nim       VARCHAR(15) PRIMARY KEY,
  id_prodi  INT NOT NULL,
  nama      VARCHAR(100) NOT NULL,
  angkatan  YEAR NOT NULL,
  status    ENUM('Aktif','Cuti','Lulus','Nonaktif') NOT NULL DEFAULT 'Aktif',
  FOREIGN KEY (id_prodi) REFERENCES program_studi(id_prodi)
) ENGINE=InnoDB;

-- 6. pengguna  (relasi 1:1  pengguna -> dosen)
--    nidn boleh NULL (admin/tendik/auditor bukan dosen),
--    tapi UNIQUE supaya satu dosen hanya punya satu akun  => inilah 1:1
CREATE TABLE pengguna (
  id_pengguna   INT AUTO_INCREMENT PRIMARY KEY,
  nidn          VARCHAR(15) NULL UNIQUE,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  status_aktif  BOOLEAN NOT NULL DEFAULT TRUE,
  FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;


-- =====================================================================
-- LAPIS 2: ACUAN MUTU & AKREDITASI
-- =====================================================================

-- 7. kriteria_akreditasi  (9 baris: Kriteria 1 s.d. 9)
CREATE TABLE kriteria_akreditasi (
  id_kriteria   INT AUTO_INCREMENT PRIMARY KEY,
  no_kriteria   INT NOT NULL UNIQUE,
  nama_kriteria VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

-- 8. indikator_akreditasi  (relasi 1:N  kriteria -> indikator)
CREATE TABLE indikator_akreditasi (
  id_indikator   INT AUTO_INCREMENT PRIMARY KEY,
  id_kriteria    INT NOT NULL,
  kode_indikator VARCHAR(20) NOT NULL UNIQUE,
  uraian         TEXT NOT NULL,
  jenis_data     VARCHAR(30),
  FOREIGN KEY (id_kriteria) REFERENCES kriteria_akreditasi(id_kriteria)
) ENGINE=InnoDB;

-- 9. tahap_ppepp  (5 baris: Penetapan, Pelaksanaan, Evaluasi, Pengendalian, Peningkatan)
CREATE TABLE tahap_ppepp (
  id_tahap   INT AUTO_INCREMENT PRIMARY KEY,
  nama_tahap VARCHAR(30) NOT NULL UNIQUE,
  urutan     INT NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 10. standar_spmi  (relasi 1:N  unit_kerja -> standar_spmi)
CREATE TABLE standar_spmi (
  id_standar       INT AUTO_INCREMENT PRIMARY KEY,
  id_unit          INT NOT NULL,
  kode_standar     VARCHAR(20) NOT NULL UNIQUE,
  nama_standar     VARCHAR(150) NOT NULL,
  tahun_ditetapkan YEAR,
  FOREIGN KEY (id_unit) REFERENCES unit_kerja(id_unit)
) ENGINE=InnoDB;

-- 11. siklus_akreditasi  (relasi 1:N  program_studi -> siklus_akreditasi)
CREATE TABLE siklus_akreditasi (
  id_siklus        INT AUTO_INCREMENT PRIMARY KEY,
  id_prodi         INT NOT NULL,
  lembaga          VARCHAR(50) NOT NULL,
  tahun_pengajuan  YEAR NOT NULL,
  status           ENUM('Persiapan','Diajukan','Asesmen','Selesai') NOT NULL DEFAULT 'Persiapan',
  peringkat        VARCHAR(30),
  FOREIGN KEY (id_prodi) REFERENCES program_studi(id_prodi)
) ENGINE=InnoDB;


-- =====================================================================
-- LAPIS 3: MASTER REFERENSI KECIL
-- =====================================================================

-- 12. jenis_kegiatan
CREATE TABLE jenis_kegiatan (
  id_jenis_kegiatan INT AUTO_INCREMENT PRIMARY KEY,
  nama_jenis        VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 13. jenis_dokumen  (SK, SOP, MoU, Laporan, Notulen, ...)
CREATE TABLE jenis_dokumen (
  id_jenis_dok INT AUTO_INCREMENT PRIMARY KEY,
  nama_jenis   VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 14. tag
CREATE TABLE tag (
  id_tag   INT AUTO_INCREMENT PRIMARY KEY,
  nama_tag VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 15. mitra
CREATE TABLE mitra (
  id_mitra    INT AUTO_INCREMENT PRIMARY KEY,
  nama_mitra  VARCHAR(150) NOT NULL,
  jenis_mitra VARCHAR(50)  NOT NULL,
  alamat      TEXT
) ENGINE=InnoDB;


-- =====================================================================
-- LAPIS 4: TRANSAKSI (data yang terus bertambah)
-- =====================================================================

-- 16. kegiatan  (1:N dari jenis_kegiatan dan dari program_studi)
CREATE TABLE kegiatan (
  id_kegiatan       INT AUTO_INCREMENT PRIMARY KEY,
  id_jenis_kegiatan INT NOT NULL,
  id_prodi          INT NOT NULL,
  nama_kegiatan     VARCHAR(150) NOT NULL,
  tanggal           DATE NOT NULL,
  tempat            VARCHAR(100),
  deskripsi         TEXT,
  FOREIGN KEY (id_jenis_kegiatan) REFERENCES jenis_kegiatan(id_jenis_kegiatan),
  FOREIGN KEY (id_prodi)          REFERENCES program_studi(id_prodi)
) ENGINE=InnoDB;

-- 17. dokumen  (hanya METADATA; isi file disimpan di folder, lokasinya di versi_dokumen)
CREATE TABLE dokumen (
  id_dokumen    INT AUTO_INCREMENT PRIMARY KEY,
  id_jenis_dok  INT NOT NULL,
  id_pengguna   INT NOT NULL,          -- pengunggah
  judul         VARCHAR(200) NOT NULL,
  nomor_dokumen VARCHAR(50) UNIQUE,
  tahun         YEAR NOT NULL,
  deskripsi     TEXT,
  FOREIGN KEY (id_jenis_dok) REFERENCES jenis_dokumen(id_jenis_dok),
  FOREIGN KEY (id_pengguna)  REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

-- 18. versi_dokumen  (ENTITAS LEMAH: PK gabungan id_dokumen + no_versi)
--     Kalau dokumen dihapus, semua versinya ikut terhapus (CASCADE)
CREATE TABLE versi_dokumen (
  id_dokumen     INT NOT NULL,
  no_versi       INT NOT NULL,
  file_path      VARCHAR(255) NOT NULL,
  ukuran         BIGINT,
  tanggal_unggah DATETIME NOT NULL,
  checksum       VARCHAR(64),
  PRIMARY KEY (id_dokumen, no_versi),
  FOREIGN KEY (id_dokumen) REFERENCES dokumen(id_dokumen) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 19. persetujuan_dokumen
CREATE TABLE persetujuan_dokumen (
  id_persetujuan INT AUTO_INCREMENT PRIMARY KEY,
  id_dokumen     INT NOT NULL,
  id_pengguna    INT NOT NULL,         -- penyetuju (Kaprodi/GPM)
  status         ENUM('Menunggu','Disetujui','Ditolak','Revisi') NOT NULL,
  catatan        TEXT,
  tanggal        DATETIME NOT NULL,
  FOREIGN KEY (id_dokumen)  REFERENCES dokumen(id_dokumen) ON DELETE CASCADE,
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

-- 20. log_aktivitas  (id_dokumen boleh NULL: misalnya aktivitas login)
CREATE TABLE log_aktivitas (
  id_log      INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  id_dokumen  INT NULL,
  aksi        VARCHAR(100) NOT NULL,
  waktu       DATETIME NOT NULL,
  alamat_ip   VARCHAR(45),
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna),
  FOREIGN KEY (id_dokumen)  REFERENCES dokumen(id_dokumen) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 21. audit_mutu_internal  (merujuk standar, siklus, dan pengguna sebagai auditor)
CREATE TABLE audit_mutu_internal (
  id_audit      INT AUTO_INCREMENT PRIMARY KEY,
  id_standar    INT NOT NULL,
  id_siklus     INT NOT NULL,
  id_pengguna   INT NOT NULL,          -- auditor
  periode       VARCHAR(20) NOT NULL,
  tanggal_audit DATE NOT NULL,
  status        ENUM('Direncanakan','Berlangsung','Selesai') NOT NULL DEFAULT 'Direncanakan',
  FOREIGN KEY (id_standar)  REFERENCES standar_spmi(id_standar),
  FOREIGN KEY (id_siklus)   REFERENCES siklus_akreditasi(id_siklus),
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

-- 22. temuan_audit
CREATE TABLE temuan_audit (
  id_temuan INT AUTO_INCREMENT PRIMARY KEY,
  id_audit  INT NOT NULL,
  uraian    TEXT NOT NULL,
  kategori  VARCHAR(50),
  tingkat   ENUM('Mayor','Minor','Observasi') NOT NULL,
  FOREIGN KEY (id_audit) REFERENCES audit_mutu_internal(id_audit) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 23. tindak_lanjut
CREATE TABLE tindak_lanjut (
  id_tindak_lanjut INT AUTO_INCREMENT PRIMARY KEY,
  id_temuan        INT NOT NULL,
  rencana          TEXT NOT NULL,
  tenggat          DATE NOT NULL,
  status           ENUM('Belum','Proses','Selesai') NOT NULL DEFAULT 'Belum',
  FOREIGN KEY (id_temuan) REFERENCES temuan_audit(id_temuan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 24. kerja_sama  (1:N dari mitra dan dari unit_kerja)
CREATE TABLE kerja_sama (
  id_kerjasama     INT AUTO_INCREMENT PRIMARY KEY,
  id_mitra         INT NOT NULL,
  id_unit          INT NOT NULL,
  judul            VARCHAR(200) NOT NULL,
  tanggal_mulai    DATE NOT NULL,
  tanggal_berakhir DATE,
  tingkat          ENUM('Lokal','Nasional','Internasional') NOT NULL,
  FOREIGN KEY (id_mitra) REFERENCES mitra(id_mitra),
  FOREIGN KEY (id_unit)  REFERENCES unit_kerja(id_unit),
  CHECK (tanggal_berakhir IS NULL OR tanggal_berakhir >= tanggal_mulai)
) ENGINE=InnoDB;

-- 25. penelitian
CREATE TABLE penelitian (
  id_penelitian INT AUTO_INCREMENT PRIMARY KEY,
  id_prodi      INT NOT NULL,
  judul         VARCHAR(200) NOT NULL,
  tahun         YEAR NOT NULL,
  sumber_dana   VARCHAR(100),
  FOREIGN KEY (id_prodi) REFERENCES program_studi(id_prodi)
) ENGINE=InnoDB;

-- 26. pengabdian_masyarakat
CREATE TABLE pengabdian_masyarakat (
  id_pkm   INT AUTO_INCREMENT PRIMARY KEY,
  id_prodi INT NOT NULL,
  judul    VARCHAR(200) NOT NULL,
  tahun    YEAR NOT NULL,
  lokasi   VARCHAR(100),
  FOREIGN KEY (id_prodi) REFERENCES program_studi(id_prodi)
) ENGINE=InnoDB;

-- 27. luaran_capaian  (1:N penelitian -> luaran)
CREATE TABLE luaran_capaian (
  id_luaran     INT AUTO_INCREMENT PRIMARY KEY,
  id_penelitian INT NOT NULL,
  judul         VARCHAR(200) NOT NULL,
  jenis_luaran  VARCHAR(50) NOT NULL,
  tahun         YEAR NOT NULL,
  FOREIGN KEY (id_penelitian) REFERENCES penelitian(id_penelitian) ON DELETE CASCADE
) ENGINE=InnoDB;


-- =====================================================================
-- LAPIS 5: TABEL RELASI MANY-TO-MANY
-- Ciri khas: PRIMARY KEY gabungan dari dua (atau tiga) FOREIGN KEY.
-- Isinya hanya "pasangan ID" yang menghubungkan dua tabel.
-- =====================================================================

-- 28. pengguna_peran  (M:N  pengguna <-> peran)
CREATE TABLE pengguna_peran (
  id_pengguna INT NOT NULL,
  id_peran    INT NOT NULL,
  PRIMARY KEY (id_pengguna, id_peran),
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE,
  FOREIGN KEY (id_peran)    REFERENCES peran(id_peran)
) ENGINE=InnoDB;

-- 29. klasifikasi_dokumen  (TERNARY  dokumen <-> indikator <-> tahap PPEPP)
--     Inti sistem: satu dokumen bisa jadi bukti di banyak indikator / tahap
--     tanpa perlu diunggah ulang.
CREATE TABLE klasifikasi_dokumen (
  id_dokumen   INT NOT NULL,
  id_indikator INT NOT NULL,
  id_tahap     INT NOT NULL,
  PRIMARY KEY (id_dokumen, id_indikator, id_tahap),
  FOREIGN KEY (id_dokumen)   REFERENCES dokumen(id_dokumen) ON DELETE CASCADE,
  FOREIGN KEY (id_indikator) REFERENCES indikator_akreditasi(id_indikator),
  FOREIGN KEY (id_tahap)     REFERENCES tahap_ppepp(id_tahap)
) ENGINE=InnoDB;

-- 30. kegiatan_dokumen  (M:N  kegiatan <-> dokumen bukti)
CREATE TABLE kegiatan_dokumen (
  id_kegiatan INT NOT NULL,
  id_dokumen  INT NOT NULL,
  PRIMARY KEY (id_kegiatan, id_dokumen),
  FOREIGN KEY (id_kegiatan) REFERENCES kegiatan(id_kegiatan) ON DELETE CASCADE,
  FOREIGN KEY (id_dokumen)  REFERENCES dokumen(id_dokumen)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- 31. dokumen_tag  (M:N  dokumen <-> tag)
CREATE TABLE dokumen_tag (
  id_dokumen INT NOT NULL,
  id_tag     INT NOT NULL,
  PRIMARY KEY (id_dokumen, id_tag),
  FOREIGN KEY (id_dokumen) REFERENCES dokumen(id_dokumen) ON DELETE CASCADE,
  FOREIGN KEY (id_tag)     REFERENCES tag(id_tag)         ON DELETE CASCADE
) ENGINE=InnoDB;

-- 32. dosen_kegiatan  (M:N  dosen <-> kegiatan, punya atribut relasi peran_kegiatan)
CREATE TABLE dosen_kegiatan (
  nidn           VARCHAR(15) NOT NULL,
  id_kegiatan    INT NOT NULL,
  peran_kegiatan VARCHAR(50),
  PRIMARY KEY (nidn, id_kegiatan),
  FOREIGN KEY (nidn)        REFERENCES dosen(nidn),
  FOREIGN KEY (id_kegiatan) REFERENCES kegiatan(id_kegiatan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 33. mahasiswa_kegiatan  (M:N  mahasiswa <-> kegiatan)
CREATE TABLE mahasiswa_kegiatan (
  nim         VARCHAR(15) NOT NULL,
  id_kegiatan INT NOT NULL,
  PRIMARY KEY (nim, id_kegiatan),
  FOREIGN KEY (nim)         REFERENCES mahasiswa(nim),
  FOREIGN KEY (id_kegiatan) REFERENCES kegiatan(id_kegiatan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 34. anggota_penelitian  (M:N  dosen <-> penelitian, atribut posisi_peneliti)
CREATE TABLE anggota_penelitian (
  nidn            VARCHAR(15) NOT NULL,
  id_penelitian   INT NOT NULL,
  posisi_peneliti VARCHAR(30),
  PRIMARY KEY (nidn, id_penelitian),
  FOREIGN KEY (nidn)          REFERENCES dosen(nidn),
  FOREIGN KEY (id_penelitian) REFERENCES penelitian(id_penelitian) ON DELETE CASCADE
) ENGINE=InnoDB;
