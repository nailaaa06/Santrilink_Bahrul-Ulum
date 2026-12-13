<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}
include '../config/koneksi.php';

$pesan = '';

// Proses Tambah Akun
if (isset($_POST['tambah'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $role     = mysqli_real_escape_string($conn, $_POST['role']);

    $cek = mysqli_query($conn, "SELECT username FROM tb_akun WHERE username='$username'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "<div class='alert alert-danger'>Username sudah digunakan!</div>";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        if (mysqli_query($conn, "INSERT INTO tb_akun (username, password, password_plain, role) VALUES ('$username', '$hashed_password', '$password', '$role')")) {
            if ($role == 'santri') {
                $cek_santri = mysqli_query($conn, "SELECT nis FROM tb_santri WHERE nis='$username'");
                if (mysqli_num_rows($cek_santri) == 0) {
                    mysqli_query($conn, "INSERT INTO tb_santri (nis, nama_santri, password) VALUES ('$username', '$username', '$hashed_password')");
                }
            } elseif ($role == 'ustadz') {
                $cek_ustadz = mysqli_query($conn, "SELECT nip FROM tb_ustadz WHERE nip='$username'");
                if (mysqli_num_rows($cek_ustadz) == 0) {
                    mysqli_query($conn, "INSERT INTO tb_ustadz (nip, nama_ustadz, password) VALUES ('$username', '$username', '$hashed_password')");
                }
            }
            $pesan = "<div class='alert alert-success'>✅ Akun berhasil ditambahkan dan profil otomatis dibuat.</div>";
        }
    }
}

// Proses Edit Akun
if (isset($_POST['update_akun'])) {
    $id_akun      = (int)$_POST['id_akun'];
    $old_username = mysqli_real_escape_string($conn, $_POST['old_username'] ?? '');
    $new_username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $new_role     = mysqli_real_escape_string($conn, $_POST['role']);
    $new_password = $_POST['password'] ?? '';

    if (empty($new_username)) {
        $pesan = "<div class='alert alert-danger'>Username tidak boleh kosong!</div>";
    } else {
        $cek_dup = mysqli_query($conn, "SELECT id_akun FROM tb_akun WHERE username='$new_username' AND id_akun != $id_akun");
        if (mysqli_num_rows($cek_dup) > 0) {
            $pesan = "<div class='alert alert-danger'>Username '$new_username' sudah digunakan akun lain!</div>";
        } else {
            $sql_pwd = "";
            $hashed = null;
            if ($new_password !== '') {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $plain_esc = mysqli_real_escape_string($conn, $new_password);
                $sql_pwd = ", password='$hashed', password_plain='$plain_esc'";
            }

            if (mysqli_query($conn, "UPDATE tb_akun SET username='$new_username', role='$new_role' $sql_pwd WHERE id_akun=$id_akun")) {
                // Sinkron ke tb_santri / tb_ustadz jika password atau username berubah
                if ($new_role === 'santri') {
                    if ($old_username !== $new_username) {
                        @mysqli_query($conn, "UPDATE tb_santri SET nis='$new_username' WHERE nis='$old_username'");
                    }
                    if ($hashed) {
                        @mysqli_query($conn, "UPDATE tb_santri SET password='$hashed' WHERE nis='$new_username'");
                    }
                } elseif ($new_role === 'ustadz') {
                    if ($old_username !== $new_username) {
                        @mysqli_query($conn, "UPDATE tb_ustadz SET nip='$new_username' WHERE nip='$old_username'");
                    }
                    if ($hashed) {
                        @mysqli_query($conn, "UPDATE tb_ustadz SET password='$hashed' WHERE nip='$new_username'");
                    }
                }

                // Jika akun yang sedang login diedit sendiri, perbarui session username
                if (($_SESSION['username'] ?? '') === $old_username) {
                    $_SESSION['username'] = $new_username;
                }
                $pesan = "<div class='alert alert-success'>✅ Data akun berhasil diperbarui!</div>";
            } else {
                $pesan = "<div class='alert alert-danger'>❌ Gagal memperbarui akun: " . mysqli_error($conn) . "</div>";
            }
        }
    }
}

// Proses Hapus
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $cek_admin = mysqli_query($conn, "SELECT username, role FROM tb_akun WHERE id_akun=$id");
    $data_admin = mysqli_fetch_assoc($cek_admin);
    if ($data_admin && $data_admin['username'] == $_SESSION['username']) {
        $pesan = "<div class='alert alert-danger'>Anda tidak dapat menghapus akun Anda sendiri!</div>";
    } else {
        mysqli_query($conn, "DELETE FROM tb_akun WHERE id_akun=$id");
        $pesan = "<div class='alert alert-success'>Akun berhasil dihapus.</div>";
    }
}

