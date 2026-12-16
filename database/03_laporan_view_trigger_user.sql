-- =====================================================================
-- 03_laporan_view_trigger_user.sql
-- Jalankan SETELAH 01_struktur_tabel.sql dan 02_data_dummy.sql.
-- Berisi: 4 laporan JOIN + agregat, 1 view, 2 trigger, user MySQL khusus.
-- =====================================================================
USE arsip_digital_prodi;


-- =====================================================================
-- A. LAPORAN (JOIN + FUNGSI AGREGAT)  -- ketentuan no. 7
-- =====================================================================

-- LAPORAN 1: Rekap kelengkapan bukti per 9 kriteria
-- "Indikator terisi" = indikator yang sudah punya minimal 1 dokumen.
-- Catatan ruang lingkup: ini hanya menghitung KETERSEDIAAN bukti,
-- BUKAN menilai apakah indikator sudah memenuhi standar akreditasi.
-- LEFT JOIN dipakai supaya kriteria/indikator yang belum punya dokumen
-- tetap muncul dengan angka 0.
SELECT
  k.no_kriteria,
  k.nama_kriteria,
  COUNT(DISTINCT i.id_indikator)  AS jumlah_indikator,
  COUNT(DISTINCT kd.id_indikator) AS indikator_terisi,
  COUNT(DISTINCT kd.id_dokumen)   AS jumlah_dokumen,
  ROUND(100 * COUNT(DISTINCT kd.id_indikator)
            / NULLIF(COUNT(DISTINCT i.id_indikator), 0), 1) AS persen_terisi
FROM kriteria_akreditasi k
LEFT JOIN indikator_akreditasi i ON i.id_kriteria  = k.id_kriteria
LEFT JOIN klasifikasi_dokumen kd ON kd.id_indikator = i.id_indikator
GROUP BY k.id_kriteria, k.no_kriteria, k.nama_kriteria
ORDER BY k.no_kriteria;


-- LAPORAN 2: Distribusi dokumen per tahap PPEPP dan jenis dokumen
SELECT
  t.urutan,
  t.nama_tahap,
  jd.nama_jenis                 AS jenis_dokumen,
  COUNT(DISTINCT d.id_dokumen)  AS jumlah_dokumen
FROM tahap_ppepp t
JOIN klasifikasi_dokumen kd ON kd.id_tahap     = t.id_tahap
JOIN dokumen d              ON d.id_dokumen    = kd.id_dokumen
JOIN jenis_dokumen jd       ON jd.id_jenis_dok = d.id_jenis_dok
GROUP BY t.id_tahap, t.urutan, t.nama_tahap, jd.nama_jenis
ORDER BY t.urutan, jd.nama_jenis;


-- LAPORAN 3: Rekap keaktifan dosen dalam kegiatan dan penelitian
-- PERHATIAN: kegiatan dan penelitian dihitung di SUBQUERY terpisah.
-- Kalau keduanya di-JOIN langsung ke dosen lalu di-COUNT, angkanya akan
-- berlipat (dosen dengan 3 kegiatan x 2 penelitian = 6 baris).
SELECT
  d.nidn,
  d.nama,
  COALESCE(k.jml_kegiatan,   0) AS jumlah_kegiatan,
  COALESCE(p.jml_penelitian, 0) AS jumlah_penelitian,
  COALESCE(k.jml_kegiatan, 0) + COALESCE(p.jml_penelitian, 0) AS total_aktivitas
FROM dosen d
LEFT JOIN (
  SELECT dk.nidn, COUNT(*) AS jml_kegiatan
  FROM dosen_kegiatan dk
  JOIN kegiatan kg ON kg.id_kegiatan = dk.id_kegiatan
  GROUP BY dk.nidn
) k ON k.nidn = d.nidn
LEFT JOIN (
  SELECT ap.nidn, COUNT(*) AS jml_penelitian
  FROM anggota_penelitian ap
  JOIN penelitian pn ON pn.id_penelitian = ap.id_penelitian
  GROUP BY ap.nidn
) p ON p.nidn = d.nidn
ORDER BY total_aktivitas DESC, d.nama;


