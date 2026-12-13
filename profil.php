<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'ustadz'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$nip = $_SESSION['nip'];
$pesan = "";

// Proses Upload Foto
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_foto'])){
    if(isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0){
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['foto_profil']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(in_array($ext, $allowed)){
            $q_old = mysqli_query($conn, "SELECT foto FROM tb_ustadz WHERE nip='$nip'");
            $d_old = mysqli_fetch_assoc($q_old);
            if(!empty($d_old['foto']) && $d_old['foto'] != 'profil.jpg'){
                $old_path = '../assets/uploads/' . $d_old['foto'];
                if(file_exists($old_path)) unlink($old_path);
            }
            
            $new_filename = 'ustadz_' . str_replace('.', '', $nip) . '_' . time() . '.' . $ext;
            $dest = '../assets/uploads/' . $new_filename;
            if(!is_dir('../assets/uploads')) mkdir('../assets/uploads', 0777, true);
            
            if(move_uploaded_file($_FILES['foto_profil']['tmp_name'], $dest)){
                mysqli_query($conn, "UPDATE tb_ustadz SET foto='$new_filename' WHERE nip='$nip'");
                $pesan = "<div class='alert alert-success'>✅ Foto profil berhasil diperbarui!</div>";
            } else {
                $pesan = "<div class='alert alert-danger'>❌ Gagal mengupload foto.</div>";
            }
        } else {
            $pesan = "<div class='alert alert-warning'>⚠️ Format foto harus JPG atau PNG.</div>";
        }
    } else {
        $pesan = "<div class='alert alert-warning'>⚠️ Pilih file foto terlebih dahulu.</div>";
    }
}

// Proses Hapus Foto
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hapus_foto'])){
    $q_old = mysqli_query($conn, "SELECT foto FROM tb_ustadz WHERE nip='$nip'");
    $d_old = mysqli_fetch_assoc($q_old);
    if(!empty($d_old['foto']) && $d_old['foto'] != 'profil.jpg'){
        $old_path = '../assets/uploads/' . $d_old['foto'];
        if(file_exists($old_path)) unlink($old_path);
        mysqli_query($conn, "UPDATE tb_ustadz SET foto='profil.jpg' WHERE nip='$nip'");
        $pesan = "<div class='alert alert-success'>✅ Foto profil berhasil dihapus!</div>";
    }
}

// Proses Simpan Perubahan Data
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_data'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $no_wa = mysqli_real_escape_string($conn, $_POST['no_wa']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    
    $q_update = "UPDATE tb_ustadz SET 
                 email='$email', 
                 no_wa='$no_wa', 
                 alamat='$alamat' 
                 WHERE nip='$nip'";
                 
    if(mysqli_query($conn, $q_update)){
        $pesan = "<div class='alert alert-success'>✅ Profil berhasil diperbarui!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>❌ Gagal memperbarui profil: " . mysqli_error($conn) . "</div>";
    }
}

// Fetch data terbaru
$query = mysqli_query($conn, "SELECT * FROM tb_ustadz WHERE nip='$nip'");
$data = mysqli_fetch_assoc($query);

if(!$data) {
    $data = [
        'nama_ustadz' => '', 'nip' => $nip, 'jabatan' => '',
        'email' => '', 'no_wa' => '', 'alamat' => ''
    ];
}

$data['foto'] = $data['foto'] ?? 'profil.jpg';
$foto_path = '../assets/profil.jpg'; // default
if(!empty($data['foto']) && $data['foto'] != 'profil.jpg'){
    $foto_path = '../assets/uploads/' . $data['foto'];
}

include 'header.php';
?>

<div class="breadcrumb" style="margin-bottom: 1rem;">
    <a href="beranda.php">Beranda</a> / <span>Profil</span>
</div>

<?= $pesan ?>

