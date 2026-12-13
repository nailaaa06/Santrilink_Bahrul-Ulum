<?php
session_start();
include 'config/koneksi.php';

// cegah akses langsung
if (!isset($_POST['nis']) || !isset($_POST['password'])) {
    header("Location: index.php");
    exit;
}

$nis = mysqli_real_escape_string($conn, $_POST['nis']);
$password = $_POST['password'];

// Cek di tb_akun
$query = mysqli_query($conn, "SELECT * FROM tb_akun WHERE username='$nis'");
$data = mysqli_fetch_assoc($query);

// Jika belum ada di tb_akun, coba cari di tb_santri atau tb_ustadz
if (!$data) {
    $q_santri = mysqli_query($conn, "SELECT nis FROM tb_santri WHERE nis='$nis'");
    if(mysqli_num_rows($q_santri) > 0) {
        // Auto create akun santri dengan password default = NIS
        $hashed_password = password_hash($nis, PASSWORD_DEFAULT);
        mysqli_query($conn, "INSERT INTO tb_akun (username, password, role) VALUES ('$nis', '$hashed_password', 'santri')");
        $data = ['username' => $nis, 'password' => $hashed_password, 'role' => 'santri'];
    } else {
        $q_ustadz = mysqli_query($conn, "SELECT nip FROM tb_ustadz WHERE nip='$nis'");
        if(mysqli_num_rows($q_ustadz) > 0) {
            // Auto create akun ustadz dengan password default = NIP
            $hashed_password = password_hash($nis, PASSWORD_DEFAULT);
            mysqli_query($conn, "INSERT INTO tb_akun (username, password, role) VALUES ('$nis', '$hashed_password', 'ustadz')");
            $data = ['username' => $nis, 'password' => $hashed_password, 'role' => 'ustadz'];
        }
    }
}

if ($data) {
    $login_success = false;

    // Verifikasi Password (Mendukung Seamless Migration dari teks biasa ke Hash)
    if (password_verify($password, $data['password'])) {
        $login_success = true;
    } else if ($password === $data['password']) { // Fallback untuk password lama yang belum di-hash
        $login_success = true;
        // Hash password lama sekarang juga dan update ke database (Seamless Migration)
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        $update_query = "UPDATE tb_akun SET password='$new_hash' WHERE username='$nis'";
        mysqli_query($conn, $update_query);
    }

    if ($login_success) {
        // Simpan sesi berdasarkan role
        $_SESSION['username'] = $data['username'];
        $_SESSION['role'] = $data['role'];
        
        // Khusus santri, simpan NIS
        if($data['role'] == 'santri') {
            $_SESSION['nis'] = $data['username'];
            header("Location: santri/beranda.php");
        } 
        // Khusus ustadz
        else if ($data['role'] == 'ustadz') {
            $_SESSION['nip'] = $data['username'];
            header("Location: ustadz/beranda.php");
        }
        // Khusus admin
        else if ($data['role'] == 'admin') {
            header("Location: admin/beranda.php");
        }
        exit;
    } else {
        header("Location: index.php?error=password");
    }
} else {
    header("Location: index.php?error=akun");
}
?>