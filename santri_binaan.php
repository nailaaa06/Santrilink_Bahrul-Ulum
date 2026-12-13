<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'ustadz') {
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$nip = $_SESSION['nip'];
$nip_esc = mysqli_real_escape_string($conn, $nip);

// Search logic
$search = $_GET['search'] ?? '';
$where_search = "";
if (!empty($search)) {
    $search_esc = mysqli_real_escape_string($conn, $search);
    $where_search = " AND (nama_santri LIKE '%$search_esc%' OR nis LIKE '%$search_esc%')";
}

// Cek apakah ustadz ini ditetapkan sebagai Wali Kelas dan kelas binaannya
$q_ust = mysqli_query($conn, "SELECT jabatan, wali_kelas FROM tb_ustadz WHERE nip='$nip_esc'");
$ustadz = mysqli_fetch_assoc($q_ust);
$jabatan_ust = $ustadz['jabatan'] ?? '';
$kelas_binaan = $ustadz['wali_kelas'] ?? '';
$is_wali_kelas_akses = ($jabatan_ust === 'Wali Kelas' && !empty($kelas_binaan));

// Ambil HANYA santri binaan wali kelas ini
$santri_binaan = [];
if ($is_wali_kelas_akses) {
    $kelas_binaan_esc = mysqli_real_escape_string($conn, $kelas_binaan);
    $q_binaan = mysqli_query($conn, "
        SELECT * FROM tb_santri 
        WHERE (kelas = '$kelas_binaan_esc' OR nip_wali_kelas = '$nip_esc')
        $where_search 
        ORDER BY nama_santri ASC
    ");
    if ($q_binaan) {
        while ($row = mysqli_fetch_assoc($q_binaan)) {
            $santri_binaan[] = $row;
        }
    }
}

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Santri Binaan (Wali Kelas)</span>
</div>

<div class="card" style="min-height: 80vh; padding: 2.5rem; border-radius: 20px;">
    
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 style="font-size: 1.5rem; color: #1b4b39; font-weight: 800; margin: 0;">Santri Binaan Anda</h2>
            <p style="color: #718096; font-size: 0.85rem; margin-top: 4px;">
                Daftar santri kelas binaan Anda <?= $is_wali_kelas_akses ? "(<b>" . htmlspecialchars($kelas_binaan) . "</b>)" : "" ?> lengkap dengan status tunggakan SPP, nomor kontak, dan transkrip nilai.
            </p>
        </div>
    </div>

    <?php if (!$is_wali_kelas_akses): ?>
        <div class="alert alert-warning" style="padding: 1.5rem; border-radius: 12px; background: #fff8e1; border: 1px solid #ffe082; color: #795548;">
            <strong>Akses Dibatasi:</strong> Anda login sebagai <b>Ustadz Pengajar Biasa</b> (bukan Wali Kelas), sehingga tidak memiliki akses ke daftar Santri Binaan maupun rincian uang tunggakan santri.
            <div style="margin-top: 0.75rem;">
                <a href="beranda.php" class="btn btn-primary" style="padding: 0.5rem 1.2rem; font-size: 0.85rem;">&larr; Kembali ke Beranda</a>
            </div>
        </div>
    <?php else: ?>

        <!-- Search Box -->
        <div style="background: #f8f9fa; padding: 1.2rem; border-radius: 15px; margin-bottom: 2rem;">
            <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <input type="text" name="search" class="form-control" placeholder="Cari santri binaan berdasarkan nama atau NIS..." value="<?= htmlspecialchars($search) ?>" style="flex: 1; font-size: 0.85rem; padding: 0.6rem 1rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.6rem 2rem; font-size: 0.85rem;">Cari</button>
                <?php if (!empty($search)): ?>
                    <a href="santri_binaan.php" class="btn btn-outline" style="padding: 0.6rem 1.5rem; font-size: 0.85rem; text-decoration: none; display: inline-flex; align-items: center;">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($santri_binaan)): ?>
            <div style="text-align: center; padding: 5rem; color: #999; border: 1px dashed #e2e8f0; border-radius: 15px;">
                <svg width="64" height="64" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin-bottom: 1rem; opacity: 0.3;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <p>Tidak ada data santri binaan yang terdaftar di kelas <?= htmlspecialchars($kelas_binaan) ?>.</p>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 2rem;">
                <?php foreach ($santri_binaan as $s): ?>
                    <?php
                    $nis_santri = mysqli_real_escape_string($conn, $s['nis']);

                    // Ambil data nilai santri
                    $q_nilai = mysqli_query($conn, "SELECT h.*, u.nama_ustadz FROM tb_hasil_ujian h LEFT JOIN tb_ustadz u ON h.nip_penginput = u.nip WHERE h.nis = '$nis_santri' ORDER BY h.semester DESC, h.nama_kitab ASC");
                    $nilai_santri = [];
                    if ($q_nilai) {
                        while ($n = mysqli_fetch_assoc($q_nilai)) {
                            $nilai_santri[] = $n;
                        }
                    }

                    // Ambil data tunggakan / tagihan SPP santri binaan ini
                    $q_tagihan = mysqli_query($conn, "SELECT * FROM tb_tagihan WHERE nis = '$nis_santri' ORDER BY jatuh_tempo ASC");
                    $tagihan_belum = [];
                    $total_tunggakan = 0;
                    $total_pending = 0;
                    if ($q_tagihan) {
                        while ($tg = mysqli_fetch_assoc($q_tagihan)) {
                            if ($tg['status_bayar'] == 'Belum Bayar') {
                                $total_tunggakan += floatval($tg['jumlah_tagihan']);
                                $tagihan_belum[] = $tg;
                            } elseif ($tg['status_bayar'] == 'Menunggu Verifikasi') {
                                $total_pending += floatval($tg['jumlah_tagihan']);
                                $tagihan_belum[] = $tg;
                            }
                        }
                    }

                    $foto_src = "../assets/uploads/" . ($s['foto'] ?? 'profil.jpg');
                    if (empty($s['foto']) || $s['foto'] == 'profil.jpg' || !file_exists($foto_src)) {
                        $foto_src = "../assets/logo.png";
                    }
                    ?>
                    
                    <!-- Santri Card Box -->
                    <div style="border: 1px solid #eef2f5; border-radius: 20px; overflow: hidden; background: white; box-shadow: 0 4px 15px rgba(0,0,0,0.02); display: flex; flex-direction: column;">
                        
                        <!-- Header Santri Card -->
                        <div style="background: #f8f9fa; padding: 1.5rem 2rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid #eef2f5;">
                            <div style="display: flex; align-items: center; gap: 1.5rem;">
                                <img src="<?= htmlspecialchars($foto_src) ?>" alt="Foto Profil" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 3px solid #3c6356;">
                                <div>
                                    <h3 style="margin: 0; font-size: 1.15rem; color: #2d3748; font-weight: 800;"><?= htmlspecialchars($s['nama_santri']) ?></h3>
                                    <div style="display: flex; gap: 1rem; margin-top: 4px; font-size: 0.8rem; color: #718096; font-weight: 600; flex-wrap: wrap;">
                                        <span>NIS: <?= htmlspecialchars($s['nis']) ?></span>
                                        <span>&bull;</span>
                                        <span>Kelas: <?= htmlspecialchars($s['kelas']) ?></span>
                                        <span>&bull;</span>
                                        <?php if ($total_tunggakan > 0): ?>
                                            <span style="color: #c62828; font-weight: 800;">Tunggakan: Rp <?= number_format($total_tunggakan, 0, ',', '.') ?></span>
                                        <?php elseif ($total_pending > 0): ?>
                                            <span style="color: #b45309; font-weight: 800;">Menunggu Verifikasi: Rp <?= number_format($total_pending, 0, ',', '.') ?></span>
                                        <?php else: ?>
                                            <span style="color: #2e7d32; font-weight: 800;">SPP Lunas</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 0.8rem; flex-wrap: wrap;">
                                <?php if (!empty($s['no_wa'])): ?>
                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $s['no_wa']) ?>" target="_blank" class="btn btn-outline" style="border-radius: 8px; font-size: 0.8rem; padding: 0.5rem 1rem; text-decoration: none; border-color: #25D366; color: #25D366; display: inline-flex; align-items: center; gap: 6px; font-weight: bold;">
                                        💬 Hubungi WA
                                    </a>
                                <?php else: ?>
                                    <span style="background: #fff3cd; color: #856404; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; border: 1px solid #ffeeba;">WA Belum Diisi</span>
                                <?php endif; ?>
                                <a href="input_nilai.php?search=<?= urlencode($s['nis']) ?>" class="btn btn-primary" style="background:#3c6356; border:none; border-radius: 8px; font-size: 0.8rem; padding: 0.5rem 1rem; text-decoration: none; font-weight: bold;">
                                    + Input Nilai
                                </a>
                            </div>
                        </div>

                        <!-- Body Santri Card -->
                        <div style="padding: 1.5rem 2rem; display: flex; flex-direction: column; gap: 1.75rem;">

                            <!-- Status Keuangan & Tunggakan SPP (Khusus Wali Kelas) -->
                            <div>
                                <h4 style="margin: 0 0 0.85rem 0; font-size: 0.9rem; font-weight: 800; color: #1b4b39;">💳 Status Keuangan &amp; Tunggakan SPP</h4>
                                <?php if (empty($tagihan_belum)): ?>
                                    <div style="background: #e8f5e9; border: 1px solid #c8e6c9; color: #2e7d32; padding: 0.9rem 1.2rem; border-radius: 10px; font-size: 0.85rem; font-weight: 700;">
                                        ✅ Tidak ada tunggakan. Seluruh tagihan Syahriah / SPP santri ini berstatus Lunas.
                                    </div>
                                <?php else: ?>
                                    <div style="display: flex; flex-direction: column; gap: 0.6rem;">
                                        <?php foreach ($tagihan_belum as $tg):
                                            $is_belum = ($tg['status_bayar'] == 'Belum Bayar');
                                            $box_bg = $is_belum ? '#fff5f5' : '#fffbeb';
                                            $box_border = $is_belum ? '#fecaca' : '#fde68a';
                                            $txt_col = $is_belum ? '#c62828' : '#b45309';
                                        ?>
                                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; padding: 0.85rem 1rem; background: <?= $box_bg ?>; border: 1px solid <?= $box_border ?>; border-radius: 10px;">
                                                <div>
                                                    <div style="font-weight: 700; color: #1e293b; font-size: 0.88rem;"><?= htmlspecialchars($tg['nama_tagihan']) ?></div>
                                                    <div style="font-size: 0.75rem; color: #64748b;">Jatuh Tempo: <?= date('d M Y', strtotime($tg['jatuh_tempo'])) ?></div>
                                                </div>
                                                <div style="text-align: right;">
                                                    <div style="font-weight: 800; color: <?= $txt_col ?>; font-size: 0.95rem;">Rp <?= number_format($tg['jumlah_tagihan'], 0, ',', '.') ?></div>
                                                    <span style="font-size: 0.7rem; font-weight: 800; color: <?= $txt_col ?>;"><?= htmlspecialchars($tg['status_bayar']) ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Transkrip Akademik -->
                            <div>
                                <h4 style="margin: 0 0 1rem 0; font-size: 0.9rem; font-weight: 800; color: #1b4b39;">📝 Transkrip Ujian</h4>
                                
                                <?php if (empty($nilai_santri)): ?>
                                    <div style="font-size: 0.85rem; color: #a0aec0; text-align: center; padding: 2rem; background: #fafbfc; border-radius: 12px; border: 1px dashed #edf2f7;">
                                        Belum ada data nilai ujian untuk santri ini.
                                    </div>
                                <?php else: ?>
                                    <div style="overflow-x: auto;">
                                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
                                            <thead>
                                                <tr style="background: #f8f9fa; border-bottom: 2px solid #edf2f7; color: #718096; font-weight: 700;">
                                                    <th style="padding: 0.8rem 1rem;">Mata Pelajaran (Kitab)</th>
                                                    <th style="padding: 0.8rem 1rem; width: 80px;">Semester</th>
                                                    <th style="padding: 0.8rem 1rem;">Penilai</th>
                                                    <th style="padding: 0.8rem 1rem; text-align:center;">UTS</th>
                                                    <th style="padding: 0.8rem 1rem; text-align:center;">UAS</th>
                                                    <th style="padding: 0.8rem 1rem; text-align:center; background:#e8f5e9;">N.Akhir</th>
                                                    <th style="padding: 0.8rem 1rem; text-align:center; background:#e8f5e9;">Grade</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($nilai_santri as $n): ?>
                                                    <tr style="border-bottom: 1px solid #f7fafc;">
                                                        <td style="padding: 0.8rem 1rem; font-weight: 600; color: #2d3748;"><?= htmlspecialchars($n['nama_kitab']) ?></td>
                                                        <td style="padding: 0.8rem 1rem; font-weight: 600; color: #4a5568;"><?= htmlspecialchars($n['semester']) ?></td>
                                                        <td style="padding: 0.8rem 1rem; font-weight: 600; color: #2b6cb0;"><?= htmlspecialchars($n['nama_ustadz'] ?? 'Sistem') ?></td>
                                                        <td style="padding: 0.8rem 1rem; text-align:center;"><?= htmlspecialchars($n['nilai_uts'] ?? 0) ?></td>
                                                        <td style="padding: 0.8rem 1rem; text-align:center;"><?= htmlspecialchars($n['nilai_uas'] ?? 0) ?></td>
                                                        <td style="padding: 0.8rem 1rem; text-align:center; font-weight:800; color:#1b4b39; background:#f0f7f4;"><?= htmlspecialchars($n['nilai_akhir']) ?></td>
                                                        <td style="padding: 0.8rem 1rem; text-align:center; font-weight:800; color:#c62828; background:#f0f7f4;"><?= htmlspecialchars($n['grade'] ?? '-') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Rekap Kehadiran -->
                            <div>
                                <h4 style="margin: 0 0 1rem 0; font-size: 0.9rem; font-weight: 800; color: #1b4b39;">📊 Rekap Kehadiran</h4>
                                <?php
                                $q_absen = mysqli_query($conn, "
                                    SELECT 
                                        SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) as jml_hadir,
                                        SUM(CASE WHEN status='Izin' THEN 1 ELSE 0 END) as jml_izin,
                                        SUM(CASE WHEN status='Sakit' THEN 1 ELSE 0 END) as jml_sakit,
                                        SUM(CASE WHEN status='Alpa' THEN 1 ELSE 0 END) as jml_alpa,
                                        COUNT(id_kehadiran) as total_pertemuan
                                    FROM tb_kehadiran WHERE nis='$nis_santri'
                                ");
                                $d_absen = mysqli_fetch_assoc($q_absen);
                                $tot = $d_absen['total_pertemuan'] > 0 ? $d_absen['total_pertemuan'] : 1;
                                $persen_hadir = round(($d_absen['jml_hadir'] / $tot) * 100);
                                ?>
                                <?php if ($d_absen['total_pertemuan'] == 0): ?>
                                    <div style="font-size: 0.85rem; color: #a0aec0; text-align: center; padding: 1.5rem; background: #fafbfc; border-radius: 12px; border: 1px dashed #edf2f7;">
                                        Belum ada data kehadiran untuk santri ini.
                                    </div>
                                <?php else: ?>
                                    <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                                        <div style="flex:1; background:#e8f5e9; border:1px solid #c8e6c9; border-radius:10px; padding:1rem; text-align:center;">
                                            <div style="font-size:0.75rem; color:#2e7d32; font-weight:700;">HADIR</div>
                                            <div style="font-size:1.5rem; font-weight:800; color:#1b5e20;"><?= $d_absen['jml_hadir'] ?></div>
                                        </div>
                                        <div style="flex:1; background:#fff3cd; border:1px solid #ffeeba; border-radius:10px; padding:1rem; text-align:center;">
                                            <div style="font-size:0.75rem; color:#856404; font-weight:700;">IZIN / SAKIT</div>
                                            <div style="font-size:1.5rem; font-weight:800; color:#664d03;"><?= $d_absen['jml_izin'] + $d_absen['jml_sakit'] ?></div>
                                        </div>
                                        <div style="flex:1; background:#ffebee; border:1px solid #ffcdd2; border-radius:10px; padding:1rem; text-align:center;">
                                            <div style="font-size:0.75rem; color:#c62828; font-weight:700;">ALPA</div>
                                            <div style="font-size:1.5rem; font-weight:800; color:#b71c1c;"><?= $d_absen['jml_alpa'] ?></div>
                                        </div>
                                        <div style="flex:1; background:#f0f4ff; border:1px solid #d8e2ff; border-radius:10px; padding:1rem; text-align:center;">
                                            <div style="font-size:0.75rem; color:#3949ab; font-weight:700;">PERSENTASE</div>
                                            <div style="font-size:1.5rem; font-weight:800; color:#283593;"><?= $persen_hadir ?>%</div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
