-- =====================================================================
-- Laporan Berkelanjutan — SQL untuk hosting (Hostinger, MySQL 8 / MariaDB 10.4+)
-- Dibuat 14-12-2026 dari struktur database lokal.
--
-- AMAN: tabel dibuat dengan CREATE TABLE IF NOT EXISTS, kolom hanya ditambah
-- bila belum ada. Tidak ada DROP/DELETE/UPDATE — data tidak tersentuh,
-- boleh dijalankan berulang.
-- Cara: phpMyAdmin (hPanel > Databases > phpMyAdmin) > pilih database > tab SQL
--       > tempel seluruh isi file ini > Go. Lalu lihat hasil PEMERIKSAAN di bawah.
--
-- Isi:
--   1. Tabel laporanberkelanjutan  (Laporan Berkelanjutan, 47 kolom)
--   2. Tabel infobpr_kantor        (Jaringan Kantor: kantor cabang & kantor kas)
--   3. Kolom infobpr.tanpa_cabang, infobpr.tanpa_kas
--   4. Kolom tahunancover.cover_lb (pilihan cover Laporan Berkelanjutan)
--
-- Folder yang harus bisa ditulis di server (dibuat otomatis oleh aplikasi):
--   writable/uploads/laporanberkelanjutan/   (PDF lampiran)
--   writable/cache/laporanberkelanjutan/     (PDF hasil formulir)
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Laporan Berkelanjutan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `laporanberkelanjutan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `strategi` text DEFAULT NULL,
  `ekonomi` text DEFAULT NULL,
  `sosial` text DEFAULT NULL,
  `lingkungan` text DEFAULT NULL,
  `lingkungan_ket` text DEFAULT NULL,
  `visi` text DEFAULT NULL,
  `misi` text DEFAULT NULL,
  `nilai_budaya` text DEFAULT NULL,
  `kantor_cabang` smallint(5) unsigned DEFAULT NULL,
  `kantor_kas` smallint(5) unsigned DEFAULT NULL,
  `skala` text DEFAULT NULL,
  `karyawan_ket` text DEFAULT NULL,
  `kar_gender` text DEFAULT NULL,
  `kar_pendidikan` text DEFAULT NULL,
  `kar_status` text DEFAULT NULL,
  `saham` text DEFAULT NULL,
  `produk` mediumtext DEFAULT NULL,
  `asosiasi` text DEFAULT NULL,
  `perubahan` text DEFAULT NULL,
  `kebijakan` text DEFAULT NULL,
  `penerapan` text DEFAULT NULL,
  `target` mediumtext DEFAULT NULL,
  `tk_pengantar` text DEFAULT NULL,
  `tk_ketua` varchar(150) DEFAULT NULL,
  `tk_anggota` text DEFAULT NULL,
  `tk_tugas` text DEFAULT NULL,
  `kb_ket` text DEFAULT NULL,
  `kb_tabel` mediumtext DEFAULT NULL,
  `ke_keuangan` text DEFAULT NULL,
  `ke_rasio` text DEFAULT NULL,
  `ks_kinerja` mediumtext DEFAULT NULL,
  `ttd_tempat` varchar(100) DEFAULT NULL,
  `ttd_tanggal` date DEFAULT NULL,
  `ttd_dirut` varchar(150) DEFAULT NULL,
  `ttd_direktur` text DEFAULT NULL,
  `ttd_komut` varchar(150) DEFAULT NULL,
  `ttd_komisaris` text DEFAULT NULL,
  `lampiran_pdf` varchar(100) DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_laporanberkelanjutan_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
;

-- Bila tabel sudah ada dari versi lama (kurang dari 47 kolom), kolom yang belum ada ditambahkan:
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `visi` text DEFAULT NULL AFTER `lingkungan_ket`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'visi');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `misi` text DEFAULT NULL AFTER `visi`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'misi');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `nilai_budaya` text DEFAULT NULL AFTER `misi`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'nilai_budaya');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kantor_cabang` smallint(5) unsigned DEFAULT NULL AFTER `nilai_budaya`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'kantor_cabang');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kantor_kas` smallint(5) unsigned DEFAULT NULL AFTER `kantor_cabang`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'kantor_kas');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `skala` text DEFAULT NULL AFTER `kantor_kas`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'skala');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `karyawan_ket` text DEFAULT NULL AFTER `skala`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'karyawan_ket');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kar_gender` text DEFAULT NULL AFTER `karyawan_ket`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'kar_gender');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kar_pendidikan` text DEFAULT NULL AFTER `kar_gender`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'kar_pendidikan');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kar_status` text DEFAULT NULL AFTER `kar_pendidikan`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'kar_status');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `saham` text DEFAULT NULL AFTER `kar_status`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'saham');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `produk` mediumtext DEFAULT NULL AFTER `saham`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'produk');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `asosiasi` text DEFAULT NULL AFTER `produk`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'asosiasi');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `perubahan` text DEFAULT NULL AFTER `asosiasi`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'perubahan');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kebijakan` text DEFAULT NULL AFTER `perubahan`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'kebijakan');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `penerapan` text DEFAULT NULL AFTER `kebijakan`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'penerapan');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `target` mediumtext DEFAULT NULL AFTER `penerapan`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'target');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `tk_pengantar` text DEFAULT NULL AFTER `target`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'tk_pengantar');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `tk_ketua` varchar(150) DEFAULT NULL AFTER `tk_pengantar`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'tk_ketua');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `tk_anggota` text DEFAULT NULL AFTER `tk_ketua`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'tk_anggota');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `tk_tugas` text DEFAULT NULL AFTER `tk_anggota`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'tk_tugas');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kb_ket` text DEFAULT NULL AFTER `tk_tugas`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'kb_ket');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kb_tabel` mediumtext DEFAULT NULL AFTER `kb_ket`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'kb_tabel');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ke_keuangan` text DEFAULT NULL AFTER `kb_tabel`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ke_keuangan');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ke_rasio` text DEFAULT NULL AFTER `ke_keuangan`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ke_rasio');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ks_kinerja` mediumtext DEFAULT NULL AFTER `ke_rasio`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ks_kinerja');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ttd_tempat` varchar(100) DEFAULT NULL AFTER `ks_kinerja`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ttd_tempat');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ttd_tanggal` date DEFAULT NULL AFTER `ttd_tempat`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ttd_tanggal');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ttd_dirut` varchar(150) DEFAULT NULL AFTER `ttd_tanggal`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ttd_dirut');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ttd_direktur` text DEFAULT NULL AFTER `ttd_dirut`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ttd_direktur');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ttd_komut` varchar(150) DEFAULT NULL AFTER `ttd_direktur`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ttd_komut');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `ttd_komisaris` text DEFAULT NULL AFTER `ttd_komut`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'ttd_komisaris');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `laporanberkelanjutan` ADD COLUMN `lampiran_pdf` varchar(100) DEFAULT NULL AFTER `ttd_komisaris`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan' AND COLUMN_NAME = 'lampiran_pdf');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- ---------------------------------------------------------------------
-- 2. Jaringan Kantor (Informasi BPR) — dipakai Laporan Berkelanjutan bagian Profil
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `infobpr_kantor` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kodebpr` varchar(10) NOT NULL,
  `jenis` enum('cabang','kas') NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `alamat` varchar(250) NOT NULL,
  `telepon` varchar(50) NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_infobpr_kantor_bpr` (`kodebpr`,`jenis`,`urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
;

-- ---------------------------------------------------------------------
-- 3. Informasi BPR: centang "tidak memiliki kantor cabang / kantor kas"
-- ---------------------------------------------------------------------
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `infobpr` ADD COLUMN `tanpa_cabang` tinyint(1) NOT NULL DEFAULT 0 AFTER `updated_at`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'infobpr' AND COLUMN_NAME = 'tanpa_cabang');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `infobpr` ADD COLUMN `tanpa_kas` tinyint(1) NOT NULL DEFAULT 0 AFTER `tanpa_cabang`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'infobpr' AND COLUMN_NAME = 'tanpa_kas');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- ---------------------------------------------------------------------
-- 4. Pilihan cover — kolom cover_lb untuk cover Laporan Berkelanjutan
--    (tabel dibuat bila belum ada; bila sudah ada, kolom ditambahkan)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tahunancover` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `cover` varchar(120) NOT NULL,
  `cover_lb` varchar(120) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tahunancover_bpr_periode` (`kodebpr`,`periode_id`),
  KEY `idx_tahunancover_cover` (`kodebpr`,`cover`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `tahunancover` ADD COLUMN `cover_lb` varchar(120) DEFAULT NULL AFTER `cover`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tahunancover' AND COLUMN_NAME = 'cover_lb');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- =====================================================================
-- PEMERIKSAAN — hasil yang benar:
--   laporanberkelanjutan 47 | infobpr_kantor 9 | infobpr (tanpa_*) 2 | tahunancover (cover_lb) 1
-- =====================================================================
SELECT 'laporanberkelanjutan' AS tabel, COUNT(*) AS kolom FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporanberkelanjutan'
UNION ALL SELECT 'infobpr_kantor', COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'infobpr_kantor'
UNION ALL SELECT 'infobpr (tanpa_*)', COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'infobpr' AND COLUMN_NAME IN ('tanpa_cabang', 'tanpa_kas')
UNION ALL SELECT 'tahunancover (cover_lb)', COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tahunancover' AND COLUMN_NAME = 'cover_lb';
