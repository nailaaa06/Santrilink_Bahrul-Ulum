<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$pesan = '';

// Proses Tambah Santri
if(isset($_POST['tambah'])){
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_santri']);
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    if(empty($password)) $password = 'santri123';

    // Cari Wali Kelas untuk kelas ini
    $q_wali = mysqli_query($conn, "SELECT nip FROM tb_ustadz WHERE wali_kelas='$kelas' LIMIT 1");
    $d_wali = mysqli_fetch_assoc($q_wali);
    $nip_wali = $d_wali ? "'{$d_wali['nip']}'" : "NULL";

    $wali_santri = mysqli_real_escape_string($conn, $_POST['wali_santri']);
    $tempat_lahir = mysqli_real_escape_string($conn, $_POST['tempat_lahir']);
    $tgl_lahir = mysqli_real_escape_string($conn, $_POST['tgl_lahir']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);

    // Cek NIS
    $cek = mysqli_query($conn, "SELECT nis FROM tb_santri WHERE nis='$nis'");
    if(mysqli_num_rows($cek) > 0){
        $pesan = "<div class='alert alert-danger'>NIS sudah terdaftar!</div>";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conn, "INSERT INTO tb_santri (nis, nama_santri, wali_santri, tempat_lahir, tgl_lahir, jenis_kelamin, kelas, password, nip_wali_kelas) VALUES ('$nis', '$nama', '$wali_santri', '$tempat_lahir', '$tgl_lahir', '$jenis_kelamin', '$kelas', '$hashed_password', $nip_wali)");
        // Create akun
        $cek_akun = mysqli_query($conn, "SELECT username FROM tb_akun WHERE username='$nis'");
        if(mysqli_num_rows($cek_akun) == 0){
            mysqli_query($conn, "INSERT INTO tb_akun (username, password, password_plain, role) VALUES ('$nis', '$hashed_password', '$password', 'santri')");
        }
        $pesan = "<div class='alert alert-success'>Santri berhasil ditambahkan.</div>";
    }
}

// Proses Hapus
if(isset($_GET['hapus'])){
    $nis = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM tb_santri WHERE nis='$nis'");
    mysqli_query($conn, "DELETE FROM tb_akun WHERE username='$nis'");
    $pesan = "<div class='alert alert-success'>Data santri berhasil dihapus.</div>";
}

