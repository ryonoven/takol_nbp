-- =====================================================================
-- Database Laporan Tahunan BPR — untuk hosting (Hostinger, MySQL 8 / MariaDB 10.4+)
-- Dibuat 04-12-2026 09:01 dari struktur database lokal (33 tabel).
--
-- AMAN: hanya CREATE TABLE IF NOT EXISTS — tabel yang sudah ada TIDAK diubah/dihapus,
-- data tidak tersentuh, boleh dijalankan berulang.
-- Cara: phpMyAdmin (hPanel > Databases > phpMyAdmin) > pilih database > Import / SQL.
-- Setelah import, jalankan query PEMERIKSAAN di bagian paling bawah.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Periode laporan tahunan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `periode_tahunan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `kodebpr` varchar(10) NOT NULL,
  `tahun` year(4) DEFAULT NULL,
  `jenispelaporan` varchar(2) NOT NULL,
  `modalinti` bigint(20) NOT NULL,
  `totalaset` bigint(20) NOT NULL,
  `kantorcabang` int(11) NOT NULL,
  `atmdebit` enum('1','2') NOT NULL,
  `kategori` enum('R','K') NOT NULL DEFAULT 'R',
  `nomorsurat` varchar(30) NOT NULL,
  `jeniskoreksi` char(1) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `periode_transparansi_fk1` (`user_id`),
  KEY `periode_transparansi_fk2` (`kodebpr`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Kata Pengantar
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `katapengantar` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `isi` mediumtext DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_katapengantar_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Laporan Berkelanjutan (bukan RAKB / Realisasi RAKB) — ditambahkan 10-12-2026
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Bila tabel ini SUDAH dibuat dari versi sebelumnya (14 kolom), jalankan sekali:
-- ALTER TABLE `laporanberkelanjutan` ADD COLUMN `visi` text DEFAULT NULL AFTER `lingkungan_ket`, ADD COLUMN `misi` text DEFAULT NULL AFTER `visi`, ADD COLUMN `nilai_budaya` text DEFAULT NULL AFTER `misi`, ADD COLUMN `kantor_cabang` smallint(5) unsigned DEFAULT NULL AFTER `nilai_budaya`, ADD COLUMN `kantor_kas` smallint(5) unsigned DEFAULT NULL AFTER `kantor_cabang`, ADD COLUMN `skala` text DEFAULT NULL AFTER `kantor_kas`, ADD COLUMN `karyawan_ket` text DEFAULT NULL AFTER `skala`, ADD COLUMN `kar_gender` text DEFAULT NULL AFTER `karyawan_ket`, ADD COLUMN `kar_pendidikan` text DEFAULT NULL AFTER `kar_gender`, ADD COLUMN `kar_status` text DEFAULT NULL AFTER `kar_pendidikan`, ADD COLUMN `saham` text DEFAULT NULL AFTER `kar_status`, ADD COLUMN `produk` mediumtext DEFAULT NULL AFTER `saham`, ADD COLUMN `asosiasi` text DEFAULT NULL AFTER `produk`, ADD COLUMN `perubahan` text DEFAULT NULL AFTER `asosiasi`, ADD COLUMN `kebijakan` text DEFAULT NULL AFTER `perubahan`, ADD COLUMN `penerapan` text DEFAULT NULL AFTER `kebijakan`, ADD COLUMN `target` mediumtext DEFAULT NULL AFTER `penerapan`, ADD COLUMN `tk_pengantar` text DEFAULT NULL AFTER `target`, ADD COLUMN `tk_ketua` varchar(150) DEFAULT NULL AFTER `tk_pengantar`, ADD COLUMN `tk_anggota` text DEFAULT NULL AFTER `tk_ketua`, ADD COLUMN `tk_tugas` text DEFAULT NULL AFTER `tk_anggota`, ADD COLUMN `kb_ket` text DEFAULT NULL AFTER `tk_tugas`, ADD COLUMN `kb_tabel` mediumtext DEFAULT NULL AFTER `kb_ket`, ADD COLUMN `ke_keuangan` text DEFAULT NULL AFTER `kb_tabel`, ADD COLUMN `ke_rasio` text DEFAULT NULL AFTER `ke_keuangan`, ADD COLUMN `ks_kinerja` mediumtext DEFAULT NULL AFTER `ke_rasio`, ADD COLUMN `ttd_tempat` varchar(100) DEFAULT NULL AFTER `ks_kinerja`, ADD COLUMN `ttd_tanggal` date DEFAULT NULL AFTER `ttd_tempat`, ADD COLUMN `ttd_dirut` varchar(150) DEFAULT NULL AFTER `ttd_tanggal`, ADD COLUMN `ttd_direktur` text DEFAULT NULL AFTER `ttd_dirut`, ADD COLUMN `ttd_komut` varchar(150) DEFAULT NULL AFTER `ttd_direktur`, ADD COLUMN `ttd_komisaris` text DEFAULT NULL AFTER `ttd_komut`, ADD COLUMN `lampiran_pdf` varchar(100) DEFAULT NULL AFTER `ttd_komisaris`;
-- Bila tabel laporanberkelanjutan SUDAH dibuat dengan 24 kolom (versi Profil Perusahaan A-C), jalankan sekali:
-- ALTER TABLE `laporanberkelanjutan` ADD COLUMN `saham` text DEFAULT NULL AFTER `kar_status`, ADD COLUMN `produk` mediumtext DEFAULT NULL AFTER `saham`, ADD COLUMN `asosiasi` text DEFAULT NULL AFTER `produk`, ADD COLUMN `perubahan` text DEFAULT NULL AFTER `asosiasi`, ADD COLUMN `kebijakan` text DEFAULT NULL AFTER `perubahan`, ADD COLUMN `penerapan` text DEFAULT NULL AFTER `kebijakan`, ADD COLUMN `target` mediumtext DEFAULT NULL AFTER `penerapan`, ADD COLUMN `tk_pengantar` text DEFAULT NULL AFTER `target`, ADD COLUMN `tk_ketua` varchar(150) DEFAULT NULL AFTER `tk_pengantar`, ADD COLUMN `tk_anggota` text DEFAULT NULL AFTER `tk_ketua`, ADD COLUMN `tk_tugas` text DEFAULT NULL AFTER `tk_anggota`, ADD COLUMN `kb_ket` text DEFAULT NULL AFTER `tk_tugas`, ADD COLUMN `kb_tabel` mediumtext DEFAULT NULL AFTER `kb_ket`, ADD COLUMN `ke_keuangan` text DEFAULT NULL AFTER `kb_tabel`, ADD COLUMN `ke_rasio` text DEFAULT NULL AFTER `ke_keuangan`, ADD COLUMN `ks_kinerja` mediumtext DEFAULT NULL AFTER `ke_rasio`, ADD COLUMN `ttd_tempat` varchar(100) DEFAULT NULL AFTER `ks_kinerja`, ADD COLUMN `ttd_tanggal` date DEFAULT NULL AFTER `ttd_tempat`, ADD COLUMN `ttd_dirut` varchar(150) DEFAULT NULL AFTER `ttd_tanggal`, ADD COLUMN `ttd_direktur` text DEFAULT NULL AFTER `ttd_dirut`, ADD COLUMN `ttd_komut` varchar(150) DEFAULT NULL AFTER `ttd_direktur`, ADD COLUMN `ttd_komisaris` text DEFAULT NULL AFTER `ttd_komut`, ADD COLUMN `lampiran_pdf` varchar(100) DEFAULT NULL AFTER `ttd_komisaris`;
-- Bila SUDAH dibuat dengan 28 kolom (versi s.d. Profil Perusahaan F), jalankan sekali:
-- ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kebijakan` text DEFAULT NULL AFTER `perubahan`, ADD COLUMN `penerapan` text DEFAULT NULL AFTER `kebijakan`, ADD COLUMN `target` mediumtext DEFAULT NULL AFTER `penerapan`, ADD COLUMN `tk_pengantar` text DEFAULT NULL AFTER `target`, ADD COLUMN `tk_ketua` varchar(150) DEFAULT NULL AFTER `tk_pengantar`, ADD COLUMN `tk_anggota` text DEFAULT NULL AFTER `tk_ketua`, ADD COLUMN `tk_tugas` text DEFAULT NULL AFTER `tk_anggota`, ADD COLUMN `kb_ket` text DEFAULT NULL AFTER `tk_tugas`, ADD COLUMN `kb_tabel` mediumtext DEFAULT NULL AFTER `kb_ket`, ADD COLUMN `ke_keuangan` text DEFAULT NULL AFTER `kb_tabel`, ADD COLUMN `ke_rasio` text DEFAULT NULL AFTER `ke_keuangan`, ADD COLUMN `ks_kinerja` mediumtext DEFAULT NULL AFTER `ke_rasio`, ADD COLUMN `ttd_tempat` varchar(100) DEFAULT NULL AFTER `ks_kinerja`, ADD COLUMN `ttd_tanggal` date DEFAULT NULL AFTER `ttd_tempat`, ADD COLUMN `ttd_dirut` varchar(150) DEFAULT NULL AFTER `ttd_tanggal`, ADD COLUMN `ttd_direktur` text DEFAULT NULL AFTER `ttd_dirut`, ADD COLUMN `ttd_komut` varchar(150) DEFAULT NULL AFTER `ttd_direktur`, ADD COLUMN `ttd_komisaris` text DEFAULT NULL AFTER `ttd_komut`, ADD COLUMN `lampiran_pdf` varchar(100) DEFAULT NULL AFTER `ttd_komisaris`;
-- Bila SUDAH dibuat dengan 31 kolom (versi s.d. Penjelasan Direksi), jalankan sekali:
-- ALTER TABLE `laporanberkelanjutan` ADD COLUMN `tk_pengantar` text DEFAULT NULL AFTER `target`, ADD COLUMN `tk_ketua` varchar(150) DEFAULT NULL AFTER `tk_pengantar`, ADD COLUMN `tk_anggota` text DEFAULT NULL AFTER `tk_ketua`, ADD COLUMN `tk_tugas` text DEFAULT NULL AFTER `tk_anggota`, ADD COLUMN `kb_ket` text DEFAULT NULL AFTER `tk_tugas`, ADD COLUMN `kb_tabel` mediumtext DEFAULT NULL AFTER `kb_ket`, ADD COLUMN `ke_keuangan` text DEFAULT NULL AFTER `kb_tabel`, ADD COLUMN `ke_rasio` text DEFAULT NULL AFTER `ke_keuangan`, ADD COLUMN `ks_kinerja` mediumtext DEFAULT NULL AFTER `ke_rasio`, ADD COLUMN `ttd_tempat` varchar(100) DEFAULT NULL AFTER `ks_kinerja`, ADD COLUMN `ttd_tanggal` date DEFAULT NULL AFTER `ttd_tempat`, ADD COLUMN `ttd_dirut` varchar(150) DEFAULT NULL AFTER `ttd_tanggal`, ADD COLUMN `ttd_direktur` text DEFAULT NULL AFTER `ttd_dirut`, ADD COLUMN `ttd_komut` varchar(150) DEFAULT NULL AFTER `ttd_direktur`, ADD COLUMN `ttd_komisaris` text DEFAULT NULL AFTER `ttd_komut`, ADD COLUMN `lampiran_pdf` varchar(100) DEFAULT NULL AFTER `ttd_komisaris`;
-- Bila SUDAH dibuat dengan 35 kolom (versi s.d. Tata Kelola Keberlanjutan), jalankan sekali:
-- ALTER TABLE `laporanberkelanjutan` ADD COLUMN `kb_ket` text DEFAULT NULL AFTER `tk_tugas`, ADD COLUMN `kb_tabel` mediumtext DEFAULT NULL AFTER `kb_ket`, ADD COLUMN `ke_keuangan` text DEFAULT NULL AFTER `kb_tabel`, ADD COLUMN `ke_rasio` text DEFAULT NULL AFTER `ke_keuangan`, ADD COLUMN `ks_kinerja` mediumtext DEFAULT NULL AFTER `ke_rasio`, ADD COLUMN `ttd_tempat` varchar(100) DEFAULT NULL AFTER `ks_kinerja`, ADD COLUMN `ttd_tanggal` date DEFAULT NULL AFTER `ttd_tempat`, ADD COLUMN `ttd_dirut` varchar(150) DEFAULT NULL AFTER `ttd_tanggal`, ADD COLUMN `ttd_direktur` text DEFAULT NULL AFTER `ttd_dirut`, ADD COLUMN `ttd_komut` varchar(150) DEFAULT NULL AFTER `ttd_direktur`, ADD COLUMN `ttd_komisaris` text DEFAULT NULL AFTER `ttd_komut`, ADD COLUMN `lampiran_pdf` varchar(100) DEFAULT NULL AFTER `ttd_komisaris`;
-- Bila SUDAH dibuat dengan 46 kolom (versi s.d. Lembar Persetujuan), jalankan sekali:
-- ALTER TABLE `laporanberkelanjutan` ADD COLUMN `lampiran_pdf` varchar(100) DEFAULT NULL AFTER `ttd_komisaris`;

