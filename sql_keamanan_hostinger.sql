-- =====================================================================
-- Panel Keamanan Admin — SQL untuk hosting (Hostinger, MySQL 8 / MariaDB 10.4+)
-- Dibuat 15-12-2026. Sama dengan migrasi 2026-12-15-090000_CreateKeamananTables.
--
-- AMAN: CREATE TABLE IF NOT EXISTS + indeks hanya ditambah bila belum ada.
-- Tidak ada DROP/DELETE/UPDATE — data tidak tersentuh, boleh dijalankan berulang.
-- Cara: phpMyAdmin (hPanel > Databases > phpMyAdmin) > pilih database > tab SQL
--       > tempel seluruh isi file ini > Go. Lalu lihat hasil PEMERIKSAAN di bawah.
--
-- Isi:
--   1. keamanan_sesi       — aktivitas sesi login (pengguna aktif, paksa keluar)
--   2. keamanan_ip_blokir  — daftar IP yang diblokir Admin
--   3. keamanan_audit      — catatan tindakan keamanan oleh Admin
--   4. Indeks auth_logins  — mempercepat log & deteksi percobaan login gagal (tabel Myth Auth)
-- =====================================================================

SET NAMES utf8mb4;

-- 1. Aktivitas sesi (diperbarui paling sering 1x per menit per pengguna)
--    token = penanda tetap satu sesi login (ID sesi PHP berganti tiap 5 menit); session_id = ID sesi PHP terkini
CREATE TABLE IF NOT EXISTS `keamanan_sesi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `token` varchar(64) NOT NULL,
  `session_id` varchar(128) NOT NULL DEFAULT '',
  `user_id` int(10) unsigned NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `last_url` varchar(255) NOT NULL DEFAULT '',
  `first_seen` datetime NOT NULL,
  `last_seen` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `revoked` tinyint(1) NOT NULL DEFAULT 0,
  `revoked_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_keamanan_sesi_token` (`token`),
  KEY `idx_keamanan_sesi_seen` (`last_seen`),
  KEY `idx_keamanan_sesi_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. IP diblokir (expires_at NULL = permanen)
CREATE TABLE IF NOT EXISTS `keamanan_ip_blokir` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `alasan` varchar(255) NOT NULL DEFAULT '',
  `blocked_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_keamanan_ip_blokir_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Catatan tindakan Admin
CREATE TABLE IF NOT EXISTS `keamanan_audit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `target` varchar(255) NOT NULL DEFAULT '',
  `detail` varchar(500) NOT NULL DEFAULT '',
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_keamanan_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Indeks auth_logins (hanya bila belum ada)
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `auth_logins` ADD INDEX `idx_auth_logins_date` (`date`)', 'DO 0')
  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'auth_logins' AND INDEX_NAME = 'idx_auth_logins_date');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `auth_logins` ADD INDEX `idx_auth_logins_ip_date` (`ip_address`(45), `date`)', 'DO 0')
  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'auth_logins' AND INDEX_NAME = 'idx_auth_logins_ip_date');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- =====================================================================
-- PEMERIKSAAN — hasil yang benar: keamanan_audit 7 | keamanan_ip_blokir 6 | keamanan_sesi 12 | indeks auth_logins 2
-- =====================================================================
SELECT TABLE_NAME AS tabel, COUNT(*) AS kolom FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('keamanan_sesi', 'keamanan_ip_blokir', 'keamanan_audit')
GROUP BY TABLE_NAME ORDER BY TABLE_NAME;
SELECT COUNT(DISTINCT INDEX_NAME) AS `indeks auth_logins` FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'auth_logins' AND INDEX_NAME IN ('idx_auth_logins_date', 'idx_auth_logins_ip_date');
