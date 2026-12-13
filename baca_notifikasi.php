<?php
session_start();
include '../config/koneksi.php';
if(isset($_SESSION['nis'])){
    $nis = mysqli_real_escape_string($conn, $_SESSION['nis']);
    mysqli_query($conn, "UPDATE tb_notifikasi SET is_read = 1 WHERE nis = '$nis' AND is_read = 0");
    echo "OK";
}
?>
