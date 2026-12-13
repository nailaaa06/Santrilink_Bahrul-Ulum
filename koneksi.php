<?php
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "santrilinkk";

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    $setup_link = file_exists('setup.php') ? 'setup.php' : '../setup.php';
    die("<div style='font-family:sans-serif;padding:40px;background:#fff3cd;border:2px solid #ffc107;border-radius:8px;max-width:600px;margin:50px auto;'>
        <h2 style='color:#856404'>⚠️ Koneksi Database Gagal</h2>
        <p style='color:#856404;margin-top:10px;'>Pesan error: <b>" . mysqli_connect_error() . "</b></p>
        <hr style='margin:15px 0;'>
        <p>Silakan buka file <code>config/koneksi.php</code> dan sesuaikan:<br>
        <code>\$db_host</code>, <code>\$db_user</code>, <code>\$db_pass</code>, <code>\$db_name</code></p>
        <p style='margin-top:10px'>Lalu jalankan <a href='{$setup_link}'>setup.php</a> untuk membuat tabel database.</p>
    </div>");
}

// ==========================================
// AUTO MIGRATION - Tambah kolom yang hilang
// Berjalan otomatis, aman dijalankan berkali-kali
// ==========================================

// Cek apakah tabel tb_santri sudah ada sebelum menjalankan migration
$tbl_check = mysqli_query($conn, "SHOW TABLES LIKE 'tb_santri'");
if (mysqli_num_rows($tbl_check) > 0) {
    $cols_santri = [
        'no_wa'          => "ALTER TABLE `tb_santri` ADD COLUMN `no_wa` VARCHAR(15) DEFAULT NULL",
        'nip_wali_kelas' => "ALTER TABLE `tb_santri` ADD COLUMN `nip_wali_kelas` VARCHAR(20) DEFAULT NULL",
        'angkatan'       => "ALTER TABLE `tb_santri` ADD COLUMN `angkatan` VARCHAR(10) DEFAULT NULL",
        'foto'           => "ALTER TABLE `tb_santri` ADD COLUMN `foto` VARCHAR(255) DEFAULT 'profil.jpg'",
        'wali_santri'    => "ALTER TABLE `tb_santri` ADD COLUMN `wali_santri` VARCHAR(100) DEFAULT NULL",
        'tempat_lahir'   => "ALTER TABLE `tb_santri` ADD COLUMN `tempat_lahir` VARCHAR(100) DEFAULT NULL",
        'tgl_lahir'      => "ALTER TABLE `tb_santri` ADD COLUMN `tgl_lahir` DATE DEFAULT NULL",
        'jenis_kelamin'  => "ALTER TABLE `tb_santri` ADD COLUMN `jenis_kelamin` VARCHAR(20) DEFAULT NULL",
        'kelas'          => "ALTER TABLE `tb_santri` ADD COLUMN `kelas` VARCHAR(50) DEFAULT NULL",
    ];
    foreach ($cols_santri as $col => $sql) {
        $r = mysqli_query($conn, "SHOW COLUMNS FROM `tb_santri` LIKE '$col'");
        if (mysqli_num_rows($r) == 0) mysqli_query($conn, $sql);
    }
}

// Cek apakah tabel tb_ustadz sudah ada
$tbl_check2 = mysqli_query($conn, "SHOW TABLES LIKE 'tb_ustadz'");
if (mysqli_num_rows($tbl_check2) > 0) {
    $cols_ustadz = [
        'no_wa'      => "ALTER TABLE `tb_ustadz` ADD COLUMN `no_wa` VARCHAR(15) DEFAULT NULL",
        'foto'       => "ALTER TABLE `tb_ustadz` ADD COLUMN `foto` VARCHAR(255) DEFAULT 'profil.jpg'",
        'wali_kelas' => "ALTER TABLE `tb_ustadz` ADD COLUMN `wali_kelas` VARCHAR(50) DEFAULT NULL",
    ];
    foreach ($cols_ustadz as $col => $sql) {
        $r = mysqli_query($conn, "SHOW COLUMNS FROM `tb_ustadz` LIKE '$col'");
        if (mysqli_num_rows($r) == 0) mysqli_query($conn, $sql);
    }
}

