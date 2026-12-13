<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'ustadz'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$nip = $_SESSION['nip'];
$pesan = "";

// Fetch Jadwal Ustadz
$q_jadwal = mysqli_query($conn, "SELECT id_jadwal, nama_kitab, kelas, hari, waktu_mulai FROM tb_jadwal WHERE nip_pengajar = '$nip' ORDER BY hari, waktu_mulai");
$jadwal_list = [];
while($row = mysqli_fetch_assoc($q_jadwal)) {
    $jadwal_list[] = $row;
}

$selected_jadwal = isset($_GET['id_jadwal']) ? intval($_GET['id_jadwal']) : 0;
$selected_tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Proses simpan absensi
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_absen'])) {
    $id_j = intval($_POST['id_jadwal']);
    $tgl = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $status_array = isset($_POST['status']) ? $_POST['status'] : []; // array: nis => status
    
    $sukses = 0;
    foreach($status_array as $nis_santri => $status_hadir) {
        $nis_santri = mysqli_real_escape_string($conn, $nis_santri);
        $status_hadir = mysqli_real_escape_string($conn, $status_hadir);
        
        // Cek apakah sudah absen hari itu
        $cek = mysqli_query($conn, "SELECT id_kehadiran FROM tb_kehadiran WHERE id_jadwal=$id_j AND nis='$nis_santri' AND tanggal='$tgl'");
        if(mysqli_num_rows($cek) > 0) {
            mysqli_query($conn, "UPDATE tb_kehadiran SET status='$status_hadir' WHERE id_jadwal=$id_j AND nis='$nis_santri' AND tanggal='$tgl'");
            $sukses++;
        } else {
            mysqli_query($conn, "INSERT INTO tb_kehadiran (id_jadwal, nis, tanggal, status) VALUES ($id_j, '$nis_santri', '$tgl', '$status_hadir')");
            $sukses++;
        }
        if ($status_hadir !== 'Hadir') {
            notif_send($conn, 'santri', $nis_santri, "📋 Catatan Presensi ($status_hadir)", "Anda tercatat '$status_hadir' pada pertemuan tanggal " . date('d M Y', strtotime($tgl)) . ".", 'transkrip.php', 'absensi', $id_j . '_' . $tgl, $tgl);
        }
    }
    
    if($sukses > 0) {
        $pesan = "<div class='alert alert-success' style='background:#e8f5e9; color:#2e7d32; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Berhasil menyimpan absensi untuk $sukses santri.</div>";
    }
}

// Ambil data detail jadwal yang dipilih
$kelas_jadwal = "";
if($selected_jadwal > 0) {
    $q_det = mysqli_query($conn, "SELECT kelas FROM tb_jadwal WHERE id_jadwal = $selected_jadwal");
    $d_det = mysqli_fetch_assoc($q_det);
    $kelas_jadwal = $d_det['kelas'] ?? '';
}

// Fetch Santri untuk kelas tersebut
$santri_list = [];
if(!empty($kelas_jadwal)) {
    if($kelas_jadwal == 'Semua Kelas' || $kelas_jadwal == 'Semua') {
        $q_santri = mysqli_query($conn, "SELECT nis, nama_santri FROM tb_santri ORDER BY nama_santri ASC");
    } else {
        $q_santri = mysqli_query($conn, "SELECT nis, nama_santri FROM tb_santri WHERE kelas = '".mysqli_real_escape_string($conn, $kelas_jadwal)."' ORDER BY nama_santri ASC");
    }
    
    while($s = mysqli_fetch_assoc($q_santri)) {
        // Ambil status absen saat ini (jika sudah diisi sebelumnya)
        $q_absen = mysqli_query($conn, "SELECT status FROM tb_kehadiran WHERE id_jadwal=$selected_jadwal AND nis='{$s['nis']}' AND tanggal='$selected_tanggal'");
        $d_absen = mysqli_fetch_assoc($q_absen);
        $s['status_absen'] = $d_absen['status'] ?? 'Hadir'; // Default Hadir
        $santri_list[] = $s;
    }
}

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Presensi Santri</span>
</div>

