CREATE DATABASE IF NOT EXISTS museum_wayang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE museum_wayang;

CREATE TABLE IF NOT EXISTS admin (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS info_museum (
  kunci VARCHAR(50) PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  isi MEDIUMTEXT,
  diubah TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gambar_pendukung (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kunci VARCHAR(50) NOT NULL,
  berkas VARCHAR(255) NOT NULL,
  keterangan VARCHAR(255) NULL,
  urutan INT NOT NULL DEFAULT 0,
  INDEX idx_gambar_kunci (kunci)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS koleksi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(200) NOT NULL,
  jenis VARCHAR(100) NOT NULL DEFAULT '',
  kategori VARCHAR(100) NOT NULL DEFAULT '',
  deskripsi TEXT NULL,
  karakteristik TEXT NULL,
  filosofi TEXT NULL,
  foto VARCHAR(255) NULL,
  audio VARCHAR(255) NULL,
  status ENUM('aktif','arsip') NOT NULL DEFAULT 'aktif',
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_koleksi_status (status, jenis, kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS scene (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  panorama VARCHAR(255) NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hotspot (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scene_id INT UNSIGNED NOT NULL,
  judul VARCHAR(150) NOT NULL,
  deskripsi TEXT NULL,
  tipe ENUM('info','koleksi','pindah') NOT NULL DEFAULT 'info',
  koleksi_id INT UNSIGNED NULL,
  scene_tujuan_id INT UNSIGNED NULL,
  posisi_x DECIMAL(5,2) NOT NULL DEFAULT 50,
  posisi_y DECIMAL(5,2) NOT NULL DEFAULT 50,
  audio VARCHAR(255) NULL,
  CONSTRAINT fk_hotspot_scene FOREIGN KEY (scene_id) REFERENCES scene(id) ON DELETE CASCADE,
  CONSTRAINT fk_hotspot_koleksi FOREIGN KEY (koleksi_id) REFERENCES koleksi(id) ON DELETE SET NULL,
  CONSTRAINT fk_hotspot_tujuan FOREIGN KEY (scene_tujuan_id) REFERENCES scene(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pengaturan (
  kunci VARCHAR(50) PRIMARY KEY,
  nilai TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pesan_kontak (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  pesan TEXT NOT NULL,
  sudah_dibaca TINYINT(1) NOT NULL DEFAULT 0,
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data awal. Teks profil dan sejarah disusun ulang dari referensi Museum Wayang Sendang Mas.
-- Bagian yang belum tersedia diberi penanda [REAL DATA] agar tidak tampil sebagai fakta.
INSERT IGNORE INTO info_museum (kunci, judul, isi) VALUES
('profil', 'Profil Museum',
'Museum Wayang Sendang Mas, yang juga dikenal sebagai Museum Wayang Banyumas, terletak di kompleks pusat pemerintahan lama Kabupaten Banyumas, Jawa Tengah.

Koleksi utama museum ini adalah wayang gaya Banyumasan (Gagrag Banyumasan), terutama tokoh Bawor yang hanya ada dalam wayang Banyumasan. Nama Sendang Mas merupakan akronim dari Seni Pedalangan Banyumas.

Museum dikelola oleh Dinas Pemuda, Olahraga, Kebudayaan dan Pariwisata Kabupaten Banyumas.'),
('sejarah', 'Sejarah Museum',
'Pembangunan padepokan Museum Wayang Sendang Mas dimulai pada tahun 1982 berdasarkan Surat Keputusan Bupati Kepala Daerah Tingkat II Banyumas Nomor 430/37/51 tanggal 17 April 1982.

Gagasan pendirian museum datang dari Gubernur Jawa Tengah periode 1974 sampai 1982, Soepardjo Roestam, bersama para tokoh Banyumas. Bangunan museum diresmikan pada 31 Desember 1983 oleh Ketua Sekretariat Nasional Pewayangan Indonesia (SENAWANGI).

Pada tahun 1984, pengelolaan museum dilakukan oleh Departemen Pendidikan dan Kebudayaan Kabupaten Banyumas. Pada 31 Juli 1989, pengelolaan diserahkan kepada Dinas Pariwisata Kabupaten Banyumas.'),
('program', 'Program Museum',
'[REAL DATA] Isi program museum belum diisi oleh pengelola. Silakan lengkapi melalui menu Informasi Museum pada halaman admin.'),
('wayang_banyumasan', 'Wayang Banyumasan',
'Wayang Gagrag Banyumasan adalah gaya pewayangan yang berkembang di wilayah Banyumas. Tokoh Bawor menjadi salah satu ciri khas yang hanya dijumpai dalam wayang Banyumasan.

[REAL DATA] Karakteristik gaya Banyumasan, seperti bentuk, warna, dan cara pementasan, belum diisi oleh pengelola.'),
('lokasi_jam', 'Lokasi & Jam Kunjungan',
'[REAL DATA] Alamat lengkap, jam buka, dan hari libur belum diisi oleh pengelola. Silakan lengkapi melalui menu Tiket dan Kontak pada halaman admin.');

INSERT IGNORE INTO scene (judul, slug, urutan) VALUES
('Area Pamer 1', 'area-pamer-1', 1),
('Area Pamer 2', 'area-pamer-2', 2),
('Area Pamer 3', 'area-pamer-3', 3);

INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES
('url_dolan', ''),
('cp_nama', ''),
('cp_telp', ''),
('tarif', ''),
('jadwal', ''),
('alamat', ''),
('telp_umum', ''),
('email', '');
