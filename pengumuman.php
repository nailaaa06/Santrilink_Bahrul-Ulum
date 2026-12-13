<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'ustadz'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$nip = $_SESSION['nip'];
$pesan = "";

// Ambil daftar kelas yang diajar
$q_kelas = mysqli_query($conn, "SELECT DISTINCT kelas FROM tb_jadwal WHERE nip_pengajar = '$nip'");
$kelas_list = [];
while($row = mysqli_fetch_assoc($q_kelas)){
    $kelas_list[] = $row['kelas'];
}

// Handle Add / Delete
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_pengumuman'])){
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi = mysqli_real_escape_string($conn, $_POST['isi']);
    $target_kelas = mysqli_real_escape_string($conn, $_POST['target_kelas']);
    
    $q_add = "INSERT INTO tb_pengumuman (judul, isi, author_role, author_id, target_kelas) 
              VALUES ('$judul', '$isi', 'ustadz', '$nip', '$target_kelas')";
    if(mysqli_query($conn, $q_add)){
        $new_pid = mysqli_insert_id($conn);
        notif_send_kelas_santri($conn, $target_kelas, "📢 Pengumuman Baru: $judul", substr($isi, 0, 120), 'beranda.php', 'pengumuman', $new_pid);
        $pesan = "<div class='alert alert-success' style='background:#e8f5e9; color:#2e7d32; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Pengumuman berhasil dikirim ke kelas $target_kelas!</div>";
    } else {
        $pesan = "<div class='alert alert-danger' style='background:#ffebee; color:#c62828; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Gagal mengirim pengumuman: " . mysqli_error($conn) . "</div>";
    }
}

if(isset($_GET['delete'])){
    $id_p = intval($_GET['delete']);
    $q_del = "DELETE FROM tb_pengumuman WHERE id_pengumuman = $id_p AND author_id = '$nip'";
    if(mysqli_query($conn, $q_del)){
        $pesan = "<div class='alert alert-success' style='background:#e8f5e9; color:#2e7d32; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Pengumuman berhasil dihapus!</div>";
    }
}

// Fetch history
$q_pengumuman = mysqli_query($conn, "SELECT * FROM tb_pengumuman WHERE author_id = '$nip' ORDER BY tanggal DESC");

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Pengumuman Kelas</span>
</div>

<div class="card" style="min-height: 80vh; padding: 2.5rem; border-radius: 20px;">
    
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 style="font-size: 1.5rem; color: #1b4b39; font-weight: 800; margin: 0;">Pengumuman Kelas</h2>
            <p style="color: #718096; font-size: 0.85rem; margin-top: 4px;">Kirim pemberitahuan tugas atau informasi kepada santri di kelas Anda.</p>
        </div>
        <button onclick="document.getElementById('formPengumuman').style.display='block'" class="btn btn-primary" style="display: flex; align-items: center; gap: 8px; font-weight: bold; background: #3c6356; border: none; border-radius: 10px; padding: 0.8rem 1.5rem;">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Buat Pengumuman
        </button>
    </div>

    <?= $pesan ?>

    <!-- Form Container -->
    <div id="formPengumuman" style="display: none; background: #f8f9fa; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; border: 1px solid #e2e8f0;">
        <h3 style="margin: 0 0 1.5rem 0; font-size: 1.1rem; font-weight: 800; color: #2d3748;">Tulis Pengumuman Baru</h3>
        <form method="POST">
            <div style="margin-bottom: 1.2rem;">
                <label style="display:block; font-size:0.85rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Pilih Kelas Tujuan *</label>
                <select name="target_kelas" class="form-control" required style="font-size:0.9rem; padding:0.7rem;">
                    <option value="">-- Pilih Kelas --</option>
                    <option value="Semua">Semua Kelas yang Saya Ajar</option>
                    <?php foreach($kelas_list as $k): ?>
                        <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="margin-bottom: 1.2rem;">
                <label style="display:block; font-size:0.85rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Judul Pengumuman *</label>
                <input type="text" name="judul" class="form-control" required placeholder="Contoh: Tugas Fiqih BAB 2" style="font-size:0.9rem; padding:0.7rem;">
            </div>
            <div style="margin-bottom: 1.5rem;">
                <label style="display:block; font-size:0.85rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Isi Informasi / Tugas *</label>
                <textarea name="isi" class="form-control" required rows="5" placeholder="Tuliskan detail tugas atau informasi di sini..." style="font-size:0.9rem; padding:0.7rem;"></textarea>
            </div>
            <div style="display: flex; gap: 1rem;">
                <button type="submit" name="save_pengumuman" class="btn btn-primary" style="font-weight: bold; background: #3c6356; border: none; padding: 0.7rem 2rem; border-radius: 8px;">Kirim Pengumuman</button>
                <button type="button" onclick="document.getElementById('formPengumuman').style.display='none'" class="btn btn-outline" style="padding: 0.7rem 2rem; border-radius: 8px;">Batal</button>
            </div>
        </form>
    </div>

    <!-- Riwayat Pengumuman -->
    <h3 style="margin: 2rem 0 1rem 0; font-size: 1.1rem; font-weight: 800; color: #2d3748;">Riwayat Pengumuman Anda</h3>
    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <?php if(mysqli_num_rows($q_pengumuman) == 0): ?>
            <div style="text-align:center; padding: 3rem; color: #a0aec0; background: #f8f9fa; border-radius: 12px; border: 1px dashed #cbd5e0;">
                Belum ada pengumuman yang Anda buat.
            </div>
        <?php else: ?>
            <?php while($p = mysqli_fetch_assoc($q_pengumuman)): ?>
            <div style="background: white; border: 1px solid #eef2f5; border-radius: 12px; padding: 1.5rem; position: relative; border-left: 4px solid #3c6356;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                    <h4 style="margin: 0; font-size: 1.1rem; color: #1b4b39; font-weight: 800;"><?= htmlspecialchars($p['judul']) ?></h4>
                    <a href="?delete=<?= $p['id_pengumuman'] ?>" onclick="return confirm('Hapus pengumuman ini?')" style="color: #e53e3e; font-size: 0.8rem; text-decoration: none; font-weight: 700;">Hapus</a>
                </div>
                <div style="font-size: 0.75rem; color: #718096; margin-bottom: 1rem; display: flex; gap: 15px;">
                    <span>📅 <?= date('d M Y H:i', strtotime($p['tanggal'])) ?></span>
                    <span style="background: #e8f5e9; color: #2e7d32; padding: 2px 8px; border-radius: 4px; font-weight: 700;">Ke Kelas: <?= htmlspecialchars($p['target_kelas']) ?></span>
                </div>
                <p style="margin: 0; font-size: 0.9rem; color: #4a5568; line-height: 1.6; white-space: pre-wrap;"><?= htmlspecialchars($p['isi']) ?></p>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
