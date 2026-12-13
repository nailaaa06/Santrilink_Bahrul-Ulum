<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'ustadz'){
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$nip = $_SESSION['nip'];
$pesan = "";

// Handle Delete
if(isset($_GET['delete'])){
    $id_nilai = intval($_GET['delete']);
    $q_del = "DELETE FROM tb_hasil_ujian WHERE id_nilai = $id_nilai";
    if(mysqli_query($conn, $q_del)){
        $pesan = "<div class='alert alert-success' style='background:#e8f5e9; color:#2e7d32; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Data nilai berhasil dihapus!</div>";
    } else {
        $pesan = "<div class='alert alert-danger' style='background:#ffebee; color:#c62828; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Gagal menghapus data nilai: " . mysqli_error($conn) . "</div>";
    }
}

// Handle Add / Edit
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_nilai'])){
    $action = $_POST['action'];
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $nama_kitab = mysqli_real_escape_string($conn, $_POST['nama_kitab']);
    $semester = mysqli_real_escape_string($conn, $_POST['semester']);
    $tahun_ajaran = mysqli_real_escape_string($conn, $_POST['tahun_ajaran']);
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Perhitungan Nilai Akhir
    $nilai_uts   = floatval($_POST['nilai_uts'] ?? 0);
    $nilai_uas   = floatval($_POST['nilai_uas'] ?? 0);
    
    $nilai_akhir = ($nilai_uts + $nilai_uas) / 2;
    
    // Penentuan Grade
    $grade = 'E';
    if($nilai_akhir >= 85) $grade = 'A';
    else if($nilai_akhir >= 80) $grade = 'A-';
    else if($nilai_akhir >= 75) $grade = 'B+';
    else if($nilai_akhir >= 70) $grade = 'B';
    else if($nilai_akhir >= 65) $grade = 'B-';
    else if($nilai_akhir >= 60) $grade = 'C+';
    else if($nilai_akhir >= 55) $grade = 'C';
    else if($nilai_akhir >= 50) $grade = 'C-';
    else if($nilai_akhir >= 40) $grade = 'D';
    
    if($action == 'add'){
        $q_add = "INSERT INTO tb_hasil_ujian (nis, nama_kitab, semester, tahun_ajaran, tahun_kurikulum, nilai_uts, nilai_uas, nilai_akhir, grade, keterangan, nip_penginput) 
                  VALUES ('$nis', '$nama_kitab', '$semester', '$tahun_ajaran', '-', $nilai_uts, $nilai_uas, $nilai_akhir, '$grade', '$keterangan', '$nip')";
        if(mysqli_query($conn, $q_add)){
            $new_nid = mysqli_insert_id($conn);
            notif_send($conn, 'santri', $nis, "📝 Hasil Ujian Baru", "Hasil ujian / Transkrip untuk kitab '$nama_kitab' telah diinput. Nilai Akhir: $nilai_akhir ($grade).", 'hasil_ujian.php', 'nilai', $new_nid);
            $pesan = "<div class='alert alert-success' style='background:#e8f5e9; color:#2e7d32; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Data nilai berhasil ditambahkan! Nilai Akhir: $nilai_akhir ($grade)</div>";
        } else {
            $pesan = "<div class='alert alert-danger' style='background:#ffebee; color:#c62828; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Gagal menambah data: " . mysqli_error($conn) . "</div>";
        }
    } else {
        $id_nilai = intval($_POST['id_nilai']);
        $q_edit = "UPDATE tb_hasil_ujian SET 
                   nis = '$nis', 
                   nama_kitab = '$nama_kitab', 
                   semester = '$semester', 
                   tahun_ajaran = '$tahun_ajaran', 
                   nilai_uts = $nilai_uts,
                   nilai_uas = $nilai_uas,
                   nilai_uts = $nilai_uts,
                   nilai_uas = $nilai_uas,
                   nilai_akhir = $nilai_akhir,
                   grade = '$grade',
                   keterangan = '$keterangan', 
                   nip_penginput = '$nip' 
                   WHERE id_nilai = $id_nilai";
        if(mysqli_query($conn, $q_edit)){
            notif_send($conn, 'santri', $nis, "📝 Pembaruan Nilai Ujian", "Nilai kitab '$nama_kitab' telah diperbarui. Nilai Akhir: $nilai_akhir ($grade).", 'hasil_ujian.php', 'nilai', $id_nilai);
            $pesan = "<div class='alert alert-success' style='background:#e8f5e9; color:#2e7d32; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Data nilai berhasil diperbarui!</div>";
        } else {
            $pesan = "<div class='alert alert-danger' style='background:#ffebee; color:#c62828; padding:1rem; border-radius:10px; margin-bottom:1.5rem;'>Gagal memperbarui data: " . mysqli_error($conn) . "</div>";
        }
    }
}

