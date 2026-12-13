-- ==============================================================================
-- DATABASE SCHEMA & SAMPLE DATA: SANTRILINK
-- Sistem Informasi Manajemen Pondok Pesantren Bahrul Ulum KH. Busthomi
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `santrilinkk`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `santrilinkk`;

-- ------------------------------------------------------------------------------
-- 1. TABEL: tb_akun
-- Autentikasi Login:
--   - Santri 1 : Username 16.35.01      | Password: sntr_faisal
--   - Santri 2 : Username 16.35.02      | Password: sntr_dina
--   - Ustadz 1 : Username 12046124001   | Password: ustdz_ahmad
--   - Ustadz 2 : Username 12046124002   | Password: ustdz_zulkifli
--   - Admin    : Username admin         | Password: admin123
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_akun`;
CREATE TABLE `tb_akun` (
  `id_akun` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `password_plain` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('admin', 'ustadz', 'santri') NOT NULL,
  PRIMARY KEY (`id_akun`),
  UNIQUE KEY `uq_tb_akun_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. TABEL: tb_ustadz
-- Profil Ustadz / Guru Pengajar & Wali Kelas
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_ustadz`;
CREATE TABLE `tb_ustadz` (
  `nip` VARCHAR(20) NOT NULL,
  `nama_ustadz` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) DEFAULT NULL,
  `no_wa` VARCHAR(15) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `jabatan` VARCHAR(50) DEFAULT 'Wali Kelas',
  `password` VARCHAR(255) DEFAULT NULL,
  `foto` VARCHAR(255) DEFAULT 'profil.jpg',
  `wali_kelas` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`nip`),
  KEY `idx_tb_ustadz_wali_kelas` (`wali_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. TABEL: tb_santri
-- Profil Biodata Santri
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_santri`;
CREATE TABLE `tb_santri` (
  `nis` VARCHAR(50) NOT NULL,
  `nama_santri` VARCHAR(100) NOT NULL,
  `wali_santri` VARCHAR(100) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `no_wa` VARCHAR(15) DEFAULT NULL,
  `password` VARCHAR(255) DEFAULT NULL,
  `nip_wali_kelas` VARCHAR(20) DEFAULT NULL,
  `angkatan` VARCHAR(10) DEFAULT '2024',
  `foto` VARCHAR(255) DEFAULT 'profil.jpg',
  `tempat_lahir` VARCHAR(100) DEFAULT NULL,
  `tgl_lahir` DATE DEFAULT NULL,
  `jenis_kelamin` VARCHAR(20) DEFAULT 'Laki-laki',
  `kelas` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`nis`),
  KEY `idx_tb_santri_nip_wali_kelas` (`nip_wali_kelas`),
  KEY `idx_tb_santri_kelas` (`kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. TABEL: tb_jadwal
