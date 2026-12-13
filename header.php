<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'ustadz'){
    header("Location: ../index.php");
    exit;
}
include_once '../config/koneksi.php';

$nip = $_SESSION['nip'] ?? '';
$nama_ustadz = "Ustadz";
$jabatan = "Pengajar";
$wali_kelas_diampu = "";
$foto_ustadz = 'profil.jpg';
$is_wali_kelas = false;

if($nip) {
    $q = mysqli_query($conn, "SELECT nama_ustadz, jabatan, foto, wali_kelas FROM tb_ustadz WHERE nip='".mysqli_real_escape_string($conn, $nip)."'");
    if($q && $d = mysqli_fetch_assoc($q)) {
        $nama_ustadz = $d['nama_ustadz'];
        $jabatan = $d['jabatan'] ?? 'Pengajar';
        $wali_kelas_diampu = $d['wali_kelas'] ?? '';
        $foto_ustadz = $d['foto'] ?? 'profil.jpg';
        $is_wali_kelas = ($jabatan === 'Wali Kelas' && !empty($wali_kelas_diampu));
    }
}

// Resolve foto path
if (!empty($foto_ustadz) && $foto_ustadz != 'profil.jpg') {
    $path_foto_header = "../assets/uploads/" . $foto_ustadz;
    if (!file_exists($path_foto_header)) $path_foto_header = "../assets/logo.png";
} else {
    $path_foto_header = "../assets/logo.png";
}

// Notif Ustadz (otomatis bersih jika kegiatan sudah dilaksanakan / lewat)
$notif_data  = notif_fetch_for_user($conn, 'ustadz', $nip);
$notif_count = $notif_data['unread_count'];
$notif_items = $notif_data['items'];