// Fetch all Santri for Dropdown grouped by class
$q_santri = mysqli_query($conn, "SELECT nis, nama_santri, kelas FROM tb_santri ORDER BY kelas ASC, nama_santri ASC");
$santri_by_kelas = [];
while($row = mysqli_fetch_assoc($q_santri)){
    $k = $row['kelas'] ?: 'Belum Ada Kelas';
    $santri_by_kelas[$k][] = $row;
}

// Fetch all Kitabs for Dropdown
$q_kitab = mysqli_query($conn, "SELECT DISTINCT nama_kitab FROM tb_jadwal WHERE nip_pengajar = '$nip' ORDER BY nama_kitab ASC");
$kitab_list = [];
while($row = mysqli_fetch_assoc($q_kitab)){
    $kitab_list[] = $row['nama_kitab'];
}
// Fallback kitabs if none in tb_jadwal
if(empty($kitab_list)) {
    $kitab_list = ["Aqidatul Awam", "Fathul Qorib", "Alfiyah Ibn Malik", "Mambaul Ushul", "Safinatun Najah"];
}

// Search and Filter logic
$search = $_GET['search'] ?? '';
$filter_semester = $_GET['filter_semester'] ?? '';

$where_clause = "WHERE 1=1";
if(!empty($search)){
    $search_esc = mysqli_real_escape_string($conn, $search);
    $where_clause .= " AND (s.nama_santri LIKE '%$search_esc%' OR h.nis LIKE '%$search_esc%' OR h.nama_kitab LIKE '%$search_esc%')";
}
if(!empty($filter_semester)){
    $sem_esc = mysqli_real_escape_string($conn, $filter_semester);
    $where_clause .= " AND h.semester = '$sem_esc'";
}

