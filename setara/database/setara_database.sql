-- =====================================================
-- SETARA - database untuk XAMPP (MariaDB/MySQL)
-- Cara pakai: phpMyAdmin > Import, atau
--   C:\xampp\mysql\bin\mysql -u root < setara_database.sql
-- Semua akun demo memakai PIN 123456
-- =====================================================
CREATE DATABASE IF NOT EXISTS setara CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE setara;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS audit_log, otp_codes, langganan, pembayaran, stok_obat, jadwal_obat, resep_item, resep,
  riwayat_berobat, pesan_chat, konsultasi, antrean, booking, jadwal_praktik, staf_faskes, izin_akses,
  care_password, profil_kebutuhan, pasien, faskes, users;

CREATE TABLE users (
  id_user       INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap  VARCHAR(100) NOT NULL,
  no_hp         VARCHAR(20)  NOT NULL UNIQUE,
  email         VARCHAR(100) NULL,
  pin_hash      VARCHAR(255) NOT NULL,
  role          ENUM('pasien','keluarga','faskes') NOT NULL,
  status_akun   ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE faskes (
  id_faskes          INT AUTO_INCREMENT PRIMARY KEY,
  nama_faskes        VARCHAR(100) NOT NULL,
  jenis_faskes       ENUM('klinik','rumah_sakit','puskesmas','apotek','praktik_mandiri') NOT NULL,
  kota               VARCHAR(50)  NOT NULL,
  alamat             VARCHAR(200) NOT NULL,
  akses_kursi_roda   TINYINT(1) NOT NULL DEFAULT 0,
  toilet_aksesibel   TINYINT(1) NOT NULL DEFAULT 0,
  parkir_aksesibel   TINYINT(1) NOT NULL DEFAULT 0,
  komunikasi_tertulis TINYINT(1) NOT NULL DEFAULT 0,
  status_verifikasi  ENUM('menunggu','terverifikasi','ditolak') NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB;

CREATE TABLE pasien (
  id_pasien      INT AUTO_INCREMENT PRIMARY KEY,
  id_user        INT NOT NULL UNIQUE,
  nik            VARCHAR(16) NULL,
  no_bpjs        VARCHAR(20) NULL,
  tanggal_lahir  DATE NULL,
  kontak_darurat VARCHAR(20) NULL,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE profil_kebutuhan (
  id_profil       INT AUTO_INCREMENT PRIMARY KEY,
  id_pasien       INT NOT NULL UNIQUE,
  jenis_kebutuhan VARCHAR(120) NOT NULL DEFAULT '',   -- csv: tuli,netra,kursi_roda,wicara,autisme,lansia
  cara_komunikasi VARCHAR(150) NULL,
  ukuran_teks     ENUM('normal','besar','sangat-besar') NOT NULL DEFAULT 'normal',
  mode_kontras    TINYINT(1) NOT NULL DEFAULT 0,
  bantuan_suara   TINYINT(1) NOT NULL DEFAULT 0,
  izin_bagi_faskes TINYINT(1) NOT NULL DEFAULT 1,
  izin_ingatkan_keluarga TINYINT(1) NOT NULL DEFAULT 1,
  izin_lokasi     TINYINT(1) NOT NULL DEFAULT 0,
  catatan         TEXT NULL,
  FOREIGN KEY (id_pasien) REFERENCES pasien(id_pasien) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE care_password (
  id_care      INT AUTO_INCREMENT PRIMARY KEY,
  id_pasien    INT NOT NULL,
  kode_hash    VARCHAR(255) NOT NULL,
  kode_tampil  VARCHAR(12)  NOT NULL,        -- hanya untuk ditampilkan ke pasien (usulan: hapus setelah dipakai)
  lingkup      VARCHAR(100) NOT NULL DEFAULT 'jadwal,antrean',
  berlaku_sampai DATETIME NOT NULL,
  status       ENUM('aktif','dicabut','dipakai') NOT NULL DEFAULT 'aktif',
  dibuat_pada  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_pasien) REFERENCES pasien(id_pasien) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE izin_akses (
  id_izin    INT AUTO_INCREMENT PRIMARY KEY,
  id_pasien  INT NOT NULL,
  id_user    INT NULL,                       -- keluarga
  id_faskes  INT NULL,                       -- faskes
  hubungan   VARCHAR(50) NULL,
  lingkup    VARCHAR(100) NOT NULL DEFAULT 'jadwal,antrean',
  status     ENUM('menunggu','disetujui','ditolak','dicabut') NOT NULL DEFAULT 'menunggu',
  disetujui_pada DATETIME NULL,
  FOREIGN KEY (id_pasien) REFERENCES pasien(id_pasien) ON DELETE CASCADE,
  FOREIGN KEY (id_user)   REFERENCES users(id_user) ON DELETE CASCADE,
  FOREIGN KEY (id_faskes) REFERENCES faskes(id_faskes) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE staf_faskes (
  id_staf   INT AUTO_INCREMENT PRIMARY KEY,
  id_user   INT NOT NULL UNIQUE,
  id_faskes INT NOT NULL,
  fungsi    ENUM('dokter','apoteker','admin') NOT NULL,
  spesialisasi VARCHAR(60) NULL,
  kode_dokter CHAR(5) NULL,
  no_str_sip VARCHAR(50) NULL,
  status_verifikasi ENUM('menunggu','terverifikasi','ditolak') NOT NULL DEFAULT 'menunggu',
  FOREIGN KEY (id_user)   REFERENCES users(id_user) ON DELETE CASCADE,
  FOREIGN KEY (id_faskes) REFERENCES faskes(id_faskes) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE jadwal_praktik (
  id_jadwal   INT AUTO_INCREMENT PRIMARY KEY,
  id_staf     INT NOT NULL,
  hari        TINYINT NOT NULL,              -- 1=Senin ... 7=Minggu
  jam_mulai   TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  jenis_layanan ENUM('kunjungan','chat') NOT NULL,
  durasi_slot INT NOT NULL DEFAULT 20,
  tarif       INT NOT NULL DEFAULT 0,
  FOREIGN KEY (id_staf) REFERENCES staf_faskes(id_staf) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE booking (
  id_booking   INT AUTO_INCREMENT PRIMARY KEY,
  kode_booking VARCHAR(20) NOT NULL UNIQUE,
  id_pasien    INT NOT NULL,
  id_staf      INT NOT NULL,
  id_faskes    INT NOT NULL,
  tanggal      DATE NOT NULL,
  jam_mulai    TIME NOT NULL,
  jenis_layanan ENUM('kunjungan','chat') NOT NULL,
  status       ENUM('menunggu_bayar','dikonfirmasi','selesai','batal') NOT NULL DEFAULT 'dikonfirmasi',
  dibuat_pada  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_slot (id_staf, tanggal, jam_mulai, jenis_layanan),   -- cegah booking ganda
  FOREIGN KEY (id_pasien) REFERENCES pasien(id_pasien),
  FOREIGN KEY (id_staf)   REFERENCES staf_faskes(id_staf),
  FOREIGN KEY (id_faskes) REFERENCES faskes(id_faskes)
) ENGINE=InnoDB;

CREATE TABLE antrean (
  id_antrean    INT AUTO_INCREMENT PRIMARY KEY,
  id_booking    INT NOT NULL UNIQUE,
  id_faskes     INT NOT NULL,
  tanggal       DATE NOT NULL,
  nomor_antrean VARCHAR(10) NOT NULL,
  status        ENUM('menunggu','dipanggil','selesai','tidak_hadir') NOT NULL DEFAULT 'menunggu',
  waktu_panggil DATETIME NULL,
  mode_notifikasi VARCHAR(30) NOT NULL DEFAULT 'getar,kedip,teks',
  FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE,
  FOREIGN KEY (id_faskes)  REFERENCES faskes(id_faskes)
) ENGINE=InnoDB;

CREATE TABLE konsultasi (
  id_konsultasi INT AUTO_INCREMENT PRIMARY KEY,
  id_booking    INT NOT NULL UNIQUE,
  kode_konsultasi VARCHAR(20) NOT NULL UNIQUE,
  status        ENUM('terjadwal','menunggu','berlangsung','selesai') NOT NULL DEFAULT 'terjadwal',
  dimulai_pada  DATETIME NULL,
  selesai_pada  DATETIME NULL,
  FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pesan_chat (
  id_pesan      INT AUTO_INCREMENT PRIMARY KEY,
  id_konsultasi INT NOT NULL,
  id_user       INT NOT NULL,
  isi_pesan     VARCHAR(2000) NOT NULL,
  waktu_kirim   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_konsultasi) REFERENCES konsultasi(id_konsultasi) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES users(id_user)
) ENGINE=InnoDB;

CREATE TABLE riwayat_berobat (
  id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
  id_pasien  INT NOT NULL,
  id_staf    INT NOT NULL,                  -- dokter
  id_faskes  INT NOT NULL,
  tanggal    DATE NOT NULL,
  keluhan    VARCHAR(255) NULL,
  diagnosis_ringkas VARCHAR(255) NULL,
  ringkasan  TEXT NULL,
  jenis      ENUM('online','offline') NOT NULL DEFAULT 'offline',
  FOREIGN KEY (id_pasien) REFERENCES pasien(id_pasien) ON DELETE CASCADE,
  FOREIGN KEY (id_staf)   REFERENCES staf_faskes(id_staf),
  FOREIGN KEY (id_faskes) REFERENCES faskes(id_faskes)
) ENGINE=InnoDB;

CREATE TABLE resep (
  id_resep    INT AUTO_INCREMENT PRIMARY KEY,
  id_riwayat  INT NOT NULL,
  id_pasien   INT NOT NULL,
  id_staf     INT NOT NULL,                 -- apoteker/dokter penerbit
  status      ENUM('baru','disiapkan','siap_diambil','diambil') NOT NULL DEFAULT 'baru',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_riwayat) REFERENCES riwayat_berobat(id_riwayat) ON DELETE CASCADE,
  FOREIGN KEY (id_pasien)  REFERENCES pasien(id_pasien) ON DELETE CASCADE,
  FOREIGN KEY (id_staf)    REFERENCES staf_faskes(id_staf)
) ENGINE=InnoDB;

CREATE TABLE resep_item (
  id_item   INT AUTO_INCREMENT PRIMARY KEY,
  id_resep  INT NOT NULL,
  nama_obat VARCHAR(100) NOT NULL,
  dosis     VARCHAR(60)  NOT NULL,
  aturan    VARCHAR(100) NULL,              -- mis. 3x sehari sesudah makan
  jumlah    INT NOT NULL DEFAULT 1,
  FOREIGN KEY (id_resep) REFERENCES resep(id_resep) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE jadwal_obat (
  id_jadwal_obat INT AUTO_INCREMENT PRIMARY KEY,
  id_pasien   INT NOT NULL,
  id_item     INT NULL,
  nama_obat   VARCHAR(100) NOT NULL,
  waktu       DATETIME NOT NULL,
  status      ENUM('belum','sudah','terlewat') NOT NULL DEFAULT 'belum',
  diingatkan_keluarga TINYINT(1) NOT NULL DEFAULT 0,   -- diaktifkan keluarga (SETARA Plus)
  FOREIGN KEY (id_pasien) REFERENCES pasien(id_pasien) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE stok_obat (
  id_stok   INT AUTO_INCREMENT PRIMARY KEY,
  id_faskes INT NOT NULL,
  nama_obat VARCHAR(100) NOT NULL,
  jumlah    INT NOT NULL DEFAULT 0,
  batas_minimum INT NOT NULL DEFAULT 10,
  satuan    VARCHAR(20) NOT NULL DEFAULT 'tablet',
  FOREIGN KEY (id_faskes) REFERENCES faskes(id_faskes) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
  id_user       INT NOT NULL,
  jenis         ENUM('konsultasi','plus_bulanan','faskes_tahunan') NOT NULL,
  id_booking    INT NULL,
  id_langganan  INT NULL,
  jumlah        INT NOT NULL,
  metode        VARCHAR(30) NOT NULL DEFAULT 'simulasi',   -- simulasi/qris/transfer
  status        ENUM('menunggu','berhasil','gagal') NOT NULL DEFAULT 'menunggu',
  waktu_bayar   DATETIME NULL,
  FOREIGN KEY (id_user) REFERENCES users(id_user)
) ENGINE=InnoDB;

CREATE TABLE langganan (
  id_langganan INT AUTO_INCREMENT PRIMARY KEY,
  id_user      INT NULL,                    -- keluarga
  id_faskes    INT NULL,                    -- faskes
  paket        ENUM('plus_bulanan','faskes_tahunan') NOT NULL,
  harga        INT NOT NULL,
  tanggal_mulai DATE NOT NULL,
  tanggal_berakhir DATE NOT NULL,
  status       ENUM('aktif','berakhir','batal') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (id_user)   REFERENCES users(id_user),
  FOREIGN KEY (id_faskes) REFERENCES faskes(id_faskes)
) ENGINE=InnoDB;

CREATE TABLE otp_codes (
  id_otp    INT AUTO_INCREMENT PRIMARY KEY,
  no_hp     VARCHAR(20) NOT NULL,
  kode      CHAR(6) NOT NULL,
  tujuan    ENUM('daftar','lupa_pin') NOT NULL,
  berlaku_sampai DATETIME NOT NULL,
  dipakai   TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  id_log    INT AUTO_INCREMENT PRIMARY KEY,
  id_user   INT NULL,
  aksi      VARCHAR(100) NOT NULL,
  objek     VARCHAR(100) NULL,
  waktu     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  alamat_ip VARCHAR(45) NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ================= DATA CONTOH (PIN semua akun: 123456) =================
SET @pin = '$2y$10$R2Ow7oAlay1jC1yO4.OF3u/TWBq.yFE272MxIomSUOmqn3mp2LCnm';

INSERT INTO faskes (nama_faskes, jenis_faskes, kota, alamat, akses_kursi_roda, toilet_aksesibel, parkir_aksesibel, komunikasi_tertulis, status_verifikasi) VALUES
('Klinik Sehat Sentosa','klinik','Tangerang Selatan','Jl. Pahlawan No. 10, Pamulang',1,1,1,1,'terverifikasi'),
('Puskesmas Pamulang','puskesmas','Tangerang Selatan','Jl. Siliwangi No. 25, Pamulang',1,0,1,0,'terverifikasi'),
('RSUD Ciputat Sehat','rumah_sakit','Tangerang Selatan','Jl. Dewi Sartika No. 1, Ciputat',1,1,1,1,'terverifikasi');

INSERT INTO users (nama_lengkap,no_hp,pin_hash,role) VALUES
('Siti Rahma','081200000001',@pin,'pasien'),
('Pak Hasan','081200000002',@pin,'pasien'),
('Dewi Lestari','081200000003',@pin,'keluarga'),
('dr. Andi Pratama, Sp.PD','081200000004',@pin,'faskes'),
('Maya Sari, S.Farm','081200000005',@pin,'faskes'),
('Admin Klinik Sehat','081200000006',@pin,'faskes');

INSERT INTO pasien (id_user,nik,no_bpjs,tanggal_lahir,kontak_darurat) VALUES
(1,'3674010101900001','0001234567890','1990-01-01','081200000003'),
(2,'3674010101530002','0001234567891','1953-05-12','081200000003');

INSERT INTO profil_kebutuhan (id_pasien,jenis_kebutuhan,cara_komunikasi,ukuran_teks,mode_kontras,bantuan_suara) VALUES
(1,'kursi_roda,wicara','Tulis di chat, bicara pelan','besar',0,0),
(2,'netra,lansia','Bicara jelas, bantuan suara','sangat-besar',1,1);

INSERT INTO staf_faskes (id_user,id_faskes,fungsi,spesialisasi,kode_dokter,no_str_sip,status_verifikasi) VALUES
(4,1,'dokter','Penyakit Dalam','D0001','STR-1234567','terverifikasi'),
(5,1,'apoteker',NULL,NULL,'SIPA-7654321','terverifikasi'),
(6,1,'admin',NULL,NULL,NULL,'terverifikasi');

INSERT INTO jadwal_praktik (id_staf,hari,jam_mulai,jam_selesai,jenis_layanan,durasi_slot,tarif) VALUES
(1,1,'09:00','12:00','kunjungan',20,0),(1,2,'09:00','12:00','kunjungan',20,0),(1,3,'09:00','12:00','kunjungan',20,0),
(1,4,'09:00','12:00','kunjungan',20,0),(1,5,'09:00','12:00','kunjungan',20,0),
(1,1,'19:00','21:00','chat',20,25000),(1,2,'19:00','21:00','chat',20,25000),(1,3,'19:00','21:00','chat',20,25000),
(1,4,'19:00','21:00','chat',20,25000),(1,5,'19:00','21:00','chat',20,25000),(1,6,'19:00','21:00','chat',20,25000),(1,7,'19:00','21:00','chat',20,25000);

INSERT INTO langganan (id_user,id_faskes,paket,harga,tanggal_mulai,tanggal_berakhir,status) VALUES
(3,NULL,'plus_bulanan',29000,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 1 MONTH),'aktif'),
(NULL,1,'faskes_tahunan',299000,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 1 YEAR),'aktif');

INSERT INTO izin_akses (id_pasien,id_user,hubungan,lingkup,status,disetujui_pada) VALUES
(2,3,'Anak','jadwal,antrean,obat,riwayat,laporan','disetujui',NOW());

INSERT INTO riwayat_berobat (id_pasien,id_staf,id_faskes,tanggal,keluhan,diagnosis_ringkas,ringkasan,jenis) VALUES
(2,1,1,DATE_SUB(CURDATE(), INTERVAL 7 DAY),'Tekanan darah tinggi','Hipertensi ringan','Kontrol rutin, tekanan 140/90, lanjutkan obat.','offline');
INSERT INTO resep (id_riwayat,id_pasien,id_staf,status) VALUES (1,2,2,'diambil');
INSERT INTO resep_item (id_resep,nama_obat,dosis,aturan,jumlah) VALUES
(1,'Amlodipine','5 mg','1x sehari pagi',30),(1,'Vitamin B Kompleks','1 tablet','1x sehari sesudah makan',30);
INSERT INTO jadwal_obat (id_pasien,id_item,nama_obat,waktu,status,diingatkan_keluarga) VALUES
(2,1,'Amlodipine 5 mg',CONCAT(CURDATE(),' 07:00:00'),'sudah',1),
(2,2,'Vitamin B Kompleks',CONCAT(CURDATE(),' 12:00:00'),'belum',1),
(2,1,'Amlodipine 5 mg',CONCAT(CURDATE(),' 19:00:00'),'belum',1);

INSERT INTO stok_obat (id_faskes,nama_obat,jumlah,batas_minimum,satuan) VALUES
(1,'Amlodipine 5 mg',120,30,'tablet'),(1,'Paracetamol 500 mg',18,30,'tablet'),
(1,'Vitamin B Kompleks',200,50,'tablet'),(1,'Amoxicillin 500 mg',60,20,'kapsul');