<div style="display: flex; gap: 2rem; align-items: flex-start; flex-wrap: wrap;">

    <!-- Sisi Kiri: Foto Profil -->
    <div class="card" style="flex: 1; min-width: 280px; padding: 2rem; text-align: center; border-radius: 12px; border: 1px solid #eaeaea; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
        <h3 class="mb-4" style="font-size: 1.2rem; font-weight: 800; color: #2d3748;">Foto Profil</h3>
        <div style="width: 200px; height: 200px; margin: 0 auto 1.5rem auto; border-radius: 12px; overflow: hidden; background: #f8f9fa;">
            <?php if(!empty($data['foto']) && $data['foto'] != 'profil.jpg'): ?>
                <img src="<?= $foto_path ?>" alt="Foto Profil" style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
                <div style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; background: #e2e8f0; color: #718096; border: 2px dashed #cbd5e0;">
                    <svg width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin-bottom: 8px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span style="font-size: 0.85rem; font-weight: 700;">Belum Ada Foto</span>
                </div>
            <?php endif; ?>
        </div>
        
        <form method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 1rem; align-items: center; width: 100%;">
            <input type="file" name="foto_profil" class="form-control" accept="image/*" style="font-size: 0.85rem; width: 100%; padding: 0.5rem;">
            <div style="display: flex; gap: 0.5rem; width: 100%;">
                <button type="submit" name="upload_foto" class="btn btn-primary" style="flex: 1; font-size: 0.85rem; padding: 0.8rem; font-weight: 700; border-radius: 6px; border: 1px solid #2e7d32; background: #fff; color: #2e7d32; transition: all 0.3s;">Upload Foto</button>
                <button type="submit" name="hapus_foto" class="btn btn-danger" style="flex: 1; font-size: 0.85rem; padding: 0.8rem; font-weight: 700; border-radius: 6px; border: none; background: #d32f2f; color: #fff; transition: all 0.3s;" onclick="return confirm('Hapus foto profil?');">Hapus Foto</button>
            </div>
        </form>
    </div>

    <!-- Sisi Kanan: Edit Profil Form -->
    <div class="card" style="flex: 2.5; min-width: 350px; padding: 2rem; border-radius: 12px; border: 1px solid #eaeaea; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 2rem;">
            <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: #2d3748;">Edit Profil</h3>
            <svg width="18" height="18" fill="none" stroke="#3c6356" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
        </div>

        <form method="POST">
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <div style="width: 150px; font-size: 0.95rem; color: #4a5568;">Nama Lengkap</div>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($data['nama_ustadz'] ?? '') ?>" readonly style="flex: 1; min-width: 200px; background: #f8f9fa; color: #718096; border: 1px solid #edf2f7;">
                </div>

                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <div style="width: 150px; font-size: 0.95rem; color: #4a5568;">NIP / Username</div>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($data['nip']) ?>" readonly style="flex: 1; min-width: 200px; background: #f8f9fa; color: #718096; border: 1px solid #edf2f7;">
                </div>

                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <div style="width: 150px; font-size: 0.95rem; color: #4a5568;">Jabatan / Bidang</div>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($data['jabatan'] ?? '') ?>" readonly style="flex: 1; min-width: 200px; background: #f8f9fa; color: #718096; border: 1px solid #edf2f7;">
                </div>
                
                <hr style="border: 0; height: 1px; background: #edf2f7; margin: 1rem 0;">

                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <div style="width: 150px; font-size: 0.95rem; color: #2e7d32; font-weight: 600;">Email Terdaftar</div>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($data['email'] ?? '') ?>" style="flex: 1; min-width: 200px; background: #fff;">
                </div>

                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <div style="width: 150px; font-size: 0.95rem; color: #2e7d32; font-weight: 600;">Nomor WhatsApp (WA)</div>
                    <input type="text" name="no_wa" class="form-control" value="<?= htmlspecialchars($data['no_wa'] ?? '') ?>" placeholder="Contoh: 08123456789" style="flex: 1; min-width: 200px; background: #fff;">
                </div>
                
                <div style="display: flex; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
                    <div style="width: 150px; font-size: 0.95rem; color: #2e7d32; font-weight: 600; margin-top: 0.5rem;">Alamat Lengkap</div>
                    <textarea name="alamat" class="form-control" rows="3" style="flex: 1; min-width: 200px; background: #fff;"><?= htmlspecialchars($data['alamat'] ?? '') ?></textarea>
                </div>
                
                <button type="submit" name="simpan_data" class="btn btn-primary" style="margin-top: 1rem; padding: 1rem; font-weight: 800; border-radius: 8px; background: #2e7d32; border: none;">Simpan Perubahan Data</button>
            </div>
        </form>

    </div>

</div>

<?php include '../includes/footer.php'; ?>
