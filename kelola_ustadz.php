<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$pesan = '';

// Proses Tambah
if(isset($_POST['tambah'])){
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_ustadz']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $wali_kelas = ($jabatan === 'Wali Kelas') ? mysqli_real_escape_string($conn, $_POST['wali_kelas']) : '';
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    if(empty($password)) $password = 'ustadz123';

    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);

    $cek = mysqli_query($conn, "SELECT nip FROM tb_ustadz WHERE nip='$nip'");
    if(mysqli_num_rows($cek) > 0){
        $pesan = "<div class='alert alert-danger'>NIP sudah terdaftar!</div>";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conn, "INSERT INTO tb_ustadz (nip, nama_ustadz, no_hp, email, alamat, jabatan, wali_kelas, password) VALUES ('$nip', '$nama', '$no_hp', '$email', '$alamat', '$jabatan', '$wali_kelas', '$hashed_password')");
        
        // Sync ke tb_santri jika dia wali kelas
        if(!empty($wali_kelas) && $jabatan == 'Wali Kelas') {
            mysqli_query($conn, "UPDATE tb_santri SET nip_wali_kelas='$nip' WHERE kelas='$wali_kelas'");
        }

        $cek_akun = mysqli_query($conn, "SELECT username FROM tb_akun WHERE username='$nip'");
        if(mysqli_num_rows($cek_akun) == 0){
            mysqli_query($conn, "INSERT INTO tb_akun (username, password, password_plain, role) VALUES ('$nip', '$hashed_password', '$password', 'ustadz')");
        }
        $pesan = "<div class='alert alert-success'>Ustadz berhasil ditambahkan.</div>";
    }
}

// Proses Hapus
if(isset($_GET['hapus'])){
    $nip = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM tb_ustadz WHERE nip='$nip'");
    mysqli_query($conn, "DELETE FROM tb_akun WHERE username='$nip'");
    mysqli_query($conn, "UPDATE tb_santri SET nip_wali_kelas=NULL WHERE nip_wali_kelas='$nip'"); // Bersihkan nip wali santri yang kehilangan wali kelas
    $pesan = "<div class='alert alert-success'>Data ustadz berhasil dihapus.</div>";
}

// Proses Update
if(isset($_POST['update'])){
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_ustadz']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $wali_kelas = ($jabatan === 'Wali Kelas') ? mysqli_real_escape_string($conn, $_POST['wali_kelas']) : '';
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);

    // Dapatkan data lama untuk mengecek jika kelas berubah
    $q_old = mysqli_query($conn, "SELECT wali_kelas FROM tb_ustadz WHERE nip='$nip'");
    $d_old = mysqli_fetch_assoc($q_old);
    $old_kelas = $d_old['wali_kelas'] ?? '';

    mysqli_query($conn, "UPDATE tb_ustadz SET nama_ustadz='$nama', no_hp='$no_hp', email='$email', alamat='$alamat', jabatan='$jabatan', wali_kelas='$wali_kelas' WHERE nip='$nip'");
    
    // Sync ke tb_santri
    if($old_kelas != $wali_kelas && !empty($old_kelas)) {
        $old_kelas_esc = mysqli_real_escape_string($conn, $old_kelas);
        // Hapus ustadz ini dari kelas lamanya
        mysqli_query($conn, "UPDATE tb_santri SET nip_wali_kelas=NULL WHERE kelas='$old_kelas_esc' AND nip_wali_kelas='$nip'");
    }
    if(!empty($wali_kelas) && $jabatan == 'Wali Kelas') {
        // Set ustadz ini ke kelas barunya
        mysqli_query($conn, "UPDATE tb_santri SET nip_wali_kelas='$nip' WHERE kelas='$wali_kelas'");
    }

    if(!empty($password)){
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE tb_ustadz SET password='$hashed_password' WHERE nip='$nip'");
        mysqli_query($conn, "UPDATE tb_akun SET password='$hashed_password', password_plain='$password' WHERE username='$nip'");
    }
    $pesan = "<div class='alert alert-success'>Data ustadz berhasil diupdate.</div>";
}

