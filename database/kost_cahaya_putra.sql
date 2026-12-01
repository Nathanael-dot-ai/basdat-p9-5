-- =====================================================================
--  SISTEM MANAJEMEN SEWA KOST CAHAYA PUTRA DRAMAGA
--  Tugas Proyek Fase 4 - Basis Data
--  Kelompok V / Paralel IV
--
--  DBMS   : MySQL 8.0+ / MariaDB 10.6+
--  Engine : InnoDB
--  Catatan: skema mengikuti Fase 3 (9 tabel), ditambah 2 view bantu
--           untuk kebutuhan laporan aplikasi web.
-- =====================================================================

DROP DATABASE IF EXISTS kost_cahaya_putra;
CREATE DATABASE kost_cahaya_putra
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kost_cahaya_putra;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. PEMILIK
-- ---------------------------------------------------------------------
CREATE TABLE pemilik (
  id_pemilik       INT AUTO_INCREMENT PRIMARY KEY,
  nama_pemilik     VARCHAR(50)  NOT NULL,
  no_telp_pemilik  VARCHAR(15),
  alamat_pemilik   VARCHAR(100),
  no_rekening      VARCHAR(20)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. PENGURUS
-- ---------------------------------------------------------------------
CREATE TABLE pengurus (
  id_pengurus       INT AUTO_INCREMENT PRIMARY KEY,
  id_pemilik        INT NOT NULL,
  nama_pengurus     VARCHAR(50) NOT NULL,
  no_telp_pengurus  VARCHAR(15),
  CONSTRAINT fk_pengurus_pemilik FOREIGN KEY (id_pemilik)
    REFERENCES pemilik(id_pemilik) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. KAMAR
-- ---------------------------------------------------------------------
CREATE TABLE kamar (
  id_kamar       INT AUTO_INCREMENT PRIMARY KEY,
  nomor_kamar    VARCHAR(5) NOT NULL,
  tipe_kamar     VARCHAR(15) NOT NULL,
  harga_bulanan  DECIMAL(10,2) NOT NULL,
  status_kamar   VARCHAR(10) NOT NULL DEFAULT 'Tersedia',
  CONSTRAINT uq_kamar_nomor  UNIQUE (nomor_kamar),
  CONSTRAINT chk_kamar_tipe  CHECK (tipe_kamar IN ('Mawar','Bougenville')),
  CONSTRAINT chk_kamar_harga CHECK (harga_bulanan > 0),
  CONSTRAINT chk_kamar_status CHECK (status_kamar IN ('Tersedia','Terisi','Perbaikan'))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. PENGHUNI
-- ---------------------------------------------------------------------
CREATE TABLE penghuni (
  id_penghuni        INT AUTO_INCREMENT PRIMARY KEY,
  id_kamar           INT NOT NULL,
  nama_penghuni      VARCHAR(50) NOT NULL,
  no_telp_penghuni   VARCHAR(15),
  tanggal_masuk      DATE NOT NULL,
  status_aktif       TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT uq_penghuni_kamar UNIQUE (id_kamar),
  CONSTRAINT chk_penghuni_aktif CHECK (status_aktif IN (0,1)),
  CONSTRAINT fk_penghuni_kamar FOREIGN KEY (id_kamar)
    REFERENCES kamar(id_kamar) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. SENIOR (subclass dari PENGHUNI)
-- ---------------------------------------------------------------------
CREATE TABLE senior (
  id_penghuni          INT PRIMARY KEY,
  pembayaran_eksternal TINYINT(1) NOT NULL DEFAULT 0,
  nama_senior          VARCHAR(50) NOT NULL,
  no_telp_senior       VARCHAR(15),
  CONSTRAINT chk_senior_eksternal CHECK (pembayaran_eksternal IN (0,1)),
  CONSTRAINT fk_senior_penghuni FOREIGN KEY (id_penghuni)
    REFERENCES penghuni(id_penghuni) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. FASILITAS
-- ---------------------------------------------------------------------
CREATE TABLE fasilitas (
  id_fasilitas        INT AUTO_INCREMENT PRIMARY KEY,
  nama_fasilitas      VARCHAR(50) NOT NULL,
  deskripsi_fasilitas VARCHAR(150),
  CONSTRAINT uq_fasilitas_nama UNIQUE (nama_fasilitas)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. DETAIL_FASILITAS_KAMAR (relasi M:N kamar - fasilitas)
-- ---------------------------------------------------------------------
CREATE TABLE detail_fasilitas_kamar (
  id_kamar     INT NOT NULL,
  id_fasilitas INT NOT NULL,
  jumlah_unit  SMALLINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id_kamar, id_fasilitas),
  CONSTRAINT chk_detail_unit CHECK (jumlah_unit > 0),
  CONSTRAINT fk_detail_kamar FOREIGN KEY (id_kamar)
    REFERENCES kamar(id_kamar) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_fasilitas FOREIGN KEY (id_fasilitas)
    REFERENCES fasilitas(id_fasilitas) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. PENGGUNAAN_FASILITAS (relasi M:N penghuni - fasilitas)
-- ---------------------------------------------------------------------
CREATE TABLE penggunaan_fasilitas (
  id_penghuni          INT NOT NULL,
  id_fasilitas         INT NOT NULL,
  tanggal_mulai_pakai  DATE NOT NULL,
  PRIMARY KEY (id_penghuni, id_fasilitas),
  CONSTRAINT fk_guna_penghuni FOREIGN KEY (id_penghuni)
    REFERENCES penghuni(id_penghuni) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_guna_fasilitas FOREIGN KEY (id_fasilitas)
    REFERENCES fasilitas(id_fasilitas) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. PEMBAYARAN (entitas transaksional / weak entity)
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  id_pembayaran      INT AUTO_INCREMENT PRIMARY KEY,
  id_penghuni        INT NOT NULL,
  id_pengurus        INT NOT NULL,
  tanggal_bayar      DATE NOT NULL,
  jumlah_bayar       DECIMAL(10,2) NOT NULL,
  periode_bulan      CHAR(7) NOT NULL,
  metode_pembayaran  VARCHAR(10) NOT NULL DEFAULT 'Transfer',
  status_pembayaran  VARCHAR(12) NOT NULL DEFAULT 'Belum Lunas',
  CONSTRAINT uq_bayar_periode UNIQUE (id_penghuni, periode_bulan),
  CONSTRAINT chk_bayar_jumlah CHECK (jumlah_bayar > 0),
  CONSTRAINT chk_bayar_periode CHECK (periode_bulan REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])$'),
  CONSTRAINT chk_bayar_metode CHECK (metode_pembayaran IN ('Tunai','Transfer','QRIS')),
  CONSTRAINT chk_bayar_status CHECK (status_pembayaran IN ('Lunas','Belum Lunas','Menunggak')),
  CONSTRAINT fk_bayar_penghuni FOREIGN KEY (id_penghuni)
    REFERENCES penghuni(id_penghuni) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_bayar_pengurus FOREIGN KEY (id_pengurus)
    REFERENCES pengurus(id_pengurus) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE INDEX idx_kamar_status        ON kamar(status_kamar);
CREATE INDEX idx_penghuni_nama       ON penghuni(nama_penghuni);
CREATE INDEX idx_penghuni_aktif      ON penghuni(status_aktif);
CREATE INDEX idx_bayar_status_periode ON pembayaran(status_pembayaran, periode_bulan);

-- ---------------------------------------------------------------------
-- DATA CONTOH (mengacu pada data Fase 3 + transaksi November 2026)
-- ---------------------------------------------------------------------
INSERT INTO pemilik VALUES
(1,'H. Abdul Rahman','081311110001','Jl. Raya Dramaga No. 12, Bogor','1234567890'),
(2,'Hj. Siti Aminah','081311110002','Jl. Babakan Raya No. 5, Bogor','2345678901'),
(3,'Bambang Hartono','081311110003','Jl. Cibanteng No. 8, Bogor','3456789012'),
(4,'Dewi Kartika','081311110004','Jl. Margajaya No. 21, Bogor','4567890123'),
(5,'Rahmat Hidayat','081311110005','Jl. Perwira No. 3, Bogor','5678901234');

INSERT INTO pengurus VALUES
(1,1,'Slamet Riyadi','081322220001'),
(2,1,'Joko Susilo','081322220002'),
(3,2,'Agus Salim','081322220003'),
(4,3,'Rudi Hartono','081322220004'),
(5,5,'Yanto Kurniawan','081322220005');

INSERT INTO kamar VALUES
(1,'A01','Mawar',900000,'Terisi'),
(2,'A02','Mawar',900000,'Terisi'),
(3,'A03','Mawar',900000,'Terisi'),
(4,'A04','Mawar',900000,'Terisi'),
(5,'A05','Mawar',900000,'Tersedia'),
(6,'B01','Bougenville',1300000,'Terisi'),
(7,'B02','Bougenville',1300000,'Terisi'),
(8,'B03','Bougenville',1300000,'Terisi'),
(9,'B04','Bougenville',1300000,'Terisi'),
(10,'B05','Bougenville',1300000,'Perbaikan');

INSERT INTO penghuni VALUES
(1,1,'Ahmad Fauzi','082111220001','2025-08-01',1),
(2,2,'Budi Santoso','082111220002','2025-08-10',1),
(3,3,'Dimas Pratama','082111220003','2025-09-01',1),
(4,4,'Eko Prasetyo','082111220004','2026-01-05',1),
(5,6,'Fajar Nugroho','082111220005','2026-01-15',1),
(6,7,'Gilang Ramadhan','082111220006','2026-02-01',1),
(7,8,'Hendra Wijaya','082111220007','2026-07-20',1),
(8,9,'Irfan Maulana','082111220008','2026-08-15',1);

INSERT INTO senior VALUES
(1,0,'Sutrisno Fauzi','081233330001'),
(2,1,'Hasan Santoso','081233330002'),
(3,0,'Ratno Pratama','081233330003'),
(5,1,'Nugroho Adi','081233330005'),
(6,0,'Ramadhan Putra','081233330006');

INSERT INTO fasilitas VALUES
(1,'Kasur','Kasur single beserta bantal'),
(2,'Lemari','Lemari pakaian dua pintu'),
(3,'Meja Belajar','Meja dan kursi belajar'),
(4,'Kipas Angin','Kipas angin dinding'),
(5,'AC','Pendingin ruangan 0,5 PK'),
(6,'Wi-Fi','Internet nirkabel area kost'),
(7,'Dapur Bersama','Dapur dan peralatan masak bersama'),
(8,'Mesin Cuci','Mesin cuci koin di lantai dasar');

INSERT INTO detail_fasilitas_kamar VALUES
(1,1,1),(1,2,1),(1,3,1),(1,4,1),
(6,1,1),(6,2,2),(6,3,1),(6,5,1),
(2,1,1),(2,2,1),(2,3,1),(2,4,1),
(3,1,1),(3,2,1),(3,3,1),(3,4,1),
(4,1,1),(4,2,1),(4,3,1),(4,5,1),
(7,1,1),(7,2,1),(7,3,1),(7,5,1),
(8,1,1),(8,2,1),(8,3,1),(8,5,1),
(9,1,1),(9,2,1),(9,3,1),(9,5,1);

INSERT INTO penggunaan_fasilitas VALUES
(1,6,'2025-08-01'),(1,7,'2025-08-05'),(2,6,'2025-08-10'),(3,6,'2025-09-01'),
(3,8,'2025-09-12'),(4,7,'2026-01-05'),(5,6,'2026-01-15'),(6,8,'2026-02-03'),
(2,7,'2026-03-01'),(5,8,'2026-03-04'),(7,6,'2026-07-20'),(8,6,'2026-08-15');

INSERT INTO pembayaran VALUES
(1,1,1,'2026-09-02',900000,'2026-09','Transfer','Lunas'),
(2,2,1,'2026-09-05',900000,'2026-09','Tunai','Lunas'),
(3,3,2,'2026-09-07',900000,'2026-09','QRIS','Lunas'),
(4,5,2,'2026-09-03',1300000,'2026-09','Transfer','Lunas'),
(5,6,3,'2026-09-10',1300000,'2026-09','Tunai','Lunas'),
(6,1,1,'2026-10-02',900000,'2026-10','Transfer','Lunas'),
(7,2,2,'2026-10-06',900000,'2026-10','Tunai','Lunas'),
(8,3,3,'2026-10-12',450000,'2026-10','Transfer','Belum Lunas'),
(9,4,3,'2026-10-08',900000,'2026-10','QRIS','Lunas'),
(10,5,4,'2026-10-04',1300000,'2026-10','Transfer','Lunas'),
(11,6,4,'2026-10-20',600000,'2026-10','Tunai','Menunggak'),
(12,7,5,'2026-10-09',1300000,'2026-10','QRIS','Lunas'),
(13,8,5,'2026-10-15',700000,'2026-10','Transfer','Belum Lunas'),
(14,1,4,'2026-11-03',900000,'2026-11','Transfer','Lunas'),
(15,4,1,'2026-11-06',900000,'2026-11','QRIS','Lunas'),
(16,2,1,'2026-11-05',900000,'2026-11','Tunai','Lunas'),
(17,3,2,'2026-11-09',900000,'2026-11','Transfer','Lunas'),
(18,5,2,'2026-11-04',1300000,'2026-11','Transfer','Lunas'),
(19,6,3,'2026-11-10',650000,'2026-11','Tunai','Menunggak'),
(20,7,5,'2026-11-11',1300000,'2026-11','QRIS','Lunas'),
(21,8,5,'2026-11-14',700000,'2026-11','Transfer','Belum Lunas');

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- VIEW BANTU APLIKASI (read-only, tidak mengubah skema Fase 3)
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_pembayaran_detail AS
SELECT
  b.id_pembayaran,
  b.id_penghuni,
  p.nama_penghuni,
  p.no_telp_penghuni,
  k.id_kamar,
  k.nomor_kamar,
  k.tipe_kamar,
  k.harga_bulanan,
  b.id_pengurus,
  g.nama_pengurus,
  b.tanggal_bayar,
  b.jumlah_bayar,
  b.periode_bulan,
  b.metode_pembayaran,
  b.status_pembayaran,
  GREATEST(k.harga_bulanan - b.jumlah_bayar, 0) AS sisa_tagihan
FROM pembayaran b
JOIN penghuni p ON p.id_penghuni = b.id_penghuni
JOIN kamar    k ON k.id_kamar    = p.id_kamar
JOIN pengurus g ON g.id_pengurus = b.id_pengurus;

CREATE OR REPLACE VIEW v_tunggakan AS
SELECT *
FROM v_pembayaran_detail
WHERE status_pembayaran <> 'Lunas'
   OR jumlah_bayar < harga_bulanan;

-- ---------------------------------------------------------------------
-- VERIFIKASI JUMLAH BARIS
-- ---------------------------------------------------------------------
SELECT 'pemilik' AS tabel, COUNT(*) AS jumlah_baris FROM pemilik
UNION ALL SELECT 'pengurus', COUNT(*) FROM pengurus
UNION ALL SELECT 'kamar', COUNT(*) FROM kamar
UNION ALL SELECT 'penghuni', COUNT(*) FROM penghuni
UNION ALL SELECT 'senior', COUNT(*) FROM senior
UNION ALL SELECT 'fasilitas', COUNT(*) FROM fasilitas
UNION ALL SELECT 'detail_fasilitas_kamar', COUNT(*) FROM detail_fasilitas_kamar
UNION ALL SELECT 'penggunaan_fasilitas', COUNT(*) FROM penggunaan_fasilitas
UNION ALL SELECT 'pembayaran', COUNT(*) FROM pembayaran;