// Query main table join with santri, hanya tampilkan jika:
// 1. Ustadz yang login adalah penginput nilainya
// ATAU 2. Ustadz yang login adalah wali kelas santri tersebut
// Query main table join with santri, hanya tampilkan jika:
// 1. Ustadz yang login adalah penginput nilainya
// ATAU 2. Ustadz yang login adalah wali kelas santri tersebut
$q_nilai = mysqli_query($conn, "
    SELECT h.*, s.nama_santri, s.kelas, u.nama_ustadz 
    FROM tb_hasil_ujian h 
    JOIN tb_santri s ON h.nis = s.nis 
    LEFT JOIN tb_ustadz u ON h.nip_penginput = u.nip
    $where_clause 
    AND (h.nip_penginput = '$nip' OR s.nip_wali_kelas = '$nip')
    ORDER BY h.tanggal_input DESC
");

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Input & Kelola Nilai Santri</span>
</div>

<div class="card" style="min-height: 80vh; padding: 2.5rem; border-radius: 20px;">
    
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 style="font-size: 1.5rem; color: #1b4b39; font-weight: 800; margin: 0;">Kelola Nilai Ujian Santri</h2>
            <p style="color: #718096; font-size: 0.85rem; margin-top: 4px;">Daftar, input, dan edit data nilai ujian kitab/mata pelajaran santri.</p>
        </div>
        <button onclick="openModal('add')" class="btn btn-primary" style="display: flex; align-items: center; gap: 8px; font-weight: bold; background: #3c6356; border: none; border-radius: 10px; padding: 0.8rem 1.5rem;">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Tambah Nilai
        </button>
    </div>

    <?= $pesan ?>

    <!-- Filter and Search Bar -->
    <div style="background: #f8f9fa; padding: 1.2rem; border-radius: 15px; margin-bottom: 2rem; display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between;">
        <form method="GET" style="display: flex; gap: 1rem; flex: 1; min-width: 300px;">
            <input type="text" name="search" class="form-control" placeholder="Cari nama santri, NIS, atau kitab..." value="<?= htmlspecialchars($search) ?>" style="flex: 1; font-size: 0.85rem; padding: 0.6rem 1rem;">
            
            <select name="filter_semester" class="form-control" style="width: 160px; font-size: 0.85rem; padding: 0.6rem;">
                <option value="">Semua Semester</option>
                <option value="Ganjil" <?= $filter_semester == 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                <option value="Genap" <?= $filter_semester == 'Genap' ? 'selected' : '' ?>>Genap</option>
            </select>
            
            <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1.5rem; font-size: 0.85rem;">Cari</button>
            <?php if(!empty($search) || !empty($filter_semester)): ?>
                <a href="input_nilai.php" class="btn btn-outline" style="padding: 0.6rem 1.5rem; font-size: 0.85rem; text-decoration: none; display: inline-flex; align-items: center;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Data Table -->
    <div style="overflow-x: auto; background: white; border: 1px solid #eef2f5; border-radius: 15px;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8f9fa; border-bottom: 2px solid #eef2f5;">
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; width: 80px;">NIS</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700;">Nama Santri</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; width: 100px;">Kelas</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700;">Kitab</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; width: 100px;">Semester</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; width: 120px;">Penilai</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; width: 120px;">Tahun Ajaran</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; text-align: center; width: 80px;">Nilai</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700;">Keterangan</th>
                    <th style="padding: 1.2rem; font-size: 0.8rem; text-transform: uppercase; color: #718096; font-weight: 700; text-align: center; width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if(mysqli_num_rows($q_nilai) == 0){
                    echo "<tr><td colspan='9' style='padding: 4rem; text-align:center; color: #a0aec0;'>🕌 Belum ada data nilai yang diinput atau tidak ditemukan hasil pencarian.</td></tr>";
                } else {
                    while($row = mysqli_fetch_assoc($q_nilai)){
                ?>
                <tr style="border-bottom: 1px solid #f7fafc; transition: 0.2s;" onmouseover="this.style.background='#f7fafc'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 1.2rem; font-size: 0.85rem; font-weight: 600; color: #718096;"><?= htmlspecialchars($row['nis']) ?></td>
                    <td style="padding: 1.2rem; font-size: 0.9rem; font-weight: 700; color: #2d3748;"><?= htmlspecialchars($row['nama_santri']) ?></td>
                    <td style="padding: 1.2rem; font-size: 0.85rem;"><span style="background:#edf2f7; padding: 4px 8px; border-radius: 6px; font-weight:700; color:#4a5568;"><?= htmlspecialchars($row['kelas']) ?></span></td>
                    <td style="padding: 1.2rem; font-size: 0.9rem; font-weight: 600; color: #3c6356;"><?= htmlspecialchars($row['nama_kitab']) ?></td>
                    <td style="padding: 1.2rem; font-size: 0.85rem; font-weight: 600;"><?= htmlspecialchars($row['semester']) ?></td>
                    <td style="padding: 1.2rem; font-size: 0.85rem; font-weight: 700; color: #2b6cb0;"><?= htmlspecialchars($row['nama_ustadz'] ?? 'Sistem') ?></td>
                    <td style="padding: 1.2rem; font-size: 0.85rem; color: #718096;"><?= htmlspecialchars($row['tahun_ajaran']) ?></td>
                    <td style="padding: 1.2rem; text-align: center;">
                        <div style="font-weight:800; color:#1b4b39; font-size:1.1rem;"><?= htmlspecialchars($row['nilai_akhir'] ?? 0) ?></div>
                        <div style="font-size:0.75rem; font-weight:700; color:#c62828;">Grade: <?= htmlspecialchars($row['grade'] ?? '-') ?></div>
                    </td>
                    <td style="padding: 1.2rem; font-size: 0.85rem; color: #718096;"><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
                    <td style="padding: 1.2rem; text-align: center;">
                        <button onclick='openModal("edit", <?= json_encode($row) ?>)' class="btn btn-outline" style="padding: 0.3rem 0.8rem; font-size: 0.75rem; font-weight: 700; margin-right: 0.3rem; border-radius: 6px;">Edit</button>
                        <a href="?delete=<?= $row['id_nilai'] ?>" onclick="return confirm('Hapus nilai santri ini?')" class="btn btn-primary" style="background: #e53e3e; border: none; padding: 0.3rem 0.8rem; font-size: 0.75rem; font-weight: 700; border-radius: 6px;">Hapus</a>
                    </td>
                </tr>
                <?php } } ?>
            </tbody>
        </table>
    </div>

