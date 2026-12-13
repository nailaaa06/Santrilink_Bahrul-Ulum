<?php
session_start();
if(!isset($_SESSION['nis'])){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$nis = $_SESSION['nis'];

// Fetch data santri lengkap
$query_santri = mysqli_query($conn, "
    SELECT s.*, u.nama_ustadz as wali_kelas 
    FROM tb_santri s 
    LEFT JOIN tb_ustadz u ON s.nip_wali_kelas = u.nip 
    WHERE s.nis = '$nis'
");
$data = mysqli_fetch_assoc($query_santri);

// Fetch kitab yang dipelajari santri ini dari tb_hasil_ujian,
// di-join ke tb_jadwal untuk mendapatkan lokasi/ruangan jika ada
$q_kitab = mysqli_query($conn, "
    SELECT DISTINCT h.nama_kitab, COALESCE(j.lokasi, '-') AS lokasi
    FROM tb_hasil_ujian h
    LEFT JOIN tb_jadwal j ON j.nama_kitab = h.nama_kitab
    WHERE h.nis = '$nis'
    ORDER BY h.nama_kitab ASC
");
$subjek = [];
while($k = mysqli_fetch_assoc($q_kitab)){
    $subjek[] = $k;
}

// Fallback: jika santri belum punya data nilai, ambil dari jadwal umum
if(empty($subjek)){
    $q_fallback = mysqli_query($conn, "SELECT DISTINCT nama_kitab, lokasi FROM tb_jadwal ORDER BY nama_kitab ASC");
    while($k = mysqli_fetch_assoc($q_fallback)){
        $subjek[] = $k;
    }
}

$path_foto = "../assets/uploads/" . $data['foto'];
if (empty($data['foto']) || $data['foto'] == 'profil.jpg' || !file_exists($path_foto)) {
    $path_foto = "../assets/logo.png";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Peserta Ujian - <?= htmlspecialchars($data['nama_santri']) ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .no-print-area {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 100;
        }

        .btn-print {
            background: #1b4b39;
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 1rem;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(27, 75, 57, 0.3);
            transition: all 0.2s ease;
        }

        .btn-print:hover {
            background: #2e6b56;
            transform: translateY(-2px);
        }

        .card-container {
            background: white;
            width: 650px;
            border: 2px solid #1b4b39;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
            position: relative;
            padding: 25px;
            box-sizing: border-box;
            margin-top: 50px;
        }

        .header-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 3px double #1b4b39;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .header-logo img {
            height: 65px;
        }

        .header-text h1 {
            font-size: 1.1rem;
            font-weight: 800;
            color: #1b4b39;
            margin: 0;
            letter-spacing: 0.5px;
        }

        .header-text h2 {
            font-size: 0.85rem;
            font-weight: 700;
            color: #333;
            margin: 3px 0 0 0;
        }

        .header-text p {
            font-size: 0.7rem;
            color: #666;
            margin: 2px 0 0 0;
        }

        .card-title {
            text-align: center;
            font-size: 1.1rem;
            font-weight: 800;
            color: #1b4b39;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
            text-decoration: underline;
        }

        .info-section {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .photo-box {
            width: 110px;
            height: 145px;
            border: 2px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #fafafa;
            flex-shrink: 0;
        }

        .photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .details-grid {
            flex-grow: 1;
            display: grid;
            grid-template-columns: 100px 10px 1fr;
            gap: 8px 5px;
            font-size: 0.85rem;
            align-content: start;
        }

        .details-grid .label {
            color: #666;
            font-weight: 500;
        }

        .details-grid .val {
            font-weight: 700;
            color: #2c3e50;
        }

        .subjects-title {
            font-size: 0.85rem;
            font-weight: 800;
            color: #1b4b39;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .subjects-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
            margin-bottom: 25px;
        }

        .subjects-table th {
            background: #1b4b39;
            color: white;
            font-weight: 700;
            padding: 8px 10px;
            text-align: left;
            border: 1px solid #1b4b39;
        }

        .subjects-table td {
            padding: 8px 10px;
            border: 1px solid #ddd;
            font-weight: 500;
        }

        .footer-sig {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            margin-top: 15px;
        }

        .sig-box {
            text-align: center;
            width: 180px;
        }

        .sig-space {
            height: 55px;
        }

        .sig-name {
            font-weight: 700;
            text-decoration: underline;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 4rem;
            font-weight: 900;
            color: rgba(27, 75, 57, 0.03);
            pointer-events: none;
            text-transform: uppercase;
            letter-spacing: 5px;
            user-select: none;
        }

        /* Print Styles */
        @media print {
            body {
                background: white;
                padding: 0;
                display: block;
            }

            .no-print-area {
                display: none;
            }

            .card-container {
                margin: 0 auto;
                box-shadow: none;
                border: 2px solid #1b4b39;
                width: 100%;
                max-width: 650px;
            }
        }
    </style>
</head>
<body>

<div class="no-print-area">
    <button class="btn-print" onclick="window.print()">🖨️ Cetak Kartu Peserta</button>
</div>

<div class="card-container">
    <div class="watermark">SANTRILINK</div>
    
    <div class="header-logo">
        <img src="../assets/logo.png" alt="Logo BU">
        <div class="header-text">
            <h1>PONDOK PESANTREN BAHRUL ULUM KH. BUSTHOMI</h1>
            <h2>KARTU PESERTA UJIAN SEMESTER</h2>
            <p>Jl. KH. Busthomi No.Kel, Awipari, Kec. Cibeureum, Kab. Tasikmalaya, Jawa Barat 46196</p>
        </div>
    </div>

    <div class="card-title">KARTU PESERTA UJIAN</div>

    <div class="info-section">
        <div class="photo-box">
            <img src="<?= $path_foto ?>" alt="Foto Santri">
        </div>
        
        <div class="details-grid">
            <div class="label">Nama Lengkap</div>
            <div>:</div>
            <div class="val"><?= htmlspecialchars($data['nama_santri']) ?></div>

            <div class="label">NIS</div>
            <div>:</div>
            <div class="val"><?= htmlspecialchars($data['nis']) ?></div>

            <div class="label">Kelas</div>
            <div>:</div>
            <div class="val"><?= htmlspecialchars($data['kelas']) ?></div>

            <div class="label">Tahun Ajaran</div>
            <div>:</div>
            <div class="val"><?= htmlspecialchars($data['angkatan']) ?> / <?= date('Y') ?></div>

            <div class="label">Status</div>
            <div>:</div>
            <div class="val" style="color: #27ae60;">AKTIF</div>
        </div>
    </div>

    <div class="subjects-title">Daftar Kitab Yang Diujikan</div>
    <table class="subjects-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 55%;">Nama Kitab / Subjek</th>
                <th style="width: 25%;">Ruang Ujian</th>
                <th style="width: 15%; text-align: center;">Paraf Pengawas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($subjek as $idx => $s): ?>
            <tr>
                <td style="text-align: center;"><?= $idx + 1 ?></td>
                <td><?= htmlspecialchars($s['nama_kitab']) ?></td>
                <td><?= htmlspecialchars($s['lokasi']) ?></td>
                <td style="height: 30px;"></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer-sig">
        <div class="sig-box">
            <div>Wali Kelas</div>
            <div class="sig-space"></div>
            <div class="sig-name"><?= htmlspecialchars($data['wali_kelas'] ?? 'Ustadz Pengawas') ?></div>
        </div>
        <div class="sig-box">
            <div>Tasikmalaya, <?= date('d M Y') ?></div>
            <div>Kepala Pesantren,</div>
            <div class="sig-space"></div>
            <div class="sig-name">K.H. Acep Budi Amrullah S.Pd</div>
        </div>
    </div>
</div>

<script>
    window.onload = function() {
        // Otomatis men-trigger print dialog setelah resource termuat
        setTimeout(function() {
            window.print();
        }, 500);
    };
</script>
</body>
</html>
