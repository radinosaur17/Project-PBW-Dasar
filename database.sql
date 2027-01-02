-- ==========================================================
-- Database Schema & Seed Data: Dino'sJEPRET (Project-PBW-UAS)
-- Engine: MySQL 8 / MariaDB (utf8mb4)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `webDinosJEPRET`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `webDinosJEPRET`;

-- ----------------------------------------------------------
-- 1. Tabel `user`
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `foto` VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. Tabel `article`
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(255) NOT NULL,
  `isi` TEXT NOT NULL,
  `gambar` VARCHAR(255) NOT NULL DEFAULT '',
  `tanggal` DATETIME NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `mood` ENUM('positif','netral','negatif') DEFAULT NULL,
  `suasana` VARCHAR(30) DEFAULT NULL,
  `ringkasan` TEXT DEFAULT NULL,
  `ai_status` ENUM('belum','sukses','gagal','manual') NOT NULL DEFAULT 'belum',
  INDEX `idx_article_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 3. Tabel `tags` & `article_tags`
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tags` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `article_tags` (
  `article_id` INT NOT NULL,
  `tag_id` INT NOT NULL,
  PRIMARY KEY (`article_id`, `tag_id`),
  CONSTRAINT `fk_at_article` FOREIGN KEY (`article_id`) REFERENCES `article`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_at_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 4. Tabel `gallery`
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(255) NOT NULL,
  `kategori` VARCHAR(50) NOT NULL DEFAULT 'Umum',
  `alt_text` VARCHAR(255) NOT NULL DEFAULT '',
  `gambar` VARCHAR(255) NOT NULL,
  `tanggal` DATETIME NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `ai_status` ENUM('belum','sukses','gagal','manual') NOT NULL DEFAULT 'belum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 5. Tabel `ai_logs`
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_logs` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `target_type` ENUM('article','gallery','refleksi') NOT NULL,
  `target_id` INT DEFAULT NULL,
  `provider` VARCHAR(30) NOT NULL DEFAULT 'gemini',
  `status` ENUM('sukses','gagal') NOT NULL,
  `response_raw` TEXT,
  `error_message` TEXT,
  `created_at` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 6. Tabel `monthly_reflections` (Bonus Refleksi Bulanan)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `monthly_reflections` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `bulan` CHAR(7) NOT NULL UNIQUE,
  `ringkasan` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- SEED DATA AWAL
-- ==========================================================

-- Akun demo default:
--   admin / 123456
--   dosen / demo1234
INSERT INTO `user` (`username`, `password`, `foto`) VALUES
('admin', '$2y$12$ZpH1qvcIrKTpu9/IvFJ6PuLUfrKYKzA3T3xZ6lca1iZYkoDKm9zYK', 'foto-profile.png'),
('dosen', '$2y$12$nnKn.C66t.39NWn1F6K/c.LtGLudQR.UYym0QfSpFghTNjkLcjOke', '')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

-- 5 Artikel awal Dino'sJEPRET
INSERT INTO `article` (`judul`, `isi`, `gambar`, `tanggal`, `username`, `mood`, `suasana`, `ringkasan`, `ai_status`) VALUES
(
  'The Basket Ball Backyard Through the Iron Net',
  'Di balik pagar besi halaman sekolah, lapangan basket terlihat tenang pada pagi hari. Cahaya matahari menyinari permukaan lapangan dan menghadirkan kenangan masa sekolah yang hangat dan sederhana.',
  'IMG_20230613_082317.jpg',
  '2023-06-13 08:23:17',
  'admin',
  NULL, NULL, NULL, 'belum'
),
(
  'A Pinecone''s Morning Light',
  'Buah pinus dan daun kering yang jatuh di tanah tampak begitu hidup saat disinari matahari pagi. Momen kecil di alam seperti ini selalu mengingatkan bahwa ketenangan bisa ditemukan dari hal sederhana.',
  'IMG_20230924_061703.jpg',
  '2023-09-24 06:17:03',
  'admin',
  NULL, NULL, NULL, 'belum'
),
(
  'Graffiti''s Over The Kota Lama''s Street',
  'Menjelajahi lorong Kota Lama di sore hari membawa kejutan berupa mural warna-warni yang kontras dengan bangunan tuanya. Perpaduan seni jalanan dan arsitektur klasik menciptakan cerita visual yang menarik.',
  'IMG_20230924_173158.jpg',
  '2023-09-24 17:31:58',
  'admin',
  NULL, NULL, NULL, 'belum'
),
(
  'A Blue World Underwater',
  'Cahaya biru akuarium yang memantul pada ikan dan terumbu karang menghadirkan suasana damai seperti berada di dunia lain. Berdiri sejenak memperhatikan gerakan ikan terasa sangat menenangkan setelah hari yang panjang.',
  'IMG_20241110_204839.jpg',
  '2024-11-10 20:48:39',
  'admin',
  NULL, NULL, NULL, 'belum'
),
(
  'Meongnya Dino',
  'Kucing putih bercorak hitam kesayangan Dino duduk santai di dalam pot tanaman seolah menjadi pemilik rumah. Ekspresi polos dan tingkah lucunya selalu berhasil membuat hari terasa lebih ceria.',
  'IMG_20250131_111430_first.jpg',
  '2025-01-31 11:14:30',
  'admin',
  NULL, NULL, NULL, 'belum'
);

-- 8 Data awal Gallery (sesuai foto di folder img/)
INSERT INTO `gallery` (`judul`, `kategori`, `alt_text`, `gambar`, `tanggal`, `username`, `ai_status`) VALUES
('The Basket Ball Backyard Through the Iron Net', 'School', 'Pemandangan lapangan basket dari balik pagar besi', 'IMG_20230613_082317.jpg', '2023-06-13 08:23:17', 'admin', 'manual'),
('A Pinecone''s Morning Light', 'Alam', 'Buah pinus dan daun kering disinari matahari pagi', 'IMG_20230924_061703.jpg', '2023-09-24 06:17:03', 'admin', 'manual'),
('Graffiti''s Over The Kota Lama''s Street', 'Arsitektur', 'Mural warna-warni di lorong Kota Lama', 'IMG_20230924_173158.jpg', '2023-09-24 17:31:58', 'admin', 'manual'),
('Kuta''s Sky, Crowded', 'Alam', 'Awan putih dan garis laut di pantai Kuta', 'IMG_20240712_173626.jpg', '2024-07-12 17:36:26', 'admin', 'manual'),
('Story of The Pura', 'Arsitektur', 'Bangunan pura dengan ornamen berwarna emas', 'IMG_20240713_103207.jpg', '2024-07-13 10:32:07', 'admin', 'manual'),
('A Quiet Garden Corner', 'Alam', 'Patung di tengah taman hijau dan kolam', 'IMG_20240713_172235.jpg', '2024-07-13 17:22:35', 'admin', 'manual'),
('A Blue World Underwater', 'Hewan', 'Akuarium biru dengan ikan dan terumbu karang', 'IMG_20241110_204839.jpg', '2024-11-10 20:48:39', 'admin', 'manual'),
('Meongnya Dino', 'Hewan', 'Kucing putih bercorak hitam duduk di pot tanaman', 'IMG_20250131_111430_first.jpg', '2025-01-31 11:14:30', 'admin', 'manual');
