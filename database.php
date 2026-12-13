<?php
/**
 * Database Helper - SantriLink
 * Pondok Pesantren Bahrul Ulum KH. Busthomi
 */

include_once __DIR__ . '/koneksi.php';

if (!function_exists('get_db_connection')) {
    function get_db_connection() {
        global $conn;
        return $conn;
    }
}

if (!function_exists('db_query')) {
    function db_query($sql) {
        global $conn;
        return mysqli_query($conn, $sql);
    }
}

if (!function_exists('db_escape')) {
    function db_escape($string) {
        global $conn;
        return mysqli_real_escape_string($conn, $string);
    }
}

if (!function_exists('db_fetch_all')) {
    function db_fetch_all($result) {
        $data = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $data[] = $row;
            }
        }
        return $data;
    }
}
?>