$q_ustadz = mysqli_query($conn, "SELECT * FROM tb_ustadz ORDER BY nama_ustadz ASC");
$ustadz_grouped = [
    "Wali Kelas I'dad" => [],
    "Wali Kelas Ibtida" => [],
    "Wali Kelas Tsanawy" => [],
    "Bukan Wali Kelas" => []
];

while($u = mysqli_fetch_assoc($q_ustadz)){
    $k = $u['wali_kelas'] ?? '';
    if(($u['jabatan'] == 'Wali Kelas' || !empty($k)) && strpos($k, "I'dad") !== false) {
        $ustadz_grouped["Wali Kelas I'dad"][] = $u;
    } elseif(($u['jabatan'] == 'Wali Kelas' || !empty($k)) && strpos($k, 'Ibtida') !== false) {
        $ustadz_grouped["Wali Kelas Ibtida"][] = $u;
    } elseif(($u['jabatan'] == 'Wali Kelas' || !empty($k)) && strpos($k, 'Tsanawy') !== false) {
        $ustadz_grouped["Wali Kelas Tsanawy"][] = $u;
    } elseif(($u['jabatan'] == 'Wali Kelas' || !empty($k))) {
        // Fallback for other class names
        $ustadz_grouped["Bukan Wali Kelas"][] = $u; 
    } else {
        $ustadz_grouped["Bukan Wali Kelas"][] = $u;
    }
}

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Data Ustadz</span>
</div>

<?= $pesan ?>

