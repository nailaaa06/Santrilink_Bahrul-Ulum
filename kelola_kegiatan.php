<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$pesan = '';

// Tambah Acara (Khusus Admin -> tampil di Santri & Ustadz + kirim notifikasi)
if (isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_acara']);
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $status = mysqli_real_escape_string($conn, $_POST['status_acara']);

    if (mysqli_query($conn, "INSERT INTO tb_kalender (nama_acara, tanggal, deskripsi, lokasi, status_acara, pembuat_role, pembuat_id, visibility, target_kelas) VALUES ('$nama', '$tanggal', '$deskripsi', '$lokasi', '$status', 'admin', 'admin', 'all', 'Semua')")) {
        $new_id = mysqli_insert_id($conn);
        if ($status !== 'selesai' && $status !== 'completed') {
            $tgl_fmt = date('d M Y', strtotime($tanggal));
            $msg = "Kegiatan '$nama' dijadwalkan pada $tgl_fmt" . (!empty($lokasi) ? " di $lokasi." : ".");
            notif_send_kelas_santri($conn, 'Semua', "🗓️ Kegiatan Baru: $nama", $msg, 'kegiatan.php', 'kalender', $new_id, $tanggal);
            notif_send_all_ustadz($conn, "🗓️ Kegiatan Baru: $nama", $msg, 'kegiatan.php', 'kalender', $new_id, $tanggal);
        }
        $pesan = "<div class='alert alert-success'>✅ Acara berhasil ditambahkan &amp; notifikasi dikirim ke Santri dan Ustadz.</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menambah acara.</div>";
    }
}

// Hapus Acara -> otomatis hapus notifikasinya juga
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if (mysqli_query($conn, "DELETE FROM tb_kalender WHERE id_acara=$id")) {
        notif_cleanup_executed($conn);
        $pesan = "<div class='alert alert-success'>Acara berhasil dihapus.</div>";
    }
}

// Update Status Acara (Jalankan -> berjalan, Selesaikan -> selesai & hapus notif)
if (isset($_GET['jalankan'])) {
    $id = (int)$_GET['jalankan'];
    if (mysqli_query($conn, "UPDATE tb_kalender SET status_acara='berjalan' WHERE id_acara=$id")) {
        $ev = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM tb_kalender WHERE id_acara=$id"));
        if ($ev) {
            $tgl_fmt = date('d M Y', strtotime($ev['tanggal']));
            $msg = "Kegiatan '{$ev['nama_acara']}' sedang berjalan ($tgl_fmt).";
            notif_send_kelas_santri($conn, 'Semua', "🎉 Kegiatan Berjalan: {$ev['nama_acara']}", $msg, 'kegiatan.php', 'kalender', $id, $ev['tanggal']);
            notif_send_all_ustadz($conn, "🎉 Kegiatan Berjalan: {$ev['nama_acara']}", $msg, 'kegiatan.php', 'kalender', $id, $ev['tanggal']);
        }
        $pesan = "<div class='alert alert-success'>Acara sekarang berstatus Sedang Berjalan &amp; notifikasi dikirim.</div>";
    }
}

if (isset($_GET['selesai'])) {
    $id = (int)$_GET['selesai'];
    if (mysqli_query($conn, "UPDATE tb_kalender SET status_acara='selesai' WHERE id_acara=$id")) {
        notif_cleanup_executed($conn);
        $pesan = "<div class='alert alert-success'>Acara ditandai Selesai dan notifikasi terkait otomatis dibersihkan.</div>";
    }
}

// Fetch events (Acara resmi yang dikelola admin)
$q_acara = mysqli_query($conn, "SELECT * FROM tb_kalender WHERE pembuat_role='admin' ORDER BY tanggal DESC");

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Kelola Kegiatan &amp; Kalender</span>
</div>

<?= $pesan ?>

<div class="card mb-6">
    <div class="flex justify-between items-center mb-4 flex-wrap gap-4">
        <div>
            <h3 style="margin:0;">Manajemen Kegiatan Santri &amp; Kalender Pondok</h3>
            <p style="margin:4px 0 0; font-size:0.82rem; color:#64748b;">Semua kegiatan yang dibuat di sini otomatis tampil sebagai informasi di portal &amp; kalender Santri serta Ustadz.</p>
        </div>
        <button onclick="document.getElementById('modalTambah').style.display='flex'" class="btn btn-primary">+ Tambah Acara</button>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8f9fa; border-bottom: 2px solid #eee; text-align: left;">
                    <th style="padding: 1rem;">Tanggal</th>
                    <th style="padding: 1rem;">Nama Acara</th>
                    <th style="padding: 1rem;">Lokasi</th>
                    <th style="padding: 1rem;">Deskripsi</th>
                    <th style="padding: 1rem;">Status</th>
                    <th style="padding: 1rem;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($a = mysqli_fetch_assoc($q_acara)): ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 1rem; white-space: nowrap;"><?= date('d/m/Y', strtotime($a['tanggal'])) ?></td>
                    <td style="padding: 1rem; font-weight: 600;"><?= htmlspecialchars($a['nama_acara']) ?></td>
                    <td style="padding: 1rem;"><?= htmlspecialchars($a['lokasi'] ?? '-') ?></td>
                    <td style="padding: 1rem; font-size:0.85rem; color:#666; max-width:220px;"><?= htmlspecialchars($a['deskripsi']) ?></td>
                    <td style="padding: 1rem;">
                        <?php if ($a['status_acara'] == 'planning'): ?>
                            <span style="background: #e3f2fd; color: #1565c0; padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">Belum Launching</span>
                        <?php elseif ($a['status_acara'] == 'berjalan'): ?>
                            <span style="background: #e8f5e9; color: #2e7d32; padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">Sedang Berjalan</span>
                        <?php else: ?>
                            <span style="background: #f5f5f5; color: #666; padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">Selesai</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 1rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <?php if ($a['status_acara'] == 'planning'): ?>
                            <a href="kelola_kegiatan.php?jalankan=<?= $a['id_acara'] ?>" class="btn btn-primary" style="background: #2e7d32; padding: 4px 8px; font-size:0.8rem;">Jalankan</a>
                        <?php endif; ?>
                        <?php if ($a['status_acara'] != 'selesai' && $a['status_acara'] != 'completed'): ?>
                            <a href="kelola_kegiatan.php?selesai=<?= $a['id_acara'] ?>" class="btn btn-outline" style="border-color: #64748b; color: #475569; padding: 4px 8px; font-size:0.8rem;">Selesaikan</a>
                        <?php endif; ?>
                        <a href="kelola_kegiatan.php?hapus=<?= $a['id_acara'] ?>" onclick="return confirm('Yakin hapus acara ini?')" class="btn btn-primary" style="background: #d32f2f; padding: 4px 8px; font-size:0.8rem;">Hapus</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah -->
<div id="modalTambah" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 400px; max-width: 90%; background: white;">
        <div class="flex justify-between items-center mb-4">
            <h3 style="margin:0;">Tambah Acara</h3>
            <button onclick="document.getElementById('modalTambah').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Nama Acara</label>
                <input type="text" name="nama_acara" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Tanggal Pelaksanaan</label>
                <input type="date" name="tanggal" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Lokasi</label>
                <input type="text" name="lokasi" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Deskripsi</label>
                <textarea name="deskripsi" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Status Awal</label>
                <select name="status_acara" class="form-control">
                    <option value="planning">Belum Launching (Planning)</option>
                    <option value="berjalan">Sedang Berjalan</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>
            <button type="submit" name="tambah" class="btn btn-primary w-full" style="justify-content:center;">Simpan Acara</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