// Cek apakah tabel tb_hasil_ujian sudah ada
$tbl_check3 = mysqli_query($conn, "SHOW TABLES LIKE 'tb_hasil_ujian'");
if (mysqli_num_rows($tbl_check3) > 0) {
    $cols = [
        'nilai_tugas'   => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `nilai_tugas` DECIMAL(5,2) DEFAULT 0",
        'nilai_kuis'    => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `nilai_kuis` DECIMAL(5,2) DEFAULT 0",
        'nilai_uts'     => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `nilai_uts` DECIMAL(5,2) DEFAULT 0",
        'nilai_uas'     => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `nilai_uas` DECIMAL(5,2) DEFAULT 0",
        'nilai_akhir'   => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `nilai_akhir` DECIMAL(5,2) DEFAULT NULL",
        'grade'         => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `grade` VARCHAR(5) DEFAULT NULL",
        'keterangan'    => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `keterangan` TEXT DEFAULT NULL",
        'tanggal_input' => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `tanggal_input` DATETIME DEFAULT CURRENT_TIMESTAMP",
        'nama_kitab'    => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `nama_kitab` VARCHAR(100) DEFAULT NULL",
        'semester'      => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `semester` VARCHAR(20) DEFAULT NULL",
        'tahun_ajaran'  => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `tahun_ajaran` VARCHAR(50) DEFAULT NULL",
        'nip_penginput' => "ALTER TABLE `tb_hasil_ujian` ADD COLUMN `nip_penginput` VARCHAR(20) DEFAULT NULL",
    ];
    foreach ($cols as $col => $sql) {
        $r = mysqli_query($conn, "SHOW COLUMNS FROM `tb_hasil_ujian` LIKE '$col'");
        if (mysqli_num_rows($r) == 0) mysqli_query($conn, $sql);
    }
}

// Cek apakah tabel tb_pengumuman sudah ada
$tbl_check5 = mysqli_query($conn, "SHOW TABLES LIKE 'tb_pengumuman'");
if (mysqli_num_rows($tbl_check5) == 0) {
    mysqli_query($conn, "CREATE TABLE `tb_pengumuman` (
        `id_pengumuman` INT AUTO_INCREMENT PRIMARY KEY,
        `judul` VARCHAR(255) NOT NULL,
        `isi` TEXT NOT NULL,
        `tanggal` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `author_role` ENUM('admin','ustadz') NOT NULL DEFAULT 'admin',
        `author_id` VARCHAR(50) DEFAULT NULL,
        `target_kelas` VARCHAR(100) DEFAULT 'Semua'
    )");
}

