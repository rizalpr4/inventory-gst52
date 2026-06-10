-- ============================================================
-- DATABASE: inventory_gst52 v3.0
-- CV. Global Star Teknindo
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `inventory_gst52`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `inventory_gst52`;

-- ============================================================
-- TABEL: users
-- ============================================================
CREATE TABLE `users` (
  `id_user`      INT(11)      NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(50)  NOT NULL,
  `password`     VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `role`         ENUM('admin','kepala_gudang','staf_gudang') NOT NULL DEFAULT 'staf_gudang',
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password: password123
INSERT INTO `users` (`username`,`password`,`nama_lengkap`,`role`) VALUES
('admin',    '$2y$10$nrwWPVjEXHTF8I4WSKBNf.uU5mBPUYHuncRgIdp5SO7z8v.1XNjFy', 'Administrator',       'admin'),
('kaGudang', '$2y$10$nrwWPVjEXHTF8I4WSKBNf.uU5mBPUYHuncRgIdp5SO7z8v.1XNjFy', 'Kepala Gudang GST52', 'kepala_gudang'),
('staf1',    '$2y$10$nrwWPVjEXHTF8I4WSKBNf.uU5mBPUYHuncRgIdp5SO7z8v.1XNjFy', 'Staf Gudang 1',       'staf_gudang'),
('staf2',    '$2y$10$nrwWPVjEXHTF8I4WSKBNf.uU5mBPUYHuncRgIdp5SO7z8v.1XNjFy', 'Staf Gudang 2',       'staf_gudang');

-- ============================================================
-- TABEL: kategori
-- ============================================================
CREATE TABLE `kategori` (
  `id_kategori`   INT(11)      NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `kategori` (`nama_kategori`) VALUES
('Industrial'),('Auto Care'),('Health Care'),('House Hold');

-- ============================================================
-- TABEL: supplier
-- Kode format: SUP-[Inisial]-[Angka]
-- ============================================================
CREATE TABLE `supplier` (
  `id_supplier`   INT(11)      NOT NULL AUTO_INCREMENT,
  `kode_supplier` VARCHAR(20)  NOT NULL,
  `nama_supplier` VARCHAR(150) NOT NULL,
  `alamat`        TEXT         DEFAULT NULL,
  `telepon`       VARCHAR(20)  DEFAULT NULL,
  `email`         VARCHAR(100) DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_supplier`),
  UNIQUE KEY `kode_supplier` (`kode_supplier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `supplier` (`kode_supplier`,`nama_supplier`,`alamat`,`telepon`,`email`) VALUES
('SUP-AP1', 'PT Aerosol Prima',         'Jl. Industri Raya No.12, Bekasi',    '021-88112233', 'aerosol@prima.co.id'),
('SUP-KJ2', 'CV Kimia Jaya',            'Jl. Raya Bogor KM 32, Bogor',        '0251-8812345', 'info@kimiajaya.com'),
('SUP-BK3', 'PT Bahan Kimia Nusantara', 'Jl. Gatot Subroto No.88, Jakarta',   '021-52901234', 'bkn@nusantara.co.id');

-- ============================================================
-- TABEL: barang
-- Kode format: [KAT]-[NAMA]-[UKURAN lengkap]
-- ============================================================
CREATE TABLE `barang` (
  `id_barang`    INT(11)      NOT NULL AUTO_INCREMENT,
  `kode_barang`  VARCHAR(30)  NOT NULL,
  `nama_barang`  VARCHAR(200) NOT NULL,
  `id_kategori`  INT(11)      NOT NULL,
  `ukuran`       VARCHAR(30)  DEFAULT NULL,
  `satuan`       VARCHAR(20)  NOT NULL,
  `stok`         INT(11)      NOT NULL DEFAULT 0,
  `stok_minimum` INT(11)      NOT NULL DEFAULT 10,
  `keterangan`   TEXT         DEFAULT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_barang`),
  UNIQUE KEY `kode_barang` (`kode_barang`),
  KEY `id_kategori` (`id_kategori`),
  CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori`(`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kode: format manual, ukuran ditulis lengkap (400ML / 1LTR / 500ML)
INSERT INTO `barang` (`kode_barang`,`nama_barang`,`id_kategori`,`ukuran`,`satuan`,`stok`,`stok_minimum`) VALUES
('IND-MK-400ML',  'GST52 Mold Killer Aerosol', 1, '400ML', 'Kaleng', 120, 20),
('ATC-CC-350ML',  'GST52 Contact Cleaner',     2, '350ML', 'Kaleng',  85, 15),
('HLC-AF-280ML',  'GST52 Air Freshener',        3, '280ML', 'Kaleng',  15, 20),
('HHD-AR-500ML',  'GST52 Anti Rayap',           4, '500ML', 'Botol',    4, 15),
('ATC-CL-400ML',  'GST52 Chain Lubricant',      2, '400ML', 'Kaleng',  60, 15),
('HLC-DI-1LTR',   'GST52 Disinfektan',          3, '1LTR',  'Botol',   38, 10),
('IND-PM-1LTR',   'GST52 Pelumas Mesin',        1, '1LTR',  'Botol',   12, 15),
('ATC-UC-500ML',  'GST52 Under Coat',           2, '500ML', 'Kaleng',  45, 10),
('HLC-HS-500ML',  'GST52 Hand Sanitizer',       3, '500ML', 'Botol',   30, 10),
('HHD-BR-400ML',  'GST52 Bathroom Cleaner',     4, '400ML', 'Botol',   22, 10);

-- ============================================================
-- TABEL: barang_masuk (+ kolom dokumen untuk upload)
-- ============================================================
CREATE TABLE `barang_masuk` (
  `id_masuk`       INT(11)      NOT NULL AUTO_INCREMENT,
  `no_penerimaan`  VARCHAR(30)  NOT NULL,
  `id_barang`      INT(11)      NOT NULL,
  `id_supplier`    INT(11)      DEFAULT NULL,
  `jumlah`         INT(11)      NOT NULL,
  `no_surat_jalan` VARCHAR(50)  DEFAULT NULL,
  `dokumen`        VARCHAR(255) DEFAULT NULL,
  `tanggal_masuk`  DATE         NOT NULL,
  `keterangan`     TEXT         DEFAULT NULL,
  `id_user`        INT(11)      NOT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_masuk`),
  UNIQUE KEY `no_penerimaan` (`no_penerimaan`),
  KEY `id_barang`   (`id_barang`),
  KEY `id_supplier` (`id_supplier`),
  KEY `id_user`     (`id_user`),
  CONSTRAINT `fk_masuk_barang`   FOREIGN KEY (`id_barang`)   REFERENCES `barang`(`id_barang`),
  CONSTRAINT `fk_masuk_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier`(`id_supplier`),
  CONSTRAINT `fk_masuk_user`     FOREIGN KEY (`id_user`)     REFERENCES `users`(`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `barang_masuk` (`no_penerimaan`,`id_barang`,`id_supplier`,`jumlah`,`no_surat_jalan`,`tanggal_masuk`,`keterangan`,`id_user`) VALUES
('MSK-2026-001', 1, 1, 50, 'SJ-001/IV/2026', '2026-04-01', 'Stok awal', 1),
('MSK-2026-002', 2, 2, 30, 'SJ-002/IV/2026', '2026-04-05', 'Stok awal', 1),
('MSK-2026-003', 4, 1, 20, 'SJ-003/IV/2026', '2026-04-10', 'Restock',   1),
('MSK-2026-004', 1, 1, 50, 'SJ-004/IV/2026', '2026-04-20', 'Batch baru',1),
('MSK-2026-005', 2, 2, 30, 'SJ-005/IV/2026', '2026-04-22', 'Rutin',     1);

-- ============================================================
-- TABEL: barang_keluar
-- ============================================================
CREATE TABLE `barang_keluar` (
  `id_keluar`      INT(11)      NOT NULL AUTO_INCREMENT,
  `no_pengeluaran` VARCHAR(30)  NOT NULL,
  `id_barang`      INT(11)      NOT NULL,
  `jumlah`         INT(11)      NOT NULL,
  `tujuan`         VARCHAR(200) DEFAULT NULL,
  `keperluan`      ENUM('Penjualan','Pemakaian Internal','Retur') NOT NULL DEFAULT 'Penjualan',
  `tanggal_keluar` DATE         NOT NULL,
  `keterangan`     TEXT         DEFAULT NULL,
  `id_user`        INT(11)      NOT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_keluar`),
  UNIQUE KEY `no_pengeluaran` (`no_pengeluaran`),
  KEY `id_barang` (`id_barang`),
  KEY `id_user`   (`id_user`),
  CONSTRAINT `fk_keluar_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang`(`id_barang`),
  CONSTRAINT `fk_keluar_user`   FOREIGN KEY (`id_user`)   REFERENCES `users`(`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `barang_keluar` (`no_pengeluaran`,`id_barang`,`jumlah`,`tujuan`,`keperluan`,`tanggal_keluar`,`keterangan`,`id_user`) VALUES
('KLR-2026-001', 2, 10, 'Toko Sejahtera',  'Penjualan', '2026-04-05', 'Rutin',  3),
('KLR-2026-002', 6,  5, 'Klinik Sehat',    'Penjualan', '2026-04-15', 'Order',  3),
('KLR-2026-003', 1, 15, 'CV Mitra Bersama','Penjualan', '2026-04-21', 'Grosir', 3),
('KLR-2026-004', 3, 10, 'Toko Bersama',    'Penjualan', '2026-04-23', 'Eceran', 3);

-- ============================================================
-- TABEL: pengajuan_barang
-- Alur: Staf buat → Kepala acc/tolak → Admin eksekusi input masuk
-- ============================================================
CREATE TABLE `pengajuan_barang` (
  `id_pengajuan`  INT(11)      NOT NULL AUTO_INCREMENT,
  `no_pengajuan`  VARCHAR(30)  NOT NULL,
  `id_barang`     INT(11)      NOT NULL,
  `jumlah`        INT(11)      NOT NULL,
  `alasan`        TEXT         DEFAULT NULL,
  `status`        ENUM('menunggu','disetujui','ditolak','selesai') NOT NULL DEFAULT 'menunggu',
  `catatan_kepala`TEXT         DEFAULT NULL,
  `id_staf`       INT(11)      NOT NULL,
  `id_kepala`     INT(11)      DEFAULT NULL,
  `tgl_pengajuan` DATE         NOT NULL,
  `tgl_keputusan` DATE         DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengajuan`),
  UNIQUE KEY `no_pengajuan` (`no_pengajuan`),
  KEY `id_barang`  (`id_barang`),
  KEY `id_staf`    (`id_staf`),
  KEY `id_kepala`  (`id_kepala`),
  CONSTRAINT `fk_pj_barang`  FOREIGN KEY (`id_barang`) REFERENCES `barang`(`id_barang`),
  CONSTRAINT `fk_pj_staf`    FOREIGN KEY (`id_staf`)   REFERENCES `users`(`id_user`),
  CONSTRAINT `fk_pj_kepala`  FOREIGN KEY (`id_kepala`) REFERENCES `users`(`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
