-- Migrasi untuk database lama (dibuat sebelum perbaikan Desember 2026).
-- Aman dijalankan ulang. Membutuhkan MariaDB (bawaan XAMPP); MySQL 8 tidak mendukung "ADD COLUMN IF NOT EXISTS".
USE db_absensi_magang;

ALTER TABLE sesi_absensi
  ADD COLUMN IF NOT EXISTS toleransi_menit INT NOT NULL DEFAULT 15 AFTER radius_meter;

ALTER TABLE absensi
  ADD COLUMN IF NOT EXISTS checkout_latitude DECIMAL(10,7) DEFAULT NULL AFTER longitude,
  ADD COLUMN IF NOT EXISTS checkout_longitude DECIMAL(10,7) DEFAULT NULL AFTER checkout_latitude;

-- Riwayat absensi tidak lagi ikut terhapus saat peserta/sesi dihapus.
ALTER TABLE absensi DROP FOREIGN KEY fk_absensi_peserta, DROP FOREIGN KEY fk_absensi_sesi;
ALTER TABLE absensi
  ADD CONSTRAINT fk_absensi_peserta FOREIGN KEY(peserta_id) REFERENCES peserta(id) ON DELETE RESTRICT,
  ADD CONSTRAINT fk_absensi_sesi FOREIGN KEY(sesi_id) REFERENCES sesi_absensi(id) ON DELETE RESTRICT;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(10) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  username VARCHAR(50) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_scope_ip(scope, ip, created_at)
) ENGINE=InnoDB;
