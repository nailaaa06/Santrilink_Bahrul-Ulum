<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

// Filter
$filter_kelas = $_GET['kelas'] ?? 'Semua';
$filter_sem   = $_GET['sem'] ?? 'Semua';
$filter_tahun = $_GET['tahun'] ?? 'Semua';

// Build Where Clause
$where_clauses = [];
if ($filter_kelas != 'Semua') {
    $where_clauses[] = "s.kelas = '" . mysqli_real_escape_string($conn, $filter_kelas) . "'";
}
if ($filter_sem != 'Semua') {
    $where_clauses[] = "h.semester = '" . mysqli_real_escape_string($conn, $filter_sem) . "'";
}
if ($filter_tahun != 'Semua') {
    $where_clauses[] = "h.tahun_ajaran = '" . mysqli_real_escape_string($conn, $filter_tahun) . "'";
}
$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Fetch distinct options for filters
$q_opt_kelas = mysqli_query($conn, "SELECT DISTINCT kelas FROM tb_santri WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas ASC");
$q_opt_sem   = mysqli_query($conn, "SELECT DISTINCT semester FROM tb_hasil_ujian WHERE semester IS NOT NULL ORDER BY semester ASC");
$q_opt_tahun = mysqli_query($conn, "SELECT DISTINCT tahun_ajaran FROM tb_hasil_ujian WHERE tahun_ajaran IS NOT NULL ORDER BY tahun_ajaran DESC");

// Fetch main data grouped
$sql = "
    SELECT 
        s.kelas,
        COALESCE(u_wali.nama_ustadz, 'Belum Ditentukan') AS wali_kelas,
        h.nip_penginput,
        COALESCE(u.nama_ustadz, 'Ustadz Pengampu') AS nama_ustadz,
        u.jabatan AS jabatan_ustadz,
        h.nama_kitab,
        h.semester,
        h.tahun_ajaran,
        s.nis,
        s.nama_santri,
        h.nilai_tugas,
        h.nilai_kuis,
        h.nilai_uts,
        h.nilai_uas,
        h.nilai_akhir,
        h.grade,
        h.keterangan,
        h.tanggal_input
    FROM tb_hasil_ujian h
    JOIN tb_santri s ON h.nis = s.nis
    LEFT JOIN tb_ustadz u ON h.nip_penginput = u.nip
    LEFT JOIN tb_ustadz u_wali ON s.nip_wali_kelas = u_wali.nip
    $where_sql
    ORDER BY s.kelas ASC, u.nama_ustadz ASC, h.nama_kitab ASC, s.nama_santri ASC
";

$res = mysqli_query($conn, $sql);

// Grouping Hierarki: [KELAS] -> [USTADZ & KITAB] -> [SANTRI]
$data_kelas = [];
$total_nilai_count = 0;
$unique_ustadz = [];
$unique_santri = [];

if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $total_nilai_count++;
        $kls = !empty($row['kelas']) ? $row['kelas'] : 'Tanpa Kelas';
        $ust_key = ($row['nip_penginput'] ?? 'anon') . '_' . $row['nama_kitab'] . '_' . $row['semester'] . '_' . $row['tahun_ajaran'];

        if (!isset($data_kelas[$kls])) {
            $data_kelas[$kls] = [
                'wali_kelas' => $row['wali_kelas'],
                'ustadz_list' => []
            ];
        }

        if (!isset($data_kelas[$kls]['ustadz_list'][$ust_key])) {
            $data_kelas[$kls]['ustadz_list'][$ust_key] = [
                'nip' => $row['nip_penginput'],
                'nama_ustadz' => $row['nama_ustadz'],
                'jabatan' => $row['jabatan_ustadz'],
                'nama_kitab' => $row['nama_kitab'],
                'semester' => $row['semester'],
                'tahun_ajaran' => $row['tahun_ajaran'],
                'santri_list' => []
            ];
        }

        $data_kelas[$kls]['ustadz_list'][$ust_key]['santri_list'][] = $row;
        $unique_ustadz[$row['nip_penginput']] = true;
        $unique_santri[$row['nis']] = true;
    }
}

