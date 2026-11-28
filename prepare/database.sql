-- Database untuk Web Pendaftaran Esports
-- Cara pakai di phpMyAdmin XAMPP:
-- 1. Buka http://localhost/phpmyadmin
-- 2. Klik tab "Import" (atau tab "SQL")
-- 3. Pilih file database.sql ini lalu klik "Go" / "Kirim"

CREATE DATABASE IF NOT EXISTS `db_esports`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_esports`;

CREATE TABLE IF NOT EXISTS `pendaftar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `ttl` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `screenshot_ml` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