-- Jadwal Mata Pelajaran Kitab Santri
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_jadwal`;
CREATE TABLE `tb_jadwal` (
  `id_jadwal` INT NOT NULL AUTO_INCREMENT,
  `kelas` VARCHAR(100) NOT NULL,
  `nip_pengajar` VARCHAR(20) NOT NULL,
  `nama_kitab` VARCHAR(100) NOT NULL,
  `hari` VARCHAR(20) NOT NULL,
  `waktu_mulai` TIME NOT NULL,
  `waktu_selesai` TIME NOT NULL,
  `lokasi` VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`id_jadwal`),
  KEY `idx_tb_jadwal_nip_pengajar` (`nip_pengajar`),
  KEY `idx_tb_jadwal_kelas` (`kelas`),
  KEY `idx_tb_jadwal_hari` (`hari`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. TABEL: tb_kehadiran
-- Presensi / Absensi Harian Santri
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_kehadiran`;
CREATE TABLE `tb_kehadiran` (
  `id_kehadiran` INT NOT NULL AUTO_INCREMENT,
  `id_jadwal` INT NOT NULL,
  `nis` VARCHAR(50) NOT NULL,
  `tanggal` DATE NOT NULL,
  `status` ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kehadiran`),
  UNIQUE KEY `uq_tb_kehadiran_jadwal_santri_tanggal` (`id_jadwal`, `nis`, `tanggal`),
  KEY `idx_tb_kehadiran_nis` (`nis`),
  KEY `idx_tb_kehadiran_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. TABEL: tb_hasil_ujian
-- Hasil Ujian, Tugas, UTS, UAS, Nilai Akhir & Transkrip Akademik
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_hasil_ujian`;
CREATE TABLE `tb_hasil_ujian` (
  `id_nilai` INT NOT NULL AUTO_INCREMENT,
  `nis` VARCHAR(50) NOT NULL,
  `nama_kitab` VARCHAR(100) DEFAULT NULL,
  `semester` VARCHAR(20) DEFAULT 'Ganjil',
  `tahun_ajaran` VARCHAR(50) DEFAULT '2024/2025',
  `tahun_kurikulum` VARCHAR(50) DEFAULT '-',
  `nilai_tugas` DECIMAL(5,2) DEFAULT 0.00,
  `nilai_kuis` DECIMAL(5,2) DEFAULT 0.00,
  `nilai_uts` DECIMAL(5,2) DEFAULT 0.00,
  `nilai_uas` DECIMAL(5,2) DEFAULT 0.00,
  `nilai_akhir` DECIMAL(5,2) DEFAULT NULL,
  `grade` VARCHAR(5) DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `tanggal_input` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `nip_penginput` VARCHAR(20) DEFAULT NULL,
  PRIMARY KEY (`id_nilai`),
  KEY `idx_tb_hasil_ujian_nis` (`nis`),
  KEY `idx_tb_hasil_ujian_nip_penginput` (`nip_penginput`),
  KEY `idx_tb_hasil_ujian_semester` (`semester`, `tahun_ajaran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 7. TABEL: tb_tagihan
-- Tagihan Syahriah (SPP Bulanan) & Tagihan Santri
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_tagihan`;
CREATE TABLE `tb_tagihan` (
  `id_tagihan` INT NOT NULL AUTO_INCREMENT,
  `nis` VARCHAR(50) NOT NULL,
  `nama_tagihan` VARCHAR(255) NOT NULL,
  `jatuh_tempo` DATE NOT NULL,
  `jumlah_tagihan` DECIMAL(12,2) NOT NULL DEFAULT 500000.00,
  `status_bayar` VARCHAR(30) NOT NULL DEFAULT 'Belum Bayar',
  `tanggal_pembayaran` DATE DEFAULT NULL,
  `bukti` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_tagihan`),
  KEY `idx_tb_tagihan_nis` (`nis`),
  KEY `idx_tb_tagihan_status_bayar` (`status_bayar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. TABEL: tb_pembayaran
-- Log Pembayaran untuk Panel Admin
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_pembayaran`;
CREATE TABLE `tb_pembayaran` (
  `id_pembayaran` INT NOT NULL AUTO_INCREMENT,
  `nis` VARCHAR(50) NOT NULL,
  `tgl_bayar` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `nominal` DECIMAL(12,2) NOT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `bukti` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`id_pembayaran`),
  KEY `idx_tb_pembayaran_nis` (`nis`),
  KEY `idx_tb_pembayaran_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 9. TABEL: tb_pembayaran_santri
-- Riwayat Pembayaran untuk Portal Santri
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_pembayaran_santri`;
CREATE TABLE `tb_pembayaran_santri` (
  `id_bayar` INT NOT NULL AUTO_INCREMENT,
  `nis` VARCHAR(20) NOT NULL,
  `tgl_bayar` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `nominal` INT NOT NULL,
  `metode` VARCHAR(50) NOT NULL DEFAULT 'Transfer Bank',
  `bukti_foto` VARCHAR(255) DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `status` VARCHAR(20) DEFAULT 'pending',
  PRIMARY KEY (`id_bayar`),
  KEY `idx_tb_pembayaran_santri_nis` (`nis`),
  KEY `idx_tb_pembayaran_santri_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 10. TABEL: tb_kalender
-- Kalender Kegiatan & Agenda Pondok Pesantren
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_kalender`;
CREATE TABLE `tb_kalender` (
  `id_acara` INT NOT NULL AUTO_INCREMENT,
  `nama_acara` VARCHAR(255) NOT NULL,
  `tanggal` DATE NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `lokasi` VARCHAR(255) DEFAULT NULL,
  `status_acara` VARCHAR(30) NOT NULL DEFAULT 'planning',
  `pembuat_role` ENUM('admin', 'ustadz', 'santri') NOT NULL DEFAULT 'admin',
  `pembuat_id` VARCHAR(50) DEFAULT NULL,
  `visibility` ENUM('all', 'santri', 'private') NOT NULL DEFAULT 'all',
  `target_kelas` VARCHAR(100) DEFAULT 'Semua',
  PRIMARY KEY (`id_acara`),
  KEY `idx_tb_kalender_tanggal` (`tanggal`),
  KEY `idx_tb_kalender_status` (`status_acara`),
  KEY `idx_tb_kalender_vis` (`pembuat_role`, `visibility`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 11. TABEL: tb_acara
-- Agenda Acara Pendamping Pesantren
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_acara`;
CREATE TABLE `tb_acara` (
  `id_acara` INT NOT NULL AUTO_INCREMENT,
  `nama_acara` VARCHAR(255) NOT NULL,
  `tanggal` DATE NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `lokasi` VARCHAR(255) DEFAULT NULL,
  `status_acara` ENUM('Buka', 'Tutup') DEFAULT 'Buka',
  `link_pembayaran` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_acara`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 12. TABEL: tb_pengumuman
-- Pengumuman Kelas & Umum
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_pengumuman`;
CREATE TABLE `tb_pengumuman` (
  `id_pengumuman` INT NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(255) NOT NULL,
  `isi` TEXT NOT NULL,
  `tanggal` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `author_role` ENUM('admin', 'ustadz') NOT NULL DEFAULT 'admin',
  `author_id` VARCHAR(50) DEFAULT NULL,
  `target_kelas` VARCHAR(100) DEFAULT 'Semua',
  PRIMARY KEY (`id_pengumuman`),
  KEY `idx_tb_pengumuman_author` (`author_id`),
  KEY `idx_tb_pengumuman_target` (`target_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 13. TABEL: tb_notifikasi
-- Notifikasi Personal Santri
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `tb_notifikasi`;
CREATE TABLE `tb_notifikasi` (
  `id_notifikasi` INT NOT NULL AUTO_INCREMENT,
  `nis` VARCHAR(50) DEFAULT '',
  `target_role` ENUM('admin', 'ustadz', 'santri') NOT NULL DEFAULT 'santri',
  `target_id` VARCHAR(50) DEFAULT NULL,
  `judul` VARCHAR(255) NOT NULL,
  `pesan` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `link` VARCHAR(255) DEFAULT 'beranda.php',
  `ref_type` VARCHAR(30) DEFAULT NULL,
  `ref_id` VARCHAR(50) DEFAULT NULL,
  `ref_date` DATE DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notifikasi`),
  KEY `idx_tb_notifikasi_nis_is_read` (`nis`, `is_read`),
  KEY `idx_tb_notifikasi_target` (`target_role`, `target_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- DML / INSERT DATA CONTOH (AKUN FIX + WALI KELAS + USTADZ PENGAJAR + SANTRI PER KELAS)
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- DATA: tb_akun
-- Kredensial Fix (Dipertahankan):
--   - Admin          : admin         / admin123
--   - Ustadz Wali 1  : 12046124001   / ustdz_ahmad   (Wali Kelas Ibtida 1)
--   - Ustadz Wali 2  : 12046124002   / ustdz_zulkifli(Wali Kelas Tsanawy 1)
--   - Santri 1       : 16.35.01      / sntr_faisal   (Faisal - Ibtida 1)
--   - Santri 2       : 16.35.02      / sntr_dina     (Dina - Tsanawy 1)
-- Tambahan Wali Kelas I'dad, Ibtida, Tsanawy & Ustadz Pengajar Biasa:
--   - Wali I'dad 1   : 12046124003   / ustdz_fauzan
--   - Wali I'dad 2   : 12046124004   / ustdz_ridwan
--   - Wali I'dad 3   : 12046124005   / ustdz_ilham
--   - Wali Ibtida 2  : 12046124006   / ustdz_rahman
--   - Wali Ibtida 3  : 12046124007   / ustdz_hasan
--   - Wali Tsanawy 2 : 12046124008   / ustdz_salman
--   - Wali Tsanawy 3 : 12046124009   / ustdz_mansur
--   - Ustadz Biasa 1 : 12046124010   / ustdz_basri   (Hanya Mengajar)
--   - Ustadz Biasa 2 : 12046124011   / ustdz_amin    (Hanya Mengajar)
--   - Santri 3..18   : 16.35.03..18  / santri123
-- ------------------------------------------------------------------------------
INSERT INTO `tb_akun` (`id_akun`, `username`, `password`, `password_plain`, `role`) VALUES
(1,  'admin',       '$2y$10$rXYORHt5qsa1jyqBXlSzquPbvRJ0.weE14nw/Am18/g4jorOWSTiK', 'admin123',       'admin'),
(2,  '12046124001', '$2y$10$rQ31SjUyzqoJkN0u8WqKLuu7uoG3WsSr5fH.13YHloiCCPquxDSva', 'ustdz_ahmad',    'ustadz'),
(3,  '12046124002', '$2y$10$aX5Drp9Aea1MAovNB9lcHefklSHKKf49qYi98LBiEKbmRKbpFGVJq', 'ustdz_zulkifli', 'ustadz'),
(4,  '12046124003', '$2y$10$nG9MOtUO7TzLMIwtCOl.2OxD/adtyssib8NqEKeFGwGNomnwyb6WW', 'ustdz_fauzan',   'ustadz'),
(5,  '12046124004', '$2y$10$wL6FmV8yepytN9tsNloAZO9oEkBXlgPquAACjsO23MYB5tkrOxelO', 'ustdz_ridwan',   'ustadz'),
(6,  '12046124005', '$2y$10$50OO.FDiT7zHNrTD5ZoAPOa.kQxK9Kb8mh33Tybi8ZUAphAqV41SK', 'ustdz_ilham',    'ustadz'),
(7,  '12046124006', '$2y$10$HIHy4f4GcVNjX4eUedpYt.UMb/TvmIGu37zoqbjJfiUR79aFGCtLC', 'ustdz_rahman',   'ustadz'),
(8,  '12046124007', '$2y$10$43Z6fh3jesV28Afv3a5sMujz5JaCOxWpcKG5mhytdHFX419LhAXbm', 'ustdz_hasan',    'ustadz'),
(9,  '12046124008', '$2y$10$nMXXSto5.NFOQM0WsRaGUOmVPEvlLDCm.gDCVb7KY/dRifEI3EAOy', 'ustdz_salman',   'ustadz'),
(10, '12046124009', '$2y$10$pHrZDo1qb5iF5c/JOes5..w0FA8G.d0fBy1GBMM5M1PPMywjYrXGu', 'ustdz_mansur',   'ustadz'),
(11, '12046124010', '$2y$10$MeLrSUJKijiHf4fI4B4.GOMbPrio7HyAPZgjswVCFhnwAWxF/jfWW', 'ustdz_basri',    'ustadz'),
(12, '12046124011', '$2y$10$m/zLjKP6ltqM3WYa8fB5X.fUyAa/BFkh6JjlBZXD0FW355g5XX1ki', 'ustdz_amin',     'ustadz'),
(13, '16.35.01',    '$2y$10$EkXH7nS4n7O19nruxii2Ee5EMmSTKureMneKJQpZhr93KQ8cQJkpW', 'sntr_faisal',    'santri'),
(14, '16.35.02',    '$2y$10$uimtl/vgmXmObIC4YcLEnuDM./U4NzA91wod4rqj7mtd2ZfqprFcK', 'sntr_dina',      'santri'),
(15, '16.35.03',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(16, '16.35.04',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(17, '16.35.05',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(18, '16.35.06',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(19, '16.35.07',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(20, '16.35.08',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(21, '16.35.09',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(22, '16.35.10',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(23, '16.35.11',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(24, '16.35.12',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(25, '16.35.13',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(26, '16.35.14',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(27, '16.35.15',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(28, '16.35.16',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(29, '16.35.17',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri'),
(30, '16.35.18',    '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', 'santri123',      'santri');

-- ------------------------------------------------------------------------------
-- DATA: tb_ustadz
-- 9 Wali Kelas (masing-masing memegang I'dad 1-3, Ibtida 1-3, Tsanawy 1-3)
-- + 2 Ustadz Pengajar Biasa (jabatan = 'Ustadz', wali_kelas = NULL)
-- ------------------------------------------------------------------------------
INSERT INTO `tb_ustadz` (`nip`, `nama_ustadz`, `no_hp`, `no_wa`, `email`, `alamat`, `jabatan`, `password`, `foto`, `wali_kelas`) VALUES
('12046124001', 'Ustadz Ahmad, S.Pd.I.',         '081234567891', '081234567891', 'ahmad@santrilink.ponpes.id',    'Komplek Ponpes Bahrul Ulum No. 12, Tasikmalaya', 'Wali Kelas', '$2y$10$rQ31SjUyzqoJkN0u8WqKLuu7uoG3WsSr5fH.13YHloiCCPquxDSva', 'profil.jpg', 'Ibtida 1'),
('12046124002', 'Ustadz Zulkifli, M.Ag.',         '081234567892', '081234567892', 'zulkifli@santrilink.ponpes.id', 'Jl. KH. Busthomi No. 45, Tasikmalaya',           'Wali Kelas', '$2y$10$aX5Drp9Aea1MAovNB9lcHefklSHKKf49qYi98LBiEKbmRKbpFGVJq', 'profil.jpg', 'Tsanawy 1'),
('12046124003', 'Ustadz Fauzan Hakim, S.Ag.',     '081234567893', '081234567893', 'fauzan@santrilink.ponpes.id',   'Komplek Asrama Putra Blok A, Tasikmalaya',       'Wali Kelas', '$2y$10$nG9MOtUO7TzLMIwtCOl.2OxD/adtyssib8NqEKeFGwGNomnwyb6WW', 'profil.jpg', 'I\'dad 1'),
('12046124004', 'Ustadz Ridwan Kamil, S.Pd.',     '081234567894', '081234567894', 'ridwan@santrilink.ponpes.id',   'Jl. Pesantren Timur No. 8, Tasikmalaya',         'Wali Kelas', '$2y$10$wL6FmV8yepytN9tsNloAZO9oEkBXlgPquAACjsO23MYB5tkrOxelO', 'profil.jpg', 'I\'dad 2'),
('12046124005', 'Ustadz Ilham Wahyudi, M.Pd.',    '081234567895', '081234567895', 'ilham@santrilink.ponpes.id',    'Jl. Ciawi Km. 4, Tasikmalaya',                   'Wali Kelas', '$2y$10$50OO.FDiT7zHNrTD5ZoAPOa.kQxK9Kb8mh33Tybi8ZUAphAqV41SK', 'profil.jpg', 'I\'dad 3'),
('12046124006', 'Ustadz Abdurrahman, Lc.',        '081234567896', '081234567896', 'rahman@santrilink.ponpes.id',   'Komplek Guru Bahrul Ulum No. 5, Tasikmalaya',    'Wali Kelas', '$2y$10$HIHy4f4GcVNjX4eUedpYt.UMb/TvmIGu37zoqbjJfiUR79aFGCtLC', 'profil.jpg', 'Ibtida 2'),
('12046124007', 'Ustadz Hasanudin, S.Pd.I.',      '081234567897', '081234567897', 'hasan@santrilink.ponpes.id',    'Jl. Cisayong No. 19, Tasikmalaya',               'Wali Kelas', '$2y$10$43Z6fh3jesV28Afv3a5sMujz5JaCOxWpcKG5mhytdHFX419LhAXbm', 'profil.jpg', 'Ibtida 3'),
('12046124008', 'Ustadz Salman Al-Farisi, M.Ag.', '081234567898', '081234567898', 'salman@santrilink.ponpes.id',   'Jl. Raya Rajapolah No. 32, Tasikmalaya',         'Wali Kelas', '$2y$10$nMXXSto5.NFOQM0WsRaGUOmVPEvlLDCm.gDCVb7KY/dRifEI3EAOy', 'profil.jpg', 'Tsanawy 2'),
('12046124009', 'Ustadz Mansur Hidayat, Lc.',     '081234567899', '081234567899', 'mansur@santrilink.ponpes.id',   'Komplek Masjid Agung No. 7, Tasikmalaya',        'Wali Kelas', '$2y$10$pHrZDo1qb5iF5c/JOes5..w0FA8G.d0fBy1GBMM5M1PPMywjYrXGu', 'profil.jpg', 'Tsanawy 3'),
('12046124010', 'Ustadz Basri Al-Amin, S.Pd.',    '081234567800', '081234567800', 'basri@santrilink.ponpes.id',    'Jl. Indihiang No. 21, Tasikmalaya',              'Ustadz',     '$2y$10$MeLrSUJKijiHf4fI4B4.GOMbPrio7HyAPZgjswVCFhnwAWxF/jfWW', 'profil.jpg', NULL),
('12046124011', 'Ustadz Aminuddin, S.Ag.',        '081234567801', '081234567801', 'amin@santrilink.ponpes.id',     'Jl. Singaparna No. 14, Tasikmalaya',             'Ustadz',     '$2y$10$m/zLjKP6ltqM3WYa8fB5X.fUyAa/BFkh6JjlBZXD0FW355g5XX1ki', 'profil.jpg', NULL);

-- ------------------------------------------------------------------------------
-- DATA: tb_santri
-- 18 Santri tersebar merata di seluruh kelas:
-- I'dad 1-3, Ibtida 1-3, Tsanawy 1-3 (masing-masing kelas punya wali kelasnya)
-- ------------------------------------------------------------------------------
INSERT INTO `tb_santri` (`nis`, `nama_santri`, `wali_santri`, `alamat`, `email`, `no_wa`, `password`, `nip_wali_kelas`, `angkatan`, `foto`, `tempat_lahir`, `tgl_lahir`, `jenis_kelamin`, `kelas`) VALUES
('16.35.01', 'Faisal',          'H. Syarif Hidayatullah', 'Jl. RE Martadinata No. 78, Tasikmalaya', 'faisal@santri.ponpes.id',   '082111222331', '$2y$10$EkXH7nS4n7O19nruxii2Ee5EMmSTKureMneKJQpZhr93KQ8cQJkpW', '12046124001', '2024', 'profil.jpg', 'Tasikmalaya', '2008-04-12', 'Laki-laki', 'Ibtida 1'),
('16.35.02', 'Dina',            'Drs. H. Mubarok',        'Jl. Cihideung Balong No. 15, Tasikmalaya','dina@santri.ponpes.id',     '082111222332', '$2y$10$uimtl/vgmXmObIC4YcLEnuDM./U4NzA91wod4rqj7mtd2ZfqprFcK', '12046124002', '2024', 'profil.jpg', 'Ciamis',      '2008-09-25', 'Perempuan', 'Tsanawy 1'),
('16.35.03', 'Muhammad Rizki',  'H. Abdul Karim',         'Jl. Sutisna Senjaya No. 12, Tasikmalaya','rizki@santri.ponpes.id',    '082111222333', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124001', '2024', 'profil.jpg', 'Tasikmalaya', '2008-06-14', 'Laki-laki', 'Ibtida 1'),
('16.35.04', 'Siti Aminah',     'Ust. Rahmat Hidayat',    'Jl. Nagarawangi No. 30, Tasikmalaya',    'aminah@santri.ponpes.id',   '082111222334', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124002', '2024', 'profil.jpg', 'Garut',       '2007-11-03', 'Perempuan', 'Tsanawy 1'),
('16.35.05', 'Ahmad Fauzi',     'Bpk. Dedi Kurniawan',    'Jl. Pemuda No. 41, Tasikmalaya',         'fauzi@santri.ponpes.id',    '082111222335', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124003', '2025', 'profil.jpg', 'Banjar',      '2009-02-18', 'Laki-laki', 'I\'dad 1'),
('16.35.06', 'Nurul Hidayah',   'Ibu Hj. Siti Maryam',    'Jl. Perintis Kemerdekaan No. 9, Tasik',  'nurul@santri.ponpes.id',    '082111222336', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124003', '2025', 'profil.jpg', 'Tasikmalaya', '2009-05-20', 'Perempuan', 'I\'dad 1'),
('16.35.07', 'Bagus Pratama',   'Bpk. Hendra Wijaya',     'Jl. Siliwangi No. 55, Tasikmalaya',      'bagus@santri.ponpes.id',    '082111222337', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124004', '2025', 'profil.jpg', 'Ciamis',      '2009-01-09', 'Laki-laki', 'I\'dad 2'),
('16.35.08', 'Zahra Aulia',     'H. Agus Salim',          'Jl. Tentara Pelajar No. 17, Tasik',      'zahra@santri.ponpes.id',    '082111222338', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124004', '2025', 'profil.jpg', 'Bandung',     '2009-08-22', 'Perempuan', 'I\'dad 2'),
('16.35.09', 'Yusuf Maulana',   'Bpk. Suryana',           'Jl. Galunggung No. 27, Tasikmalaya',     'yusuf@santri.ponpes.id',    '082111222339', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124005', '2025', 'profil.jpg', 'Tasikmalaya', '2009-03-11', 'Laki-laki', 'I\'dad 3'),
('16.35.10', 'Aisyah Putri',    'Bpk. Yudi Hartono',      'Jl. Pancasila No. 6, Tasikmalaya',       'aisyah@santri.ponpes.id',   '082111222340', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124005', '2025', 'profil.jpg', 'Garut',       '2009-10-30', 'Perempuan', 'I\'dad 3'),
('16.35.11', 'Farhan Hakim',    'H. Mahmudin',            'Jl. BKR No. 33, Tasikmalaya',            'farhan@santri.ponpes.id',   '082111222341', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124006', '2024', 'profil.jpg', 'Tasikmalaya', '2008-07-07', 'Laki-laki', 'Ibtida 2'),
('16.35.12', 'Khadijah Sari',   'Bpk. Iwan Setiawan',     'Jl. Dadaha No. 19, Tasikmalaya',         'khadijah@santri.ponpes.id', '082111222342', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124006', '2024', 'profil.jpg', 'Ciamis',      '2008-12-01', 'Perempuan', 'Ibtida 2'),
('16.35.13', 'Wildan Firdaus',  'H. Cecep Supriadi',      'Jl. Tamansari No. 48, Tasikmalaya',      'wildan@santri.ponpes.id',   '082111222343', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124007', '2024', 'profil.jpg', 'Tasikmalaya', '2008-03-19', 'Laki-laki', 'Ibtida 3'),
('16.35.14', 'Fatimah Az-Zahra','Bpk. Nana Suryana',      'Jl. Kawalu No. 22, Tasikmalaya',         'fatimah@santri.ponpes.id',  '082111222344', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124007', '2024', 'profil.jpg', 'Banjar',      '2008-05-15', 'Perempuan', 'Ibtida 3'),
('16.35.15', 'Lukman Hakim',    'H. Komarudin',           'Jl. Mangkubumi No. 14, Tasikmalaya',     'lukman@santri.ponpes.id',   '082111222345', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124008', '2023', 'profil.jpg', 'Tasikmalaya', '2007-02-24', 'Laki-laki', 'Tsanawy 2'),
('16.35.16', 'Maryam Jamilah',  'Bpk. Ade Rahmat',        'Jl. Cibeureum No. 88, Tasikmalaya',      'maryam@santri.ponpes.id',   '082111222346', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124008', '2023', 'profil.jpg', 'Garut',       '2007-06-16', 'Perempuan', 'Tsanawy 2'),
('16.35.17', 'Umar Faruq',      'H. Endang Kusmana',      'Jl. Cipedes No. 5, Tasikmalaya',         'umar@santri.ponpes.id',     '082111222347', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124009', '2023', 'profil.jpg', 'Tasikmalaya', '2007-04-08', 'Laki-laki', 'Tsanawy 3'),
('16.35.18', 'Salma Nabila',    'Drs. Asep Saepuloh',     'Jl. Bungursari No. 3, Tasikmalaya',      'salma@santri.ponpes.id',    '082111222348', '$2y$10$dJqhe3ZyN7meK5AZ.IV8R.woFiGjqoAyZ7hzV.AWTkVN2uHZ20Kx6', '12046124009', '2023', 'profil.jpg', 'Ciamis',      '2007-09-12', 'Perempuan', 'Tsanawy 3');

-- ------------------------------------------------------------------------------
-- DATA: tb_jadwal
-- Terdistribusi di seluruh kelas I'dad, Ibtida, Tsanawy & semua hari (Senin-Minggu)
-- ------------------------------------------------------------------------------
INSERT INTO `tb_jadwal` (`id_jadwal`, `kelas`, `nip_pengajar`, `nama_kitab`, `hari`, `waktu_mulai`, `waktu_selesai`, `lokasi`) VALUES
(1,  'Ibtida 1',   '12046124001', 'Fathul Qorib',            'Senin',  '07:30:00', '09:00:00', 'Ruang Ibtida 1'),
(2,  'Tsanawy 1',  '12046124002', 'Alfiyah Ibn Malik',       'Senin',  '09:30:00', '11:00:00', 'Ruang Tsanawy 1'),
(3,  'I\'dad 1',   '12046124003', 'Iqro & Tajwid Dasar',     'Senin',  '07:30:00', '09:00:00', 'Ruang I\'dad 1'),
(4,  'Ibtida 1',   '12046124010', 'Jurumiyyah',              'Selasa', '07:30:00', '09:00:00', 'Ruang Ibtida 1'),
(5,  'Tsanawy 1',  '12046124011', 'Tafsir Jalalain',         'Selasa', '09:30:00', '11:00:00', 'Ruang Tsanawy 1'),
(6,  'I\'dad 2',   '12046124004', 'Safinatun Najah',         'Selasa', '07:30:00', '09:00:00', 'Ruang I\'dad 2'),
(7,  'Ibtida 2',   '12046124006', 'Aqidatul Awam',           'Rabu',   '07:30:00', '09:00:00', 'Ruang Ibtida 2'),
(8,  'Tsanawy 2',  '12046124008', 'Mambaul Ushul',           'Rabu',   '09:30:00', '11:00:00', 'Ruang Tsanawy 2'),
(9,  'I\'dad 3',   '12046124005', 'Ta\'lim Muta\'allim',     'Rabu',   '07:30:00', '09:00:00', 'Ruang I\'dad 3'),
(10, 'Ibtida 1',   '12046124001', 'Arba\'in Nawawi',         'Kamis',  '07:30:00', '09:00:00', 'Masjid Utama'),
(11, 'Tsanawy 1',  '12046124002', 'Fathul Mu\'in',           'Kamis',  '09:30:00', '11:00:00', 'Ruang Tsanawy 1'),
(12, 'I\'dad 1',   '12046124010', 'Amtsilah Tashrifiyyah',   'Kamis',  '07:30:00', '09:00:00', 'Ruang I\'dad 1'),
(13, 'Ibtida 3',   '12046124007', 'Safinatun Najah',         'Kamis',  '13:30:00', '15:00:00', 'Ruang Ibtida 3'),
(14, 'Tsanawy 3',  '12046124009', 'Bulughul Maram',          'Kamis',  '13:30:00', '15:00:00', 'Ruang Tsanawy 3'),
(15, 'Ibtida 2',   '12046124011', 'Hadits Arba\'in',         'Jumat',  '07:30:00', '09:00:00', 'Aula Pondok'),
(16, 'Tsanawy 2',  '12046124010', 'Balaghah Jauhar Maknun',  'Sabtu',  '08:00:00', '09:30:00', 'Ruang Tsanawy 2'),
(17, 'Semua Kelas','12046124001', 'Kajian Akhlak & Tasawuf', 'Minggu', '08:00:00', '10:00:00', 'Masjid Utama'),
(18, 'Semua Kelas','12046124010', 'Muhadhoroh & Khitobah',   'Minggu', '13:30:00', '15:30:00', 'Aula Pondok');

-- ------------------------------------------------------------------------------
-- DATA: tb_kehadiran
-- ------------------------------------------------------------------------------
INSERT INTO `tb_kehadiran` (`id_kehadiran`, `id_jadwal`, `nis`, `tanggal`, `status`, `created_at`) VALUES
(1,  1,  '16.35.01', '2026-11-02', 'Hadir', '2026-11-02 08:00:00'),
(2,  4,  '16.35.01', '2026-11-03', 'Hadir', '2026-11-03 08:00:00'),
(3,  10, '16.35.01', '2026-11-05', 'Hadir', '2026-11-05 08:00:00'),
(4,  1,  '16.35.03', '2026-11-02', 'Hadir', '2026-11-02 08:00:00'),
(5,  4,  '16.35.03', '2026-11-03', 'Izin',  '2026-11-03 08:00:00'),
(6,  2,  '16.35.02', '2026-11-02', 'Hadir', '2026-11-02 10:00:00'),
(7,  5,  '16.35.02', '2026-11-03', 'Sakit', '2026-11-03 10:00:00'),
(8,  11, '16.35.02', '2026-11-05', 'Hadir', '2026-11-05 10:00:00'),
(9,  3,  '16.35.05', '2026-11-02', 'Hadir', '2026-11-02 08:00:00'),
(10, 3,  '16.35.06', '2026-11-02', 'Hadir', '2026-11-02 08:00:00');

-- ------------------------------------------------------------------------------
-- DATA: tb_hasil_ujian
-- Nilai untuk santri di jenjang I'dad, Ibtida, dan Tsanawy
-- ------------------------------------------------------------------------------
INSERT INTO `tb_hasil_ujian` (`id_nilai`, `nis`, `nama_kitab`, `semester`, `tahun_ajaran`, `tahun_kurikulum`, `nilai_tugas`, `nilai_kuis`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `grade`, `keterangan`, `tanggal_input`, `nip_penginput`) VALUES
(1,  '16.35.01', 'Fathul Qorib',           'Ganjil', '2024/2025', '-', 88.00, 85.00, 88.00, 92.00, 90.00, 'A',  'Mumtaz - Penguasaan bab thaharah dan sholat sangat mantap.', '2026-01-15 10:00:00', '12046124001'),
(2,  '16.35.01', 'Jurumiyyah',             'Ganjil', '2024/2025', '-', 82.00, 80.00, 84.00, 86.00, 85.00, 'A',  'Mumtaz - Hafalan nadhom dan tarkib nahwu lancar.',          '2026-01-15 10:30:00', '12046124010'),
(3,  '16.35.01', 'Arba\'in Nawawi',        'Genap',  '2024/2025', '-', 86.00, 84.00, 86.00, 90.00, 88.00, 'A',  'Mumtaz - Hafalan hadits sangat baik.',                      '2026-06-20 10:00:00', '12046124001'),
(4,  '16.35.03', 'Fathul Qorib',           'Ganjil', '2024/2025', '-', 80.00, 78.00, 80.00, 84.00, 82.00, 'A-', 'Jayyid Jiddan - Terus tingkatkan murajaah fiqih.',          '2026-01-15 10:15:00', '12046124001'),
(5,  '16.35.02', 'Alfiyah Ibn Malik',      'Ganjil', '2024/2025', '-', 92.00, 90.00, 92.00, 96.00, 94.00, 'A',  'Mumtaz - Sangat mahir kaidah nahwu lanjutan.',              '2026-01-15 10:00:00', '12046124002'),
(6,  '16.35.02', 'Tafsir Jalalain',        'Ganjil', '2024/2025', '-', 88.00, 86.00, 88.00, 90.00, 89.00, 'A',  'Mumtaz - Pemahaman tafsir ayat ahkam baik.',                '2026-01-15 11:00:00', '12046124011'),
(7,  '16.35.04', 'Alfiyah Ibn Malik',      'Ganjil', '2024/2025', '-', 84.00, 82.00, 84.00, 88.00, 86.00, 'A',  'Mumtaz - Setoran bait lancar.',                             '2026-01-16 09:00:00', '12046124002'),
(8,  '16.35.05', 'Iqro & Tajwid Dasar',    'Ganjil', '2024/2025', '-', 82.00, 80.00, 82.00, 86.00, 84.00, 'A-', 'Jayyid Jiddan - Makhraj huruf sudah bagus.',                '2026-01-16 09:30:00', '12046124003'),
(9,  '16.35.06', 'Amtsilah Tashrifiyyah',  'Ganjil', '2024/2025', '-', 85.00, 84.00, 86.00, 88.00, 87.00, 'A',  'Mumtaz - Hafalan shorof sangat baik.',                      '2026-01-16 10:00:00', '12046124010'),
(10, '16.35.07', 'Safinatun Najah',        'Ganjil', '2024/2025', '-', 80.00, 78.00, 79.00, 83.00, 81.00, 'A-', 'Jayyid Jiddan - Praktik wudhu & sholat tertib.',            '2026-01-16 10:30:00', '12046124004'),
(11, '16.35.09', 'Ta\'lim Muta\'allim',    'Ganjil', '2024/2025', '-', 86.00, 84.00, 85.00, 89.00, 87.00, 'A',  'Mumtaz - Adab menuntut ilmu sangat terpuji.',               '2026-01-16 11:00:00', '12046124005'),
(12, '16.35.11', 'Aqidatul Awam',          'Ganjil', '2024/2025', '-', 84.00, 82.00, 82.00, 86.00, 84.00, 'A-', 'Jayyid Jiddan - Hafalan nadhom baik.',                      '2026-01-17 09:00:00', '12046124006'),
(13, '16.35.13', 'Safinatun Najah',        'Ganjil', '2024/2025', '-', 83.00, 80.00, 82.00, 84.00, 83.00, 'A-', 'Jayyid Jiddan - Terus dipertahankan.',                      '2026-01-17 09:30:00', '12046124007'),
(14, '16.35.15', 'Mambaul Ushul',          'Ganjil', '2024/2025', '-', 85.00, 83.00, 84.00, 88.00, 86.00, 'A',  'Mumtaz - Pemahaman kaidah ushul fiqih mantap.',             '2026-01-17 10:00:00', '12046124008'),
(15, '16.35.17', 'Bulughul Maram',         'Ganjil', '2024/2025', '-', 89.00, 88.00, 90.00, 92.00, 91.00, 'A',  'Mumtaz - Hafalan hadits hukum sangat kuat.',                '2026-01-17 10:30:00', '12046124009');

-- ------------------------------------------------------------------------------
-- DATA: tb_tagihan
-- Tunggakan & status SPP di tiap kelas agar Wali Kelas langsung melihat
-- status uang tunggakan santri binaannya masing-masing
-- ------------------------------------------------------------------------------
INSERT INTO `tb_tagihan` (`id_tagihan`, `nis`, `nama_tagihan`, `jatuh_tempo`, `jumlah_tagihan`, `status_bayar`, `tanggal_pembayaran`, `bukti`) VALUES
(1,  '16.35.01', 'Syahriah Bulan Oktober 2026',  '2026-10-10', 500000.00, 'Lunas',               '2026-10-06', 'bukti_163501_okt.jpg'),
(2,  '16.35.01', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Menunggu Verifikasi', '2026-11-10', 'bukti_163501_nov.jpg'),
(3,  '16.35.02', 'Syahriah Bulan Oktober 2026',  '2026-10-10', 500000.00, 'Lunas',               '2026-10-08', 'bukti_163502_okt.jpg'),
(4,  '16.35.02', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(5,  '16.35.03', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(6,  '16.35.04', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Lunas',               '2026-11-05', 'bukti_lunas.jpg'),
(7,  '16.35.05', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(8,  '16.35.06', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Lunas',               '2026-11-04', 'bukti_lunas.jpg'),
(9,  '16.35.07', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(10, '16.35.08', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Lunas',               '2026-11-06', 'bukti_lunas.jpg'),
(11, '16.35.09', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(12, '16.35.10', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Lunas',               '2026-11-07', 'bukti_lunas.jpg'),
(13, '16.35.11', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(14, '16.35.12', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Lunas',               '2026-11-05', 'bukti_lunas.jpg'),
(15, '16.35.13', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(16, '16.35.14', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Lunas',               '2026-11-08', 'bukti_lunas.jpg'),
(17, '16.35.15', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(18, '16.35.16', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Lunas',               '2026-11-09', 'bukti_lunas.jpg'),
(19, '16.35.17', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Belum Bayar',         NULL, NULL),
(20, '16.35.18', 'Syahriah Bulan November 2026', '2026-11-10', 500000.00, 'Lunas',               '2026-11-09', 'bukti_lunas.jpg');

-- ------------------------------------------------------------------------------
-- DATA: tb_pembayaran & tb_pembayaran_santri
-- ------------------------------------------------------------------------------
INSERT INTO `tb_pembayaran` (`id_pembayaran`, `nis`, `tgl_bayar`, `nominal`, `keterangan`, `bukti`, `status`) VALUES
(1, '16.35.01', '2026-10-06 14:20:00', 500000.00, 'Pembayaran Syahriah Oktober 2026',            'bukti_163501_okt.jpg', 'verified'),
(2, '16.35.01', '2026-11-10 11:30:00', 500000.00, 'Pembayaran Syahriah November 2026 via QRIS',  'bukti_163501_nov.jpg', 'pending'),
(3, '16.35.02', '2026-10-08 10:05:00', 500000.00, 'Pembayaran Syahriah Oktober 2026',            'bukti_163502_okt.jpg', 'verified');

INSERT INTO `tb_pembayaran_santri` (`id_bayar`, `nis`, `tgl_bayar`, `nominal`, `metode`, `bukti_foto`, `keterangan`, `status`) VALUES
(1, '16.35.01', '2026-10-06 14:20:00', 500000, 'QRIS Dana',       'bukti_163501_okt.jpg', 'Syahriah Oktober 2026',  'verified'),
(2, '16.35.01', '2026-11-10 11:30:00', 500000, 'QRIS SantriLink', 'bukti_163501_nov.jpg', 'Syahriah November 2026', 'pending'),
(3, '16.35.02', '2026-10-08 10:05:00', 500000, 'Transfer BRI',    'bukti_163502_okt.jpg', 'Syahriah Oktober 2026',  'verified');

-- ------------------------------------------------------------------------------
-- DATA: tb_kalender & tb_acara
-- ------------------------------------------------------------------------------
INSERT INTO `tb_kalender` (`id_acara`, `nama_acara`, `tanggal`, `deskripsi`, `lokasi`, `status_acara`, `pembuat_role`, `pembuat_id`, `visibility`, `target_kelas`) VALUES
(1, 'Kajian Kitab Kuning Akbar',      '2026-12-18', 'Kajian umum kitab Ihya Ulumiddin bersama Pengasuh Pondok.',           'Masjid Jami Bahrul Ulum',  'berjalan',  'admin', 'admin', 'all', 'Semua'),
(2, 'Ujian Tengah Semester Diniyah',  '2026-12-22', 'Pelaksanaan tes lisan dan hafalan nadhom bagi seluruh santri.',       'Ruang Kelas & Aula Pondok','planning',  'admin', 'admin', 'all', 'Semua'),
(3, 'Ziarah Makam Para Auliya',       '2026-12-28', 'Agenda tahunan ziarah makam Syekh Abdul Muhyi Pamijahan Tasikmalaya.', 'Pamijahan, Tasikmalaya',   'planning',  'admin', 'admin', 'all', 'Semua'),
(4, 'Peringatan Maulid Nabi SAW',     '2026-10-15', 'Tabligh akbar dan sholawat bersama santri.',                          'Lapangan Utama Pondok',    'completed', 'admin', 'admin', 'all', 'Semua');

INSERT INTO `tb_acara` (`id_acara`, `nama_acara`, `tanggal`, `deskripsi`, `lokasi`, `status_acara`, `link_pembayaran`) VALUES
(1, 'Kajian Kitab Kuning Akbar',     '2026-12-18', 'Kajian umum kitab Ihya Ulumiddin bersama Pengasuh Pondok.',     'Masjid Jami Bahrul Ulum',   'Buka', NULL),
(2, 'Ujian Tengah Semester Diniyah', '2026-12-22', 'Pelaksanaan tes lisan dan hafalan nadhom bagi seluruh santri.', 'Ruang Kelas & Aula Pondok', 'Buka', NULL);

-- ------------------------------------------------------------------------------
-- DATA: tb_pengumuman
-- ------------------------------------------------------------------------------
INSERT INTO `tb_pengumuman` (`id_pengumuman`, `judul`, `isi`, `tanggal`, `author_role`, `author_id`, `target_kelas`) VALUES
(1, 'Pemberitahuan Ujian Hafalan Nadhom Jurumiyyah', 'Diberitahukan kepada santri kelas Ibtida 1 bahwa setoran hafalan bait 1-20 akan dimulai pada hari Selasa depan.', '2026-11-15 08:30:00', 'ustadz', '12046124001', 'Ibtida 1'),
(2, 'Persiapan Kitab Alfiyah Ibn Malik',             'Untuk santri kelas Tsanawy 1 harap membawa kitab Alfiyah lengkap pada pertemuan besok pagi.',                            '2026-11-16 09:15:00', 'ustadz', '12046124002', 'Tsanawy 1'),
(3, 'Jadwal Libur Awal Ramadhan 1448 H',             'Assalamu alaikum wr wb. Seluruh santri diharapkan mempersiapkan kepulangan sesuai jadwal izin libur.',              '2026-11-10 14:00:00', 'admin',  'admin',       'Semua');

-- ------------------------------------------------------------------------------
-- DATA: tb_notifikasi
-- ------------------------------------------------------------------------------
INSERT INTO `tb_notifikasi` (`id_notifikasi`, `nis`, `target_role`, `target_id`, `judul`, `pesan`, `is_read`, `link`, `ref_type`, `ref_id`, `ref_date`, `created_at`) VALUES
(1, '16.35.01', 'santri', '16.35.01',    'Hasil Ujian Baru',             'Hasil ujian kitab Fathul Qorib telah diinput oleh Ustadz Ahmad. Nilai Akhir: 90.00 (A).', 0, 'hasil_ujian.php', 'nilai',    '1', '2026-11-10', '2026-11-10 10:05:00'),
(2, '16.35.01', 'santri', '16.35.01',    '🎉 Kegiatan Pondok Mendatang', 'Kajian Kitab Kuning Akbar akan dilaksanakan pada 18 Des 2026 di Masjid Jami Bahrul Ulum.', 0, 'kegiatan.php',    'kalender', '1', '2026-12-18', '2026-12-12 08:00:00'),
(3, '16.35.02', 'santri', '16.35.02',    'Hasil Ujian Baru',             'Hasil ujian kitab Alfiyah Ibn Malik telah diinput oleh Ustadz Zulkifli. Nilai Akhir: 94.00 (A).', 0, 'hasil_ujian.php', 'nilai',    '5', '2026-11-10', '2026-11-10 10:30:00'),
(4, '16.35.02', 'santri', '16.35.02',    '💳 Tagihan SPP Belum Bayar',   'Tagihan Syahriah Bulan November 2026 belum dibayar. Mohon segera melakukan pelunasan.',   0, 'keuangan.php',    'tagihan',  '4', '2026-11-10', '2026-11-12 09:00:00'),
(5, '',         'ustadz', '12046124001', '🎉 Agenda Pondok Mendatang',   'Kajian Kitab Kuning Akbar dijadwalkan pada 18 Des 2026 di Masjid Jami Bahrul Ulum.',      0, 'kegiatan.php',    'kalender', '1', '2026-12-18', '2026-12-12 08:00:00'),
(6, '',         'admin',  'admin',       '💳 Verifikasi Pembayaran SPP', 'Faisal (16.35.01) mengunggah bukti pembayaran Syahriah Bulan November 2026.',             0, 'kelola_keuangan.php', 'bayar', '2', '2026-11-10', '2026-11-10 11:30:00');
