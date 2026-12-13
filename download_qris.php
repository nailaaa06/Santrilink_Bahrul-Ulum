<?php
session_start();
if(!isset($_SESSION['nis'])){
    exit;
}

if(isset($_GET['data'])) {
    $data = rawurlencode($_GET['data']);
    $url = "https://api.qrserver.com/v1/create-qr-code/?size=400x400&margin=20&data=" . $data;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $image = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if($httpCode == 200 && $image) {
        // Create an image from the downloaded QR code
        $qr_image = imagecreatefromstring($image);
        
        if ($qr_image !== false) {
            $margin = 40; // 40 pixels white border
            $width = imagesx($qr_image);
            $height = imagesy($qr_image);
            
            $new_width = $width + ($margin * 2);
            $new_height = $height + ($margin * 2);
            
            // Create a new true color image with the larger dimensions
            $new_image = imagecreatetruecolor($new_width, $new_height);
            
            // Fill it with white background
            $white = imagecolorallocate($new_image, 255, 255, 255);
            imagefill($new_image, 0, 0, $white);
            
            // Copy the original QR code onto the new image, centered
            imagecopy($new_image, $qr_image, $margin, $margin, 0, 0, $width, $height);
            
            // Capture the new image data
            ob_start();
            imagepng($new_image);
            $final_image = ob_get_clean();
            
            // Free up memory
            imagedestroy($qr_image);
            imagedestroy($new_image);
            
            header('Content-Description: File Transfer');
            header('Content-Type: image/png');
            header('Content-Disposition: attachment; filename="QRIS_Pembayaran_SantriLink.png"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . strlen($final_image));
            echo $final_image;
            exit;
        }
    } else {
        echo "<script>alert('Gagal mendownload QRIS. Silakan gunakan fitur Screenshot di HP Anda.'); window.close();</script>";
    }
}
?>