</div>

<!-- Modal Form Add/Edit Nilai -->
<div id="nilaiModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div class="modal-box" style="background: white; padding: 2.5rem; border-radius: 20px; width: 500px; max-width: 90%; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
        <div class="flex justify-between items-center mb-6">
            <h3 id="modalTitle" style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #1b4b39;">Tambah Nilai Santri</h3>
            <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #a0aec0;">&times;</button>
        </div>
        
        <form method="POST">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id_nilai" id="formIdNilai" value="">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.2rem;">
                <div>
                    <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Pilih Kelas</label>
                    <select id="formFilterKelas" class="form-control" style="font-size:0.85rem; padding:0.6rem;">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach($santri_by_kelas as $kelas => $santris): ?>
                            <option value="<?= htmlspecialchars($kelas) ?>"><?= htmlspecialchars($kelas) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Pilih Santri *</label>
                    <select name="nis" id="formNIS" class="form-control" required style="font-size:0.85rem; padding:0.6rem;">
                        <option value="">-- Pilih Santri --</option>
                        <?php foreach($santri_by_kelas as $kelas => $santris): ?>
                            <?php foreach($santris as $s): ?>
                                <option value="<?= $s['nis'] ?>" data-kelas="<?= htmlspecialchars($kelas) ?>"><?= htmlspecialchars($s['nama_santri']) ?> (NIS: <?= $s['nis'] ?>)</option>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div style="margin-bottom: 1.2rem;">
                <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Mata Pelajaran (Kitab) *</label>
                <select name="nama_kitab" id="formKitab" class="form-control" required style="font-size:0.85rem; padding:0.6rem;">
                    <option value="">-- Pilih Kitab --</option>
                    <?php foreach($kitab_list as $kitab): ?>
                        <option value="<?= htmlspecialchars($kitab) ?>"><?= htmlspecialchars($kitab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.2rem;">
                <div>
                    <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Semester *</label>
                    <select name="semester" id="formSemester" class="form-control" required style="font-size:0.85rem; padding:0.6rem;">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Tahun Ajaran *</label>
                    <input type="text" name="tahun_ajaran" id="formTahunAjaran" class="form-control" required placeholder="Contoh: 2026 Genap" style="font-size:0.85rem; padding:0.6rem;">
                </div>
            </div>


            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.2rem;">
                <div>
                    <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Nilai UTS (50%) *</label>
                    <input type="number" step="0.01" max="100" name="nilai_uts" id="formNilaiUTS" class="form-control calc-nilai" required value="0" style="font-size:0.85rem; padding:0.6rem;">
                </div>
                <div>
                    <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Nilai UAS (50%) *</label>
                    <input type="number" step="0.01" max="100" name="nilai_uas" id="formNilaiUAS" class="form-control calc-nilai" required value="0" style="font-size:0.85rem; padding:0.6rem;">
                </div>
            </div>

            <div style="margin-bottom: 1.2rem; background:#f0f7f4; padding:1rem; border-radius:10px; border-left:4px solid #3c6356;">
                <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Nilai Akhir & Grade (Otomatis)</label>
                <div style="font-size:1.5rem; font-weight:800; color:#1b4b39;" id="displayNilaiAkhir">0.00 <span style="font-size:1rem; color:#718096; margin-left:10px;">(Grade: E)</span></div>
            </div>

            <div style="margin-bottom: 2rem;">
                <label style="display:block; font-size:0.8rem; font-weight:700; color:#4a5568; margin-bottom:6px;">Keterangan</label>
                <textarea name="keterangan" id="formKeterangan" class="form-control" rows="2" placeholder="Contoh: Sangat Baik, Cukup Baik" style="font-size:0.85rem; padding:0.6rem;"></textarea>
            </div>

            <button type="submit" name="save_nilai" class="btn btn-primary" style="width: 100%; font-weight: bold; background: #3c6356; border: none; padding: 0.8rem; border-radius: 10px;">Simpan Nilai</button>
        </form>
    </div>
</div>

<script>
function openModal(type, data = null) {
    document.getElementById('nilaiModal').style.display = 'flex';
    document.getElementById('formFilterKelas').value = ''; // Reset filter kelas
    filterSantriByKelas(); // Terapkan reset filter

    if(type === 'edit') {
        document.getElementById('modalTitle').textContent = 'Edit Nilai Santri';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('formIdNilai').value = data.id_nilai;
        document.getElementById('formNIS').value = data.nis;
        document.getElementById('formKitab').value = data.nama_kitab;
        document.getElementById('formSemester').value = data.semester;
        document.getElementById('formTahunAjaran').value = data.tahun_ajaran;
        document.getElementById('formNilaiUTS').value = data.nilai_uts || 0;
        document.getElementById('formNilaiUAS').value = data.nilai_uas || 0;
        document.getElementById('formKeterangan').value = data.keterangan || '';
    } else {
        document.getElementById('modalTitle').textContent = 'Tambah Nilai Baru';
        document.getElementById('formAction').value = 'add';
        document.getElementById('formIdNilai').value = '';
        document.getElementById('formNIS').value = '';
        document.getElementById('formKitab').value = '';
        document.getElementById('formSemester').value = 'Ganjil';
        document.getElementById('formTahunAjaran').value = new Date().getFullYear() + ' ' + (new Date().getMonth() > 5 ? 'Ganjil' : 'Genap');
        document.getElementById('formNilaiUTS').value = 0;
        document.getElementById('formNilaiUAS').value = 0;
        document.getElementById('formKeterangan').value = '';
    }
    kalkulasiNilai();
}

function kalkulasiNilai() {
    let uts = parseFloat(document.getElementById('formNilaiUTS').value) || 0;
    let uas = parseFloat(document.getElementById('formNilaiUAS').value) || 0;
    
    let akhir = (uts + uas) / 2;
    let grade = 'E';
    if(akhir >= 85) grade = 'A';
    else if(akhir >= 80) grade = 'A-';
    else if(akhir >= 75) grade = 'B+';
    else if(akhir >= 70) grade = 'B';
    else if(akhir >= 65) grade = 'B-';
    else if(akhir >= 60) grade = 'C+';
    else if(akhir >= 55) grade = 'C';
    else if(akhir >= 50) grade = 'C-';
    else if(akhir >= 40) grade = 'D';
    
    document.getElementById('displayNilaiAkhir').innerHTML = akhir.toFixed(2) + ' <span style="font-size:1rem; color:#718096; margin-left:10px;">(Grade: ' + grade + ')</span>';
}

document.querySelectorAll('.calc-nilai').forEach(el => {
    el.addEventListener('input', kalkulasiNilai);
});

function closeModal() {
    document.getElementById('nilaiModal').style.display = 'none';
}

function filterSantriByKelas() {
    let kelas = document.getElementById('formFilterKelas').value;
    let nisSelect = document.getElementById('formNIS');
    for (let i = 0; i < nisSelect.options.length; i++) {
        let opt = nisSelect.options[i];
        if (opt.value === "") continue;
        if (kelas === "" || opt.getAttribute('data-kelas') === kelas) {
            opt.hidden = false;
        } else {
            opt.hidden = true;
        }
    }
    nisSelect.value = "";
}

document.getElementById('formFilterKelas').addEventListener('change', filterSantriByKelas);
</script>

<?php include '../includes/footer.php'; ?>
