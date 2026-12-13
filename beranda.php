<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'ustadz'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$nip = $_SESSION['nip'];
$nip_esc = mysqli_real_escape_string($conn, $nip);
$pesan_kalender = '';

// Proses Simpan Acara / Pengumuman Kalender oleh Ustadz
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_acara_ustadz'])) {
    $judul      = mysqli_real_escape_string($conn, $_POST['nama_acara'] ?? '');
    $tanggal    = mysqli_real_escape_string($conn, $_POST['tanggal'] ?? '');
    $lokasi     = mysqli_real_escape_string($conn, $_POST['lokasi'] ?? '');
    $deskripsi  = mysqli_real_escape_string($conn, $_POST['deskripsi'] ?? '');
    $visibility = ($_POST['visibility'] ?? 'private') === 'santri' ? 'santri' : 'private';
    $target_kls = ($visibility === 'santri') ? mysqli_real_escape_string($conn, $_POST['target_kelas'] ?? 'Semua') : '';

    if (!empty($judul) && !empty($tanggal)) {
        if (mysqli_query($conn, "INSERT INTO tb_kalender (nama_acara, tanggal, deskripsi, lokasi, status_acara, pembuat_role, pembuat_id, visibility, target_kelas) VALUES ('$judul', '$tanggal', '$deskripsi', '$lokasi', 'berjalan', 'ustadz', '$nip_esc', '$visibility', '$target_kls')")) {
            $new_id = mysqli_insert_id($conn);
            if ($visibility === 'santri') {
                $tgl_fmt = date('d M Y', strtotime($tanggal));
                $msg = "Pengumuman kalender untuk kelas " . ($target_kls ?: 'Semua') . " pada $tgl_fmt: $judul.";
                notif_send_kelas_santri($conn, $target_kls, "📢 Kalender Ustadz: $judul", $msg, 'beranda.php', 'kalender', $new_id, $tanggal);
                $pesan_kalender = "<div class='alert alert-success'>✅ Acara kalender berhasil disimpan dan diumumkan ke Santri!</div>";
            } else {
                $pesan_kalender = "<div class='alert alert-success'>🔒 Catatan kalender pribadi berhasil disimpan (hanya terlihat oleh Anda).</div>";
            }
        }
    }
}

// Hapus Acara Kalender milik Ustadz ini sendiri
if (isset($_GET['hapus_acara'])) {
    $id_ac = (int)$_GET['hapus_acara'];
    if (mysqli_query($conn, "DELETE FROM tb_kalender WHERE id_acara=$id_ac AND pembuat_role='ustadz' AND pembuat_id='$nip_esc'")) {
        notif_cleanup_executed($conn);
        $pesan_kalender = "<div class='alert alert-success'>✅ Agenda kalender Anda berhasil dihapus.</div>";
    }
}

// Daftar kelas yang diajar / dibina ustadz ini (untuk opsi bagikan ke santri)
$kelas_ajar_list = [];
$q_kls_ajar = mysqli_query($conn, "SELECT DISTINCT kelas FROM tb_jadwal WHERE nip_pengajar = '$nip_esc' AND kelas != 'Semua Kelas' AND kelas != 'Semua'");
if ($q_kls_ajar) {
    while ($rk = mysqli_fetch_assoc($q_kls_ajar)) {
        $kelas_ajar_list[] = $rk['kelas'];
    }
}

// Fetch data ustadz lengkap
$query_ustadz = mysqli_query($conn, "SELECT * FROM tb_ustadz WHERE nip = '$nip_esc'");
$data = mysqli_fetch_assoc($query_ustadz);
$kelas_binaan_ust = $data['wali_kelas'] ?? '';
$kelas_binaan_esc = mysqli_real_escape_string($conn, $kelas_binaan_ust);
$is_wali_kelas_ust = (($data['jabatan'] ?? '') === 'Wali Kelas' && !empty($kelas_binaan_ust));

