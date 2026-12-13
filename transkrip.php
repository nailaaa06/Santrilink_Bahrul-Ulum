<?php
session_start();
if(!isset($_SESSION['nis'])){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$nis = $_SESSION['nis'];

// Fetch data santri lengkap
$query_santri = mysqli_query($conn, "SELECT * FROM tb_santri WHERE nis = '$nis'");
$data = mysqli_fetch_assoc($query_santri);

// Fetch data hasil ujian
$q_nilai = mysqli_query($conn, "SELECT h.*, u.nama_ustadz FROM tb_hasil_ujian h LEFT JOIN tb_ustadz u ON h.nip_penginput = u.nip WHERE h.nis = '$nis' ORDER BY h.semester DESC, h.nama_kitab ASC");
$nilai_santri = [];
while($n = mysqli_fetch_assoc($q_nilai)){
    $nilai_santri[] = $n;
}

// Fetch rekap kehadiran
$q_absen = mysqli_query($conn, "
    SELECT 
        SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) as jml_hadir,
        SUM(CASE WHEN status='Izin' THEN 1 ELSE 0 END) as jml_izin,
        SUM(CASE WHEN status='Sakit' THEN 1 ELSE 0 END) as jml_sakit,
        SUM(CASE WHEN status='Alpa' THEN 1 ELSE 0 END) as jml_alpa,
        COUNT(id_kehadiran) as total_pertemuan
    FROM tb_kehadiran WHERE nis='$nis'
");
$d_absen = mysqli_fetch_assoc($q_absen);
$tot = $d_absen['total_pertemuan'] > 0 ? $d_absen['total_pertemuan'] : 1; 
$persen_hadir = round(($d_absen['jml_hadir'] / $tot) * 100);

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Transkrip Akademik</span>
</div>

<div class="card" style="min-height: 80vh; padding: 2.5rem; border-radius: 20px;">
    <h2 style="font-size: 1.5rem; color: #1b4b39; font-weight: 800; margin: 0 0 1.5rem 0;">Detail Transkrip & Akademik</h2>
    
    <!-- Rekap Kehadiran -->
    <div style="margin-bottom: 3rem;">
        <h4 style="margin: 0 0 1rem 0; font-size: 1.1rem; font-weight: 800; color: #2d3748;">📊 Rekap Kehadiran Keseluruhan</h4>
        <?php if($d_absen['total_pertemuan'] == 0): ?>
            <div style="font-size: 0.9rem; color: #a0aec0; text-align: center; padding: 2rem; background: #fafbfc; border-radius: 12px; border: 1px dashed #edf2f7;">
                Belum ada data kehadiran.
            </div>
        <?php else: ?>
            <div style="display:flex; gap:1.5rem; flex-wrap:wrap;">
                <div style="flex:1; min-width: 140px; background:#e8f5e9; border:1px solid #c8e6c9; border-radius:15px; padding:1.5rem; text-align:center;">
                    <div style="font-size:0.85rem; color:#2e7d32; font-weight:800; letter-spacing:1px; margin-bottom:5px;">HADIR</div>
                    <div style="font-size:2rem; font-weight:800; color:#1b5e20;"><?= $d_absen['jml_hadir'] ?></div>
                </div>
                <div style="flex:1; min-width: 140px; background:#fff3cd; border:1px solid #ffeeba; border-radius:15px; padding:1.5rem; text-align:center;">
                    <div style="font-size:0.85rem; color:#856404; font-weight:800; letter-spacing:1px; margin-bottom:5px;">IZIN / SAKIT</div>
                    <div style="font-size:2rem; font-weight:800; color:#664d03;"><?= $d_absen['jml_izin'] + $d_absen['jml_sakit'] ?></div>
                </div>
                <div style="flex:1; min-width: 140px; background:#ffebee; border:1px solid #ffcdd2; border-radius:15px; padding:1.5rem; text-align:center;">
                    <div style="font-size:0.85rem; color:#c62828; font-weight:800; letter-spacing:1px; margin-bottom:5px;">ALPA</div>
                    <div style="font-size:2rem; font-weight:800; color:#b71c1c;"><?= $d_absen['jml_alpa'] ?></div>
                </div>
                <div style="flex:1; min-width: 140px; background:#f0f4ff; border:1px solid #d8e2ff; border-radius:15px; padding:1.5rem; text-align:center;">
                    <div style="font-size:0.85rem; color:#3949ab; font-weight:800; letter-spacing:1px; margin-bottom:5px;">PERSENTASE</div>
                    <div style="font-size:2rem; font-weight:800; color:#283593;"><?= $persen_hadir ?>%</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Transkrip Akademik -->
    <div>
        <h4 style="margin: 0 0 1rem 0; font-size: 1.1rem; font-weight: 800; color: #2d3748;">📝 Transkrip Ujian</h4>
        
        <?php if(empty($nilai_santri)): ?>
            <div style="font-size: 0.9rem; color: #a0aec0; text-align: center; padding: 3rem; background: #fafbfc; border-radius: 12px; border: 1px dashed #edf2f7;">
                Belum ada data nilai ujian yang diterbitkan.
            </div>
        <?php else: ?>
            <div style="overflow-x: auto; background: white; border-radius: 15px; border: 1px solid #eef2f5;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                    <thead>
                        <tr style="background: #f8f9fa; border-bottom: 2px solid #edf2f7; color: #718096; font-weight: 800;">
                            <th style="padding: 1rem 1.2rem;">Mata Pelajaran (Kitab)</th>
                            <th style="padding: 1rem 1.2rem; width: 100px;">Semester</th>
                            <th style="padding: 1rem 1.2rem;">Penilai</th>
                            <th style="padding: 1rem 1.2rem; text-align:center;">UTS</th>
                            <th style="padding: 1rem 1.2rem; text-align:center;">UAS</th>
                            <th style="padding: 1rem 1.2rem; text-align:center; background:#e8f5e9;">Nilai Akhir</th>
                            <th style="padding: 1rem 1.2rem; text-align:center; background:#e8f5e9;">Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($nilai_santri as $n): ?>
                            <tr style="border-bottom: 1px solid #f7fafc;">
                                <td style="padding: 1rem 1.2rem; font-weight: 700; color: #2d3748;"><?= htmlspecialchars($n['nama_kitab']) ?></td>
                                <td style="padding: 1rem 1.2rem; font-weight: 600; color: #4a5568;"><?= htmlspecialchars($n['semester']) ?></td>
                                <td style="padding: 1rem 1.2rem; font-weight: 600; color: #2b6cb0;"><?= htmlspecialchars($n['nama_ustadz'] ?? 'Sistem') ?></td>
                                <td style="padding: 1rem 1.2rem; text-align:center; color: #718096;"><?= htmlspecialchars($n['nilai_uts'] ?? 0) ?></td>
                                <td style="padding: 1rem 1.2rem; text-align:center; color: #718096;"><?= htmlspecialchars($n['nilai_uas'] ?? 0) ?></td>
                                <td style="padding: 1rem 1.2rem; text-align:center; font-weight:800; color:#1b4b39; background:#f0f7f4; font-size:1.1rem;"><?= htmlspecialchars($n['nilai_akhir']) ?></td>
                                <td style="padding: 1rem 1.2rem; text-align:center; font-weight:800; color:#c62828; background:#f0f7f4; font-size:1.1rem;"><?= htmlspecialchars($n['grade'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
