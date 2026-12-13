<?php
session_start();
if(!isset($_SESSION['nis'])){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';
include '../config/qris_generator.php';

// === KONFIGURASI QRIS STATIS ===
// Ganti string ini dengan teks hasil scan dari QRIS Pesantren Anda.
$qris_statis_pesantren = "00020101021126570011ID.DANA.WWW011893600915369548335702096954833570303UMI51440014ID.CO.QRIS.WWW0215ID10243301551760303UMI5204866153033605802ID5925Pondok pesantren bahrul u6015Kota Tasikmalay61054619063048642";

$nis = $_SESSION['nis'];
$pesan = "";

// Buat tabel
$q_table = "CREATE TABLE IF NOT EXISTS `tb_pembayaran_santri` (
  `id_bayar` int(11) NOT NULL AUTO_INCREMENT,
  `nis` varchar(20) NOT NULL,
  `tgl_bayar` datetime DEFAULT CURRENT_TIMESTAMP,
  `nominal` int(11) NOT NULL,
  `metode` varchar(50) NOT NULL,
  `bukti_foto` varchar(255) DEFAULT NULL,
  `keterangan` text,
  `status` varchar(20) DEFAULT 'pending',
  PRIMARY KEY (`id_bayar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $q_table);

// Handle Confirmation Form
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi'])){
    $id_tagihan = intval($_POST['id_tagihan'] ?? 0);
    $nominal = intval($_POST['total_bayar'] ?? 0); 
    $metode = mysqli_real_escape_string($conn, $_POST['metode'] ?? 'Transfer BCA');
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Check if valid tagihan for this student
    $q_check = mysqli_query($conn, "SELECT * FROM tb_tagihan WHERE id_tagihan = $id_tagihan AND nis = '$nis'");
    $tagihan_exists = mysqli_num_rows($q_check) > 0;
    
    if($tagihan_exists && $nominal > 0) {
        $bukti = "default_bukti.jpg";
        if(isset($_FILES['bukti']) && $_FILES['bukti']['error'] == 0){
            $ext = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));
            if(in_array($ext, ['jpg','jpeg','png','pdf'])){
                $new_name = "bukti_" . $nis . "_" . time() . "." . $ext;
                if(!is_dir("../assets/uploads/bukti_pembayaran")) mkdir("../assets/uploads/bukti_pembayaran", 0777, true);
                if(move_uploaded_file($_FILES['bukti']['tmp_name'], "../assets/uploads/bukti_pembayaran/" . $new_name)){
                    $bukti = $new_name;
                }
            }
        }
        
        // Simpan ke tb_pembayaran_santri
        $q_insert = "INSERT INTO tb_pembayaran_santri (nis, nominal, metode, bukti_foto, keterangan, status) VALUES ('$nis', '$nominal', '$metode', '$bukti', '$keterangan', 'pending')";
        mysqli_query($conn, $q_insert);
        
        // Simpan ke tb_pembayaran (Tabel utama admin)
        $q_utama = "INSERT INTO tb_pembayaran (nis, nominal, keterangan, bukti, status) VALUES ('$nis', '$nominal', '$keterangan', '$bukti', 'pending')";
        mysqli_query($conn, $q_utama);
        
        // Tandai tagihan sebagai Menunggu Verifikasi
        mysqli_query($conn, "UPDATE tb_tagihan SET status_bayar = 'Menunggu Verifikasi', tanggal_pembayaran = CURDATE(), bukti = '$bukti' WHERE id_tagihan = $id_tagihan");
        
        // Kirim notifikasi ke Admin untuk verifikasi pembayaran
        notif_send($conn, 'admin', 'admin', "💳 Pembayaran Menunggu Verifikasi", "Santri NIS $nis mengunggah bukti pembayaran: $keterangan (Rp " . number_format($nominal, 0, ',', '.') . ").", 'kelola_keuangan.php', 'bayar', $id_tagihan);
        
        $pesan = "<div class='alert alert-success' style='margin-bottom: 1.5rem;'>✅ Pembayaran berhasil dikirim! Menunggu verifikasi dari admin.</div>";
    } else {
        $pesan = "<div class='alert alert-danger' style='margin-bottom: 1.5rem;'>❌ Gagal mengonfirmasi: Tagihan tidak valid.</div>";
    }
}

include 'header.php';
?>

<div class="breadcrumb" style="margin-bottom: 1rem;">
    <a href="beranda.php">Beranda</a> / <span>Keuangan</span>
</div>

<h2 style="font-size: 1.5rem; font-weight: 800; color: #2d3748; margin-bottom: 1.5rem;">Sistem Pembayaran & Keuangan</h2>

<?= $pesan ?>

<div style="display: flex; gap: 2rem; align-items: flex-start; flex-wrap: wrap;">
    
    <!-- KOLOM KIRI (UTAMA) -->
    <div style="flex: 1.6; min-width: 300px; display: flex; flex-direction: column; gap: 1.5rem;">
        
        <!-- Daftar Tagihan Santri -->
        <div class="card" style="padding: 2rem; border-radius: 12px; border: 1px solid #eaeaea; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
            <h4 style="font-size: 1.1rem; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;">Daftar Tagihan Santri</h4>
            <p style="font-size: 0.85rem; color: #718096; margin-bottom: 1.5rem;">Pilih tagihan yang ingin dikonfirmasi pembayarannya:</p>
            
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                <?php
                $q_tagihan = mysqli_query($conn, "SELECT * FROM tb_tagihan WHERE nis='$nis' AND (status_bayar='Belum Bayar' OR status_bayar='Menunggu Verifikasi') ORDER BY jatuh_tempo ASC");
                if(mysqli_num_rows($q_tagihan) == 0){
                    echo "<div style='padding: 2rem; text-align: center; color: #a0aec0; border: 1px dashed #cbd5e0; border-radius: 8px;'>Tidak ada tagihan yang belum dibayar.</div>";
                }
                while($t = mysqli_fetch_assoc($q_tagihan)){
                    $is_pending = ($t['status_bayar'] == 'Menunggu Verifikasi');
                    $bg = $is_pending ? '#fffaf0' : '#fff5f5';
                    $border = $is_pending ? '#feebc8' : '#fed7d7';
                    $color_price = $is_pending ? '#dd6b20' : '#e53e3e';
                    $dot_color = $is_pending ? '#ed8936' : '#f56565';
                ?>
                <div class="tagihan-item" style="background: <?= $bg ?>; border-color: <?= $border ?>;">
                    <div style="display: flex; align-items: center; gap: 1rem; min-width: 0;">
                        <div style="width: 20px; height: 20px; border-radius: 50%; background: radial-gradient(circle at 30% 30%, #fff, <?= $dot_color ?>); box-shadow: 0 2px 4px rgba(0,0,0,0.1); flex-shrink: 0;"></div>
                        <div style="min-width: 0;">
                            <div style="font-weight: 800; color: #2d3748; font-size: 1.05rem;"><?= $t['nama_tagihan'] ?></div>
                            <div style="font-size: 0.8rem; color: #e53e3e; margin-top: 0.3rem;">Jatuh Tempo: <?= date('d M Y', strtotime($t['jatuh_tempo'])) ?></div>
                        </div>
                    </div>
                    <div class="tagihan-price" style="text-align: right; flex-shrink: 0;">
                        <div style="font-weight: 800; color: <?= $color_price ?>; font-size: 1.15rem;">Rp. <?= number_format($t['jumlah_tagihan'], 0, ',', '.') ?></div>
                        <div style="font-size: 0.75rem; border: 1px solid <?= $border ?>; color: <?= $color_price ?>; padding: 0.2rem 0.5rem; border-radius: 4px; display: inline-block; margin-top: 0.4rem;">
                            <?= $t['status_bayar'] ?>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>

        <!-- 1. Pilih Metode Pembayaran -->
        <div class="card" style="padding: 2rem; border-radius: 12px; border: 1px solid #eaeaea; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
            <h4 style="font-size: 1.1rem; font-weight: 800; color: #2d3748; margin-bottom: 1.5rem;">1. Pilih Metode Pembayaran</h4>
            <div class="metode-grid">
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.2rem; text-align: center; cursor: pointer; transition: all 0.2s;" onclick="selectMethod('BCA', this)" class="method-card">
                    <div style="color: #0066ae; font-weight: 900; font-size: 1.1rem; font-style: italic; margin-bottom: 0.4rem; display: flex; align-items: center; justify-content: center; gap: 0.4rem;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/></svg> BCA
                    </div>
                    <div style="font-size: 0.85rem; color: #4a5568; font-weight: 700;">Bank BCA</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.2rem; text-align: center; cursor: pointer; transition: all 0.2s;" onclick="selectMethod('BRI', this)" class="method-card">
                    <div style="color: #00529c; font-weight: 900; font-size: 1.1rem; font-style: italic; margin-bottom: 0.4rem; display: flex; align-items: center; justify-content: center; gap: 0.4rem;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M4 10h3v7H4zM10.5 10h3v7h-3zM2 19h20v3H2zM17 10h3v7h-3zM12 1L2 6v2h20V6z"/></svg> BRI
                    </div>
                    <div style="font-size: 0.85rem; color: #4a5568; font-weight: 700;">Bank BRI</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.2rem; text-align: center; cursor: pointer; transition: all 0.2s;" onclick="selectMethod('QRIS', this)" class="method-card">
                    <div style="color: #e53e3e; font-weight: 900; font-size: 1.1rem; margin-bottom: 0.4rem; padding-top: 0.1rem;">QRIS</div>
                    <div style="font-size: 0.85rem; color: #4a5568; font-weight: 700;">Semua E-Wallet</div>
                </div>
            </div>
            <!-- Hidden inputs to display bank info -->
            <div id="bankInfo" style="margin-top: 1.5rem; padding: 1.5rem; background: #f4fbf7; border: 1px solid #e2e8f0; border-radius: 8px; display: none;">
                <!-- Info will be injected here -->
            </div>
        </div>

        <!-- 2. Unggah Bukti Pembayaran -->
        <div class="card" style="padding: 2rem; border-radius: 12px; border: 1px solid #eaeaea; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
            <h4 style="font-size: 1.05rem; font-weight: 800; color: #2d3748; margin-bottom: 1.5rem;">2. Unggah Bukti Pembayaran</h4>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="metode" id="metodeInput" value="">
                
                <div class="form-group mb-4">
                    <label class="form-label" style="font-size: 0.9rem; color: #4a5568;">Pilih Tagihan yang Dibayar</label>
                    <select name="id_tagihan" class="form-control" id="selectTagihan" onchange="updateNominal(this)" required style="padding: 0.8rem;">
                        <option value="">-- Pilih Tagihan --</option>
                        <?php
                        // Re-query for select
                        mysqli_data_seek($q_tagihan, 0);
                        while($st = mysqli_fetch_assoc($q_tagihan)){
                            if($st['status_bayar'] == 'Belum Bayar'){
                        ?>
                            <?php 
                                $qris_dinamis = generateDynamicQRIS($qris_statis_pesantren, $st['jumlah_tagihan']);
                            ?>
                            <option value="<?= $st['id_tagihan'] ?>" data-amount="<?= $st['jumlah_tagihan'] ?>" data-qris="<?= htmlspecialchars($qris_dinamis, ENT_QUOTES) ?>">
                                <?= $st['nama_tagihan'] ?> - Rp. <?= number_format($st['jumlah_tagihan'], 0, ',', '.') ?>
                            </option>
                        <?php }} ?>
                    </select>
                </div>

                <div class="form-group mb-4">
                    <label class="form-label" style="font-size: 0.9rem; color: #4a5568;">Keterangan Pembayaran</label>
                    <input type="text" name="keterangan" id="keteranganInput" class="form-control" placeholder="Pilih tagihan terlebih dahulu" required style="padding: 0.8rem;">
                </div>

                <div class="form-group mb-4">
                    <label class="form-label" style="font-size: 0.9rem; color: #4a5568;">Pilih File Bukti (JPG/PNG)</label>
                    <input type="file" name="bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required style="padding: 0.8rem;">
                </div>
                
                <input type="hidden" name="total_bayar" id="total_bayar" value="">
                
                <button type="submit" name="konfirmasi" class="btn btn-primary" style="width: 100%; padding: 1rem; font-weight: 800; border-radius: 8px;">Kirim Konfirmasi Pembayaran</button>
            </form>
        </div>

    </div>

    <!-- KOLOM KANAN -->
    <div style="flex: 1; min-width: 300px;">
        <h4 style="font-size: 1.1rem; font-weight: 800; color: #3c6356; margin-bottom: 1rem;">Tagihan Sudah Dibayar (Lunas)</h4>
        <div class="card" style="border-radius: 12px; border: 1px solid #eaeaea; box-shadow: 0 4px 12px rgba(0,0,0,0.02); overflow: hidden;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                <thead>
                    <tr style="background: #f8f9fa; text-align: left; border-bottom: 1px solid #e2e8f0;">
                        <th style="padding: 1rem; color: #4a5568; font-weight: 700;">Uraian Tagihan</th>
                        <th style="padding: 1rem; color: #4a5568; font-weight: 700; text-align: right;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q_lunas = mysqli_query($conn, "SELECT * FROM tb_tagihan WHERE nis='$nis' AND status_bayar='Lunas' ORDER BY id_tagihan DESC");
                    if(mysqli_num_rows($q_lunas) == 0){
                        echo "<tr><td colspan='2' style='padding: 3rem 1rem; text-align: center; color: #a0aec0; font-style: italic;'>Belum ada tagihan yang lunas.</td></tr>";
                    }
                    while($dl = mysqli_fetch_assoc($q_lunas)){
                    ?>
                    <tr style="border-bottom: 1px solid #f0f4f8;">
                        <td style="padding: 1rem;">
                            <div style="font-weight: 700; color: #2d3748;"><?= $dl['nama_tagihan'] ?></div>
                            <div style="font-size: 0.75rem; color: #718096; margin-top: 0.2rem;">Lunas</div>
                        </td>
                        <td style="padding: 1rem; text-align: right;">
                            <span style="font-size: 0.7rem; padding: 0.2rem 0.5rem; border-radius: 4px; background: #e8f5e9; color: #2e7d32; font-weight: 700; border: 1px solid #c8e6c9;">LUNAS</span>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
function selectMethod(method, elem) {
    // Reset all cards
    document.querySelectorAll('.method-card').forEach(el => {
        el.style.borderColor = '#e2e8f0';
        el.style.background = '#fff';
    });
    // Highlight selected
    elem.style.borderColor = '#2e7d32';
    elem.style.background = '#f4fbf7';
    
    document.getElementById('metodeInput').value = method;
    
    // Show info
    const info = document.getElementById('bankInfo');
    info.style.display = 'block';
    
    let html = '';
    if(method === 'BCA') {
        html = `
            <div style="font-size: 0.95rem; color: #718096; margin-bottom: 0.6rem;">Nomor Rekening Tujuan:</div>
            <div style="font-size: 1.6rem; font-weight: 800; color: #1b4b39; letter-spacing: 1px; margin-bottom: 0.4rem;">1234 5678 90</div>
            <div style="font-size: 1.05rem; font-weight: 700; color: #2d3748;">a.n Pesantren Bahrul Ulum</div>
        `;
    } else if(method === 'BRI') {
        html = `
            <div style="font-size: 0.95rem; color: #718096; margin-bottom: 0.6rem;">Nomor Rekening Tujuan:</div>
            <div style="font-size: 1.6rem; font-weight: 800; color: #1b4b39; letter-spacing: 1px; margin-bottom: 0.4rem;">0021 0100 2345 501</div>
            <div style="font-size: 1.05rem; font-weight: 700; color: #2d3748;">a.n Yayasan Bahrul Ulum</div>
        `;
    } else if(method === 'QRIS') {
        // Ambil data qris dari dropdown
        const sel = document.getElementById('selectTagihan');
        const opt = sel.options[sel.selectedIndex];
        const qrisData = opt ? opt.getAttribute('data-qris') : '';
        
        if (qrisData && opt.value !== "") {
            const qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=" + encodeURIComponent(qrisData);
            html = `
                <div style="font-size: 0.95rem; color: #718096; margin-bottom: 0.6rem;">Scan QRIS berikut untuk bayar (Nominal Otomatis Rp ${parseInt(opt.getAttribute('data-amount')).toLocaleString('id-ID')}):</div>
                <div style="text-align: center; margin: 1rem 0;">
                    <img src="${qrUrl}" alt="QRIS Dinamis" style="border-radius: 8px; border: 2px solid #e2e8f0; padding: 10px; background: white; max-width: 220px; width: 100%; height: auto;" id="qrisImage">
                    <br>
                    <a href="download_qris.php?data=${encodeURIComponent(qrisData)}&v=${new Date().getTime()}" target="_blank" class="btn btn-primary" style="display: inline-block; margin-top: 15px; border-radius: 8px; padding: 0.5rem 1rem; font-size: 0.85rem; text-decoration: none;">📥 Download QRIS</a>
                </div>
                <div style="font-size: 0.85rem; font-weight: 600; color: #e53e3e; text-align: center;">Harap selesaikan pembayaran lalu unggah bukti di form bawah.</div>
            `;
        } else {
            html = `
                <div style="font-size: 0.95rem; color: #e53e3e; font-weight: bold; margin-bottom: 0.6rem;">Silakan pilih Tagihan terlebih dahulu!</div>
                <div style="font-size: 0.9rem; color: #718096;">Barcode QRIS akan muncul otomatis sesuai dengan nominal tagihan yang Anda pilih.</div>
            `;
        }
    }
    info.innerHTML = html;
}

function updateNominal(sel) {
    const opt = sel.options[sel.selectedIndex];
    const amt = opt.getAttribute('data-amount') || '';
    document.getElementById('total_bayar').value = amt;
    if(opt.text && opt.value !== "") {
        const cleanName = opt.text.split('-')[0].trim();
        document.getElementById('keteranganInput').value = "Pembayaran " + cleanName;
    } else {
        document.getElementById('keteranganInput').value = "";
    }
    
    // Perbarui gambar QR jika metode QRIS sedang aktif
    if (document.getElementById('metodeInput').value === 'QRIS') {
        const qrisData = opt ? opt.getAttribute('data-qris') : '';
        const info = document.getElementById('bankInfo');
        if (qrisData && opt.value !== "") {
            const qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=" + encodeURIComponent(qrisData);
            info.innerHTML = `
                <div style="font-size: 0.95rem; color: #718096; margin-bottom: 0.6rem;">Scan QRIS berikut untuk bayar (Nominal Otomatis Rp ${parseInt(amt).toLocaleString('id-ID')}):</div>
                <div style="text-align: center; margin: 1rem 0;">
                    <img src="${qrUrl}" alt="QRIS Dinamis" style="border-radius: 8px; border: 2px solid #e2e8f0; padding: 10px; background: white; max-width: 220px; width: 100%; height: auto;" id="qrisImage">
                    <br>
                    <a href="download_qris.php?data=${encodeURIComponent(qrisData)}&v=${new Date().getTime()}" target="_blank" class="btn btn-primary" style="display: inline-block; margin-top: 15px; border-radius: 8px; padding: 0.5rem 1rem; font-size: 0.85rem; text-decoration: none;">📥 Download QRIS</a>
                </div>
                <div style="font-size: 0.85rem; font-weight: 600; color: #e53e3e; text-align: center;">Harap selesaikan pembayaran lalu unggah bukti di form bawah.</div>
            `;
        } else {
            info.innerHTML = `
                <div style="font-size: 0.95rem; color: #e53e3e; font-weight: bold; margin-bottom: 0.6rem;">Silakan pilih Tagihan terlebih dahulu!</div>
                <div style="font-size: 0.9rem; color: #718096;">Barcode QRIS akan muncul otomatis sesuai dengan nominal tagihan yang Anda pilih.</div>
            `;
        }
    }
}
</script>

<?php include '../includes/footer.php'; ?>