// Count Santri Binaan (khusus Wali Kelas)
$jml_binaan = 0;
if ($is_wali_kelas_ust) {
    $q_binaan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_santri WHERE (nip_wali_kelas = '$nip_esc' OR kelas = '$kelas_binaan_esc')");
    $res_binaan = mysqli_fetch_assoc($q_binaan);
    $jml_binaan = $res_binaan['total'] ?? 0;
}

// Total Santri Diajar (Mahasiswa)
$jml_santri_diajar = 0;
try {
    $q_santri_diajar = mysqli_query($conn, "
        SELECT COUNT(s.nis) as total 
        FROM tb_santri s 
        JOIN tb_jadwal j ON s.kelas = j.kelas 
        WHERE j.nip_pengajar = '".mysqli_real_escape_string($conn, $nip)."'
    ");
    if($q_santri_diajar) {
        $jml_santri_diajar = mysqli_fetch_assoc($q_santri_diajar)['total'] ?? 0;
    }
} catch (Exception $e) {
    // Abaikan error jika kolom j.kelas tidak ada di database lokal
    $jml_santri_diajar = 0;
}

// Count Total Jadwal Mengajar
$q_total_jadwal = mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_jadwal WHERE nip_pengajar = '".mysqli_real_escape_string($conn, $nip)."'");
$res_total_jadwal = mysqli_fetch_assoc($q_total_jadwal);
$total_jadwal = $res_total_jadwal['total'] ?? 0;

// Count Total Nilai Diinput
$q_total_nilai = mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_hasil_ujian WHERE nip_penginput = '".mysqli_real_escape_string($conn, $nip)."'");
$res_total_nilai = mysqli_fetch_assoc($q_total_nilai);
$total_nilai = $res_total_nilai['total'] ?? 0;

include 'header.php';

date_default_timezone_set('Asia/Jakarta');
$hari_list = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
$bulan_list = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
$hari_ini = $hari_list[date('w')];
$tgl_sekarang = $hari_ini . ", " . date('d') . " " . $bulan_list[date('n')] . " " . date('Y');
?>

<div style="display: flex; flex-direction: column; gap: 2rem;">

    <?= $pesan_kalender ?>

    <!-- Sapaan Mobile -->
    <div class="card sapaan-mobile" style="border-radius: 15px; padding: 1.25rem; align-items: center; gap: 1rem;">
        <div style="background: #f0f7f4; padding: 0; border-radius: 10px; overflow: hidden; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <img src="<?= $path_foto_header ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="flex: 1; min-width: 0;">
            <h3 style="margin: 0; font-size: 0.95rem; color: #2d3748; font-weight: 800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">Hai, <?= htmlspecialchars($data['nama_ustadz'] ?? 'Ustadz') ?></h3>
            <p style="margin: 3px 0 0; color: #718096; font-size: 0.75rem;"><?= $is_wali_kelas_ust ? 'Wali Kelas ' . htmlspecialchars($kelas_binaan_ust) : 'Ustadz Pengajar' ?></p>
        </div>
    </div>

    <!-- SECTION 1: JADWAL MENGAJAR HARI INI -->
    <div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:0.5rem;">
            <div>
                <h2 style="font-size: 1.4rem; color: #1b4b39; font-weight: 800; margin: 0;">📚 Jadwal Mengajar Hari Ini</h2>
                <p style="color: #718096; font-size: 0.85rem; margin-top: 4px;"><?= $tgl_sekarang ?></p>
            </div>
        </div>

        <?php
        $q_jadwal = mysqli_query($conn, "SELECT * FROM tb_jadwal WHERE nip_pengajar = '".mysqli_real_escape_string($conn, $nip)."' AND hari = '".mysqli_real_escape_string($conn, $hari_ini)."' ORDER BY waktu_mulai ASC");
        $jml_jadwal = mysqli_num_rows($q_jadwal);
        ?>

        <?php if($jml_jadwal == 0): ?>
            <div style="text-align:center; padding: 4rem; color: #a0aec0; background: #fff; border: 1px dashed #e2e8f0; border-radius: 12px;">🕌 Tidak ada jadwal mengajar hari ini.</div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.2rem;">
                <?php 
                $i = 0;
                while($j = mysqli_fetch_assoc($q_jadwal)): 
                    $border_color = ($i == 0) ? '#38a169' : '#e2e8f0';
                ?>
                <!-- Card Jadwal (Style Screenshot) -->
                <div style="background: #ffffff; border: 1px solid <?= $border_color ?>; border-radius: 12px; padding: 1.5rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <h4 style="font-size: 1.1rem; font-weight: 700; color: #2d3748; margin: 0 0 0.2rem 0;"><?= htmlspecialchars($j['nama_kitab']) ?></h4>
                        <div style="font-size: 0.85rem; color: #718096;">Lokasi: <?= htmlspecialchars($j['lokasi'] ?? '-') ?></div>
                        
                        <div style="font-size: 0.85rem; color: #a0aec0; font-style: italic; margin: 1.2rem 0 0.8rem 0;">Tatap Muka</div>
                        
                        <div style="display: flex; flex-direction: column; gap: 0.6rem;">
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 0.85rem; color: #4a5568; font-weight: 600;">
                                <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                                Kelas: <?= htmlspecialchars($j['kelas'] ?? 'Semua Kelas') ?>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 0.85rem; color: #718096;">
                                <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20a2 2 0 002 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zm0-12H5V6h14v2z"/></svg>
                                <?= $hari_ini ?>, <?= date('H:i', strtotime($j['waktu_mulai'])) ?> - <?= date('H:i', strtotime($j['waktu_selesai'])) ?> WIB
                            </div>
                        </div>
                    </div>
                </div>
                <?php $i++; endwhile; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- SECTION 2: STATISTIK -->
    <div>
        <h2 style="font-size: 1.2rem; color: #1b4b39; font-weight: 800; margin: 0 0 1rem 0;">📊 Ringkasan</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.25rem;">
            <!-- Welcome Card -->
            <div class="card sapaan-desktop" style="border-radius: 15px; padding: 1.25rem; display: flex; align-items: center; gap: 1rem;">
                <div style="background: #f0f7f4; padding: 0; border-radius: 10px; overflow: hidden; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <img src="<?= $path_foto_header ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="flex: 1; min-width: 0;">
                    <h3 style="margin: 0; font-size: 0.95rem; color: #2d3748; font-weight: 800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">Hai, <?= htmlspecialchars($data['nama_ustadz'] ?? 'Ustadz') ?></h3>
                    <p style="margin: 3px 0 0; color: #718096; font-size: 0.75rem;"><?= $is_wali_kelas_ust ? 'Wali Kelas ' . htmlspecialchars($kelas_binaan_ust) : 'Ustadz Pengajar' ?></p>
                </div>
            </div>

            <?php if($is_wali_kelas_ust): ?>
            <!-- Santri Binaan -->
            <div class="card" style="border-radius: 15px; padding: 1.25rem; background: #f0f7f4; border-left: 4px solid #3c6356;">
                <div style="font-size: 0.72rem; color: #718096; font-weight: 700; text-transform: uppercase;">Santri Binaan (<?= htmlspecialchars($kelas_binaan_ust) ?>)</div>
                <div style="font-size: 2rem; font-weight: 800; color: #1b4b39; margin-top: 0.4rem;"><?= $jml_binaan ?></div>
                <a href="santri_binaan.php" style="font-size: 0.75rem; color: #3c6356; font-weight: 700; text-decoration: none; margin-top: 0.5rem; display: inline-block;">Lihat detail →</a>
            </div>
            <?php endif; ?>

            <!-- Total Jadwal (Mata Kuliah) -->
            <div class="card" style="border-radius: 15px; padding: 1.25rem; background: #fdfaf2; border-left: 4px solid #d97706;">
                <div style="font-size: 0.72rem; color: #718096; font-weight: 700; text-transform: uppercase;">Total Jadwal</div>
                <div style="font-size: 2rem; font-weight: 800; color: #b45309; margin-top: 0.4rem;"><?= $total_jadwal ?></div>
                <a href="input_nilai.php" style="font-size: 0.75rem; color: #3c6356; font-weight: 700; text-decoration: none; margin-top: 0.5rem; display: inline-block;">Input Nilai →</a>
            </div>

            <!-- Santri Diajar (Mahasiswa) -->
            <div class="card" style="border-radius: 15px; padding: 1.25rem; background: #fdf2f8; border-left: 4px solid #db2777;">
                <div style="font-size: 0.72rem; color: #718096; font-weight: 700; text-transform: uppercase;">Santri Diajar</div>
                <div style="font-size: 2rem; font-weight: 800; color: #9d174d; margin-top: 0.4rem;"><?= $jml_santri_diajar ?></div>
                <a href="absensi.php" style="font-size: 0.75rem; color: #db2777; font-weight: 700; text-decoration: none; margin-top: 0.5rem; display: inline-block;">Lihat Kelas →</a>
            </div>

            <!-- Total Nilai Diinput -->
            <div class="card" style="border-radius: 15px; padding: 1.25rem; background: #f0f4ff; border-left: 4px solid #5c6bc0;">
                <div style="font-size: 0.72rem; color: #718096; font-weight: 700; text-transform: uppercase;">Nilai Diinput</div>
                <div style="font-size: 2rem; font-weight: 800; color: #3949ab; margin-top: 0.4rem;"><?= $total_nilai ?></div>
                <a href="input_nilai.php" style="font-size: 0.75rem; color: #5c6bc0; font-weight: 700; text-decoration: none; margin-top: 0.5rem; display: inline-block;">Kelola →</a>
            </div>
        </div>
    </div>

    <!-- SECTION 3: QUICK ACTIONS + STATUS TUNGGAKAN SANTRI BINAAN (KHUSUS WALI KELAS) -->
    <div style="display: grid; grid-template-columns: <?= $is_wali_kelas_ust ? '1fr 1fr' : '1fr' ?>; gap: 1.5rem; margin-top: 1.5rem;">

        <?php if($is_wali_kelas_ust): ?>
        <!-- Status Pembayaran & Tunggakan Santri Binaan -->
        <div class="card" style="border-radius: 15px; padding: 1.5rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:0.5rem;">
                <div>
                    <h3 style="margin:0; font-size:0.95rem; font-weight:800; color:#2d3748;">💳 Tunggakan SPP Santri Binaan</h3>
                    <div style="font-size:0.75rem; color:#718096; margin-top:2px;">Khusus Wali Kelas <?= htmlspecialchars($kelas_binaan_ust) ?></div>
                </div>
                <a href="santri_binaan.php" style="font-size:0.75rem; color:#3c6356; font-weight:700; text-decoration:none; background:#f0f7f4; padding:4px 8px; border-radius:6px;">Lihat Semua →</a>
            </div>
            <div style="max-height: 260px; overflow-y: auto;">
                <?php
                $q_binaan_list = mysqli_query($conn, "
                    SELECT s.nis, s.nama_santri, s.kelas,
                           COALESCE(SUM(CASE WHEN t.status_bayar='Belum Bayar' THEN t.jumlah_tagihan ELSE 0 END), 0) AS total_belum_bayar,
                           COALESCE(SUM(CASE WHEN t.status_bayar='Menunggu Verifikasi' THEN t.jumlah_tagihan ELSE 0 END), 0) AS total_pending
                    FROM tb_santri s
                    LEFT JOIN tb_tagihan t ON s.nis = t.nis
                    WHERE (s.nip_wali_kelas = '$nip_esc' OR s.kelas = '$kelas_binaan_esc')
                    GROUP BY s.nis, s.nama_santri, s.kelas
                    ORDER BY total_belum_bayar DESC, s.nama_santri ASC
                ");
                $santri_pembayaran = [];
                if($q_binaan_list) {
                    while($row = mysqli_fetch_assoc($q_binaan_list)) $santri_pembayaran[] = $row;
                }
                ?>
                <?php if(empty($santri_pembayaran)): ?>
                    <div style="text-align:center; color:#a0aec0; padding:1.5rem; font-size:0.85rem;">Tidak ada santri binaan.</div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:0.65rem;">
                        <?php foreach($santri_pembayaran as $s):
                            $total_belum = intval($s['total_belum_bayar']);
                            $badge_color = $total_belum > 0 ? '#c62828' : '#2e7d32';
                            $badge_bg    = $total_belum > 0 ? '#ffebee' : '#e8f5e9';
                            $status_text = $total_belum > 0 ? 'Tunggakan' : 'Lunas';
                        ?>
                        <div style="display:flex; align-items:center; justify-content:space-between; padding:0.85rem; background:#f8f9fa; border-radius:10px; border-left:4px solid <?= $badge_color ?>; gap:0.75rem;">
                            <div style="flex:1; min-width:0;">
                                <div style="font-weight:700; color:#2d3748; font-size:0.88rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($s['nama_santri']) ?></div>
                                <div style="font-size:0.72rem; color:#718096; margin-top:1px;">NIS: <?= $s['nis'] ?> · <?= htmlspecialchars($s['kelas']) ?></div>
                            </div>
                            <div style="flex-shrink:0; text-align:right;">
                                <span style="font-size:0.7rem; font-weight:800; color:<?= $badge_color ?>; background:<?= $badge_bg ?>; padding:3px 8px; border-radius:6px;"><?= $status_text ?></span>
                                <?php if($total_belum > 0): ?>
                                    <div style="font-size:0.72rem; color:#c62828; margin-top:2px; font-weight:700;">Rp <?= number_format($total_belum, 0, ',', '.') ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- SECTION 4: KALENDER ACARA (READ/WRITE untuk Ustadz) -->
        <div class="card" style="border-radius: 15px; padding: 1.5rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:0.5rem;">
            <h3 style="margin:0; font-size:1rem; font-weight:800; color:#2d3748;">📅 Kalender Acara</h3>
            <div style="display:flex; gap: 6px; align-items:center;">
                <span id="calendarMonthTitle" style="font-size:0.85rem; font-weight:800; color:#3c6356;"></span>
                <button id="calPrev" style="padding: 4px 10px; font-size:0.8rem; background:#f0f2f5; border:none; color:#333; border-radius: 6px; cursor: pointer;">‹</button>
                <button id="calNext" style="padding: 4px 10px; font-size:0.8rem; background:#f0f2f5; border:none; color:#333; border-radius: 6px; cursor: pointer;">›</button>
            </div>
        </div>
        <div style="display:grid; grid-template-columns: repeat(7, 1fr); gap: 3px; text-align:center; font-size:0.65rem; font-weight:700; color:#a0aec0; margin-bottom:8px;">
            <div>Min</div><div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div>
        </div>
        <div id="calGrid" style="display:grid; grid-template-columns: repeat(7, 1fr); gap: 3px;"></div>
    </div>

</div>

<!-- Modal Event Kalender Ustadz -->
<div id="eventModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2500; justify-content: center; align-items: center; backdrop-filter: blur(2px);">
    <div style="background: white; padding: 1.75rem; border-radius: 20px; width: 440px; max-width: 92%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <h3 id="modalDateTitle" style="margin: 0; font-size: 1.25rem; color: #1b4b39; font-weight: 800;">Detail Kalender</h3>
            <button onclick="closeModal()" style="background: none; border: none; font-size: 1.8rem; cursor: pointer; color: #aaa;">&times;</button>
        </div>
        
        <div id="eventList" style="max-height: 220px; overflow-y: auto; margin-bottom: 1.25rem;"></div>
        
        <form method="POST" style="background: #f8fafc; padding: 1.25rem; border-radius: 12px; border: 1px solid #e2e8f0;">
            <input type="hidden" name="tanggal" id="ustModalTanggal">
            <div style="font-weight: 800; color: #1b4b39; margin-bottom: 0.75rem; font-size: 0.92rem;">+ Tambah Agenda Kalender</div>
            <input type="text" name="nama_acara" placeholder="Judul Acara / Pengumuman" class="form-control" required style="margin-bottom: 0.65rem; background: #fff;">
            <input type="text" name="lokasi" placeholder="Lokasi (opsional)" class="form-control" style="margin-bottom: 0.65rem; background: #fff;">
            <div class="form-group" style="margin-bottom: 0.65rem;">
                <label class="form-label" style="font-size: 0.8rem;">Bagikan Agenda Ini?</label>
                <select name="visibility" id="ustVisibilitySelect" class="form-control" onchange="document.getElementById('ustTargetKelasBox').style.display = (this.value === 'santri') ? 'block' : 'none';" style="background: #fff;">
                    <option value="private">🔒 Kalender Sendiri (Tidak dibagikan ke siapapun)</option>
                    <option value="santri">📢 Umumkan ke Santri</option>
                </select>
            </div>
            <div id="ustTargetKelasBox" style="display: none; margin-bottom: 0.65rem;">
                <label class="form-label" style="font-size: 0.8rem;">Target Kelas Santri</label>
                <select name="target_kelas" class="form-control" style="background: #fff;">
                    <option value="Semua">Semua Santri</option>
                    <?php if (!empty($kelas_binaan_ust)): ?>
                        <option value="<?= htmlspecialchars($kelas_binaan_ust) ?>">Kelas Binaan: <?= htmlspecialchars($kelas_binaan_ust) ?></option>
                    <?php endif; ?>
                    <?php foreach ($kelas_ajar_list as $ka): if ($ka === $kelas_binaan_ust) continue; ?>
                        <option value="<?= htmlspecialchars($ka) ?>">Kelas <?= htmlspecialchars($ka) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <textarea name="deskripsi" placeholder="Keterangan tambahan..." class="form-control" rows="2" style="margin-bottom: 0.9rem; background: #fff;"></textarea>
            <button type="submit" name="simpan_acara_ustadz" class="btn btn-primary" style="width: 100%; justify-content: center; border-radius: 8px; padding: 0.8rem; font-weight: 700; background: #3c6356; color: white; border: none; cursor: pointer;">Simpan Agenda</button>
        </form>
    </div>
</div>

<?php
// Load events: Resmi Admin (visibility='all') + Agenda milik Ustadz ini sendiri
$q_ev_ust = mysqli_query($conn, "
    SELECT id_acara, nama_acara, tanggal, deskripsi, lokasi, status_acara, pembuat_role, pembuat_id, visibility, target_kelas 
    FROM tb_kalender 
    WHERE (pembuat_role = 'admin' AND visibility = 'all')
       OR (pembuat_role = 'ustadz' AND pembuat_id = '$nip_esc')
    ORDER BY tanggal ASC
");
$events_ust = [];
if($q_ev_ust){
    while($ev = mysqli_fetch_assoc($q_ev_ust)) $events_ust[] = $ev;
}
?>
<script>
let eventsData = <?= json_encode($events_ust) ?>;
let currentMonth = new Date().getMonth();
let currentYear = new Date().getFullYear();
let selectedDate = '';

function fetchEvents() {
    calRender(currentMonth, currentYear);
}

function calRender(month, year) {
    const names = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
    document.getElementById('calendarMonthTitle').textContent = `${names[month]} ${year}`;
    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const today = new Date();
    const grid = document.getElementById('calGrid');
    grid.innerHTML = '';

    for(let i = 0; i < firstDay; i++) grid.innerHTML += '<div></div>';

    for(let i = 1; i <= daysInMonth; i++) {
        const dStr = `${year}-${String(month+1).padStart(2,'0')}-${String(i).padStart(2,'0')}`;
        const dayEvents = eventsData.filter(ev => ev.tanggal === dStr);
        const has = dayEvents.length > 0;
        const isToday = (i === today.getDate() && month === today.getMonth() && year === today.getFullYear());

        let style = "padding:6px 2px; cursor:pointer; text-align:center; min-height:44px; display:flex; flex-direction:column; justify-content:center; border-radius:8px; ";
        if(isToday && !has) style += "background:#e8f5e9; border:2px solid #3c6356; color:#1b4b39; font-weight:700;";
        else if(has) style += "background:#3c6356; color:white;";
        else style += "background:#fff; border:1px solid #f0f2f5; color:#4a5568;";

        let content = `<span style="font-size:0.78rem; font-weight:700;">${i}</span>`;
        if(has) {
            const title = dayEvents[0].nama_acara.length > 7 ? dayEvents[0].nama_acara.substring(0, 5) + '..' : dayEvents[0].nama_acara;
            content += `<div style="font-size:0.42rem; margin-top:2px; background:rgba(255,255,255,0.25); padding:1px 2px; border-radius:2px; white-space:nowrap; overflow:hidden;">${title}</div>`;
        }
        grid.innerHTML += `<div onclick="openModal('${dStr}', ${i})" style="${style}">${content}</div>`;
    }
}

document.getElementById('calPrev').onclick = () => { currentMonth--; if(currentMonth<0){currentMonth=11;currentYear--;} calRender(currentMonth, currentYear); };
document.getElementById('calNext').onclick = () => { currentMonth++; if(currentMonth>11){currentMonth=0;currentYear++;} calRender(currentMonth, currentYear); };

function openModal(dStr, i) {
    selectedDate = dStr;
    document.getElementById('ustModalTanggal').value = dStr;
    const names = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
    document.getElementById('modalDateTitle').textContent = `${i} ${names[currentMonth]} ${currentYear}`;

    const list = document.getElementById('eventList');
    list.innerHTML = '';
    const evs = eventsData.filter(ev => ev.tanggal === dStr);
    if(evs.length > 0) {
        list.style.textAlign = 'left';
        evs.forEach(ev => {
            const isMine = (ev.pembuat_role === 'ustadz');
            let badge = '🏢 Resmi Admin';
            if (isMine && ev.visibility === 'santri') badge = `📢 Diumumkan ke Santri (${ev.target_kelas || 'Semua'})`;
            else if (isMine) badge = '🔒 Pribadi Saya';

            list.innerHTML += `<div style="background:#f0f7f4; border-left:4px solid ${isMine ? '#1976d2' : '#3c6356'}; padding:10px; border-radius:8px; margin-bottom:8px; display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                <div>
                    <span style="font-size:0.7rem; font-weight:700; color:${isMine ? '#1976d2' : '#2e7d32'}; display:block; margin-bottom:2px;">${badge}</span>
                    <b style="color:#1b4b39; display:block;">${ev.nama_acara}</b>
                    <small style="color:#666;">${ev.deskripsi || '-'}</small>
                </div>
                ${isMine ? `<a href="beranda.php?hapus_acara=${ev.id_acara}" onclick="return confirm('Hapus agenda ini?')" style="font-size:0.72rem; color:#c62828; font-weight:700; text-decoration:none; background:#ffebee; padding:4px 8px; border-radius:6px; flex-shrink:0;">Hapus</a>` : ''}
            </div>`;
        });
    } else { 
        list.style.textAlign = 'center';
        list.innerHTML = '<div style="font-size:0.9rem; color:#999; padding:0.5rem;">Belum ada acara pada tanggal ini.</div>'; 
    }
    document.getElementById('eventModal').style.display = 'flex';
}

function closeModal() { document.getElementById('eventModal').style.display = 'none'; }

fetchEvents();
</script>

<?php include '../includes/footer.php'; ?>
