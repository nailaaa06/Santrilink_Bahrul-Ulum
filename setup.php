<?php
/**
 * Setup & Database Migration Tool - SantriLink
 * Menyiapkan database `santrilinkk`, seluruh tabel, dan data contoh secara otomatis.
 */

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "santrilinkk";

$is_cli = (php_sapi_name() === 'cli');

// 1. Koneksi ke MySQL Server
$conn_server = @mysqli_connect($db_host, $db_user, $db_pass);
if (!$conn_server) {
    $err = mysqli_connect_error();
    if ($is_cli) {
        fwrite(STDERR, "❌ Gagal koneksi ke MySQL Server: $err\n");
        exit(1);
    } else {
        die("<div style='font-family:sans-serif;padding:30px;background:#ffebee;color:#c62828;border-radius:10px;max-width:600px;margin:50px auto;border:2px solid #ef5350;'>
            <h2>❌ Gagal Terhubung ke MySQL Server</h2>
            <p>Pesan error: <b>$err</b></p>
            <p>Pastikan MySQL di Laragon / XAMPP sudah di-start!</p>
        </div>");
    }
}

// 2. Buat database jika belum ada
$sql_createdb = "CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!mysqli_query($conn_server, $sql_createdb)) {
    die("Gagal membuat database: " . mysqli_error($conn_server));
}

// 3. Hubungkan ke database santrilinkk
$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    die("Gagal memilih database $db_name: " . mysqli_connect_error());
}

// 4. Baca file database.sql
$sql_file = __DIR__ . '/database.sql';
if (!file_exists($sql_file)) {
    die("File database.sql tidak ditemukan di $sql_file");
}

$sql_content = file_get_contents($sql_file);

// 5. Jalankan query multi-query
$success = true;
$error_msg = "";

if (mysqli_multi_query($conn, $sql_content)) {
    do {
        if ($result = mysqli_store_result($conn)) {
            mysqli_free_result($result);
        }
    } while (mysqli_more_results($conn) && mysqli_next_result($conn));
}

if (mysqli_errno($conn)) {
    $success = false;
    $error_msg = mysqli_error($conn);
}

// 6. Hitung total data di setiap tabel
$tables = [
    'tb_akun' => 'Akun Pengguna',
    'tb_ustadz' => 'Data Ustadz / Guru',
    'tb_santri' => 'Data Santri',
    'tb_jadwal' => 'Jadwal Pelajaran Kitab',
    'tb_kehadiran' => 'Presensi / Absensi',
    'tb_hasil_ujian' => 'Hasil Ujian & Nilai',
    'tb_tagihan' => 'Tagihan SPP & Biaya',
    'tb_pembayaran' => 'Log Pembayaran Admin',
    'tb_pembayaran_santri' => 'Log Pembayaran Santri',
    'tb_kalender' => 'Kalender Kegiatan',
    'tb_acara' => 'Agenda Acara Pesantren',
    'tb_pengumuman' => 'Pengumuman',
    'tb_notifikasi' => 'Notifikasi Santri'
];

$table_counts = [];
foreach ($tables as $t => $label) {
    $res = @mysqli_query($conn, "SELECT COUNT(*) as total FROM `$t`");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $table_counts[$t] = [
            'label' => $label,
            'count' => $row['total'],
            'status' => 'OK'
        ];
    } else {
        $table_counts[$t] = [
            'label' => $label,
            'count' => 0,
            'status' => 'Tidak Ditemukan'
        ];
    }
}

