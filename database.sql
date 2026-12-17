CREATE DATABASE IF NOT EXISTS gudangku_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gudangku_staging;
CREATE TABLE IF NOT EXISTS kategori (
 id INT PRIMARY KEY, nama_kategori VARCHAR(100) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS satuan (
 id INT PRIMARY KEY, nama_satuan VARCHAR(50) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS bahan_baku (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_bahan VARCHAR(30) NOT NULL UNIQUE,
 nama_bahan VARCHAR(120) NOT NULL, kategori_id INT NOT NULL, satuan_id INT NOT NULL,
 stok INT UNSIGNED NOT NULL, safety_stock INT UNSIGNED NOT NULL,
 FOREIGN KEY(kategori_id) REFERENCES kategori(id), FOREIGN KEY(satuan_id) REFERENCES satuan(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pengeluaran (
 id INT AUTO_INCREMENT PRIMARY KEY, no_wo VARCHAR(50) NOT NULL UNIQUE, tanggal DATE NOT NULL,
 petugas VARCHAR(100) NOT NULL, keterangan TEXT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS detail_pengeluaran (
 id INT AUTO_INCREMENT PRIMARY KEY, pengeluaran_id INT NOT NULL, bahan_baku_id INT NOT NULL,
 qty INT UNSIGNED NOT NULL, sisa_stok INT UNSIGNED NOT NULL,
 FOREIGN KEY(pengeluaran_id) REFERENCES pengeluaran(id),
 FOREIGN KEY(bahan_baku_id) REFERENCES bahan_baku(id)
) ENGINE=InnoDB;
INSERT IGNORE INTO kategori VALUES (1,'Sheet metal'),(2,'Fastener'),(3,'Komponen');
INSERT IGNORE INTO satuan VALUES (1,'pcs'),(2,'lembar'),(3,'set');
INSERT IGNORE INTO bahan_baku(id,kode_bahan,nama_bahan,kategori_id,satuan_id,stok,safety_stock) VALUES
(7,'BB-007','Baut M8x25',2,1,180,200),(12,'BB-012','Plat SPCC 1.2mm',1,2,40,10),
(3,'BB-003','Mur M8',2,1,200,200),(4,'BB-004','Ring M8',2,1,201,200),
(5,'BB-005','Bracket L',3,1,10,5),(6,'BB-006','Sekrup M5',2,1,30,10),
(8,'BB-008','Bearing 6202',3,1,3,5),(2,'BB-009','Baut M10',2,1,180,50);