<div class="card" style="min-height: 80vh; padding: 2.5rem; border-radius: 20px;">
    
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 style="font-size: 1.5rem; color: #1b4b39; font-weight: 800; margin: 0;">Input Presensi Santri</h2>
            <p style="color: #718096; font-size: 0.85rem; margin-top: 4px;">Pilih jadwal pelajaran dan catat kehadiran santri pada tanggal tertentu.</p>
        </div>
    </div>

    <?= $pesan ?>

    <!-- Form Pilih Jadwal & Tanggal -->
    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 15px; margin-bottom: 2rem;">
        <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1; min-width: 250px;">
                <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Pilih Jadwal Mengajar</label>
                <select name="id_jadwal" class="form-control" required style="font-size:0.85rem; padding:0.6rem;">
                    <option value="">-- Pilih Jadwal --</option>
                    <?php foreach($jadwal_list as $j): ?>
                        <option value="<?= $j['id_jadwal'] ?>" <?= ($selected_jadwal == $j['id_jadwal']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($j['nama_kitab']) ?> - Kelas: <?= htmlspecialchars($j['kelas']) ?> (<?= $j['hari'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Tanggal Pertemuan</label>
                <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($selected_tanggal) ?>" required style="font-size:0.85rem; padding:0.6rem; width: 180px;">
            </div>
            
            <button type="submit" class="btn btn-primary" style="padding: 0.6rem 2rem; font-size: 0.85rem; background: #3c6356; border: none;">Tampilkan Data</button>
        </form>
    </div>

    <!-- Tabel Daftar Hadir -->
    <?php if($selected_jadwal > 0): ?>
        <?php if(empty($santri_list)): ?>
            <div style="text-align:center; padding: 3rem; color: #a0aec0; border: 1px dashed #e2e8f0; border-radius: 12px;">
                Tidak ada santri yang terdaftar di kelas ini (<?= htmlspecialchars($kelas_jadwal) ?>).
            </div>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="id_jadwal" value="<?= $selected_jadwal ?>">
                <input type="hidden" name="tanggal" value="<?= htmlspecialchars($selected_tanggal) ?>">
                
                <div style="overflow-x: auto; background: white; border: 1px solid #eef2f5; border-radius: 15px; margin-bottom: 2rem;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left;">
                        <thead>
                            <tr style="background: #f8f9fa; border-bottom: 2px solid #eef2f5;">
                                <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; width: 60px;">No</th>
                                <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700;">NIS & Nama Santri</th>
                                <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; text-align:center; width:300px;">Status Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach($santri_list as $s): ?>
                            <tr style="border-bottom: 1px solid #f7fafc; transition: 0.2s;" onmouseover="this.style.background='#f7fafc'" onmouseout="this.style.background='transparent'">
                                <td style="padding: 1.2rem; font-size: 0.85rem; font-weight: 600; color: #718096;"><?= $no++ ?></td>
                                <td style="padding: 1.2rem;">
                                    <div style="font-size: 0.9rem; font-weight: 700; color: #2d3748;"><?= htmlspecialchars($s['nama_santri']) ?></div>
                                    <div style="font-size: 0.75rem; color: #a0aec0; margin-top:2px;">NIS: <?= htmlspecialchars($s['nis']) ?></div>
                                </td>
                                <td style="padding: 1.2rem; text-align:center;">
                                    <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                        <label style="display: flex; align-items: center; gap: 4px; font-size: 0.8rem; cursor: pointer; background: #e8f5e9; padding: 4px 10px; border-radius: 20px; color:#2e7d32; font-weight:600;">
                                            <input type="radio" name="status[<?= $s['nis'] ?>]" value="Hadir" <?= ($s['status_absen'] == 'Hadir') ? 'checked' : '' ?>> Hadir
                                        </label>
                                        <label style="display: flex; align-items: center; gap: 4px; font-size: 0.8rem; cursor: pointer; background: #fff3cd; padding: 4px 10px; border-radius: 20px; color:#856404; font-weight:600;">
                                            <input type="radio" name="status[<?= $s['nis'] ?>]" value="Izin" <?= ($s['status_absen'] == 'Izin') ? 'checked' : '' ?>> Izin
                                        </label>
                                        <label style="display: flex; align-items: center; gap: 4px; font-size: 0.8rem; cursor: pointer; background: #e2e8f0; padding: 4px 10px; border-radius: 20px; color:#4a5568; font-weight:600;">
                                            <input type="radio" name="status[<?= $s['nis'] ?>]" value="Sakit" <?= ($s['status_absen'] == 'Sakit') ? 'checked' : '' ?>> Sakit
                                        </label>
                                        <label style="display: flex; align-items: center; gap: 4px; font-size: 0.8rem; cursor: pointer; background: #ffebee; padding: 4px 10px; border-radius: 20px; color:#c62828; font-weight:600;">
                                            <input type="radio" name="status[<?= $s['nis'] ?>]" value="Alpa" <?= ($s['status_absen'] == 'Alpa') ? 'checked' : '' ?>> Alpa
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="text-align: right;">
                    <button type="submit" name="simpan_absen" class="btn btn-primary" style="padding: 0.8rem 3rem; font-size: 1rem; font-weight: bold; background: #3c6356; border: none; border-radius: 10px;">💾 Simpan Presensi</button>
                </div>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <div style="text-align:center; padding: 4rem; color: #a0aec0; background: #fafbfc; border: 1px dashed #e2e8f0; border-radius: 12px;">
            <svg width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin-bottom: 1rem; opacity: 0.5;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
            <br>Silakan pilih jadwal mengajar dan tanggal di atas untuk mulai menginput absensi.
        </div>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