if ($is_cli) {
    echo "========================================================\n";
    echo " SANTRILINK - SETUP DATABASE BERHASIL\n";
    echo " Database: $db_name\n";
    echo "========================================================\n";
    foreach ($table_counts as $t => $info) {
        printf("%-22s : %3d baris (%s)\n", $t, $info['count'], $info['label']);
    }
    echo "--------------------------------------------------------\n";
    echo "Akun Utama & Demo Siap Digunakan:\n";
    echo "1. Admin          : User 'admin'        | pass 'admin123'\n";
    echo "2. Wali Ibtida 1  : NIP  '12046124001'  | pass 'ustdz_ahmad'\n";
    echo "3. Wali Tsanawy 1 : NIP  '12046124002'  | pass 'ustdz_zulkifli'\n";
    echo "4. Wali I'dad 1   : NIP  '12046124003'  | pass 'ustdz_fauzan'\n";
    echo "5. Ustadz Biasa   : NIP  '12046124010'  | pass 'ustdz_basri' (Non-Wali Kelas)\n";
    echo "6. Santri 1       : NIS  '16.35.01'     | pass 'sntr_faisal' (Faisal - Ibtida 1)\n";
    echo "7. Santri 2       : NIS  '16.35.02'     | pass 'sntr_dina'   (Dina - Tsanawy 1)\n";
    echo "========================================================\n";
    exit(0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - SantriLink</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f7f6;
            color: #2d3748;
            padding: 40px 20px;
            margin: 0;
        }
        .container {
            max-width: 850px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #edf2f7;
            padding-bottom: 25px;
            margin-bottom: 25px;
        }
        .header h1 {
            color: #1b4b39;
            margin: 0 0 10px 0;
            font-size: 1.8rem;
        }
        .badge-success {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
        }
        .grid-tables {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 12px;
            margin: 20px 0 30px 0;
        }
        .table-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .table-name {
            font-weight: 600;
            font-size: 0.88rem;
            color: #334155;
        }
        .table-desc {
            font-size: 0.72rem;
            color: #64748b;
        }
        .table-count {
            background: #3c6356;
            color: white;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 4px 8px;
            border-radius: 6px;
        }
        .login-box {
            background: #f0f7f4;
            border: 1px solid #c8e6c9;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }
        .btn-buka {
            display: block;
            text-align: center;
            background: #3c6356;
            color: white;
            padding: 14px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1rem;
            transition: background 0.2s;
        }
        .btn-buka:hover {
            background: #2b483e;
        }
        table.demo-acc {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 0.9rem;
        }
        table.demo-acc th, table.demo-acc td {
            padding: 8px 12px;
            border-bottom: 1px solid #dcfce7;
            text-align: left;
        }
        table.demo-acc th {
            color: #1b4b39;
            font-weight: 700;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🕌 Setup Database SantriLink</h1>
        <p style="color:#64748b; margin:0 0 12px 0;">Pondok Pesantren Bahrul Ulum KH. Busthomi</p>
        <?php if($success): ?>
            <span class="badge-success">✅ Database `<?= htmlspecialchars($db_name) ?>` Berhasil Dibuat & Terisi!</span>
        <?php else: ?>
            <div style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:8px;">⚠️ Terjadi kesalahan: <?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>
    </div>

    <h3 style="margin-bottom: 10px; color: #1e293b;">📋 Status Seluruh Tabel Database (13 Tabel):</h3>
    <div class="grid-tables">
        <?php foreach ($table_counts as $t => $info): ?>
        <div class="table-card">
            <div>
                <div class="table-name"><?= $t ?></div>
                <div class="table-desc"><?= $info['label'] ?></div>
            </div>
            <span class="table-count"><?= $info['count'] ?> data</span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="login-box">
        <h4 style="margin: 0 0 10px 0; color: #1b4b39; font-size: 1.05rem;">🔑 Akun Tetap (Fix) Siap Digunakan:</h4>
        <table class="demo-acc">
            <thead>
                <tr>
                    <th>Role</th>
                    <th>Username / ID</th>
                    <th>Password</th>
                    <th>Nama & Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><b>Admin</b></td>
                    <td><code>admin</code></td>
                    <td><code>admin123</code></td>
                    <td>Administrator Sistem (Full Akses)</td>
                </tr>
                <tr>
                    <td><b>Ustadz Wali Kelas</b></td>
                    <td><code>12046124001</code></td>
                    <td><code>ustdz_ahmad</code></td>
                    <td>Ustadz Ahmad, S.Pd.I. (Wali Kelas Ibtida 1) - Bisa lihat tunggakan santri binaan</td>
                </tr>
                <tr>
                    <td><b>Ustadz Wali Kelas</b></td>
                    <td><code>12046124002</code></td>
                    <td><code>ustdz_zulkifli</code></td>
                    <td>Ustadz Zulkifli, M.Ag. (Wali Kelas Tsanawy 1) - Bisa lihat tunggakan santri binaan</td>
                </tr>
                <tr>
                    <td><b>Ustadz Wali Kelas</b></td>
                    <td><code>12046124003</code> s/d <code>12046124009</code></td>
                    <td><code>ustdz_fauzan</code>, <code>ustdz_ridwan</code>, dll.</td>
                    <td>Wali Kelas I'dad 1-3, Ibtida 2-3, Tsanawy 2-3</td>
                </tr>
                <tr>
                    <td><b>Ustadz Biasa</b></td>
                    <td><code>12046124010</code> / <code>12046124011</code></td>
                    <td><code>ustdz_basri</code> / <code>ustdz_amin</code></td>
                    <td>Ustadz Pengajar Biasa (Tanpa akses Santri Binaan &amp; Tunggakan)</td>
                </tr>
                <tr>
                    <td><b>Santri</b></td>
                    <td><code>16.35.01</code></td>
                    <td><code>sntr_faisal</code></td>
                    <td>Faisal (Kelas Ibtida 1) - Nilai, Transkrip, SPP</td>
                </tr>
                <tr>
                    <td><b>Santri</b></td>
                    <td><code>16.35.02</code></td>
                    <td><code>sntr_dina</code></td>
                    <td>Dina (Kelas Tsanawy 1) - Nilai, Transkrip, Tunggakan SPP</td>
                </tr>
                <tr>
                    <td><b>Santri Tiap Kelas</b></td>
                    <td><code>16.35.03</code> s/d <code>16.35.18</code></td>
                    <td><code>santri123</code></td>
                    <td>Santri lengkap di kelas I'dad 1-3, Ibtida 1-3, Tsanawy 1-3</td>
                </tr>
            </tbody>
        </table>
    </div>

    <a href="index.php" class="btn-buka">🚀 Masuk ke Halaman Login (index.php) &rarr;</a>
</div>

</body>
</html>
