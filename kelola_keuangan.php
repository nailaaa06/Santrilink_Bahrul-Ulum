<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$pesan = '';

// Proses Generate Tagihan Massal
if(isset($_POST['generate_tagihan'])){
    $nama_tagihan = mysqli_real_escape_string($conn, $_POST['nama_tagihan']);
    $nominal = 500000; // Sesuai request user
    $jatuh_tempo = mysqli_real_escape_string($conn, $_POST['jatuh_tempo']);

    $q_santri = mysqli_query($conn, "SELECT nis FROM tb_santri");
    $count = 0;
    while($s = mysqli_fetch_assoc($q_santri)){
        $nis = $s['nis'];
        if (mysqli_query($conn, "INSERT INTO tb_tagihan (nis, nama_tagihan, jumlah_tagihan, status_bayar, jatuh_tempo) VALUES ('$nis', '$nama_tagihan', $nominal, 'Belum Bayar', '$jatuh_tempo')")) {
            $new_tid = mysqli_insert_id($conn);
            notif_send($conn, 'santri', $nis, "💳 Tagihan Baru: $nama_tagihan", "Tagihan $nama_tagihan sebesar Rp 500.000 jatuh tempo " . date('d M Y', strtotime($jatuh_tempo)) . ".", 'keuangan.php', 'tagihan', $new_tid, $jatuh_tempo);
            $count++;
        }
    }
    $pesan = "<div class='alert alert-success'>Berhasil membuat tagihan '$nama_tagihan' (Rp 500.000) untuk $count santri.</div>";
}

// Proses Verifikasi
if(isset($_GET['verifikasi'])){
    $id_tagihan = (int)$_GET['verifikasi'];
    
    // Kirim notifikasi ke santri
    try {
        $q_nis = @mysqli_query($conn, "SELECT nis, nama_tagihan, bukti FROM tb_tagihan WHERE id_tagihan=$id_tagihan");
        if($q_nis && $d_nis = mysqli_fetch_assoc($q_nis)){
            $nis_notif = $d_nis['nis'];
            $bukti = $d_nis['bukti'];
            $nama_tagihan = mysqli_real_escape_string($conn, $d_nis['nama_tagihan']);
            $pesan_notif = "Pembayaran untuk tagihan '$nama_tagihan' telah diverifikasi oleh admin.";
            $pesan_notif_escaped = mysqli_real_escape_string($conn, $pesan_notif);
            @mysqli_query($conn, "INSERT INTO tb_notifikasi (nis, judul, pesan) VALUES ('$nis_notif', 'Pembayaran Diverifikasi', '$pesan_notif_escaped')");
            
            // Update tabel pembayaran agar notif admin berkurang
            if(!empty($bukti)){
                mysqli_query($conn, "UPDATE tb_pembayaran SET status='verified' WHERE nis='$nis_notif' AND bukti='$bukti'");
                mysqli_query($conn, "UPDATE tb_pembayaran_santri SET status='verified' WHERE nis='$nis_notif' AND bukti_foto='$bukti'");
            }
        }
    } catch(Exception $e) { }

    mysqli_query($conn, "UPDATE tb_tagihan SET status_bayar='Lunas', tanggal_pembayaran=CURDATE() WHERE id_tagihan=$id_tagihan");
    notif_cleanup_executed($conn);
    $pesan = "<div class='alert alert-success'>Tagihan berhasil diverifikasi menjadi Lunas.</div>";
}

// Proses Tolak
if(isset($_POST['tolak_pembayaran'])){
    $id_tagihan = (int)$_POST['id_tagihan'];
    $alasan = mysqli_real_escape_string($conn, $_POST['alasan_tolak']);
    
    // Kirim notifikasi ke santri
    try {
        $q_nis = @mysqli_query($conn, "SELECT nis, nama_tagihan, bukti FROM tb_tagihan WHERE id_tagihan=$id_tagihan");
        if($q_nis && $d_nis = mysqli_fetch_assoc($q_nis)){
            $nis_notif = $d_nis['nis'];
            $bukti = $d_nis['bukti'];
            $nama_tagihan = mysqli_real_escape_string($conn, $d_nis['nama_tagihan']);
            $pesan_notif = "Pembayaran untuk tagihan '$nama_tagihan' ditolak oleh admin. Alasan: $alasan";
            $pesan_notif_escaped = mysqli_real_escape_string($conn, $pesan_notif);
            @mysqli_query($conn, "INSERT INTO tb_notifikasi (nis, judul, pesan) VALUES ('$nis_notif', 'Pembayaran Ditolak', '$pesan_notif_escaped')");

            // Update tabel pembayaran agar notif admin berkurang
            if(!empty($bukti)){
                mysqli_query($conn, "UPDATE tb_pembayaran SET status='ditolak' WHERE nis='$nis_notif' AND bukti='$bukti'");
                mysqli_query($conn, "UPDATE tb_pembayaran_santri SET status='ditolak' WHERE nis='$nis_notif' AND bukti_foto='$bukti'");
            }
        }
    } catch(Exception $e) { }
    
    // Kembalikan ke Belum Bayar
    mysqli_query($conn, "UPDATE tb_tagihan SET status_bayar='Belum Bayar', bukti=NULL WHERE id_tagihan=$id_tagihan");
    notif_cleanup_executed($conn);
    $pesan = "<div class='alert alert-warning'>Tagihan ditolak dan dikembalikan ke status Belum Bayar.</div>";
}

