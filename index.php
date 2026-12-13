<?php
session_start();
include 'config/koneksi.php';

// If already logged in, redirect to correct beranda
if(isset($_SESSION['role'])){
    if($_SESSION['role'] == 'santri') header("Location: santri/beranda.php");
    else if($_SESSION['role'] == 'ustadz') header("Location: ustadz/beranda.php");
    else if($_SESSION['role'] == 'admin') header("Location: admin/beranda.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SantriLink</title>
    <link rel="stylesheet" href="assets/style.css?v=<?= time() ?>">
</head>
<body>

<div id="splashScreen" class="splash-screen">
    <div class="splash-content">
        <img src="assets/poster.jpeg?v=1" alt="SantriLink Poster" class="splash-poster">
    </div>
</div>


<div class="login-container">
    <div class="login-left">
        <img src="assets/poster.jpeg" alt="SantriLink Poster">
    </div>
    <div class="login-right">
        <div class="login-form-box">
            <img src="assets/logo.png" alt="Logo Bahrul Ulum" class="logo">
            <h2>Masuk dan Verifikasi</h2>
            <p>Informasi Pondok Pesantren<br>Bahrul Ulum KH. Busthomi</p>
            
            <?php if(isset($_GET['error'])): ?>
                <div class="login-error">
                    <?php 
                        if($_GET['error'] == 'password') echo "Password salah!";
                        elseif($_GET['error'] == 'akun') echo "Akun tidak ditemukan!";
                        else echo "Terjadi kesalahan.";
                    ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group form-group-left">
                    <label class="form-label">Username (NIS/NIP)</label>
                    <input type="text" name="nis" class="form-control" placeholder="Santri (NIS) / Ustadz (NIP) / Admin" required>
                </div>
                <div class="form-group form-group-relative">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan Password Anda" required>
                    <div style="display: flex; align-items: center; gap: 8px; margin-top: 8px; font-size: 0.85rem; color: var(--text-gray); text-align: left;">
                        <input type="checkbox" id="showPassword" style="cursor: pointer; width: 15px; height: 15px; accent-color: var(--primary-color);">
                        <label for="showPassword" style="cursor: pointer; user-select: none;">Tampilkan Password</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Login</button>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('showPassword').addEventListener('change', function() {
    const pwdInput = document.getElementById('password');
    pwdInput.type = this.checked ? 'text' : 'password';
});

window.addEventListener('load', function() {
    setTimeout(function() {
        document.getElementById('splashScreen').classList.add('hidden');
    }, 1200); // 1.2 detik splash screen
});
</script>

</body>
</html>