// Proses Update
if(isset($_POST['update'])){
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_santri']);
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $wali_santri = mysqli_real_escape_string($conn, $_POST['wali_santri']);
    $tempat_lahir = mysqli_real_escape_string($conn, $_POST['tempat_lahir']);
    $tgl_lahir = mysqli_real_escape_string($conn, $_POST['tgl_lahir']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);

    // Cari Wali Kelas untuk kelas ini
    $q_wali = mysqli_query($conn, "SELECT nip FROM tb_ustadz WHERE wali_kelas='$kelas' LIMIT 1");
    $d_wali = mysqli_fetch_assoc($q_wali);
    $nip_wali = $d_wali ? "'{$d_wali['nip']}'" : "NULL";

    mysqli_query($conn, "UPDATE tb_santri SET 
        nama_santri='$nama', 
        wali_santri='$wali_santri', 
        tempat_lahir='$tempat_lahir', 
        tgl_lahir='$tgl_lahir', 
        jenis_kelamin='$jenis_kelamin', 
        kelas='$kelas', 
        nip_wali_kelas=$nip_wali 
        WHERE nis='$nis'");
    
    if(!empty($password)){
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE tb_santri SET password='$hashed_password' WHERE nis='$nis'");
        mysqli_query($conn, "UPDATE tb_akun SET password='$hashed_password', password_plain='$password' WHERE username='$nis'");
    }
    $pesan = "<div class='alert alert-success'>Data santri berhasil diupdate.</div>";
}

$q_santri = mysqli_query($conn, "
    SELECT s.*, u.nama_ustadz as nama_wali 
    FROM tb_santri s 
    LEFT JOIN tb_ustadz u ON s.nip_wali_kelas = u.nip 
    ORDER BY s.kelas ASC, s.nama_santri ASC
");
$jenjang_structure = [
    "I'dad"   => ["I'dad 1" => [], "I'dad 2" => [], "I'dad 3" => []],
    "Ibtida"  => ["Ibtida 1" => [], "Ibtida 2" => [], "Ibtida 3" => []],
    "Tsanawy" => ["Tsanawy 1" => [], "Tsanawy 2" => [], "Tsanawy 3" => []],
];
$santri_lainnya = [];
while($s = mysqli_fetch_assoc($q_santri)){
    $k = $s['kelas'] ?: 'Belum Ada Kelas';
    $matched = false;
    foreach ($jenjang_structure as $jenjang => &$subclasses) {
        if (isset($subclasses[$k])) {
            $subclasses[$k][] = $s;
            $matched = true;
            break;
        }
    }
    unset($subclasses);
    if (!$matched) {
        $santri_lainnya[$k][] = $s;
    }
}

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Data Santri</span>
</div>

<?= $pesan ?>

<div class="card mb-6">
    <div class="flex justify-between items-center mb-4 flex-wrap gap-4">
        <h3 style="margin:0;">Manajemen Data Santri (Per Jenjang &amp; Kelas)</h3>
        <button onclick="document.getElementById('modalTambah').style.display='flex'" class="btn btn-primary">+ Tambah Santri</button>
    </div>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <?php foreach($jenjang_structure as $jenjang => $subclasses):
            $total_jenjang = 0;
            foreach ($subclasses as $list_s) $total_jenjang += count($list_s);
        ?>
        <details open style="background: #f4f8f6; border: 1px solid #d7e5de; border-radius: 12px; overflow: hidden;">
            <summary style="padding: 1rem 1.5rem; font-weight: 800; font-size: 1.05rem; color: #1b4b39; background: #e9f2ee; cursor: pointer; display: flex; justify-content: space-between; align-items: center; list-style: none; user-select: none;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    Jenjang <?= htmlspecialchars($jenjang) ?>
                </div>
                <span style="background: #1b4b39; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.78rem; font-weight: 700;"><?= $total_jenjang ?> Santri</span>
            </summary>

            <div style="padding: 0.85rem; display: flex; flex-direction: column; gap: 0.6rem;">
                <?php foreach($subclasses as $kelas => $santris): ?>
                <details style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
                    <summary style="padding: 0.85rem 1.25rem; font-weight: 800; color: #2d3748; background: #f8fbfc; cursor: pointer; display: flex; justify-content: space-between; align-items: center; list-style: none; user-select: none;">
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 0.92rem;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            Kelas <?= htmlspecialchars($kelas) ?>
                        </div>
                        <span style="background: #3c6356; color: white; padding: 3px 10px; border-radius: 12px; font-size: 0.72rem; font-weight: 700;"><?= count($santris) ?> Santri</span>
                    </summary>

                    <div style="overflow-x: auto;">
                        <?php if (empty($santris)): ?>
                            <div style="padding: 1.25rem; text-align: center; color: #94a3b8; font-size: 0.85rem;">Belum ada santri di kelas <?= htmlspecialchars($kelas) ?>.</div>
                        <?php else: ?>
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #fff; border-bottom: 2px solid #f0f4f8; text-align: left;">
                                    <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">NIS</th>
                                    <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Nama Santri</th>
                                    <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Wali Kelas</th>
                                    <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($santris as $s): ?>
                                <tr style="border-bottom: 1px solid #f0f4f8;">
                                    <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;"><?= htmlspecialchars($s['nis']) ?></td>
                                    <td style="padding: 0.8rem 1.5rem; font-weight: 700; color: #2d3748; font-size: 0.9rem;"><?= htmlspecialchars($s['nama_santri']) ?></td>
                                    <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;"><?= htmlspecialchars($s['nama_wali'] ?? '-') ?></td>
                                    <td style="padding: 0.8rem 1.5rem; display: flex; gap: 0.5rem;">
                                        <button onclick="editSantri('<?= htmlspecialchars($s['nis']) ?>', '<?= htmlspecialchars(addslashes($s['nama_santri'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['wali_santri'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['tempat_lahir'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['tgl_lahir'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['jenis_kelamin'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['kelas'] ?? '')) ?>')" class="btn btn-outline" style="padding: 4px 10px; font-size:0.75rem; border-color: #cbd5e0; color: #4a5568;">Edit</button>
                                        <a href="kelola_santri.php?hapus=<?= urlencode($s['nis']) ?>" onclick="return confirm('Yakin hapus data ini?')" class="btn btn-primary" style="background: #e53e3e; padding: 4px 10px; font-size:0.75rem; border: none;">Hapus</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </details>
                <?php endforeach; ?>
            </div>
        </details>
        <?php endforeach; ?>

        <?php if (!empty($santri_lainnya)): ?>
        <details style="background: #fff; border: 1px solid #eef2f5; border-radius: 10px; overflow: hidden;">
            <summary style="padding: 1rem 1.5rem; font-weight: 800; color: #64748b; background: #f8fafc; cursor: pointer; display: flex; justify-content: space-between; align-items: center; list-style: none;">
                <span>Kelas Lainnya / Belum Diatur</span>
            </summary>
            <div style="padding: 0.85rem; display: flex; flex-direction: column; gap: 0.5rem;">
                <?php foreach($santri_lainnya as $kelas => $santris): ?>
                <div style="border: 1px solid #eef2f5; border-radius: 8px; overflow: hidden;">
                    <div style="padding: 0.75rem 1.25rem; background: #f8fbfc; font-weight: 700; color: #1b4b39;">Kelas <?= htmlspecialchars($kelas) ?> (<?= count($santris) ?>)</div>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tbody>
                            <?php foreach($santris as $s): ?>
                            <tr style="border-top: 1px solid #f0f4f8;">
                                <td style="padding: 0.8rem 1.5rem;"><?= htmlspecialchars($s['nis']) ?></td>
                                <td style="padding: 0.8rem 1.5rem; font-weight: 700;"><?= htmlspecialchars($s['nama_santri']) ?></td>
                                <td style="padding: 0.8rem 1.5rem;"><?= htmlspecialchars($s['nama_wali'] ?? '-') ?></td>
                                <td style="padding: 0.8rem 1.5rem; display: flex; gap: 0.5rem;">
                                    <button onclick="editSantri('<?= htmlspecialchars($s['nis']) ?>', '<?= htmlspecialchars(addslashes($s['nama_santri'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['wali_santri'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['tempat_lahir'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['tgl_lahir'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['jenis_kelamin'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($s['kelas'] ?? '')) ?>')" class="btn btn-outline" style="padding: 4px 10px; font-size:0.75rem;">Edit</button>
                                    <a href="kelola_santri.php?hapus=<?= urlencode($s['nis']) ?>" onclick="return confirm('Yakin hapus data ini?')" class="btn btn-primary" style="background: #e53e3e; padding: 4px 10px; font-size:0.75rem; border: none;">Hapus</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>
            </div>
        </details>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div id="modalTambah" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 400px; max-width: 90%; background: white;">
        <div class="flex justify-between items-center mb-4">
            <h3 style="margin:0;">Tambah Santri</h3>
            <button onclick="document.getElementById('modalTambah').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">NIS</label>
                <input type="text" name="nis" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_santri" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Wali Santri</label>
                <input type="text" name="wali_santri" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Tempat Lahir</label>
                <input type="text" name="tempat_lahir" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Tanggal Lahir</label>
                <input type="date" name="tgl_lahir" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="form-control">
                    <option value="">-- Pilih --</option>
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Kelas</label>
                <select name="kelas" class="form-control" required>
                    <option value="">-- Pilih Kelas --</option>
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
                <input type="text" name="password" class="form-control" placeholder="Default: santri123">
            </div>
            <button type="submit" name="tambah" class="btn btn-primary w-full" style="justify-content:center;">Simpan Data</button>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 400px; max-width: 90%; background: white;">
        <div class="flex justify-between items-center mb-4">
            <h3 style="margin:0;">Edit Santri</h3>
            <button onclick="document.getElementById('modalEdit').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">NIS (Tidak bisa diubah)</label>
                <input type="text" name="nis" id="edit_nis" class="form-control" readonly style="background:#f5f5f5;">
            </div>
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_santri" id="edit_nama" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Wali Santri</label>
                <input type="text" name="wali_santri" id="edit_wali" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Tempat Lahir</label>
                <input type="text" name="tempat_lahir" id="edit_tempat" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Tanggal Lahir</label>
                <input type="date" name="tgl_lahir" id="edit_tgl" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Jenis Kelamin</label>
                <select name="jenis_kelamin" id="edit_jk" class="form-control">
                    <option value="">-- Pilih --</option>
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Kelas</label>
                <select name="kelas" id="edit_kelas" class="form-control" required>
                    <option value="">-- Pilih Kelas --</option>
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
function editSantri(nis, nama, wali, tempat, tgl, jk, kelas) {
    document.getElementById('edit_nis').value = nis;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_wali').value = wali;
    document.getElementById('edit_tempat').value = tempat;
    document.getElementById('edit_tgl').value = tgl;
    document.getElementById('edit_jk').value = jk;
    document.getElementById('edit_kelas').value = kelas;
    document.getElementById('modalEdit').style.display = 'flex';
}
</script>

<?php include '../includes/footer.php'; ?>
