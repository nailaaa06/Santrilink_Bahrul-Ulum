<?php
session_start();
header('Content-Type: application/json');
include_once '../config/koneksi.php';

$role = $_SESSION['role'] ?? '';
if (empty($role)) {
    echo json_encode(['status' => 'error']);
    exit;
}

if ($role === 'santri' && !empty($_SESSION['nis'])) {
    $nis = mysqli_real_escape_string($conn, $_SESSION['nis']);
    mysqli_query($conn, "UPDATE tb_notifikasi SET is_read = 1 WHERE ((target_role = 'santri' AND (target_id = '$nis' OR nis = '$nis')) OR nis = '$nis') AND is_read = 0");
} elseif ($role === 'ustadz' && !empty($_SESSION['nip'])) {
    $nip = mysqli_real_escape_string($conn, $_SESSION['nip']);
    mysqli_query($conn, "UPDATE tb_notifikasi SET is_read = 1 WHERE target_role = 'ustadz' AND target_id = '$nip' AND is_read = 0");
} elseif ($role === 'admin') {
    mysqli_query($conn, "UPDATE tb_notifikasi SET is_read = 1 WHERE target_role = 'admin' AND is_read = 0");
}

echo json_encode(['status' => 'ok']);
?>