// Cek apakah tabel tb_kehadiran sudah ada
$tbl_check4 = mysqli_query($conn, "SHOW TABLES LIKE 'tb_kehadiran'");
if (mysqli_num_rows($tbl_check4) == 0) {
    mysqli_query($conn, "CREATE TABLE `tb_kehadiran` (
        `id_kehadiran` INT AUTO_INCREMENT PRIMARY KEY,
        `id_jadwal` INT NOT NULL,
        `nis` VARCHAR(50) NOT NULL,
        `tanggal` DATE NOT NULL,
        `status` ENUM('Hadir','Izin','Sakit','Alpa') NOT NULL DEFAULT 'Hadir',
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
}

// Cek apakah tabel tb_akun sudah ada -> tambah password_plain jika belum
$tbl_check_akun = mysqli_query($conn, "SHOW TABLES LIKE 'tb_akun'");
if (mysqli_num_rows($tbl_check_akun) > 0) {
    $r = mysqli_query($conn, "SHOW COLUMNS FROM `tb_akun` LIKE 'password_plain'");
    if (mysqli_num_rows($r) == 0) {
        mysqli_query($conn, "ALTER TABLE `tb_akun` ADD COLUMN `password_plain` VARCHAR(255) DEFAULT NULL");
        // Isi password_plain untuk akun bawaan yang masih memakai sandi awal (diverifikasi dengan hash)
        $known_defaults = [
            'admin' => 'admin123',
            '12046124001' => 'ustdz_ahmad',
            '12046124002' => 'ustdz_zulkifli',
            '12046124003' => 'ustdz_fauzan',
            '12046124004' => 'ustdz_ridwan',
            '12046124005' => 'ustdz_ilham',
            '12046124006' => 'ustdz_rahman',
            '12046124007' => 'ustdz_hasan',
            '12046124008' => 'ustdz_salman',
            '12046124009' => 'ustdz_mansur',
            '12046124010' => 'ustdz_basri',
            '12046124011' => 'ustdz_amin',
            '16.35.01' => 'sntr_faisal',
            '16.35.02' => 'sntr_dina',
        ];
        for ($i = 3; $i <= 18; $i++) {
            $known_defaults[sprintf('16.35.%02d', $i)] = 'santri123';
        }
        $q_ak = mysqli_query($conn, "SELECT id_akun, username, password FROM tb_akun WHERE password_plain IS NULL");
        if ($q_ak) {
            while ($ak = mysqli_fetch_assoc($q_ak)) {
                $uname = $ak['username'];
                if (isset($known_defaults[$uname]) && password_verify($known_defaults[$uname], $ak['password'])) {
                    $pl = mysqli_real_escape_string($conn, $known_defaults[$uname]);
                    mysqli_query($conn, "UPDATE tb_akun SET password_plain='$pl' WHERE id_akun=" . intval($ak['id_akun']));
                }
            }
        }
    }
}

// Cek apakah tabel tb_kalender sudah ada -> tambah kolom visibilitas & pembuat
$tbl_check_kal = mysqli_query($conn, "SHOW TABLES LIKE 'tb_kalender'");
if (mysqli_num_rows($tbl_check_kal) > 0) {
    $cols_kal = [
        'pembuat_role' => "ALTER TABLE `tb_kalender` ADD COLUMN `pembuat_role` ENUM('admin','ustadz','santri') NOT NULL DEFAULT 'admin'",
        'pembuat_id'   => "ALTER TABLE `tb_kalender` ADD COLUMN `pembuat_id` VARCHAR(50) DEFAULT NULL",
        'visibility'   => "ALTER TABLE `tb_kalender` ADD COLUMN `visibility` ENUM('all','santri','private') NOT NULL DEFAULT 'all'",
        'target_kelas' => "ALTER TABLE `tb_kalender` ADD COLUMN `target_kelas` VARCHAR(100) DEFAULT 'Semua'",
    ];
    foreach ($cols_kal as $col => $sql) {
        $r = mysqli_query($conn, "SHOW COLUMNS FROM `tb_kalender` LIKE '$col'");
        if (mysqli_num_rows($r) == 0) mysqli_query($conn, $sql);
    }
}

// Cek apakah tabel tb_notifikasi sudah ada -> buat atau lengkapi kolom multi-role
try {
    $tbl_check_notif = @mysqli_query($conn, "SHOW TABLES LIKE 'tb_notifikasi'");
    if ($tbl_check_notif && mysqli_num_rows($tbl_check_notif) == 0) {
        @mysqli_query($conn, "CREATE TABLE `tb_notifikasi` (
            `id_notifikasi` INT AUTO_INCREMENT PRIMARY KEY,
            `nis` VARCHAR(50) DEFAULT '',
            `target_role` ENUM('admin','ustadz','santri') NOT NULL DEFAULT 'santri',
            `target_id` VARCHAR(50) DEFAULT NULL,
            `judul` VARCHAR(255) NOT NULL,
            `pesan` TEXT NOT NULL,
            `is_read` TINYINT(1) DEFAULT 0,
            `link` VARCHAR(255) DEFAULT 'beranda.php',
            `ref_type` VARCHAR(30) DEFAULT NULL,
            `ref_id` VARCHAR(50) DEFAULT NULL,
            `ref_date` DATE DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
    } elseif ($tbl_check_notif && mysqli_num_rows($tbl_check_notif) > 0) {
        @mysqli_query($conn, "ALTER TABLE `tb_notifikasi` MODIFY COLUMN `nis` VARCHAR(50) NULL DEFAULT ''");
        $cols_notif = [
            'target_role' => "ALTER TABLE `tb_notifikasi` ADD COLUMN `target_role` ENUM('admin','ustadz','santri') NOT NULL DEFAULT 'santri'",
            'target_id'   => "ALTER TABLE `tb_notifikasi` ADD COLUMN `target_id` VARCHAR(50) DEFAULT NULL",
            'link'        => "ALTER TABLE `tb_notifikasi` ADD COLUMN `link` VARCHAR(255) DEFAULT 'beranda.php'",
            'ref_type'    => "ALTER TABLE `tb_notifikasi` ADD COLUMN `ref_type` VARCHAR(30) DEFAULT NULL",
            'ref_id'      => "ALTER TABLE `tb_notifikasi` ADD COLUMN `ref_id` VARCHAR(50) DEFAULT NULL",
            'ref_date'    => "ALTER TABLE `tb_notifikasi` ADD COLUMN `ref_date` DATE DEFAULT NULL",
        ];
        foreach ($cols_notif as $col => $sql) {
            $r = @mysqli_query($conn, "SHOW COLUMNS FROM `tb_notifikasi` LIKE '$col'");
            if ($r && mysqli_num_rows($r) == 0) @mysqli_query($conn, $sql);
        }
        // Pastikan data lama milik santri terisi target_id
        @mysqli_query($conn, "UPDATE `tb_notifikasi` SET `target_id` = `nis` WHERE `target_role` = 'santri' AND (`target_id` IS NULL OR `target_id` = '') AND `nis` != ''");
    }
} catch (Exception $e) { }

include_once __DIR__ . '/../includes/notif_helper.php';

// Cek apakah tabel tb_acara sudah ada
$tbl_check6 = mysqli_query($conn, "SHOW TABLES LIKE 'tb_acara'");
if (mysqli_num_rows($tbl_check6) > 0) {
    $r = mysqli_query($conn, "SHOW COLUMNS FROM `tb_acara` LIKE 'status_acara'");
    if (mysqli_num_rows($r) == 0)
        mysqli_query($conn, "ALTER TABLE `tb_acara` ADD COLUMN `status_acara` ENUM('Buka','Tutup') DEFAULT 'Buka'");

    $r = mysqli_query($conn, "SHOW COLUMNS FROM `tb_acara` LIKE 'link_pembayaran'");
    if (mysqli_num_rows($r) == 0)
        mysqli_query($conn, "ALTER TABLE `tb_acara` ADD COLUMN `link_pembayaran` VARCHAR(255) DEFAULT NULL");
}

// ==========================================
// AUTO BILLING - Buat tagihan SPP bulan ini otomatis
// ==========================================
if (session_status() === PHP_SESSION_NONE) session_start();

if (!empty($_SESSION['nis'])) {
    $tbl_tag = mysqli_query($conn, "SHOW TABLES LIKE 'tb_tagihan'");
    if (mysqli_num_rows($tbl_tag) > 0) {
        $nis_bill = mysqli_real_escape_string($conn, $_SESSION['nis']);
        $bulan_indo = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni",
                       "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
        $bulan_num  = intval(date('n'));
        $tahun      = date('Y');
        $bill_name  = "Syahriah Bulan " . $bulan_indo[$bulan_num] . " " . $tahun;
        $due_date   = $tahun . "-" . sprintf("%02d", $bulan_num) . "-10";

        $cek = mysqli_query($conn, "SELECT id_tagihan FROM tb_tagihan WHERE nis='$nis_bill' AND nama_tagihan LIKE 'Syahriah Bulan " . $bulan_indo[$bulan_num] . "%'");
        if (mysqli_num_rows($cek) == 0) {
            mysqli_query($conn, "INSERT INTO tb_tagihan (nis, nama_tagihan, jatuh_tempo, jumlah_tagihan, status_bayar)
                                 VALUES ('$nis_bill', '$bill_name', '$due_date', 500000, 'Belum Bayar')");
        }
    }
}
?>