// Fetch accounts
$q_akun = mysqli_query($conn, "SELECT * FROM tb_akun ORDER BY role, username ASC");

include 'header.php';
?>

<div class="breadcrumb">
    <a href="beranda.php">Beranda</a> / <span>Kelola Akun Login</span>
</div>

<?= $pesan ?>

<div class="card mb-6">
    <div class="flex justify-between items-center mb-4 flex-wrap gap-4">
        <h3 style="margin:0;">Manajemen Akses Login</h3>
        <button onclick="document.getElementById('modalTambah').style.display='flex'" class="btn btn-primary">+ Buat Akun Manual</button>
    </div>
    
    <div class="alert alert-warning">
        <strong>Penting:</strong> Klik ikon mata (👁️) pada kolom password untuk melihat sandi akun, atau klik <b>Edit</b> untuk mengubah username, role, maupun sandi akun.
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8f9fa; border-bottom: 2px solid #eee; text-align: left;">
                    <th style="padding: 1rem;">ID</th>
                    <th style="padding: 1rem;">Username / NIS / NIP</th>
                    <th style="padding: 1rem;">Role / Hak Akses</th>
                    <th style="padding: 1rem;">Password</th>
                    <th style="padding: 1rem;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($a = mysqli_fetch_assoc($q_akun)):
                    $plain_pwd = $a['password_plain'] ?? '';
                ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 1rem;"><?= $a['id_akun'] ?></td>
                    <td style="padding: 1rem; font-weight: 600;"><?= htmlspecialchars($a['username']) ?></td>
                    <td style="padding: 1rem;">
                        <?php 
                        if ($a['role'] == 'admin') echo '<span style="background:#ffebee;color:#c62828;padding:4px 8px;border-radius:6px;font-size:0.75rem;font-weight:700;">Admin</span>';
                        elseif ($a['role'] == 'ustadz') echo '<span style="background:#e3f2fd;color:#1565c0;padding:4px 8px;border-radius:6px;font-size:0.75rem;font-weight:700;">Ustadz</span>';
                        else echo '<span style="background:#e8f5e9;color:#2e7d32;padding:4px 8px;border-radius:6px;font-size:0.75rem;font-weight:700;">Santri</span>';
                        ?>
                    </td>
                    <td style="padding: 1rem;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <code id="pwd-mask-<?= $a['id_akun'] ?>" data-shown="0" data-plain="<?= htmlspecialchars($plain_pwd !== '' ? $plain_pwd : '(Terenkripsi - klik Edit untuk atur)', ENT_QUOTES) ?>" style="background:#f5f5f5;padding:4px 10px;border-radius:6px;color:#555;font-size:0.85rem;">********</code>
                            <button type="button" id="eye-btn-<?= $a['id_akun'] ?>" onclick="togglePasswordView(<?= $a['id_akun'] ?>)" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.85rem; border: 1px solid #cbd5e1; background: #fff; cursor: pointer; border-radius: 6px;" title="Lihat / Sembunyikan Sandi">👁️</button>
                        </div>
                    </td>
                    <td style="padding: 1rem; display: flex; gap: 0.5rem; align-items: center;">
                        <button type="button" onclick="openEditAkun(<?= $a['id_akun'] ?>, '<?= htmlspecialchars(addslashes($a['username'])) ?>', '<?= htmlspecialchars($a['role']) ?>', '<?= htmlspecialchars(addslashes($plain_pwd)) ?>')" class="btn btn-outline" style="padding: 5px 12px; font-size: 0.8rem; border-color: #3c6356; color: #3c6356;">Edit</button>
                        <?php if ($a['username'] != $_SESSION['username']): ?>
                            <a href="kelola_akun.php?hapus=<?= $a['id_akun'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus akun ini? Data yang dihapus tidak dapat dikembalikan.')" class="btn btn-primary" style="background: #d32f2f; padding: 5px 12px; font-size:0.8rem; border: none;">Hapus</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah -->
