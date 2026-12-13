<?php
// File: config/qris_generator.php

/**
 * Menghitung nilai CRC16-CCITT (Polynom 0x1021, Init 0xFFFF)
 * Standar yang digunakan oleh EMVCo untuk QRIS
 */
function calculateCRC16($str) {
    $crc = 0xFFFF;
    for ($c = 0; $c < strlen($str); $c++) {
        $crc ^= (ord($str[$c]) << 8);
        for ($i = 0; $i < 8; $i++) {
            if ($crc & 0x8000) {
                $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
            } else {
                $crc = ($crc << 1) & 0xFFFF;
            }
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

/**
 * Mengubah Teks QRIS Statis menjadi QRIS Dinamis (nominal terisi)
 */
function generateDynamicQRIS($staticQRIS, $amount) {
    if (empty($staticQRIS) || $amount <= 0) return $staticQRIS;

    // 1. Ubah Point of Initiation Method ke Dinamis (010212)
    $qris = str_replace("010211", "010212", $staticQRIS);
    
    // 2. Buang CRC lama di akhir (4 karakter terakhir)
    $qris = substr($qris, 0, -4);
    
    // Pastikan berakhiran dengan tag 6304, kalau iya buang dulu
    if (substr($qris, -4) === "6304") {
        $qris = substr($qris, 0, -4);
    }
    
    // 3. Siapkan Tag 54 (Transaction Amount)
    $amountStr = (string)$amount;
    $amountLen = str_pad(strlen($amountStr), 2, "0", STR_PAD_LEFT);
    $tag54 = "54" . $amountLen . $amountStr;
    
    // 4. Sisipkan Tag 54 sebelum Tag 58 (Country Code ID - 5802ID)
    if (strpos($qris, "5802ID") !== false) {
        $qris = str_replace("5802ID", $tag54 . "5802ID", $qris);
    } else {
        $qris .= $tag54;
    }
    
    // 5. Tambahkan penanda Tag 63 (CRC) - 6304
    $qris .= "6304";
    
    // 6. Hitung CRC baru
    $crc = calculateCRC16($qris);
    
    // Gabungkan string dan CRC
    return $qris . $crc;
}
?>