-- ---------------------------------------------------------------------
-- A.01.01 Data Direksi dan Dewan Komisaris
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `datapengurus` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `foto` varchar(60) DEFAULT NULL,
  `nama` varchar(150) NOT NULL,
  `alamat` varchar(500) DEFAULT NULL,
  `nik` varchar(25) DEFAULT NULL,
  `jabatan` varchar(150) NOT NULL,
  `tglmulai` date DEFAULT NULL,
  `tgljatuhtempo` date DEFAULT NULL,
  `nosk` varchar(150) DEFAULT NULL,
  `tglsk` date DEFAULT NULL,
  `pendidikan` varchar(150) DEFAULT NULL,
  `lembagapendidikan` varchar(255) DEFAULT NULL,
  `sertifikat` varchar(255) DEFAULT NULL,
  `tglsertifikat` date DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_datapengurus_bpr_periode` (`kodebpr`,`periode_id`,`urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.01.02 Data Pejabat Eksekutif
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `datapejabat` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `foto` varchar(60) DEFAULT NULL,
  `nama` varchar(150) NOT NULL,
  `alamat` varchar(500) DEFAULT NULL,
  `nik` varchar(25) DEFAULT NULL,
  `jabatan` varchar(150) NOT NULL,
  `tglmulai` date DEFAULT NULL,
  `nosurat` varchar(150) DEFAULT NULL,
  `tglsurat` date DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_datapejabat_bpr_periode` (`kodebpr`,`periode_id`,`urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.02.00 Kepemilikan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kepemilikan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `nama` varchar(255) NOT NULL,
  `alamat` varchar(500) DEFAULT NULL,
  `jenispemilik` varchar(30) NOT NULL,
  `statuspemegang` varchar(60) NOT NULL,
  `nominal` decimal(20,0) DEFAULT NULL,
  `persentase` decimal(7,4) DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_kepemilikan_bpr_periode` (`kodebpr`,`periode_id`,`urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.03.01 Riwayat Pendirian BPR
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `riwayatbpr` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(5) NOT NULL,
  `kodebpr` varchar(10) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `nomorakta` varchar(50) NOT NULL,
  `noanggaran` varchar(50) NOT NULL,
  `tglanggaran` date NOT NULL,
  `nopengesahan` varchar(50) NOT NULL,
  `tglpengesahan` date NOT NULL,
  `tgloperasi` date NOT NULL,
  `bidangusaha` varchar(2000) NOT NULL,
  `tempatkedudukan` varchar(2000) NOT NULL,
  `opinipublik` char(2) NOT NULL,
  `namaakuntan` varchar(2000) NOT NULL,
  `keterangan` varchar(2000) NOT NULL,
  `tglakta` date NOT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `accdir2` tinyint(1) NOT NULL DEFAULT 0,
  `accdir2_by` int(10) unsigned DEFAULT NULL,
  `accdir2_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_riwayatbpr_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.03.02 Ikhtisar Data Keuangan Penting
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ikhtisarkeuangan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `n4100000000` decimal(20,0) DEFAULT NULL,
  `n5100000000` decimal(20,0) DEFAULT NULL,
  `n4200000000` decimal(20,0) DEFAULT NULL,
  `n5200000000` decimal(20,0) DEFAULT NULL,
  `n3104040300` decimal(20,0) DEFAULT NULL,
  `n5300000000` decimal(20,0) DEFAULT NULL,
  `n3104040400` decimal(20,0) DEFAULT NULL,
  `tampilkanlain` tinyint(1) NOT NULL DEFAULT 0,
  `poslain` text DEFAULT NULL,
  `penjelasan` text DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ikhtisarkeuangan_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.03.03 Kualitas Aset Produktif dan Rasio Keuangan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kualitasaset` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `sb_l` decimal(20,0) DEFAULT NULL,
  `sb_dpk` decimal(20,0) DEFAULT NULL,
  `sb_kl` decimal(20,0) DEFAULT NULL,
  `sb_d` decimal(20,0) DEFAULT NULL,
  `sb_m` decimal(20,0) DEFAULT NULL,
  `pm_l` decimal(20,0) DEFAULT NULL,
  `pm_dpk` decimal(20,0) DEFAULT NULL,
  `pm_kl` decimal(20,0) DEFAULT NULL,
  `pm_d` decimal(20,0) DEFAULT NULL,
  `pm_m` decimal(20,0) DEFAULT NULL,
  `pbl_l` decimal(20,0) DEFAULT NULL,
  `pbl_dpk` decimal(20,0) DEFAULT NULL,
  `pbl_kl` decimal(20,0) DEFAULT NULL,
  `pbl_d` decimal(20,0) DEFAULT NULL,
  `pbl_m` decimal(20,0) DEFAULT NULL,
  `kbpr_l` decimal(20,0) DEFAULT NULL,
  `kbpr_dpk` decimal(20,0) DEFAULT NULL,
  `kbpr_kl` decimal(20,0) DEFAULT NULL,
  `kbpr_d` decimal(20,0) DEFAULT NULL,
  `kbpr_m` decimal(20,0) DEFAULT NULL,
  `kbu_l` decimal(20,0) DEFAULT NULL,
  `kbu_dpk` decimal(20,0) DEFAULT NULL,
  `kbu_kl` decimal(20,0) DEFAULT NULL,
  `kbu_d` decimal(20,0) DEFAULT NULL,
  `kbu_m` decimal(20,0) DEFAULT NULL,
  `knt_l` decimal(20,0) DEFAULT NULL,
  `knt_dpk` decimal(20,0) DEFAULT NULL,
  `knt_kl` decimal(20,0) DEFAULT NULL,
  `knt_d` decimal(20,0) DEFAULT NULL,
  `knt_m` decimal(20,0) DEFAULT NULL,
  `kntt_l` decimal(20,0) DEFAULT NULL,
  `kntt_dpk` decimal(20,0) DEFAULT NULL,
  `kntt_kl` decimal(20,0) DEFAULT NULL,
  `kntt_d` decimal(20,0) DEFAULT NULL,
  `kntt_m` decimal(20,0) DEFAULT NULL,
  `r0101` decimal(9,2) DEFAULT NULL,
  `r0202` decimal(9,2) DEFAULT NULL,
  `r0203` decimal(9,2) DEFAULT NULL,
  `r0204` decimal(9,2) DEFAULT NULL,
  `r0401` decimal(9,2) DEFAULT NULL,
  `r0402` decimal(9,2) DEFAULT NULL,
  `r0403` decimal(9,2) DEFAULT NULL,
  `r0501` decimal(9,2) DEFAULT NULL,
  `r0502` decimal(9,2) DEFAULT NULL,
  `penjelasan` text DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kualitasaset_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.03.04 Penjelasan NPL
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `penjelasannpl` (
  `id` int(50) NOT NULL AUTO_INCREMENT,
  `user_id` int(5) NOT NULL,
  `kodebpr` varchar(10) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `nplgross` double(10,2) NOT NULL,
  `nplnetto` double(10,2) NOT NULL,
  `uraian` varchar(2000) NOT NULL,
  `keterangan` varchar(2000) NOT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `accdir2` tinyint(1) NOT NULL DEFAULT 0,
  `accdir2_by` int(11) DEFAULT NULL,
  `accdir2_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_periode_bpr` (`periode_id`,`kodebpr`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.03.05 Perkembangan Usaha Signifikan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usahasignifikan` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) NOT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(6) NOT NULL,
  `signifikan` varchar(4000) NOT NULL,
  `lain` varchar(4000) NOT NULL,
  `perkembanganpdf` varchar(30) NOT NULL,
  `is_approved` tinyint(1) NOT NULL,
  `approved_by` int(10) NOT NULL,
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  `accdir2` tinyint(1) NOT NULL,
  `accdir2_by` int(10) NOT NULL,
  `accdir2_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.04.00 Strategi dan Kebijakan Manajemen
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kebijaksanaanmanathn` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(6) NOT NULL,
  `kodebpr` varchar(10) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `pengembanganush` varchar(4000) NOT NULL,
  `manajemenrisiko` varchar(4000) NOT NULL,
  `penjelasanpdf` varchar(200) NOT NULL,
  `is_approved` tinyint(1) NOT NULL,
  `approved_by` int(10) NOT NULL,
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.05.01 Struktur Organisasi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `strukturorganisasi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `gambar` varchar(60) DEFAULT NULL,
  `penjelasan` mediumtext DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_strukturorganisasi_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.05.02 Bidang Usaha
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bidusahathn` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(5) NOT NULL,
  `kodebpr` varchar(10) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `kategoriusaha` char(2) NOT NULL,
  `jenisproduk` char(2) NOT NULL,
  `namaproduk` varchar(2000) NOT NULL,
  `uraian` varchar(2000) NOT NULL,
  `keterangan` varchar(2000) NOT NULL,
  `is_approved` tinyint(1) NOT NULL,
  `approved_by` int(10) NOT NULL,
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.05.03 Teknologi Informasi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `titahunan` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) NOT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `sisop` varchar(4000) NOT NULL,
  `siskeamanan` varchar(4000) NOT NULL,
  `penjelasantipdf` varchar(50) NOT NULL,
  `is_approved` tinyint(1) NOT NULL,
  `approved_by` int(10) NOT NULL,
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.05.04 Perkembangan dan Target Pasar
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `perkembanganpasar` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) NOT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `perkembangan` varchar(4000) NOT NULL,
  `perkembanganpdf` varchar(50) NOT NULL,
  `is_approved` tinyint(1) NOT NULL,
  `approved_by` varchar(10) NOT NULL,
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.05.05 Jumlah, Jenis, dan Lokasi Kantor
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jaringankantor` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `jeniskantor` varchar(30) NOT NULL,
  `sandikantor` varchar(20) DEFAULT NULL,
  `nama` varchar(150) NOT NULL,
  `alamat` varchar(500) NOT NULL,
  `desa` varchar(150) DEFAULT NULL,
  `kabkota` varchar(150) DEFAULT NULL,
  `kodepos` char(5) DEFAULT NULL,
  `pimpinan` varchar(150) DEFAULT NULL,
  `telepon` varchar(30) DEFAULT NULL,
  `jumlahkas` smallint(5) unsigned DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_jaringankantor_bpr_periode` (`kodebpr`,`periode_id`,`urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.05.06 Kerja Sama BPR
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kerjasamabpr` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(5) NOT NULL,
  `kodebpr` varchar(10) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `reflembaga` char(1) NOT NULL,
  `namabank` varchar(2000) NOT NULL,
  `sandibank` varchar(50) NOT NULL,
  `npwp` varchar(25) NOT NULL,
  `jeniskerjasama` varchar(2000) NOT NULL,
  `uraiankerjasama` varchar(2000) NOT NULL,
  `tglkerjasama` date NOT NULL,
  `keterangan` varchar(2000) NOT NULL,
  `is_approved` tinyint(1) NOT NULL,
  `approved_by` varchar(20) NOT NULL,
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.05.07.1 Komposisi SDM
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `komposisisdm` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `f_pemasaran` mediumint(8) unsigned DEFAULT NULL,
  `f_pelayanan` mediumint(8) unsigned DEFAULT NULL,
  `f_lainnya` mediumint(8) unsigned DEFAULT NULL,
  `s_tetap` mediumint(8) unsigned DEFAULT NULL,
  `s_tidaktetap` mediumint(8) unsigned DEFAULT NULL,
  `p_s3` mediumint(8) unsigned DEFAULT NULL,
  `p_s2` mediumint(8) unsigned DEFAULT NULL,
  `p_s1` mediumint(8) unsigned DEFAULT NULL,
  `p_d3` mediumint(8) unsigned DEFAULT NULL,
  `p_sma` mediumint(8) unsigned DEFAULT NULL,
  `p_lainnya` mediumint(8) unsigned DEFAULT NULL,
  `g_laki` mediumint(8) unsigned DEFAULT NULL,
  `g_perempuan` mediumint(8) unsigned DEFAULT NULL,
  `u_25` mediumint(8) unsigned DEFAULT NULL,
  `u_35` mediumint(8) unsigned DEFAULT NULL,
  `u_45` mediumint(8) unsigned DEFAULT NULL,
  `u_55` mediumint(8) unsigned DEFAULT NULL,
  `u_lebih` mediumint(8) unsigned DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_komposisisdm_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- A.05.07.2 Kegiatan Pengembangan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kegiatanpengembangan` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(5) NOT NULL,
  `kodebpr` varchar(10) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `kegiatanpengembangan` varchar(2000) NOT NULL,
  `tanggalpelaksana` date NOT NULL,
  `kategoripeserta` char(2) NOT NULL,
  `jumlahpeserta` int(8) NOT NULL,
  `uraiankegiatan` varchar(2000) NOT NULL,
  `keterangan` varchar(2000) NOT NULL,
  `pihakpelaksana` char(2) NOT NULL,
  `is_approved` tinyint(1) NOT NULL,
  `approved_by` varchar(20) NOT NULL,
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- B.01.00 Laporan Posisi Keuangan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `posisikeuangan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `c1101010000` decimal(20,0) DEFAULT NULL,
  `c1101020000` decimal(20,0) DEFAULT NULL,
  `c1102000000` decimal(20,0) DEFAULT NULL,
  `c1102010000` decimal(20,0) DEFAULT NULL,
  `c1103010000` decimal(20,0) DEFAULT NULL,
  `c1103020000` decimal(20,0) DEFAULT NULL,
  `c1104010100` decimal(20,0) DEFAULT NULL,
  `c1104010200` decimal(20,0) DEFAULT NULL,
  `c1104010300` decimal(20,0) DEFAULT NULL,
  `c1104010400` decimal(20,0) DEFAULT NULL,
  `c1104010500` decimal(20,0) DEFAULT NULL,
  `c1104020000` decimal(20,0) DEFAULT NULL,
  `c1105000000` decimal(20,0) DEFAULT NULL,
  `c1105010000` decimal(20,0) DEFAULT NULL,
  `c1201000000` decimal(20,0) DEFAULT NULL,
  `c1205000000` decimal(20,0) DEFAULT NULL,
  `c1202010000` decimal(20,0) DEFAULT NULL,
  `c1202020000` decimal(20,0) DEFAULT NULL,
  `c1203010000` decimal(20,0) DEFAULT NULL,
  `c1203020000` decimal(20,0) DEFAULT NULL,
  `c1204000000` decimal(20,0) DEFAULT NULL,
  `c1206000000` decimal(20,0) DEFAULT NULL,
  `c1206010000` decimal(20,0) DEFAULT NULL,
  `c1299000000` decimal(20,0) DEFAULT NULL,
  `c1000000000` decimal(20,0) DEFAULT NULL,
  `c2101000000` decimal(20,0) DEFAULT NULL,
  `c2102010100` decimal(20,0) DEFAULT NULL,
  `c2102010200` decimal(20,0) DEFAULT NULL,
  `c2102020100` decimal(20,0) DEFAULT NULL,
  `c2102020200` decimal(20,0) DEFAULT NULL,
  `c2103010000` decimal(20,0) DEFAULT NULL,
  `c2103020000` decimal(20,0) DEFAULT NULL,
  `c2201010000` decimal(20,0) DEFAULT NULL,
  `c2201020000` decimal(20,0) DEFAULT NULL,
  `c2201030000` decimal(20,0) DEFAULT NULL,
  `c2202000000` decimal(20,0) DEFAULT NULL,
  `c2203000000` decimal(20,0) DEFAULT NULL,
  `c2299000000` decimal(20,0) DEFAULT NULL,
  `c2000000000` decimal(20,0) DEFAULT NULL,
  `c3101010000` decimal(20,0) DEFAULT NULL,
  `c3101020000` decimal(20,0) DEFAULT NULL,
  `c3102000000` decimal(20,0) DEFAULT NULL,
  `c3102010000` decimal(20,0) DEFAULT NULL,
  `c3102020000` decimal(20,0) DEFAULT NULL,
  `c3102030000` decimal(20,0) DEFAULT NULL,
  `c3102990000` decimal(20,0) DEFAULT NULL,
  `c3103010000` decimal(20,0) DEFAULT NULL,
  `c3103020000` decimal(20,0) DEFAULT NULL,
  `c3103990000` decimal(20,0) DEFAULT NULL,
  `c3103980000` decimal(20,0) DEFAULT NULL,
  `c3104000000` decimal(20,0) DEFAULT NULL,
  `c3104010000` decimal(20,0) DEFAULT NULL,
  `c3104020000` decimal(20,0) DEFAULT NULL,
  `c3105000000` decimal(20,0) DEFAULT NULL,
  `c3105010000` decimal(20,0) DEFAULT NULL,
  `c3105020000` decimal(20,0) DEFAULT NULL,
  `c3000000000` decimal(20,0) DEFAULT NULL,
  `p1101010000` decimal(20,0) DEFAULT NULL,
  `p1101020000` decimal(20,0) DEFAULT NULL,
  `p1102000000` decimal(20,0) DEFAULT NULL,
  `p1102010000` decimal(20,0) DEFAULT NULL,
  `p1103010000` decimal(20,0) DEFAULT NULL,
  `p1103020000` decimal(20,0) DEFAULT NULL,
  `p1104010100` decimal(20,0) DEFAULT NULL,
  `p1104010200` decimal(20,0) DEFAULT NULL,
  `p1104010300` decimal(20,0) DEFAULT NULL,
  `p1104010400` decimal(20,0) DEFAULT NULL,
  `p1104010500` decimal(20,0) DEFAULT NULL,
  `p1104020000` decimal(20,0) DEFAULT NULL,
  `p1105000000` decimal(20,0) DEFAULT NULL,
  `p1105010000` decimal(20,0) DEFAULT NULL,
  `p1201000000` decimal(20,0) DEFAULT NULL,
  `p1205000000` decimal(20,0) DEFAULT NULL,
  `p1202010000` decimal(20,0) DEFAULT NULL,
  `p1202020000` decimal(20,0) DEFAULT NULL,
  `p1203010000` decimal(20,0) DEFAULT NULL,
  `p1203020000` decimal(20,0) DEFAULT NULL,
  `p1204000000` decimal(20,0) DEFAULT NULL,
  `p1206000000` decimal(20,0) DEFAULT NULL,
  `p1206010000` decimal(20,0) DEFAULT NULL,
  `p1299000000` decimal(20,0) DEFAULT NULL,
  `p1000000000` decimal(20,0) DEFAULT NULL,
  `p2101000000` decimal(20,0) DEFAULT NULL,
  `p2102010100` decimal(20,0) DEFAULT NULL,
  `p2102010200` decimal(20,0) DEFAULT NULL,
  `p2102020100` decimal(20,0) DEFAULT NULL,
  `p2102020200` decimal(20,0) DEFAULT NULL,
  `p2103010000` decimal(20,0) DEFAULT NULL,
  `p2103020000` decimal(20,0) DEFAULT NULL,
  `p2201010000` decimal(20,0) DEFAULT NULL,
  `p2201020000` decimal(20,0) DEFAULT NULL,
  `p2201030000` decimal(20,0) DEFAULT NULL,
  `p2202000000` decimal(20,0) DEFAULT NULL,
  `p2203000000` decimal(20,0) DEFAULT NULL,
  `p2299000000` decimal(20,0) DEFAULT NULL,
  `p2000000000` decimal(20,0) DEFAULT NULL,
  `p3101010000` decimal(20,0) DEFAULT NULL,
  `p3101020000` decimal(20,0) DEFAULT NULL,
  `p3102000000` decimal(20,0) DEFAULT NULL,
  `p3102010000` decimal(20,0) DEFAULT NULL,
  `p3102020000` decimal(20,0) DEFAULT NULL,
  `p3102030000` decimal(20,0) DEFAULT NULL,
  `p3102990000` decimal(20,0) DEFAULT NULL,
  `p3103010000` decimal(20,0) DEFAULT NULL,
  `p3103020000` decimal(20,0) DEFAULT NULL,
  `p3103990000` decimal(20,0) DEFAULT NULL,
  `p3103980000` decimal(20,0) DEFAULT NULL,
  `p3104000000` decimal(20,0) DEFAULT NULL,
  `p3104010000` decimal(20,0) DEFAULT NULL,
  `p3104020000` decimal(20,0) DEFAULT NULL,
  `p3105000000` decimal(20,0) DEFAULT NULL,
  `p3105010000` decimal(20,0) DEFAULT NULL,
  `p3105020000` decimal(20,0) DEFAULT NULL,
  `p3000000000` decimal(20,0) DEFAULT NULL,
  `penjelasan` text DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_posisikeuangan_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- B.02.00 Laporan Laba Rugi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `labarugi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `c4100000000` decimal(20,0) DEFAULT NULL,
  `c4101000000` decimal(20,0) DEFAULT NULL,
  `c4101010000` decimal(20,0) DEFAULT NULL,
  `c4101010100` decimal(20,0) DEFAULT NULL,
  `c4101010201` decimal(20,0) DEFAULT NULL,
  `c4101010202` decimal(20,0) DEFAULT NULL,
  `c4101010203` decimal(20,0) DEFAULT NULL,
  `c4101010204` decimal(20,0) DEFAULT NULL,
  `c4101010301` decimal(20,0) DEFAULT NULL,
  `c4101010302` decimal(20,0) DEFAULT NULL,
  `c4101020000` decimal(20,0) DEFAULT NULL,
  `c4101020100` decimal(20,0) DEFAULT NULL,
  `c4101020200` decimal(20,0) DEFAULT NULL,
  `c4101030000` decimal(20,0) DEFAULT NULL,
  `c4101030100` decimal(20,0) DEFAULT NULL,
  `c4101030201` decimal(20,0) DEFAULT NULL,
  `c4101030202` decimal(20,0) DEFAULT NULL,
  `c4101040000` decimal(20,0) DEFAULT NULL,
  `c4102000000` decimal(20,0) DEFAULT NULL,
  `c4102010000` decimal(20,0) DEFAULT NULL,
  `c4102020000` decimal(20,0) DEFAULT NULL,
  `c4102030000` decimal(20,0) DEFAULT NULL,
  `c4102040000` decimal(20,0) DEFAULT NULL,
  `c4102050000` decimal(20,0) DEFAULT NULL,
  `c4102060000` decimal(20,0) DEFAULT NULL,
  `c4102070000` decimal(20,0) DEFAULT NULL,
  `c4201020000` decimal(20,0) DEFAULT NULL,
  `c4203000000` decimal(20,0) DEFAULT NULL,
  `c4202020000` decimal(20,0) DEFAULT NULL,
  `c4102990000` decimal(20,0) DEFAULT NULL,
  `c5100000000` decimal(20,0) DEFAULT NULL,
  `c5101000000` decimal(20,0) DEFAULT NULL,
  `c5101010000` decimal(20,0) DEFAULT NULL,
  `c5101010100` decimal(20,0) DEFAULT NULL,
  `c5101010200` decimal(20,0) DEFAULT NULL,
  `c5101010300` decimal(20,0) DEFAULT NULL,
  `c5101010401` decimal(20,0) DEFAULT NULL,
  `c5101010402` decimal(20,0) DEFAULT NULL,
  `c5101010403` decimal(20,0) DEFAULT NULL,
  `c5101010404` decimal(20,0) DEFAULT NULL,
  `c5101019900` decimal(20,0) DEFAULT NULL,
  `c5101020000` decimal(20,0) DEFAULT NULL,
  `c5101020100` decimal(20,0) DEFAULT NULL,
  `c5101020200` decimal(20,0) DEFAULT NULL,
  `c5102000000` decimal(20,0) DEFAULT NULL,
  `c5103000000` decimal(20,0) DEFAULT NULL,
  `c5103010000` decimal(20,0) DEFAULT NULL,
  `c5103020000` decimal(20,0) DEFAULT NULL,
  `c5103030100` decimal(20,0) DEFAULT NULL,
  `c5103030200` decimal(20,0) DEFAULT NULL,
  `c5103040000` decimal(20,0) DEFAULT NULL,
  `c5103050000` decimal(20,0) DEFAULT NULL,
  `c5104000000` decimal(20,0) DEFAULT NULL,
  `c5105000000` decimal(20,0) DEFAULT NULL,
  `c5106000000` decimal(20,0) DEFAULT NULL,
  `c5106010000` decimal(20,0) DEFAULT NULL,
  `c5106010100` decimal(20,0) DEFAULT NULL,
  `c5106010200` decimal(20,0) DEFAULT NULL,
  `c5106019900` decimal(20,0) DEFAULT NULL,
  `c5106020000` decimal(20,0) DEFAULT NULL,
  `c5106030000` decimal(20,0) DEFAULT NULL,
  `c5106030100` decimal(20,0) DEFAULT NULL,
  `c5106039900` decimal(20,0) DEFAULT NULL,
  `c5106040000` decimal(20,0) DEFAULT NULL,
  `c5106050000` decimal(20,0) DEFAULT NULL,
  `c5106060000` decimal(20,0) DEFAULT NULL,
  `c5106070000` decimal(20,0) DEFAULT NULL,
  `c5106080000` decimal(20,0) DEFAULT NULL,
  `c5106100000` decimal(20,0) DEFAULT NULL,
  `c5106110000` decimal(20,0) DEFAULT NULL,
  `c5106110100` decimal(20,0) DEFAULT NULL,
  `c5106110200` decimal(20,0) DEFAULT NULL,
  `c5106090000` decimal(20,0) DEFAULT NULL,
  `c5199000000` decimal(20,0) DEFAULT NULL,
  `c5199010000` decimal(20,0) DEFAULT NULL,
  `c5199020000` decimal(20,0) DEFAULT NULL,
  `c5199030000` decimal(20,0) DEFAULT NULL,
  `c5201020000` decimal(20,0) DEFAULT NULL,
  `c5202020000` decimal(20,0) DEFAULT NULL,
  `c5199990000` decimal(20,0) DEFAULT NULL,
  `c3104040100` decimal(20,0) DEFAULT NULL,
  `c4200000000` decimal(20,0) DEFAULT NULL,
  `c4201010000` decimal(20,0) DEFAULT NULL,
  `c4202010000` decimal(20,0) DEFAULT NULL,
  `c4202030000` decimal(20,0) DEFAULT NULL,
  `c4204000000` decimal(20,0) DEFAULT NULL,
  `c4205000000` decimal(20,0) DEFAULT NULL,
  `c4299000000` decimal(20,0) DEFAULT NULL,
  `c5200000000` decimal(20,0) DEFAULT NULL,
  `c5201010000` decimal(20,0) DEFAULT NULL,
  `c5202010000` decimal(20,0) DEFAULT NULL,
  `c5202030000` decimal(20,0) DEFAULT NULL,
  `c5203000000` decimal(20,0) DEFAULT NULL,
  `c5204000000` decimal(20,0) DEFAULT NULL,
  `c5299000000` decimal(20,0) DEFAULT NULL,
  `c3104040200` decimal(20,0) DEFAULT NULL,
  `c3104040300` decimal(20,0) DEFAULT NULL,
  `c5300000000` decimal(20,0) DEFAULT NULL,
  `c4400000000` decimal(20,0) DEFAULT NULL,
  `c5400000000` decimal(20,0) DEFAULT NULL,
  `c3104040400` decimal(20,0) DEFAULT NULL,
  `c7100000000` decimal(20,0) DEFAULT NULL,
  `c7101000000` decimal(20,0) DEFAULT NULL,
  `c7101010000` decimal(20,0) DEFAULT NULL,
  `c7101990000` decimal(20,0) DEFAULT NULL,
  `c7101980000` decimal(20,0) DEFAULT NULL,
  `c7102000000` decimal(20,0) DEFAULT NULL,
  `c7102010000` decimal(20,0) DEFAULT NULL,
  `c7102990000` decimal(20,0) DEFAULT NULL,
  `c7102980000` decimal(20,0) DEFAULT NULL,
  `c3104040500` decimal(20,0) DEFAULT NULL,
  `c3104040600` decimal(20,0) DEFAULT NULL,
  `p4100000000` decimal(20,0) DEFAULT NULL,
  `p4101000000` decimal(20,0) DEFAULT NULL,
  `p4101010000` decimal(20,0) DEFAULT NULL,
  `p4101010100` decimal(20,0) DEFAULT NULL,
  `p4101010201` decimal(20,0) DEFAULT NULL,
  `p4101010202` decimal(20,0) DEFAULT NULL,
  `p4101010203` decimal(20,0) DEFAULT NULL,
  `p4101010204` decimal(20,0) DEFAULT NULL,
  `p4101010301` decimal(20,0) DEFAULT NULL,
  `p4101010302` decimal(20,0) DEFAULT NULL,
  `p4101020000` decimal(20,0) DEFAULT NULL,
  `p4101020100` decimal(20,0) DEFAULT NULL,
  `p4101020200` decimal(20,0) DEFAULT NULL,
  `p4101030000` decimal(20,0) DEFAULT NULL,
  `p4101030100` decimal(20,0) DEFAULT NULL,
  `p4101030201` decimal(20,0) DEFAULT NULL,
  `p4101030202` decimal(20,0) DEFAULT NULL,
  `p4101040000` decimal(20,0) DEFAULT NULL,
  `p4102000000` decimal(20,0) DEFAULT NULL,
  `p4102010000` decimal(20,0) DEFAULT NULL,
  `p4102020000` decimal(20,0) DEFAULT NULL,
  `p4102030000` decimal(20,0) DEFAULT NULL,
  `p4102040000` decimal(20,0) DEFAULT NULL,
  `p4102050000` decimal(20,0) DEFAULT NULL,
  `p4102060000` decimal(20,0) DEFAULT NULL,
  `p4102070000` decimal(20,0) DEFAULT NULL,
  `p4201020000` decimal(20,0) DEFAULT NULL,
  `p4203000000` decimal(20,0) DEFAULT NULL,
  `p4202020000` decimal(20,0) DEFAULT NULL,
  `p4102990000` decimal(20,0) DEFAULT NULL,
  `p5100000000` decimal(20,0) DEFAULT NULL,
  `p5101000000` decimal(20,0) DEFAULT NULL,
  `p5101010000` decimal(20,0) DEFAULT NULL,
  `p5101010100` decimal(20,0) DEFAULT NULL,
  `p5101010200` decimal(20,0) DEFAULT NULL,
  `p5101010300` decimal(20,0) DEFAULT NULL,
  `p5101010401` decimal(20,0) DEFAULT NULL,
  `p5101010402` decimal(20,0) DEFAULT NULL,
  `p5101010403` decimal(20,0) DEFAULT NULL,
  `p5101010404` decimal(20,0) DEFAULT NULL,
  `p5101019900` decimal(20,0) DEFAULT NULL,
  `p5101020000` decimal(20,0) DEFAULT NULL,
  `p5101020100` decimal(20,0) DEFAULT NULL,
  `p5101020200` decimal(20,0) DEFAULT NULL,
  `p5102000000` decimal(20,0) DEFAULT NULL,
  `p5103000000` decimal(20,0) DEFAULT NULL,
  `p5103010000` decimal(20,0) DEFAULT NULL,
  `p5103020000` decimal(20,0) DEFAULT NULL,
  `p5103030100` decimal(20,0) DEFAULT NULL,
  `p5103030200` decimal(20,0) DEFAULT NULL,
  `p5103040000` decimal(20,0) DEFAULT NULL,
  `p5103050000` decimal(20,0) DEFAULT NULL,
  `p5104000000` decimal(20,0) DEFAULT NULL,
  `p5105000000` decimal(20,0) DEFAULT NULL,
  `p5106000000` decimal(20,0) DEFAULT NULL,
  `p5106010000` decimal(20,0) DEFAULT NULL,
  `p5106010100` decimal(20,0) DEFAULT NULL,
  `p5106010200` decimal(20,0) DEFAULT NULL,
  `p5106019900` decimal(20,0) DEFAULT NULL,
  `p5106020000` decimal(20,0) DEFAULT NULL,
  `p5106030000` decimal(20,0) DEFAULT NULL,
  `p5106030100` decimal(20,0) DEFAULT NULL,
  `p5106039900` decimal(20,0) DEFAULT NULL,
  `p5106040000` decimal(20,0) DEFAULT NULL,
  `p5106050000` decimal(20,0) DEFAULT NULL,
  `p5106060000` decimal(20,0) DEFAULT NULL,
  `p5106070000` decimal(20,0) DEFAULT NULL,
  `p5106080000` decimal(20,0) DEFAULT NULL,
  `p5106100000` decimal(20,0) DEFAULT NULL,
  `p5106110000` decimal(20,0) DEFAULT NULL,
  `p5106110100` decimal(20,0) DEFAULT NULL,
  `p5106110200` decimal(20,0) DEFAULT NULL,
  `p5106090000` decimal(20,0) DEFAULT NULL,
  `p5199000000` decimal(20,0) DEFAULT NULL,
  `p5199010000` decimal(20,0) DEFAULT NULL,
  `p5199020000` decimal(20,0) DEFAULT NULL,
  `p5199030000` decimal(20,0) DEFAULT NULL,
  `p5201020000` decimal(20,0) DEFAULT NULL,
  `p5202020000` decimal(20,0) DEFAULT NULL,
  `p5199990000` decimal(20,0) DEFAULT NULL,
  `p3104040100` decimal(20,0) DEFAULT NULL,
  `p4200000000` decimal(20,0) DEFAULT NULL,
  `p4201010000` decimal(20,0) DEFAULT NULL,
  `p4202010000` decimal(20,0) DEFAULT NULL,
  `p4202030000` decimal(20,0) DEFAULT NULL,
  `p4204000000` decimal(20,0) DEFAULT NULL,
  `p4205000000` decimal(20,0) DEFAULT NULL,
  `p4299000000` decimal(20,0) DEFAULT NULL,
  `p5200000000` decimal(20,0) DEFAULT NULL,
  `p5201010000` decimal(20,0) DEFAULT NULL,
  `p5202010000` decimal(20,0) DEFAULT NULL,
  `p5202030000` decimal(20,0) DEFAULT NULL,
  `p5203000000` decimal(20,0) DEFAULT NULL,
  `p5204000000` decimal(20,0) DEFAULT NULL,
  `p5299000000` decimal(20,0) DEFAULT NULL,
  `p3104040200` decimal(20,0) DEFAULT NULL,
  `p3104040300` decimal(20,0) DEFAULT NULL,
  `p5300000000` decimal(20,0) DEFAULT NULL,
  `p4400000000` decimal(20,0) DEFAULT NULL,
  `p5400000000` decimal(20,0) DEFAULT NULL,
  `p3104040400` decimal(20,0) DEFAULT NULL,
  `p7100000000` decimal(20,0) DEFAULT NULL,
  `p7101000000` decimal(20,0) DEFAULT NULL,
  `p7101010000` decimal(20,0) DEFAULT NULL,
  `p7101990000` decimal(20,0) DEFAULT NULL,
  `p7101980000` decimal(20,0) DEFAULT NULL,
  `p7102000000` decimal(20,0) DEFAULT NULL,
  `p7102010000` decimal(20,0) DEFAULT NULL,
  `p7102990000` decimal(20,0) DEFAULT NULL,
  `p7102980000` decimal(20,0) DEFAULT NULL,
  `p3104040500` decimal(20,0) DEFAULT NULL,
  `p3104040600` decimal(20,0) DEFAULT NULL,
  `penjelasan` text DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_labarugi_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- B.03.00 Laporan Komitmen dan Kontinjensi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `komitmenkontinjensi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `c6101000000` decimal(20,0) DEFAULT NULL,
  `c6101010000` decimal(20,0) DEFAULT NULL,
  `c6101990000` decimal(20,0) DEFAULT NULL,
  `c6102000000` decimal(20,0) DEFAULT NULL,
  `c6102010000` decimal(20,0) DEFAULT NULL,
  `c6102020000` decimal(20,0) DEFAULT NULL,
  `c6102990000` decimal(20,0) DEFAULT NULL,
  `c6201000000` decimal(20,0) DEFAULT NULL,
  `c6201010000` decimal(20,0) DEFAULT NULL,
  `c6201010100` decimal(20,0) DEFAULT NULL,
  `c6201010200` decimal(20,0) DEFAULT NULL,
  `c6201010300` decimal(20,0) DEFAULT NULL,
  `c6201010900` decimal(20,0) DEFAULT NULL,
  `c6201020000` decimal(20,0) DEFAULT NULL,
  `c6201020100` decimal(20,0) DEFAULT NULL,
  `c6201020200` decimal(20,0) DEFAULT NULL,
  `c6201020300` decimal(20,0) DEFAULT NULL,
  `c6201020400` decimal(20,0) DEFAULT NULL,
  `c6201030000` decimal(20,0) DEFAULT NULL,
  `c6201990000` decimal(20,0) DEFAULT NULL,
  `c6202000000` decimal(20,0) DEFAULT NULL,
  `c6900000000` decimal(20,0) DEFAULT NULL,
  `p6101000000` decimal(20,0) DEFAULT NULL,
  `p6101010000` decimal(20,0) DEFAULT NULL,
  `p6101990000` decimal(20,0) DEFAULT NULL,
  `p6102000000` decimal(20,0) DEFAULT NULL,
  `p6102010000` decimal(20,0) DEFAULT NULL,
  `p6102020000` decimal(20,0) DEFAULT NULL,
  `p6102990000` decimal(20,0) DEFAULT NULL,
  `p6201000000` decimal(20,0) DEFAULT NULL,
  `p6201010000` decimal(20,0) DEFAULT NULL,
  `p6201010100` decimal(20,0) DEFAULT NULL,
  `p6201010200` decimal(20,0) DEFAULT NULL,
  `p6201010300` decimal(20,0) DEFAULT NULL,
  `p6201010900` decimal(20,0) DEFAULT NULL,
  `p6201020000` decimal(20,0) DEFAULT NULL,
  `p6201020100` decimal(20,0) DEFAULT NULL,
  `p6201020200` decimal(20,0) DEFAULT NULL,
  `p6201020300` decimal(20,0) DEFAULT NULL,
  `p6201020400` decimal(20,0) DEFAULT NULL,
  `p6201030000` decimal(20,0) DEFAULT NULL,
  `p6201990000` decimal(20,0) DEFAULT NULL,
  `p6202000000` decimal(20,0) DEFAULT NULL,
  `p6900000000` decimal(20,0) DEFAULT NULL,
  `penjelasan` text DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_komitmenkontinjensi_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- B.04.00 Laporan Perubahan Ekuitas
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `perubahanekuitas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `md_10000000` decimal(20,0) DEFAULT NULL,
  `tm_10000000` decimal(20,0) DEFAULT NULL,
  `ms_10000000` decimal(20,0) DEFAULT NULL,
  `ek_10000000` decimal(20,0) DEFAULT NULL,
  `lb_10000000` decimal(20,0) DEFAULT NULL,
  `sr_10000000` decimal(20,0) DEFAULT NULL,
  `ct_10000000` decimal(20,0) DEFAULT NULL,
  `cu_10000000` decimal(20,0) DEFAULT NULL,
  `sl_10000000` decimal(20,0) DEFAULT NULL,
  `jm_10000000` decimal(20,0) DEFAULT NULL,
  `md_10100000` decimal(20,0) DEFAULT NULL,
  `tm_10100000` decimal(20,0) DEFAULT NULL,
  `ms_10100000` decimal(20,0) DEFAULT NULL,
  `ek_10100000` decimal(20,0) DEFAULT NULL,
  `lb_10100000` decimal(20,0) DEFAULT NULL,
  `sr_10100000` decimal(20,0) DEFAULT NULL,
  `ct_10100000` decimal(20,0) DEFAULT NULL,
  `cu_10100000` decimal(20,0) DEFAULT NULL,
  `sl_10100000` decimal(20,0) DEFAULT NULL,
  `jm_10100000` decimal(20,0) DEFAULT NULL,
  `md_10200000` decimal(20,0) DEFAULT NULL,
  `tm_10200000` decimal(20,0) DEFAULT NULL,
  `ms_10200000` decimal(20,0) DEFAULT NULL,
  `ek_10200000` decimal(20,0) DEFAULT NULL,
  `lb_10200000` decimal(20,0) DEFAULT NULL,
  `sr_10200000` decimal(20,0) DEFAULT NULL,
  `ct_10200000` decimal(20,0) DEFAULT NULL,
  `cu_10200000` decimal(20,0) DEFAULT NULL,
  `sl_10200000` decimal(20,0) DEFAULT NULL,
  `jm_10200000` decimal(20,0) DEFAULT NULL,
  `md_10300000` decimal(20,0) DEFAULT NULL,
  `tm_10300000` decimal(20,0) DEFAULT NULL,
  `ms_10300000` decimal(20,0) DEFAULT NULL,
  `ek_10300000` decimal(20,0) DEFAULT NULL,
  `lb_10300000` decimal(20,0) DEFAULT NULL,
  `sr_10300000` decimal(20,0) DEFAULT NULL,
  `ct_10300000` decimal(20,0) DEFAULT NULL,
  `cu_10300000` decimal(20,0) DEFAULT NULL,
  `sl_10300000` decimal(20,0) DEFAULT NULL,
  `jm_10300000` decimal(20,0) DEFAULT NULL,
  `md_10400000` decimal(20,0) DEFAULT NULL,
  `tm_10400000` decimal(20,0) DEFAULT NULL,
  `ms_10400000` decimal(20,0) DEFAULT NULL,
  `ek_10400000` decimal(20,0) DEFAULT NULL,
  `lb_10400000` decimal(20,0) DEFAULT NULL,
  `sr_10400000` decimal(20,0) DEFAULT NULL,
  `ct_10400000` decimal(20,0) DEFAULT NULL,
  `cu_10400000` decimal(20,0) DEFAULT NULL,
  `sl_10400000` decimal(20,0) DEFAULT NULL,
  `jm_10400000` decimal(20,0) DEFAULT NULL,
  `md_10500000` decimal(20,0) DEFAULT NULL,
  `tm_10500000` decimal(20,0) DEFAULT NULL,
  `ms_10500000` decimal(20,0) DEFAULT NULL,
  `ek_10500000` decimal(20,0) DEFAULT NULL,
  `lb_10500000` decimal(20,0) DEFAULT NULL,
  `sr_10500000` decimal(20,0) DEFAULT NULL,
  `ct_10500000` decimal(20,0) DEFAULT NULL,
  `cu_10500000` decimal(20,0) DEFAULT NULL,
  `sl_10500000` decimal(20,0) DEFAULT NULL,
  `jm_10500000` decimal(20,0) DEFAULT NULL,
  `md_10600000` decimal(20,0) DEFAULT NULL,
  `tm_10600000` decimal(20,0) DEFAULT NULL,
  `ms_10600000` decimal(20,0) DEFAULT NULL,
  `ek_10600000` decimal(20,0) DEFAULT NULL,
  `lb_10600000` decimal(20,0) DEFAULT NULL,
  `sr_10600000` decimal(20,0) DEFAULT NULL,
  `ct_10600000` decimal(20,0) DEFAULT NULL,
  `cu_10600000` decimal(20,0) DEFAULT NULL,
  `sl_10600000` decimal(20,0) DEFAULT NULL,
  `jm_10600000` decimal(20,0) DEFAULT NULL,
  `md_19900000` decimal(20,0) DEFAULT NULL,
  `tm_19900000` decimal(20,0) DEFAULT NULL,
  `ms_19900000` decimal(20,0) DEFAULT NULL,
  `ek_19900000` decimal(20,0) DEFAULT NULL,
  `lb_19900000` decimal(20,0) DEFAULT NULL,
  `sr_19900000` decimal(20,0) DEFAULT NULL,
  `ct_19900000` decimal(20,0) DEFAULT NULL,
  `cu_19900000` decimal(20,0) DEFAULT NULL,
  `sl_19900000` decimal(20,0) DEFAULT NULL,
  `jm_19900000` decimal(20,0) DEFAULT NULL,
  `md_20000000` decimal(20,0) DEFAULT NULL,
  `tm_20000000` decimal(20,0) DEFAULT NULL,
  `ms_20000000` decimal(20,0) DEFAULT NULL,
  `ek_20000000` decimal(20,0) DEFAULT NULL,
  `lb_20000000` decimal(20,0) DEFAULT NULL,
  `sr_20000000` decimal(20,0) DEFAULT NULL,
  `ct_20000000` decimal(20,0) DEFAULT NULL,
  `cu_20000000` decimal(20,0) DEFAULT NULL,
  `sl_20000000` decimal(20,0) DEFAULT NULL,
  `jm_20000000` decimal(20,0) DEFAULT NULL,
  `md_20100000` decimal(20,0) DEFAULT NULL,
  `tm_20100000` decimal(20,0) DEFAULT NULL,
  `ms_20100000` decimal(20,0) DEFAULT NULL,
  `ek_20100000` decimal(20,0) DEFAULT NULL,
  `lb_20100000` decimal(20,0) DEFAULT NULL,
  `sr_20100000` decimal(20,0) DEFAULT NULL,
  `ct_20100000` decimal(20,0) DEFAULT NULL,
  `cu_20100000` decimal(20,0) DEFAULT NULL,
  `sl_20100000` decimal(20,0) DEFAULT NULL,
  `jm_20100000` decimal(20,0) DEFAULT NULL,
  `md_20200000` decimal(20,0) DEFAULT NULL,
  `tm_20200000` decimal(20,0) DEFAULT NULL,
  `ms_20200000` decimal(20,0) DEFAULT NULL,
  `ek_20200000` decimal(20,0) DEFAULT NULL,
  `lb_20200000` decimal(20,0) DEFAULT NULL,
  `sr_20200000` decimal(20,0) DEFAULT NULL,
  `ct_20200000` decimal(20,0) DEFAULT NULL,
  `cu_20200000` decimal(20,0) DEFAULT NULL,
  `sl_20200000` decimal(20,0) DEFAULT NULL,
  `jm_20200000` decimal(20,0) DEFAULT NULL,
  `md_20300000` decimal(20,0) DEFAULT NULL,
  `tm_20300000` decimal(20,0) DEFAULT NULL,
  `ms_20300000` decimal(20,0) DEFAULT NULL,
  `ek_20300000` decimal(20,0) DEFAULT NULL,
  `lb_20300000` decimal(20,0) DEFAULT NULL,
  `sr_20300000` decimal(20,0) DEFAULT NULL,
  `ct_20300000` decimal(20,0) DEFAULT NULL,
  `cu_20300000` decimal(20,0) DEFAULT NULL,
  `sl_20300000` decimal(20,0) DEFAULT NULL,
  `jm_20300000` decimal(20,0) DEFAULT NULL,
  `md_20400000` decimal(20,0) DEFAULT NULL,
  `tm_20400000` decimal(20,0) DEFAULT NULL,
  `ms_20400000` decimal(20,0) DEFAULT NULL,
  `ek_20400000` decimal(20,0) DEFAULT NULL,
  `lb_20400000` decimal(20,0) DEFAULT NULL,
  `sr_20400000` decimal(20,0) DEFAULT NULL,
  `ct_20400000` decimal(20,0) DEFAULT NULL,
  `cu_20400000` decimal(20,0) DEFAULT NULL,
  `sl_20400000` decimal(20,0) DEFAULT NULL,
  `jm_20400000` decimal(20,0) DEFAULT NULL,
  `md_20500000` decimal(20,0) DEFAULT NULL,
  `tm_20500000` decimal(20,0) DEFAULT NULL,
  `ms_20500000` decimal(20,0) DEFAULT NULL,
  `ek_20500000` decimal(20,0) DEFAULT NULL,
  `lb_20500000` decimal(20,0) DEFAULT NULL,
  `sr_20500000` decimal(20,0) DEFAULT NULL,
  `ct_20500000` decimal(20,0) DEFAULT NULL,
  `cu_20500000` decimal(20,0) DEFAULT NULL,
  `sl_20500000` decimal(20,0) DEFAULT NULL,
  `jm_20500000` decimal(20,0) DEFAULT NULL,
  `md_20600000` decimal(20,0) DEFAULT NULL,
  `tm_20600000` decimal(20,0) DEFAULT NULL,
  `ms_20600000` decimal(20,0) DEFAULT NULL,
  `ek_20600000` decimal(20,0) DEFAULT NULL,
  `lb_20600000` decimal(20,0) DEFAULT NULL,
  `sr_20600000` decimal(20,0) DEFAULT NULL,
  `ct_20600000` decimal(20,0) DEFAULT NULL,
  `cu_20600000` decimal(20,0) DEFAULT NULL,
  `sl_20600000` decimal(20,0) DEFAULT NULL,
  `jm_20600000` decimal(20,0) DEFAULT NULL,
  `md_29900000` decimal(20,0) DEFAULT NULL,
  `tm_29900000` decimal(20,0) DEFAULT NULL,
  `ms_29900000` decimal(20,0) DEFAULT NULL,
  `ek_29900000` decimal(20,0) DEFAULT NULL,
  `lb_29900000` decimal(20,0) DEFAULT NULL,
  `sr_29900000` decimal(20,0) DEFAULT NULL,
  `ct_29900000` decimal(20,0) DEFAULT NULL,
  `cu_29900000` decimal(20,0) DEFAULT NULL,
  `sl_29900000` decimal(20,0) DEFAULT NULL,
  `jm_29900000` decimal(20,0) DEFAULT NULL,
  `md_30000000` decimal(20,0) DEFAULT NULL,
  `tm_30000000` decimal(20,0) DEFAULT NULL,
  `ms_30000000` decimal(20,0) DEFAULT NULL,
  `ek_30000000` decimal(20,0) DEFAULT NULL,
  `lb_30000000` decimal(20,0) DEFAULT NULL,
  `sr_30000000` decimal(20,0) DEFAULT NULL,
  `ct_30000000` decimal(20,0) DEFAULT NULL,
  `cu_30000000` decimal(20,0) DEFAULT NULL,
  `sl_30000000` decimal(20,0) DEFAULT NULL,
  `jm_30000000` decimal(20,0) DEFAULT NULL,
  `penjelasan` text DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_perubahanekuitas_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- B.05.00 Laporan Arus Kas
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `aruskas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `c14010000` decimal(20,0) DEFAULT NULL,
  `c14020000` decimal(20,0) DEFAULT NULL,
  `c14030000` decimal(20,0) DEFAULT NULL,
  `c14040000` decimal(20,0) DEFAULT NULL,
  `c14050000` decimal(20,0) DEFAULT NULL,
  `c14060000` decimal(20,0) DEFAULT NULL,
  `c14070000` decimal(20,0) DEFAULT NULL,
  `c14080000` decimal(20,0) DEFAULT NULL,
  `c14090000` decimal(20,0) DEFAULT NULL,
  `c14100000` decimal(20,0) DEFAULT NULL,
  `c14110000` decimal(20,0) DEFAULT NULL,
  `c14120000` decimal(20,0) DEFAULT NULL,
  `c14130000` decimal(20,0) DEFAULT NULL,
  `c14140000` decimal(20,0) DEFAULT NULL,
  `c14150000` decimal(20,0) DEFAULT NULL,
  `c14160000` decimal(20,0) DEFAULT NULL,
  `c14170000` decimal(20,0) DEFAULT NULL,
  `c14180000` decimal(20,0) DEFAULT NULL,
  `c14190000` decimal(20,0) DEFAULT NULL,
  `c14200000` decimal(20,0) DEFAULT NULL,
  `c14210000` decimal(20,0) DEFAULT NULL,
  `c14220000` decimal(20,0) DEFAULT NULL,
  `c14230000` decimal(20,0) DEFAULT NULL,
  `c14240000` decimal(20,0) DEFAULT NULL,
  `c14250000` decimal(20,0) DEFAULT NULL,
  `c14260000` decimal(20,0) DEFAULT NULL,
  `c10000000` decimal(20,0) DEFAULT NULL,
  `c21010000` decimal(20,0) DEFAULT NULL,
  `c21020000` decimal(20,0) DEFAULT NULL,
  `c21030000` decimal(20,0) DEFAULT NULL,
  `c21040000` decimal(20,0) DEFAULT NULL,
  `c21990000` decimal(20,0) DEFAULT NULL,
  `c20000000` decimal(20,0) DEFAULT NULL,
  `c31010000` decimal(20,0) DEFAULT NULL,
  `c31020000` decimal(20,0) DEFAULT NULL,
  `c31030000` decimal(20,0) DEFAULT NULL,
  `c31990000` decimal(20,0) DEFAULT NULL,
  `c30000000` decimal(20,0) DEFAULT NULL,
  `c40000000` decimal(20,0) DEFAULT NULL,
  `c50000000` decimal(20,0) DEFAULT NULL,
  `c60000000` decimal(20,0) DEFAULT NULL,
  `p14010000` decimal(20,0) DEFAULT NULL,
  `p14020000` decimal(20,0) DEFAULT NULL,
  `p14030000` decimal(20,0) DEFAULT NULL,
  `p14040000` decimal(20,0) DEFAULT NULL,
  `p14050000` decimal(20,0) DEFAULT NULL,
  `p14060000` decimal(20,0) DEFAULT NULL,
  `p14070000` decimal(20,0) DEFAULT NULL,
  `p14080000` decimal(20,0) DEFAULT NULL,
  `p14090000` decimal(20,0) DEFAULT NULL,
  `p14100000` decimal(20,0) DEFAULT NULL,
  `p14110000` decimal(20,0) DEFAULT NULL,
  `p14120000` decimal(20,0) DEFAULT NULL,
  `p14130000` decimal(20,0) DEFAULT NULL,
  `p14140000` decimal(20,0) DEFAULT NULL,
  `p14150000` decimal(20,0) DEFAULT NULL,
  `p14160000` decimal(20,0) DEFAULT NULL,
  `p14170000` decimal(20,0) DEFAULT NULL,
  `p14180000` decimal(20,0) DEFAULT NULL,
  `p14190000` decimal(20,0) DEFAULT NULL,
  `p14200000` decimal(20,0) DEFAULT NULL,
  `p14210000` decimal(20,0) DEFAULT NULL,
  `p14220000` decimal(20,0) DEFAULT NULL,
  `p14230000` decimal(20,0) DEFAULT NULL,
  `p14240000` decimal(20,0) DEFAULT NULL,
  `p14250000` decimal(20,0) DEFAULT NULL,
  `p14260000` decimal(20,0) DEFAULT NULL,
  `p10000000` decimal(20,0) DEFAULT NULL,
  `p21010000` decimal(20,0) DEFAULT NULL,
  `p21020000` decimal(20,0) DEFAULT NULL,
  `p21030000` decimal(20,0) DEFAULT NULL,
  `p21040000` decimal(20,0) DEFAULT NULL,
  `p21990000` decimal(20,0) DEFAULT NULL,
  `p20000000` decimal(20,0) DEFAULT NULL,
  `p31010000` decimal(20,0) DEFAULT NULL,
  `p31020000` decimal(20,0) DEFAULT NULL,
  `p31030000` decimal(20,0) DEFAULT NULL,
  `p31990000` decimal(20,0) DEFAULT NULL,
  `p30000000` decimal(20,0) DEFAULT NULL,
  `p40000000` decimal(20,0) DEFAULT NULL,
  `p50000000` decimal(20,0) DEFAULT NULL,
  `p60000000` decimal(20,0) DEFAULT NULL,
  `penjelasan` text DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_aruskas_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- C.01.00 Laporan Akuntan Publik
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `laporanakuntan` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) NOT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `lapakuntan` varchar(4000) NOT NULL,
  `lapakuntanpdf` varchar(50) NOT NULL,
  `is_approved` tinyint(1) NOT NULL,
  `approved_by` varchar(20) NOT NULL,
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- D.00.00 Surat Pernyataan Direksi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `suratpernyataandireksi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) NOT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) NOT NULL,
  `kota` varchar(100) NOT NULL DEFAULT '',
  `tanggalsurat` date DEFAULT NULL,
  `suratpdf` varchar(50) NOT NULL DEFAULT '',
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spd_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- D.00.00 Surat Pernyataan Direksi (daftar direksi)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `suratpernyataandireksi_detail` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `surat_id` int(10) unsigned NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `nama` varchar(150) NOT NULL DEFAULT '',
  `jabatan` varchar(150) NOT NULL DEFAULT '',
  `telepon` varchar(30) NOT NULL DEFAULT '',
  `alamatkantor` varchar(500) NOT NULL DEFAULT '',
  `alamatdomisili` varchar(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_spdd_surat` (`surat_id`,`urutan`),
  CONSTRAINT `fk_spdd_surat` FOREIGN KEY (`surat_id`) REFERENCES `suratpernyataandireksi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- F.00.00 Dokumen Pendukung
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `dokumenpendukung` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `kota` varchar(100) DEFAULT NULL,
  `tanggalsurat` date DEFAULT NULL,
  `suratdireksi_pdf` varchar(60) DEFAULT NULL,
  `lembar_pdf` varchar(60) DEFAULT NULL,
  `pengendalian_pdf` varchar(60) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dokpend_bpr_periode` (`kodebpr`,`periode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- F.00.00 Dokumen Pendukung (anggota)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `dokumenpendukung_anggota` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dok_id` int(10) unsigned NOT NULL,
  `jenis` enum('direksi','dekom') NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `nama` varchar(150) NOT NULL,
  `jabatan` varchar(150) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `dok_jenis_urutan` (`dok_id`,`jenis`,`urutan`),
  CONSTRAINT `fk_dokpend_anggota` FOREIGN KEY (`dok_id`) REFERENCES `dokumenpendukung` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Cover PDF Laporan Tahunan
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Penjelasan lebih lanjut halaman daftar (mis. Jaringan Kantor)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tahunan_catatan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `halaman` varchar(40) NOT NULL,
  `teks` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tahunan_catatan` (`kodebpr`,`periode_id`,`halaman`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Komentar halaman (laporan tahunan & transparansi)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transparansi_comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subkategori` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `komentar` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `kodebpr` varchar(11) NOT NULL,
  `periode_id` int(10) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tc_page` (`kodebpr`,`periode_id`,`subkategori`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Status baca komentar laporan tahunan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `laporantahunan_comment_reads` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `kodebpr` varchar(20) NOT NULL,
  `periode_id` int(10) unsigned NOT NULL,
  `subkategori` varchar(50) NOT NULL,
  `last_read_id` int(10) unsigned NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ltcr_user_page` (`user_id`,`kodebpr`,`periode_id`,`subkategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Jaringan Kantor (Informasi BPR) — ditambahkan 10-12-2026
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Periode Laporan Penyelenggaraan Teknologi Informasi oleh BPR dan BPRS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `periode_ti` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `kodebpr` varchar(10) NOT NULL,
  `tahun` year(4) NOT NULL,
  `jenispelaporan` varchar(2) NOT NULL,
  `kategori` enum('R','K') NOT NULL DEFAULT 'R',
  `modalinti` bigint(20) NOT NULL,
  `totalaset` bigint(20) NOT NULL,
  `nomorsurat` varchar(30) NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_periode_ti_bpr_tahun` (`kodebpr`,`tahun`),
  KEY `idx_periode_ti_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- PEMERIKSAAN (jalankan setelah import): kolom 'kurang' harus 0 di semua baris.
-- Bila ada tabel lama di hosting dengan kolom lebih sedikit (dibuat sebelum update),
-- CREATE TABLE IF NOT EXISTS tidak menambah kolomnya — kirim hasil query ini untuk dibuatkan ALTER TABLE.
-- =====================================================================
SELECT t.nama AS tabel, t.harus AS kolom_seharusnya, COUNT(c.COLUMN_NAME) AS kolom_di_hosting,
       t.harus - COUNT(c.COLUMN_NAME) AS kurang
FROM (
    SELECT 'periode_tahunan' AS nama, 14 AS harus UNION ALL
    SELECT 'katapengantar' AS nama, 10 AS harus UNION ALL
    SELECT 'laporanberkelanjutan' AS nama, 47 AS harus UNION ALL
    SELECT 'infobpr_kantor' AS nama, 9 AS harus UNION ALL
    SELECT 'datapengurus' AS nama, 23 AS harus UNION ALL
    SELECT 'datapejabat' AS nama, 18 AS harus UNION ALL
    SELECT 'kepemilikan' AS nama, 16 AS harus UNION ALL
    SELECT 'riwayatbpr' AS nama, 24 AS harus UNION ALL
    SELECT 'ikhtisarkeuangan' AS nama, 19 AS harus UNION ALL
    SELECT 'kualitasaset' AS nama, 54 AS harus UNION ALL
    SELECT 'penjelasannpl' AS nama, 14 AS harus UNION ALL
    SELECT 'usahasignifikan' AS nama, 13 AS harus UNION ALL
    SELECT 'kebijaksanaanmanathn' AS nama, 10 AS harus UNION ALL
    SELECT 'strukturorganisasi' AS nama, 11 AS harus UNION ALL
    SELECT 'bidusahathn' AS nama, 12 AS harus UNION ALL
    SELECT 'titahunan' AS nama, 10 AS harus UNION ALL
    SELECT 'perkembanganpasar' AS nama, 9 AS harus UNION ALL
    SELECT 'jaringankantor' AS nama, 20 AS harus UNION ALL
    SELECT 'kerjasamabpr' AS nama, 15 AS harus UNION ALL
    SELECT 'komposisisdm' AS nama, 27 AS harus UNION ALL
    SELECT 'kegiatanpengembangan' AS nama, 14 AS harus UNION ALL
    SELECT 'posisikeuangan' AS nama, 124 AS harus UNION ALL
    SELECT 'labarugi' AS nama, 234 AS harus UNION ALL
    SELECT 'komitmenkontinjensi' AS nama, 54 AS harus UNION ALL
    SELECT 'perubahanekuitas' AS nama, 180 AS harus UNION ALL
    SELECT 'aruskas' AS nama, 92 AS harus UNION ALL
    SELECT 'laporanakuntan' AS nama, 9 AS harus UNION ALL
    SELECT 'suratpernyataandireksi' AS nama, 12 AS harus UNION ALL
    SELECT 'suratpernyataandireksi_detail' AS nama, 8 AS harus UNION ALL
    SELECT 'dokumenpendukung' AS nama, 11 AS harus UNION ALL
    SELECT 'dokumenpendukung_anggota' AS nama, 6 AS harus UNION ALL
    SELECT 'tahunancover' AS nama, 8 AS harus UNION ALL
    SELECT 'periode_ti' AS nama, 11 AS harus UNION ALL
    SELECT 'tahunan_catatan' AS nama, 8 AS harus UNION ALL
    SELECT 'transparansi_comments' AS nama, 8 AS harus UNION ALL
    SELECT 'laporantahunan_comment_reads' AS nama, 7 AS harus
) t
LEFT JOIN information_schema.COLUMNS c ON c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = t.nama
GROUP BY t.nama, t.harus
ORDER BY kurang DESC, t.nama;

-- =====================================================================
-- TABEL infobpr (sudah ada di hosting): tambah 2 kolom "tidak memiliki" Jaringan Kantor.
-- Jalankan SEKALI. Bila muncul error "Duplicate column name", kolom sudah ada (abaikan).
-- =====================================================================
ALTER TABLE `infobpr` ADD COLUMN `tanpa_cabang` tinyint(1) NOT NULL DEFAULT 0, ADD COLUMN `tanpa_kas` tinyint(1) NOT NULL DEFAULT 0;
-- =====================================================================
-- TABEL tahunancover (sudah ada di hosting, 7 kolom): tambah kolom cover Laporan Berkelanjutan.
-- Jalankan SEKALI. Bila muncul error "Duplicate column name", kolom sudah ada (abaikan).
-- =====================================================================
ALTER TABLE `tahunancover` ADD COLUMN `cover_lb` varchar(120) DEFAULT NULL AFTER `cover`;