// Proses Hapus Tagihan
if(isset($_GET['hapus'])){
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM tb_tagihan WHERE id_tagihan=$id");
    notif_cleanup_executed($conn);
    $pesan = "<div class='alert alert-success'>Data tagihan dihapus.</div>";
}

// Fetch all tagihan
$q_tagihan = mysqli_query($conn, "
    SELECT t.*, s.nama_santri, s.kelas 
    FROM tb_tagihan t 
    JOIN tb_santri s ON t.nis = s.nis 
    ORDER BY t.jatuh_tempo DESC, t.id_tagihan DESC
");

$tagihan_grouped = [
    'Belum Bayar' => [],
    'Menunggu Verifikasi' => [],
    'Lunas' => []
];

while($t = mysqli_fetch_assoc($q_tagihan)){
    $status = $t['status_bayar'];
    if(!isset($tagihan_grouped[$status])) {
        $tagihan_grouped[$status] = [];
    }
    $tagihan_grouped[$status][] = $t;
}

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Kelola Keuangan & Tagihan</span>
</div>

<?= $pesan ?>

<div class="card mb-6">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 1rem;">
        <h3 style="margin: 0;">Daftar Tagihan & Pembayaran Santri</h3>
        <button onclick="document.getElementById('modalGenerate').style.display='flex'" class="btn btn-primary" style="background: #1976d2; border: none;">+ Buat Tagihan Massal</button>
    </div>

    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
        <?php foreach(['Belum Bayar', 'Menunggu Verifikasi', 'Lunas'] as $status_group): ?>
        <?php $list_t = $tagihan_grouped[$status_group]; ?>
        <details style="background: #fff; border: 1px solid #eef2f5; border-radius: 10px; overflow: hidden;" <?= ($status_group == 'Menunggu Verifikasi' && count($list_t) > 0) ? 'open' : '' ?>>
            <summary style="padding: 1rem 1.5rem; font-weight: 800; color: #1b4b39; background: #f8fbfc; cursor: pointer; display: flex; justify-content: space-between; align-items: center; list-style: none; user-select: none;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    Status: <?= htmlspecialchars($status_group) ?>
                </div>
                <span style="background: #3c6356; color: white; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700;"><?= count($list_t) ?> Tagihan</span>
            </summary>
            
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #fff; border-bottom: 2px solid #f0f4f8; text-align: left;">
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Batas Waktu</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Santri</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Uraian & Nominal</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Status</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Bukti</th>
                            <th style="padding: 0.8rem 1.5rem; font-size: 0.85rem; color: #718096;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($list_t) == 0): ?>
                            <tr><td colspan="6" style="padding: 2rem; text-align: center; color: #999;">Tidak ada data tagihan.</td></tr>
                        <?php else: ?>
                            <?php foreach($list_t as $t): ?>
                            <tr style="border-bottom: 1px solid #f0f4f8;">
                                <td style="padding: 0.8rem 1.5rem; color: #4a5568; font-size: 0.9rem;"><?= date('d/m/Y', strtotime($t['jatuh_tempo'])) ?></td>
                                <td style="padding: 0.8rem 1.5rem;">
                                    <div style="font-weight:700; color:#2d3748; font-size:0.9rem;"><?= htmlspecialchars($t['nama_santri'] ?? '') ?></div>
                                    <div style="font-size:0.75rem; color:#718096;">NIS: <?= htmlspecialchars($t['nis']) ?> - <?= htmlspecialchars($t['kelas'] ?? 'Belum Ada Kelas') ?></div>
                                </td>
                                <td style="padding: 0.8rem 1.5rem;">
                                    <div style="font-weight: 700; color: #1b4b39; font-size:0.9rem;"><?= htmlspecialchars($t['nama_tagihan'] ?? '') ?></div>
                                    <div style="font-size:0.85rem; color:#666;">Rp <?= number_format($t['jumlah_tagihan'], 0, ',', '.') ?></div>
                                </td>
                                <td style="padding: 0.8rem 1.5rem;">
                                    <?php if($t['status_bayar'] == 'Lunas'): ?>
                                        <span style="background: #c6f6d5; color: #22543d; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold;">Lunas / Terverifikasi</span>
                                    <?php elseif($t['status_bayar'] == 'Menunggu Verifikasi'): ?>
                                        <span style="background: #feebc8; color: #7b341e; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold;">Pending / Cek Bukti</span>
                                    <?php else: ?>
                                        <span style="background: #fed7d7; color: #822727; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold;">Belum Bayar</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.8rem 1.5rem;">
                                    <?php if(!empty($t['bukti'])): ?>
                                        <a href="../assets/uploads/bukti_pembayaran/<?= htmlspecialchars($t['bukti']) ?>" target="_blank" class="btn btn-outline" style="padding: 4px 8px; font-size:0.75rem; border-color:#cbd5e0; color:#4a5568;">Lihat Bukti</a>
                                    <?php else: ?>
                                        <span style="color:#a0aec0; font-size:0.8rem;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.8rem 1.5rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <?php if($t['status_bayar'] == 'Menunggu Verifikasi'): ?>
                                        <a href="kelola_keuangan.php?verifikasi=<?= $t['id_tagihan'] ?>" class="btn btn-primary" style="padding: 4px 10px; font-size:0.75rem; background: #38a169; border:none;" onclick="return confirm('Verifikasi pembayaran ini?')">Verifikasi</a>
                                        <button onclick="bukaModalTolak(<?= $t['id_tagihan'] ?>)" class="btn btn-primary" style="background: #e53e3e; padding: 4px 10px; font-size:0.75rem; border:none;">Tolak</button>
                                    <?php else: ?>
                                        <a href="kelola_keuangan.php?hapus=<?= $t['id_tagihan'] ?>" onclick="return confirm('Yakin hapus tagihan ini?')" class="btn btn-outline" style="padding: 4px 10px; font-size:0.75rem; border-color:#e53e3e; color:#e53e3e;">Hapus</a>
                                    <?php endif; ?>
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

<!-- Modal Generate Tagihan -->
<div id="modalGenerate" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 400px; max-width: 90%; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3 style="margin:0; color: #1b4b39;">Generate Tagihan Massal</h3>
            <button onclick="document.getElementById('modalGenerate').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label" style="display:block; margin-bottom:0.5rem; color:#4a5568; font-weight:bold;">Nama Tagihan / Keterangan</label>
                <input type="text" name="nama_tagihan" class="form-control" required placeholder="Misal: Syahriah Bulan Juni">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label" style="display:block; margin-bottom:0.5rem; color:#4a5568; font-weight:bold;">Nominal (Default 500.000)</label>
                <input type="text" class="form-control" value="Rp 500.000" readonly style="background: #f5f5f5;">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label" style="display:block; margin-bottom:0.5rem; color:#4a5568; font-weight:bold;">Jatuh Tempo</label>
                <input type="date" name="jatuh_tempo" class="form-control" required>
            </div>
            <button type="submit" name="generate_tagihan" class="btn btn-primary w-full" style="justify-content:center; background:#1b4b39; border:none; width: 100%;">Buat Tagihan</button>
        </form>
    </div>
</div>

<!-- Modal Tolak Pembayaran -->
<div id="modalTolak" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 400px; max-width: 90%; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3 style="margin:0; color: #1b4b39;">Tolak Pembayaran</h3>
            <button onclick="document.getElementById('modalTolak').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="id_tagihan" id="tolak_id">
            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label" style="display:block; margin-bottom:0.5rem; color:#4a5568; font-weight:bold;">Alasan Penolakan</label>
                <textarea name="alasan_tolak" class="form-control" rows="3" required placeholder="Contoh: Bukti transfer buram, mohon upload ulang" style="width: 100%; padding: 0.75rem; border: 1px solid #cbd5e0; border-radius: 6px;"></textarea>
            </div>
            <button type="submit" name="tolak_pembayaran" class="btn btn-primary w-full" style="justify-content:center; background:#e53e3e; border:none; width: 100%;">Konfirmasi Tolak</button>
        </form>
    </div>
</div>

<script>
function bukaModalTolak(id) {
    document.getElementById('tolak_id').value = id;
    document.getElementById('modalTolak').style.display = 'flex';
}
</script>

<?php include '../includes/footer.php'; ?>