-- LAPORAN 4: Monitoring audit mutu internal dan status tindak lanjut
-- SUM(kondisi) di MySQL menghitung berapa baris yang kondisinya benar.
SELECT
  a.periode,
  s.kode_standar,
  s.nama_standar,
  COUNT(DISTINCT tm.id_temuan)                         AS jumlah_temuan,
  COUNT(DISTINCT CASE WHEN tm.tingkat = 'Mayor' THEN tm.id_temuan END) AS temuan_mayor,
  COUNT(DISTINCT CASE WHEN tm.tingkat = 'Minor' THEN tm.id_temuan END) AS temuan_minor,
  COALESCE(SUM(tl.status = 'Selesai'), 0)              AS tl_selesai,
  COALESCE(SUM(tl.status <> 'Selesai'), 0)             AS tl_belum_selesai,
  COALESCE(SUM(tl.status <> 'Selesai' AND tl.tenggat < CURDATE()), 0) AS tl_lewat_tenggat
FROM audit_mutu_internal a
JOIN standar_spmi s       ON s.id_standar = a.id_standar
LEFT JOIN temuan_audit tm ON tm.id_audit  = a.id_audit
LEFT JOIN tindak_lanjut tl ON tl.id_temuan = tm.id_temuan
GROUP BY a.id_audit, a.periode, s.kode_standar, s.nama_standar
ORDER BY a.periode, s.kode_standar;


-- =====================================================================
-- B. VIEW  -- ketentuan no. 9 (nilai tambah)
-- Laporan 1 disimpan sebagai view supaya website cukup memanggil:
--     SELECT * FROM v_rekap_kriteria;
-- =====================================================================
CREATE OR REPLACE VIEW v_rekap_kriteria AS
SELECT
  k.no_kriteria,
  k.nama_kriteria,
  COUNT(DISTINCT i.id_indikator)  AS jumlah_indikator,
  COUNT(DISTINCT kd.id_indikator) AS indikator_terisi,
  COUNT(DISTINCT kd.id_dokumen)   AS jumlah_dokumen,
  ROUND(100 * COUNT(DISTINCT kd.id_indikator)
            / NULLIF(COUNT(DISTINCT i.id_indikator), 0), 1) AS persen_terisi
FROM kriteria_akreditasi k
LEFT JOIN indikator_akreditasi i ON i.id_kriteria  = k.id_kriteria
LEFT JOIN klasifikasi_dokumen kd ON kd.id_indikator = i.id_indikator
GROUP BY k.id_kriteria, k.no_kriteria, k.nama_kriteria;


-- =====================================================================
-- C. TRIGGER  -- ketentuan no. 9 (nilai tambah)
-- Setiap dokumen ditambah atau diubah, log_aktivitas terisi otomatis.
-- (Tidak dibuat trigger DELETE: log merujuk id_dokumen, sehingga
--  baris log untuk dokumen yang sudah terhapus akan bertentangan dengan FK.)
-- =====================================================================
DROP TRIGGER IF EXISTS trg_dokumen_insert;
DROP TRIGGER IF EXISTS trg_dokumen_update;

DELIMITER $$

CREATE TRIGGER trg_dokumen_insert
AFTER INSERT ON dokumen
FOR EACH ROW
BEGIN
  INSERT INTO log_aktivitas (id_pengguna, id_dokumen, aksi, waktu, alamat_ip)
  VALUES (COALESCE(@id_pengguna_login, NEW.id_pengguna), NEW.id_dokumen, 'Tambah dokumen', NOW(), @ip_login);
END$$

CREATE TRIGGER trg_dokumen_update
AFTER UPDATE ON dokumen
FOR EACH ROW
BEGIN
  INSERT INTO log_aktivitas (id_pengguna, id_dokumen, aksi, waktu, alamat_ip)
  VALUES (COALESCE(@id_pengguna_login, NEW.id_pengguna), NEW.id_dokumen, 'Ubah metadata dokumen', NOW(), @ip_login);
END$$

DELIMITER ;


-- =====================================================================
-- D. USER MYSQL KHUSUS APLIKASI  -- ketentuan no. 8
-- Website memakai user ini, BUKAN root. Hak aksesnya hanya CRUD.
-- Ganti password sebelum dipakai.
-- =====================================================================
CREATE USER IF NOT EXISTS 'user_arsip_prodi'@'localhost'
  IDENTIFIED BY 'GantiPassword2026!';

GRANT SELECT, INSERT, UPDATE, DELETE
  ON arsip_digital_prodi.*
  TO 'user_arsip_prodi'@'localhost';

FLUSH PRIVILEGES;

-- Cek hak akses:
-- SHOW GRANTS FOR 'user_arsip_prodi'@'localhost';
