<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$pesan = '';

// Proses Tambah Jadwal
if(isset($_POST['tambah'])){
    $kelas = isset($_POST['kelas']) ? mysqli_real_escape_string($conn, implode(", ", $_POST['kelas'])) : '';
    $nip = mysqli_real_escape_string($conn, $_POST['nip_pengajar']);
    $kitab = mysqli_real_escape_string($conn, $_POST['nama_kitab']);
    $hari = mysqli_real_escape_string($conn, $_POST['hari']);
    $mulai = mysqli_real_escape_string($conn, $_POST['waktu_mulai']);
    $selesai = mysqli_real_escape_string($conn, $_POST['waktu_selesai']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);

    $q = "INSERT INTO tb_jadwal (kelas, nip_pengajar, nama_kitab, hari, waktu_mulai, waktu_selesai, lokasi) 
          VALUES ('$kelas', '$nip', '$kitab', '$hari', '$mulai', '$selesai', '$lokasi')";
    
    if(mysqli_query($conn, $q)){
        $new_jid = mysqli_insert_id($conn);
        $msg_u = "Anda dijadwalkan mengajar kitab $kitab untuk kelas $kelas setiap hari $hari ($mulai - $selesai).";
        notif_send($conn, 'ustadz', $nip, "📖 Jadwal Mengajar Baru: $kitab", $msg_u, 'beranda.php', 'jadwal', $new_jid);
        foreach ($_POST['kelas'] ?? [] as $k_item) {
            notif_send_kelas_santri($conn, $k_item, "📖 Jadwal Kitab Baru: $kitab", "Mata pelajaran $kitab dijadwalkan hari $hari ($mulai - $selesai) di $lokasi.", 'beranda.php', 'jadwal', $new_jid);
        }
        $pesan = "<div class='alert alert-success'>Jadwal berhasil ditambahkan &amp; notifikasi dikirim.</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menambahkan jadwal.</div>";
    }
}

// Proses Hapus Jadwal
if(isset($_GET['hapus'])){
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM tb_jadwal WHERE id_jadwal=$id");
    $pesan = "<div class='alert alert-success'>Jadwal berhasil dihapus.</div>";
}

// Fetch jadwal dengan nama ustadz
$q_jadwal = mysqli_query($conn, "
    SELECT j.*, u.nama_ustadz 
    FROM tb_jadwal j 
    LEFT JOIN tb_ustadz u ON j.nip_pengajar = u.nip
    ORDER BY j.kelas ASC, FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), j.waktu_mulai ASC
");

$jadwal_grouped = [];
while($j = mysqli_fetch_assoc($q_jadwal)){
    $k = $j['kelas'];
    if(!isset($jadwal_grouped[$k])) {
        $jadwal_grouped[$k] = [];
    }
    $jadwal_grouped[$k][] = $j;
}

// Fetch ustadz untuk dropdown
$q_ustadz = mysqli_query($conn, "SELECT nip, nama_ustadz FROM tb_ustadz ORDER BY nama_ustadz ASC");
$ustadz_options = "";
while($u = mysqli_fetch_assoc($q_ustadz)){
    $ustadz_options .= "<option value='{$u['nip']}'>{$u['nama_ustadz']} ({$u['nip']})</option>";
}

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Kelola Jadwal Ngaji</span>
</div>

<?= $pesan ?>