<div class="card mb-6">
    <div class="flex justify-between items-center mb-4 flex-wrap gap-4">
        <h3 style="margin:0;">Manajemen Data Ustadz</h3>
        <button onclick="document.getElementById('modalTambah').style.display='flex'" class="btn btn-primary">+ Tambah Ustadz</button>
    </div>

    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
        <?php foreach(["Wali Kelas I'dad", "Wali Kelas Ibtida", "Wali Kelas Tsanawy", "Bukan Wali Kelas"] as $group): ?>
        <?php $list_u = $ustadz_grouped[$group]; ?>
        <details style="background: #fff; border: 1px solid #eef2f5; border-radius: 10px; overflow: hidden;" open>
            <summary style="padding: 1rem 1.5rem; font-weight: 800; color: #1b4b39; background: #f8fbfc; cursor: pointer; display: flex; justify-content: space-between; align-items: center; list-style: none; user-select: none;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    Kategori: <?= htmlspecialchars($group) ?>
                </div>
                <span style="background: #3c6356; color: white; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700;"><?= count($list_u) ?> Ustadz</span>
            </summary>
            
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #fff; border-bottom: 2px solid #f0f4f8; text-align: left;">
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">NIP</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Nama Ustadz</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Jabatan</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Wali Kelas</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($list_u) == 0): ?>
                            <tr><td colspan="5" style="padding: 1.5rem; text-align: center; color: #999;">Tidak ada data pada kategori ini.</td></tr>
                        <?php else: ?>
                            <?php foreach($list_u as $u): ?>
                            <tr style="border-bottom: 1px solid #f0f4f8;">
                                <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;"><?= htmlspecialchars($u['nip']) ?></td>
                                <td style="padding: 0.8rem 1.5rem; font-weight: 700; color: #2d3748; font-size: 0.9rem;"><?= htmlspecialchars($u['nama_ustadz']) ?></td>
                                <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;"><?= htmlspecialchars($u['jabatan'] ?? 'Pengajar') ?></td>
                                <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;">
                                    <?php if(!empty($u['wali_kelas'])): ?>
                                        <span style="background: #e6fffa; color: #285e61; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold;"><?= htmlspecialchars($u['wali_kelas']) ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.8rem 1.5rem; display: flex; gap: 0.5rem;">
                                    <button onclick="editUstadz('<?= htmlspecialchars($u['nip']) ?>', '<?= htmlspecialchars(addslashes($u['nama_ustadz'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($u['no_hp'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($u['email'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($u['alamat'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($u['jabatan'] ?? 'Ustadz')) ?>', '<?= htmlspecialchars(addslashes($u['wali_kelas'] ?? '')) ?>')" class="btn btn-outline" style="padding: 4px 10px; font-size:0.75rem; border-color: #cbd5e0; color: #4a5568;">Edit</button>
                                    <a href="kelola_ustadz.php?hapus=<?= htmlspecialchars($u['nip']) ?>" onclick="return confirm('Yakin hapus data ini?')" class="btn btn-primary" style="background: #e53e3e; padding: 4px 10px; font-size:0.75rem; border: none;">Hapus</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </details>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div id="modalTambah" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 400px; max-width: 90%; background: white;">
        <div class="flex justify-between items-center mb-4">
            <h3 style="margin:0;">Tambah Ustadz</h3>
            <button onclick="document.getElementById('modalTambah').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">NIP</label>
                <input type="text" name="nip" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_ustadz" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">No. HP / WA</label>
                <input type="text" name="no_hp" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Alamat Lengkap</label>
                <input type="text" name="alamat" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Jabatan</label>
                <select name="jabatan" class="form-control" required>
                    <option value="Ustadz">Ustadz</option>
                    <option value="Wali Kelas">Wali Kelas</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Wali Kelas Untuk (Pilih jika jabatannya Wali Kelas)</label>
                <select name="wali_kelas" class="form-control">
                    <option value="">-- Bukan Wali Kelas --</option>
                    <option value="I'dad 1">I'dad 1</option>
                    <option value="I'dad 2">I'dad 2</option>
                    <option value="I'dad 3">I'dad 3</option>
                    <option value="Ibtida 1">Ibtida 1</option>
                    <option value="Ibtida 2">Ibtida 2</option>
                    <option value="Ibtida 3">Ibtida 3</option>
                    <option value="Tsanawy 1">Tsanawy 1</option>
                    <option value="Tsanawy 2">Tsanawy 2</option>
                    <option value="Tsanawy 3">Tsanawy 3</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Password Login</label>
                <input type="text" name="password" class="form-control" placeholder="Default: ustadz123">
            </div>
            <button type="submit" name="tambah" class="btn btn-primary w-full" style="justify-content:center;">Simpan Data</button>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 400px; max-width: 90%; background: white;">
        <div class="flex justify-between items-center mb-4">
            <h3 style="margin:0;">Edit Ustadz</h3>
            <button onclick="document.getElementById('modalEdit').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">NIP (Tidak bisa diubah)</label>
                <input type="text" name="nip" id="edit_nip" class="form-control" readonly style="background:#f5f5f5;">
            </div>
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_ustadz" id="edit_nama" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">No. HP / WA</label>
                <input type="text" name="no_hp" id="edit_hp" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" id="edit_email" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Alamat Lengkap</label>
                <input type="text" name="alamat" id="edit_alamat" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Jabatan</label>
                <select name="jabatan" id="edit_jabatan" class="form-control" required>
                    <option value="Ustadz">Ustadz</option>
                    <option value="Wali Kelas">Wali Kelas</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Wali Kelas Untuk (Pilih jika jabatannya Wali Kelas)</label>
                <select name="wali_kelas" id="edit_wali_kelas" class="form-control">
                    <option value="">-- Bukan Wali Kelas --</option>
                    <option value="I'dad 1">I'dad 1</option>
                    <option value="I'dad 2">I'dad 2</option>
                    <option value="I'dad 3">I'dad 3</option>
                    <option value="Ibtida 1">Ibtida 1</option>
                    <option value="Ibtida 2">Ibtida 2</option>
                    <option value="Ibtida 3">Ibtida 3</option>
                    <option value="Tsanawy 1">Tsanawy 1</option>
                    <option value="Tsanawy 2">Tsanawy 2</option>
                    <option value="Tsanawy 3">Tsanawy 3</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Password Baru (Kosongkan jika tidak diubah)</label>
                <input type="text" name="password" class="form-control">
            </div>
            <button type="submit" name="update" class="btn btn-primary w-full" style="justify-content:center;">Update Data</button>
        </form>
    </div>
</div>

<script>
function editUstadz(nip, nama, hp, email, alamat, jabatan, wali_kelas) {
    document.getElementById('edit_nip').value = nip;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_hp').value = hp;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_alamat').value = alamat;
    document.getElementById('edit_jabatan').value = jabatan;
    document.getElementById('edit_wali_kelas').value = wali_kelas;
    document.getElementById('modalEdit').style.display = 'flex';
}
</script>

<?php include '../includes/footer.php'; ?>