include 'header.php';
?>

<div class="breadcrumb" style="margin-bottom: 1rem;">
    <a href="beranda.php">Beranda</a> / <span>Monitoring Nilai</span>
</div>

<div style="display: flex; flex-direction: column; gap: 1.5rem;">

    <!-- Header Judul & Deskripsi -->
    <div class="card" style="border-radius: 16px; padding: 1.75rem; background: linear-gradient(135deg, #1b4b39 0%, #2e6b56 100%); color: white;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="margin: 0 0 0.4rem 0; font-size: 1.5rem; font-weight: 800;">📊 Rekapitulasi Nilai Santri per Kelas</h2>
                <p style="margin: 0; opacity: 0.9; font-size: 0.9rem;">
                    Struktur hierarkis terorganisir: <b>Kelas</b> &rarr; <b>Guru Pengampu (Ustadz & Kitab)</b> &rarr; <b>Daftar Nilai Santri</b>.
                </p>
            </div>
            <div style="display: flex; gap: 1rem;">
                <div style="background: rgba(255,255,255,0.15); padding: 8px 16px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 0.7rem; text-transform: uppercase; font-weight: 700; opacity: 0.8;">Total Nilai</div>
                    <div style="font-size: 1.4rem; font-weight: 800;"><?= $total_nilai_count ?></div>
                </div>
                <div style="background: rgba(255,255,255,0.15); padding: 8px 16px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 0.7rem; text-transform: uppercase; font-weight: 700; opacity: 0.8;">Santri Ternilai</div>
                    <div style="font-size: 1.4rem; font-weight: 800;"><?= count($unique_santri) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card" style="border-radius: 12px; padding: 1.25rem;">
        <form method="GET" action="" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
            
            <div style="flex: 1; min-width: 160px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4a5568; margin-bottom: 5px;">Pilih Kelas</label>
                <select name="kelas" class="form-control" style="width: 100%; padding: 0.6rem; border: 1px solid #cbd5e1; border-radius: 8px;">
                    <option value="Semua">-- Semua Kelas --</option>
                    <?php 
                    if($q_opt_kelas) {
                        while($k = mysqli_fetch_assoc($q_opt_kelas)) {
                            $sel = ($filter_kelas == $k['kelas']) ? 'selected' : '';
                            echo "<option value='".htmlspecialchars($k['kelas'])."' $sel>Kelas ".htmlspecialchars($k['kelas'])."</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <div style="flex: 1; min-width: 140px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4a5568; margin-bottom: 5px;">Semester</label>
                <select name="sem" class="form-control" style="width: 100%; padding: 0.6rem; border: 1px solid #cbd5e1; border-radius: 8px;">
                    <option value="Semua">-- Semua Semester --</option>
                    <?php 
                    if($q_opt_sem) {
                        while($s = mysqli_fetch_assoc($q_opt_sem)) {
                            $sel = ($filter_sem == $s['semester']) ? 'selected' : '';
                            echo "<option value='".htmlspecialchars($s['semester'])."' $sel>Semester ".htmlspecialchars($s['semester'])."</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <div style="flex: 1; min-width: 140px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4a5568; margin-bottom: 5px;">Tahun Ajaran</label>
                <select name="tahun" class="form-control" style="width: 100%; padding: 0.6rem; border: 1px solid #cbd5e1; border-radius: 8px;">
                    <option value="Semua">-- Semua Tahun --</option>
                    <?php 
                    if($q_opt_tahun) {
                        while($t = mysqli_fetch_assoc($q_opt_tahun)) {
                            $sel = ($filter_tahun == $t['tahun_ajaran']) ? 'selected' : '';
                            echo "<option value='".htmlspecialchars($t['tahun_ajaran'])."' $sel>".htmlspecialchars($t['tahun_ajaran'])."</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.25rem; font-weight: 700; background: #3c6356; color: white; border: none; border-radius: 8px; cursor: pointer;">
                    Filter Data
                </button>
                <?php if($filter_kelas != 'Semua' || $filter_sem != 'Semua' || $filter_tahun != 'Semua'): ?>
                    <a href="monitoring_nilai.php" class="btn btn-outline" style="padding: 0.65rem 1rem; border-radius: 8px; text-decoration: none; border: 1px solid #cbd5e1; color: #64748b; font-weight: 600;">Reset</a>
                <?php endif; ?>
            </div>

        </form>
    </div>

    <!-- TAMPILAN HIERARKIS: KELAS -> USTADZ -> SANTRI -->
    <?php if(empty($data_kelas)): ?>
        <div class="card" style="text-align: center; padding: 4rem; color: #a0aec0; border-radius: 16px;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📂</div>
            <div style="font-size: 1.1rem; font-weight: 700; color: #4a5568;">Tidak Ada Data Nilai Ditemukan</div>
            <p style="font-size: 0.85rem; color: #718096; margin-top: 4px;">Silakan sesuaikan filter atau pastikan ustadz telah menginput nilai santri.</p>
        </div>
    <?php else: ?>

        <?php foreach($data_kelas as $kelas_nama => $kelas_info): ?>
        
        <!-- ================= LEVEL 1: CONTAINER KELAS ================= -->
        <div class="card" style="border-radius: 16px; padding: 1.75rem; border: 1px solid #e2e8f0; margin-bottom: 0.5rem; box-shadow: 0 4px 15px rgba(0,0,0,0.03);">
            
            <!-- Header Kelas -->
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; background: #e8f5e9; border: 2px solid #3c6356; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        🏫
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.3rem; font-weight: 800; color: #1b4b39;">
                            KELAS <?= htmlspecialchars($kelas_nama) ?>
                        </h3>
                        <div style="font-size: 0.82rem; color: #64748b; margin-top: 2px;">
                            Wali Kelas: <b style="color: #334155;"><?= htmlspecialchars($kelas_info['wali_kelas']) ?></b>
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 8px;">
                    <span style="background: #f0f7f4; color: #2e7d32; font-weight: 700; font-size: 0.78rem; padding: 6px 12px; border-radius: 20px; border: 1px solid #c8e6c9;">
                        <?= count($kelas_info['ustadz_list']) ?> Kitab / Pengampu
                    </span>
                </div>
            </div>

            <!-- ================= LEVEL 2: USTADZ DI DALAM KELAS INI ================= -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                
                <?php foreach($kelas_info['ustadz_list'] as $ust): 
                    $jml_santri = count($ust['santri_list']);
                    $avg_kelas = 0;
                    if($jml_santri > 0) {
                        $sum = array_sum(array_column($ust['santri_list'], 'nilai_akhir'));
                        $avg_kelas = round($sum / $jml_santri, 1);
                    }
                ?>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; border-left: 4px solid #3c6356;">
                    
                    <!-- Header Ustadz & Kitab -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 38px; height: 38px; background: #ffffff; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                                👨‍🏫
                            </div>
                            <div>
                                <div style="font-weight: 800; font-size: 1rem; color: #1e293b;">
                                    <?= htmlspecialchars($ust['nama_ustadz']) ?>
                                </div>
                                <div style="font-size: 0.78rem; color: #64748b;">
                                    NIP: <?= htmlspecialchars($ust['nip'] ?? '-') ?> &nbsp;•&nbsp; 
                                    Mata Pelajaran: <b style="color: #1b4b39;"><?= htmlspecialchars($ust['nama_kitab']) ?></b>
                                </div>
                            </div>
                        </div>

                        <!-- Badge Semester, Tahun, Rata-rata -->
                        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                            <span style="background: #ffffff; border: 1px solid #cbd5e1; color: #475569; font-size: 0.75rem; font-weight: 600; padding: 4px 10px; border-radius: 6px;">
                                Semester <?= htmlspecialchars($ust['semester']) ?> (<?= htmlspecialchars($ust['tahun_ajaran']) ?>)
                            </span>
                            <span style="background: #e0f2fe; color: #0369a1; font-size: 0.75rem; font-weight: 700; padding: 4px 10px; border-radius: 6px;">
                                Rata-rata: <?= $avg_kelas ?>
                            </span>
                            <span style="background: #f1f5f9; color: #334155; font-size: 0.75rem; font-weight: 700; padding: 4px 10px; border-radius: 6px;">
                                <?= $jml_santri ?> Santri
                            </span>
                        </div>
                    </div>

                    <!-- ================= LEVEL 3: TABEL DAFTAR SANTRI ================= -->
                    <div style="overflow-x: auto; background: white; border-radius: 10px; border: 1px solid #edf2f7;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                            <thead>
                                <tr style="background: #f1f5f9; text-align: left; color: #475569; border-bottom: 2px solid #e2e8f0;">
                                    <th style="padding: 10px 12px; width: 40px; text-align: center;">No</th>
                                    <th style="padding: 10px 12px;">NIS & Nama Santri</th>
                                    <th style="padding: 10px 12px; text-align: center;">Tugas</th>
                                    <th style="padding: 10px 12px; text-align: center;">Kuis</th>
                                    <th style="padding: 10px 12px; text-align: center;">UTS</th>
                                    <th style="padding: 10px 12px; text-align: center;">UAS</th>
                                    <th style="padding: 10px 12px; text-align: center;">Nilai Akhir</th>
                                    <th style="padding: 10px 12px; text-align: center;">Grade</th>
                                    <th style="padding: 10px 12px;">Keterangan / Catatan Ustadz</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                foreach($ust['santri_list'] as $s): 
                                    // Warna Badge Grade
                                    $grade_val = trim($s['grade'] ?? '');
                                    $badge_bg = '#f1f5f9';
                                    $badge_txt = '#334155';
                                    if(strpos($grade_val, 'A') !== false) {
                                        $badge_bg = '#e8f5e9'; $badge_txt = '#2e7d32';
                                    } elseif(strpos($grade_val, 'B') !== false) {
                                        $badge_bg = '#e0f2fe'; $badge_txt = '#0284c7';
                                    } elseif(strpos($grade_val, 'C') !== false) {
                                        $badge_bg = '#fef3c7'; $badge_txt = '#b45309';
                                    } elseif(strpos($grade_val, 'D') !== false || strpos($grade_val, 'E') !== false) {
                                        $badge_bg = '#fee2e2'; $badge_txt = '#dc2626';
                                    }
                                ?>
                                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;">
                                    <td style="padding: 10px 12px; text-align: center; color: #94a3b8; font-weight: 600;"><?= $no++ ?></td>
                                    <td style="padding: 10px 12px;">
                                        <div style="font-weight: 700; color: #1e293b;"><?= htmlspecialchars($s['nama_santri']) ?></div>
                                        <div style="font-size: 0.72rem; color: #64748b;">NIS: <?= htmlspecialchars($s['nis']) ?></div>
                                    </td>
                                    <td style="padding: 10px 12px; text-align: center; color: #475569;"><?= number_format($s['nilai_tugas'], 1) ?></td>
                                    <td style="padding: 10px 12px; text-align: center; color: #475569;"><?= number_format($s['nilai_kuis'], 1) ?></td>
                                    <td style="padding: 10px 12px; text-align: center; color: #475569; font-weight: 600;"><?= number_format($s['nilai_uts'], 1) ?></td>
                                    <td style="padding: 10px 12px; text-align: center; color: #475569; font-weight: 600;"><?= number_format($s['nilai_uas'], 1) ?></td>
                                    <td style="padding: 10px 12px; text-align: center;">
                                        <span style="font-size: 1rem; font-weight: 800; color: #1b4b39;">
                                            <?= number_format($s['nilai_akhir'], 1) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 10px 12px; text-align: center;">
                                        <span style="background: <?= $badge_bg ?>; color: <?= $badge_txt ?>; font-weight: 800; font-size: 0.8rem; padding: 4px 10px; border-radius: 6px; display: inline-block;">
                                            <?= htmlspecialchars($s['grade']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 10px 12px; color: #475569; font-size: 0.8rem;">
                                        <?= htmlspecialchars($s['keterangan'] ?? '-') ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
                <?php endforeach; ?>

            </div>

        </div>
        <?php endforeach; ?>

    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