<div class="card mb-6">
    <div class="flex justify-between items-center mb-4 flex-wrap gap-4">
        <h3 style="margin:0;">Jadwal Ngaji Santri</h3>
        <button onclick="document.getElementById('modalTambah').style.display='flex'" class="btn btn-primary">+ Tambah Jadwal</button>
    </div>

    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
        <?php if(count($jadwal_grouped) == 0): ?>
            <div style="text-align:center; padding: 2rem; color: #999; background: #fff; border: 1px solid #eef2f5; border-radius: 10px;">Belum ada jadwal yang diatur.</div>
        <?php else: ?>
            <?php foreach($jadwal_grouped as $kelas_name => $list_j): ?>
            <details style="background: #fff; border: 1px solid #eef2f5; border-radius: 10px; overflow: hidden;" open>
                <summary style="padding: 1rem 1.5rem; font-weight: 800; color: #1b4b39; background: #f8fbfc; cursor: pointer; display: flex; justify-content: space-between; align-items: center; list-style: none; user-select: none;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        Kelas: <?= htmlspecialchars($kelas_name) ?>
                    </div>
                    <span style="background: #3c6356; color: white; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700;"><?= count($list_j) ?> Jadwal</span>
                </summary>
                
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #fff; border-bottom: 2px solid #f0f4f8; text-align: left;">
                                <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Hari</th>
                                <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Waktu</th>
                                <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Kitab / Pelajaran</th>
                                <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Ustadz Pengajar</th>
                                <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Lokasi</th>
                                <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($list_j as $j): ?>
                            <tr style="border-bottom: 1px solid #f0f4f8;">
                                <td style="padding: 0.8rem 1.5rem; font-weight: 700; color: #2d3748; font-size: 0.9rem;"><?= htmlspecialchars($j['hari']) ?></td>
                                <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;"><?= date('H:i', strtotime($j['waktu_mulai'])) ?> - <?= date('H:i', strtotime($j['waktu_selesai'])) ?></td>
                                <td style="padding: 0.8rem 1.5rem; font-weight: 600; color: #1b4b39; font-size: 0.9rem;"><?= htmlspecialchars($j['nama_kitab']) ?></td>
                                <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;"><?= htmlspecialchars($j['nama_ustadz'] ?? 'NIP: '.$j['nip_pengajar']) ?></td>
                                <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;"><?= htmlspecialchars($j['lokasi'] ?? '-') ?></td>
                                <td style="padding: 0.8rem 1.5rem; display: flex; gap: 0.5rem;">
                                    <a href="kelola_jadwal.php?hapus=<?= $j['id_jadwal'] ?>" onclick="return confirm('Yakin hapus jadwal ini?')" class="btn btn-primary" style="background: #e53e3e; padding: 4px 10px; font-size:0.75rem; border: none;">Hapus</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div id="modalTambah" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 500px; max-width: 95%; background: white; max-height: 90vh; overflow-y: auto;">
        <div class="flex justify-between items-center mb-4">
            <h3 style="margin:0;">Tambah Jadwal Ngaji</h3>
            <button onclick="document.getElementById('modalTambah').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Kelas Santri (Tahan CTRL untuk pilih lebih dari satu)</label>
                <select name="kelas[]" class="form-control" multiple style="height: 120px;" required>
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
                <label class="form-label">Ustadz Pengajar</label>
                <select name="nip_pengajar" class="form-control" required>
                    <option value="">-- Pilih Ustadz --</option>
                    <?= $ustadz_options ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Kitab / Pelajaran</label>
                <input type="text" name="nama_kitab" class="form-control" required>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Hari</label>
                    <select name="hari" class="form-control" required>
                        <option value="Senin">Senin</option>
                        <option value="Selasa">Selasa</option>
                        <option value="Rabu">Rabu</option>
                        <option value="Kamis">Kamis</option>
                        <option value="Jumat">Jumat</option>
                        <option value="Sabtu">Sabtu</option>
                        <option value="Minggu">Minggu</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Lokasi Ruangan</label>
                    <input type="text" name="lokasi" class="form-control" placeholder="Opsional">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Waktu Mulai</label>
                    <input type="time" name="waktu_mulai" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Waktu Selesai</label>
                    <input type="time" name="waktu_selesai" class="form-control" required>
                </div>
            </div>
            
            <button type="submit" name="tambah" class="btn btn-primary w-full" style="justify-content:center; margin-top: 1rem;">Simpan Jadwal</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
