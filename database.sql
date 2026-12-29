CREATE DATABASE IF NOT EXISTS iwash
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE iwash;

CREATE TABLE IF NOT EXISTS users (
  id INT NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin_kasir','owner') NOT NULL DEFAULT 'admin_kasir',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pelanggan (
  id INT NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(20) DEFAULT NULL,
  alamat VARCHAR(255) DEFAULT NULL,
  catatan TEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS layanan (
  id INT NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  jenis ENUM('kiloan','satuan','dry_cleaning') NOT NULL,
  satuan VARCHAR(20) NOT NULL,
  harga INT NOT NULL,
  durasi_jam SMALLINT UNSIGNED NOT NULL DEFAULT 48,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transaksi (
  id INT NOT NULL AUTO_INCREMENT,
  no_order VARCHAR(20) NOT NULL,
  pelanggan_id INT NOT NULL,
  layanan_id INT NOT NULL,
  jumlah DECIMAL(8,2) NOT NULL,
  harga_satuan INT NOT NULL,
  total INT NOT NULL,
  status ENUM('diproses','dicuci','disetrika','selesai','diambil') NOT NULL DEFAULT 'diproses',
  user_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  catatan TEXT DEFAULT NULL,
  estimasi_selesai DATETIME DEFAULT NULL,
  diskon INT NOT NULL DEFAULT 0,
  metode_pembayaran ENUM('tunai','transfer','qris') NOT NULL DEFAULT 'tunai',
  status_pembayaran ENUM('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas',
  uang_diterima INT NOT NULL DEFAULT 0,
  kembalian INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_transaksi_no_order (no_order),
  KEY ix_transaksi_pelanggan (pelanggan_id),
  KEY ix_transaksi_layanan (layanan_id),
  KEY ix_transaksi_user (user_id),
  KEY ix_transaksi_created (created_at),
  CONSTRAINT fk_transaksi_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES pelanggan (id),
  CONSTRAINT fk_transaksi_layanan FOREIGN KEY (layanan_id) REFERENCES layanan (id),
  CONSTRAINT fk_transaksi_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pembayaran (
  id INT NOT NULL AUTO_INCREMENT,
  transaksi_id INT NOT NULL,
  jumlah INT NOT NULL,
  metode ENUM('tunai','transfer','qris') NOT NULL DEFAULT 'tunai',
  user_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_pembayaran_transaksi (transaksi_id),
  CONSTRAINT fk_pembayaran_transaksi FOREIGN KEY (transaksi_id) REFERENCES transaksi (id),
  CONSTRAINT fk_pembayaran_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS riwayat_status (
  id INT NOT NULL AUTO_INCREMENT,
  transaksi_id INT NOT NULL,
  status ENUM('diproses','dicuci','disetrika','selesai','diambil') NOT NULL,
  user_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_riwayat_transaksi (transaksi_id),
  CONSTRAINT fk_riwayat_transaksi FOREIGN KEY (transaksi_id) REFERENCES transaksi (id),
  CONSTRAINT fk_riwayat_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users
  MODIFY role ENUM('owner','admin','kasir','admin_kasir') NOT NULL DEFAULT 'admin_kasir';

UPDATE users SET role = 'admin_kasir' WHERE role IN ('admin','kasir');

ALTER TABLE users
  MODIFY role ENUM('owner','admin_kasir') NOT NULL DEFAULT 'admin_kasir';

ALTER TABLE pelanggan
  ADD COLUMN IF NOT EXISTS catatan TEXT DEFAULT NULL;

ALTER TABLE layanan
  ADD COLUMN IF NOT EXISTS durasi_jam SMALLINT UNSIGNED NOT NULL DEFAULT 48;

ALTER TABLE transaksi
  ADD COLUMN IF NOT EXISTS catatan TEXT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS estimasi_selesai DATETIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS diskon INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS metode_pembayaran ENUM('tunai','transfer','qris') NOT NULL DEFAULT 'tunai',
  ADD COLUMN IF NOT EXISTS status_pembayaran ENUM('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas',
  ADD COLUMN IF NOT EXISTS uang_diterima INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS kembalian INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS transaksi_item (
  id INT NOT NULL AUTO_INCREMENT,
  transaksi_id INT NOT NULL,
  layanan_id INT DEFAULT NULL,
  nama_layanan VARCHAR(120) NOT NULL,
  satuan VARCHAR(20) NOT NULL,
  jumlah DECIMAL(8,2) NOT NULL,
  harga_satuan INT NOT NULL,
  subtotal INT NOT NULL,
  durasi_jam SMALLINT UNSIGNED NOT NULL DEFAULT 48,
  PRIMARY KEY (id),
  KEY ix_transaksi_item_order (transaksi_id),
  CONSTRAINT fk_transaksi_item_order FOREIGN KEY (transaksi_id) REFERENCES transaksi (id) ON DELETE CASCADE,
  CONSTRAINT fk_transaksi_item_layanan FOREIGN KEY (layanan_id) REFERENCES layanan (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE transaksi t
LEFT JOIN (
  SELECT transaksi_id, SUM(jumlah) AS paid, SUBSTRING_INDEX(GROUP_CONCAT(metode ORDER BY id DESC), ',', 1) AS metode
  FROM pembayaran
  GROUP BY transaksi_id
) p ON p.transaksi_id = t.id
SET t.status_pembayaran = IF(COALESCE(p.paid, 0) >= t.total, 'lunas', 'belum_lunas'),
    t.metode_pembayaran = COALESCE(p.metode, t.metode_pembayaran),
    t.uang_diterima = IF(COALESCE(p.metode, t.metode_pembayaran) = 'tunai', COALESCE(p.paid, 0), 0)
WHERE t.status_pembayaran = 'belum_lunas' OR p.transaksi_id IS NOT NULL;

INSERT INTO layanan (nama, jenis, satuan, harga, durasi_jam, aktif)
SELECT seed.nama, seed.jenis, seed.satuan, seed.harga, seed.durasi_jam, 1
FROM (
  SELECT 'Cuci + Setrika Reguler' AS nama, 'kiloan' AS jenis, 'kg' AS satuan, 7000 AS harga, 48 AS durasi_jam
  UNION ALL SELECT 'Cuci + Setrika Express', 'kiloan', 'kg', 12000, 24
  UNION ALL SELECT 'Setrika saja', 'kiloan', 'kg', 5000, 24
  UNION ALL SELECT 'Cuci kering lipat', 'kiloan', 'kg', 5000, 48
  UNION ALL SELECT 'Bed cover', 'satuan', 'pcs', 35000, 72
  UNION ALL SELECT 'Jaket / Jas', 'satuan', 'pcs', 25000, 48
  UNION ALL SELECT 'Dry cleaning kemeja', 'dry_cleaning', 'pcs', 15000, 48
  UNION ALL SELECT 'Dry cleaning jas', 'dry_cleaning', 'pcs', 45000, 72
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM layanan);