// Jika belum ada notif kalender di tb_notifikasi, tampilkan ringkas acara resmi mendatang yang belum selesai
$today = date('Y-m-d');
$q_cal = mysqli_query($conn, "SELECT * FROM tb_kalender WHERE pembuat_role='admin' AND visibility='all' AND status_acara IN ('planning', 'berjalan') AND tanggal >= '$today' ORDER BY tanggal ASC LIMIT 2");
if ($q_cal && empty($notif_items)) {
    while ($row = mysqli_fetch_assoc($q_cal)) {
        $notif_items[] = [
            "title" => "🗓️ Agenda: " . $row['nama_acara'],
            "desc" => date('d M Y', strtotime($row['tanggal'])) . (!empty($row['lokasi']) ? " · " . $row['lokasi'] : ""),
            "link" => "kegiatan.php",
            "is_read" => 1
        ];
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SantriLink - Ustadz</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/header.css?v=<?= time() ?>">
</head>
<body>

<!-- Mobile Nav Overlay -->
<div class="mobile-nav-overlay" id="mobileNavOverlay"></div>

<!-- Mobile Nav Drawer -->
<div class="mobile-nav-drawer" id="mobileNavDrawer">
    <div class="mobile-nav-header">
        <img src="../assets/logo.png" alt="Logo">
        <div class="mobile-nav-header-text">
            PONDOK PESANTREN
            <span>BAHRUL ULUM KH. BUSTHOMI</span>
        </div>
        <button id="mobileNavClose" style="background:none;border:none;color:white;font-size:1.5rem;cursor:pointer;margin-left:auto;">✕</button>
    </div>
    <!-- Profil Mini di Drawer -->
    <a href="profil.php" style="text-decoration: none; display: block;">
        <div style="padding: 1rem 1.5rem; background: rgba(255,255,255,0.07); display: flex; align-items: center; gap: 0.75rem; border-bottom: 1px solid rgba(255,255,255,0.1); transition: background 0.3s;">
            <img src="<?= $path_foto_header ?>" alt="Foto" style="width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,0.3); flex-shrink: 0;">
            <div style="flex: 1; min-width: 0;">
                <div style="color:white;font-size:0.85rem;font-weight:700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($nama_ustadz) ?></div>
                <div style="color:rgba(255,255,255,0.8);font-size:0.72rem;">Klik untuk buka profil &raquo;</div>
            </div>
        </div>
    </a>
    <div class="mobile-nav-links">
        <a href="beranda.php" class="mobile-nav-link <?= ($current_page=='beranda.php')?'active':'' ?>">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Beranda
        </a>
        <a href="input_nilai.php" class="mobile-nav-link <?= ($current_page=='input_nilai.php')?'active':'' ?>">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
            Input Nilai
        </a>
        <a href="absensi.php" class="mobile-nav-link <?= ($current_page=='absensi.php')?'active':'' ?>">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            Presensi
        </a>
        <?php if($is_wali_kelas): ?>
        <a href="santri_binaan.php" class="mobile-nav-link <?= ($current_page=='santri_binaan.php')?'active':'' ?>">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            Santri Binaan
        </a>
        <?php endif; ?>
        <a href="kegiatan.php" class="mobile-nav-link <?= ($current_page=='kegiatan.php')?'active':'' ?>">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Kegiatan Santri
        </a>
    </div>
    <div class="mobile-nav-footer">
        <a href="../logout.php">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Logout
        </a>
    </div>
</div>

<nav class="top-nav">
    <div class="top-nav-left">
        <!-- Hamburger -->
        <button class="hamburger-btn" id="hamburgerBtn" aria-label="Menu">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <img src="../assets/logo.png" alt="Logo" class="top-nav-logo">
        <div class="top-nav-title">
            PONDOK PESANTREN
            <span>BAHRUL ULUM KH. BUSTHOMI</span>
        </div>
    </div>

    <!-- Desktop Nav Links -->
    <div class="top-nav-links">
        <a href="beranda.php" class="nav-link <?= ($current_page=='beranda.php')?'active':'' ?>">
            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Beranda
        </a>
        <a href="input_nilai.php" class="nav-link <?= ($current_page=='input_nilai.php')?'active':'' ?>">
            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
            Input Nilai
        </a>
        <a href="absensi.php" class="nav-link <?= ($current_page=='absensi.php')?'active':'' ?>">
            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            Presensi
        </a>
        <?php if($is_wali_kelas): ?>
        <a href="santri_binaan.php" class="nav-link <?= ($current_page=='santri_binaan.php')?'active':'' ?>">
            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            Santri Binaan
        </a>
        <?php endif; ?>
        <a href="kegiatan.php" class="nav-link <?= ($current_page=='kegiatan.php')?'active':'' ?>">
            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Kegiatan Santri
        </a>
    </div>

    <!-- Right: Notif + Profile -->
    <div class="top-nav-right" style="display: flex; align-items: center; gap: 1.5rem;">
        <!-- Notifikasi -->
        <div class="notif-wrapper" id="notifToggle" style="position:relative; cursor:pointer;">
            <svg width="22" height="22" fill="none" stroke="white" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            <?php if($notif_count > 0): ?>
                <span class="notif-badge" id="notifBadge" data-count="<?= $notif_count ?>"><?= $notif_count ?></span>
            <?php endif; ?>

            <!-- Notif Dropdown -->
            <div id="notifDropdown" style="max-height: 360px; overflow-y: auto;">
                <div style="padding: 0.85rem 1rem; background: #2e6b56; color: white; font-weight: 700; font-size: 0.9rem;">🔔 Notifikasi</div>
                <?php if(empty($notif_items)): ?>
                    <div style="padding: 2rem; text-align: center; color: #999; font-size: 0.82rem;">Tidak ada notifikasi aktif.</div>
                <?php else: ?>
                    <?php foreach($notif_items as $item): ?>
                        <a href="<?= htmlspecialchars($item['link']) ?>" class="notif-item" style="display:block; text-decoration:none; <?= empty($item['is_read']) ? 'background:#f0f7f4;' : '' ?>">
                            <div class="notif-title"><?= htmlspecialchars($item['title']) ?></div>
                            <div class="notif-desc"><?= htmlspecialchars($item['desc']) ?></div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="top-nav-profile" id="profileToggle">
            <div class="nav-profile-text">
                <div class="name"><?= htmlspecialchars($nama_ustadz) ?></div>
                <div class="role"><?= $is_wali_kelas ? 'Wali Kelas ' . htmlspecialchars($wali_kelas_diampu) : 'Ustadz Pengajar' ?></div>
            </div>
            <img src="<?= $path_foto_header ?>" alt="Profile">
            <div id="profileDropdown">
                <a href="profil.php">Profil Saya</a>
                <a href="../logout.php" style="color:#d32f2f; display: flex; align-items: center; gap: 8px;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Logout
                </a>
            </div>
        </div>
    </div>


</nav>

<div class="content-wrapper">
