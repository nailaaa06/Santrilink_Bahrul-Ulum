<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'ustadz') {
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

// Ambil kegiatan resmi Pondok Pesantren yang dikelola Admin
$q_kegiatan = mysqli_query($conn, "
    SELECT * FROM tb_kalender 
    WHERE pembuat_role = 'admin' AND visibility = 'all'
    ORDER BY tanggal DESC, id_acara DESC
");

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Kegiatan Santri</span>
</div>

<div class="card" style="min-height: 75vh; padding: 2rem; border-radius: 16px;">
    <div style="margin-bottom: 1.5rem;">
        <h2 style="margin: 0 0 0.4rem 0; font-size: 1.5rem; color: #1b4b39; font-weight: 800;">🗓️ Informasi Kegiatan Santri</h2>
        <p style="margin: 0; color: #718096; font-size: 0.9rem;">Informasi agenda dan kegiatan resmi Pondok Pesantren yang dikelola oleh Administrator.</p>
    </div>

    <?php if (!$q_kegiatan || mysqli_num_rows($q_kegiatan) == 0): ?>
        <div style="text-align: center; padding: 4rem; color: #94a3b8; border: 1px dashed #e2e8f0; border-radius: 12px;">
            Belum ada informasi kegiatan santri yang diterbitkan.
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 1.25rem;">
            <?php while ($k = mysqli_fetch_assoc($q_kegiatan)):
                $status = $k['status_acara'];
                if ($status === 'berjalan') {
                    $badge_bg = '#e8f5e9'; $badge_txt = '#2e7d32'; $badge_lbl = 'Sedang Berjalan'; $border_col = '#2e7d32';
                } elseif ($status === 'planning') {
                    $badge_bg = '#e3f2fd'; $badge_txt = '#1565c0'; $badge_lbl = 'Akan Datang'; $border_col = '#1976d2';
                } else {
                    $badge_bg = '#f1f5f9'; $badge_txt = '#64748b'; $badge_lbl = 'Selesai'; $border_col = '#cbd5e1';
                }
            ?>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 5px solid <?= $border_col ?>; border-radius: 14px; padding: 1.4rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.85rem;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.6rem;">
                        <h4 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #1e293b;"><?= htmlspecialchars($k['nama_acara']) ?></h4>
                        <span style="background: <?= $badge_bg ?>; color: <?= $badge_txt ?>; padding: 4px 10px; border-radius: 20px; font-size: 0.72rem; font-weight: 700; white-space: nowrap;"><?= $badge_lbl ?></span>
                    </div>
                    <div style="font-size: 0.82rem; color: #3c6356; font-weight: 700; margin-bottom: 0.4rem;">
                        📅 <?= date('d F Y', strtotime($k['tanggal'])) ?>
                    </div>
                    <?php if (!empty($k['lokasi'])): ?>
                        <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 0.6rem;">
                            📍 Lokasi: <?= htmlspecialchars($k['lokasi']) ?>
                        </div>
                    <?php endif; ?>
                    <div style="font-size: 0.85rem; color: #475569; line-height: 1.5;">
                        <?= nl2br(htmlspecialchars($k['deskripsi'] ?: 'Tidak ada keterangan tambahan.')) ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