<div id="modalTambah" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 420px; max-width: 92%; background: white;">
        <div class="flex justify-between items-center mb-4">
            <h3 style="margin:0;">Tambah Akun Manual</h3>
            <button onclick="document.getElementById('modalTambah').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Username (Bisa pakai NIS/NIP/Nama)</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <div style="display: flex; gap: 6px;">
                    <input type="password" name="password" id="addPwdInput" class="form-control" required style="flex:1;">
                    <button type="button" onclick="toggleInputEye('addPwdInput', this)" class="btn btn-outline" style="padding: 0 10px;">👁️</button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Hak Akses (Role)</label>
                <select name="role" class="form-control" required>
                    <option value="admin">Admin</option>
                    <option value="ustadz">Ustadz</option>
                    <option value="santri">Santri</option>
                </select>
            </div>
            <button type="submit" name="tambah" class="btn btn-primary w-full" style="justify-content:center;">Simpan Akun</button>
        </form>
    </div>
</div>

<!-- Modal Edit Akun -->
<div id="modalEditAkun" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="card modal-box" style="width: 420px; max-width: 92%; background: white;">
        <div class="flex justify-between items-center mb-4">
            <h3 style="margin:0;">Edit Akun Pengguna</h3>
            <button onclick="document.getElementById('modalEditAkun').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="id_akun" id="editAkunId">
            <input type="hidden" name="old_username" id="editOldUsername">
            <div class="form-group">
                <label class="form-label">Username / NIS / NIP</label>
                <input type="text" name="username" id="editAkunUsername" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Hak Akses (Role)</label>
                <select name="role" id="editAkunRole" class="form-control" required>
                    <option value="admin">Admin</option>
                    <option value="ustadz">Ustadz</option>
                    <option value="santri">Santri</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Password Baru <small style="color:#64748b;">(Kosongkan jika tidak ingin mengubah)</small></label>
                <div style="display: flex; gap: 6px;">
                    <input type="password" name="password" id="editAkunPassword" class="form-control" placeholder="Masukkan sandi baru" style="flex:1;">
                    <button type="button" onclick="toggleInputEye('editAkunPassword', this)" class="btn btn-outline" style="padding: 0 10px;">👁️</button>
                </div>
            </div>
            <button type="submit" name="update_akun" class="btn btn-primary w-full" style="justify-content:center;">Simpan Perubahan</button>
        </form>
    </div>
</div>

<script>
function togglePasswordView(id) {
    const mask = document.getElementById('pwd-mask-' + id);
    const btn  = document.getElementById('eye-btn-' + id);
    if (mask.getAttribute('data-shown') === '0') {
        mask.textContent = mask.getAttribute('data-plain');
        mask.style.color = '#1b4b39';
        mask.style.fontWeight = '700';
        mask.setAttribute('data-shown', '1');
        btn.textContent = '🙈';
        btn.title = 'Sembunyikan Sandi';
    } else {
        mask.textContent = '********';
        mask.style.color = '#555';
        mask.style.fontWeight = '400';
        mask.setAttribute('data-shown', '0');
        btn.textContent = '👁️';
        btn.title = 'Lihat Sandi';
    }
}

function toggleInputEye(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (inp.type === 'password') {
        inp.type = 'text';
        btn.textContent = '🙈';
    } else {
        inp.type = 'password';
        btn.textContent = '👁️';
    }
}

function openEditAkun(id, username, role, plainPwd) {
    document.getElementById('editAkunId').value = id;
    document.getElementById('editOldUsername').value = username;
    document.getElementById('editAkunUsername').value = username;
    document.getElementById('editAkunRole').value = role;
    const pwdInp = document.getElementById('editAkunPassword');
    pwdInp.value = plainPwd || '';
    pwdInp.type = 'password';
    document.getElementById('modalEditAkun').style.display = 'flex';
}
</script>

<?php include '../includes/footer.php'; ?>
