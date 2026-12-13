<?php
/**
 * Notification Helper - SantriLink
 * Mengirim, menyaring (auto-hilang jika sudah dilaksanakan), dan menandai dibaca
 * untuk Admin, Ustadz, dan Santri.
 */

if (!function_exists('notif_send')) {
    function notif_send($conn, $target_role, $target_id, $judul, $pesan, $link = 'beranda.php', $ref_type = null, $ref_id = null, $ref_date = null) {
        if (!$conn) return false;
        $role_esc  = mysqli_real_escape_string($conn, $target_role);
        $tid_esc   = mysqli_real_escape_string($conn, $target_id);
        $nis_val   = ($target_role === 'santri') ? $tid_esc : '';
        $judul_esc = mysqli_real_escape_string($conn, $judul);
        $pesan_esc = mysqli_real_escape_string($conn, $pesan);
        $link_esc  = mysqli_real_escape_string($conn, $link);
        $rtype_sql = $ref_type ? "'" . mysqli_real_escape_string($conn, $ref_type) . "'" : "NULL";
        $rid_sql   = $ref_id !== null ? "'" . mysqli_real_escape_string($conn, (string)$ref_id) . "'" : "NULL";
        $rdate_sql = $ref_date ? "'" . mysqli_real_escape_string($conn, $ref_date) . "'" : "NULL";

        $sql = "INSERT INTO tb_notifikasi (nis, target_role, target_id, judul, pesan, is_read, link, ref_type, ref_id, ref_date)
                VALUES ('$nis_val', '$role_esc', '$tid_esc', '$judul_esc', '$pesan_esc', 0, '$link_esc', $rtype_sql, $rid_sql, $rdate_sql)";
        return @mysqli_query($conn, $sql);
    }
}

if (!function_exists('notif_send_kelas_santri')) {
    function notif_send_kelas_santri($conn, $target_kelas, $judul, $pesan, $link = 'beranda.php', $ref_type = null, $ref_id = null, $ref_date = null) {
        if (!$conn) return;
        if ($target_kelas === 'Semua' || $target_kelas === 'Semua Kelas' || empty($target_kelas)) {
            $q = mysqli_query($conn, "SELECT nis FROM tb_santri");
        } else {
            $k_esc = mysqli_real_escape_string($conn, $target_kelas);
            $q = mysqli_query($conn, "SELECT nis FROM tb_santri WHERE kelas = '$k_esc'");
        }
        if ($q) {
            while ($r = mysqli_fetch_assoc($q)) {
                notif_send($conn, 'santri', $r['nis'], $judul, $pesan, $link, $ref_type, $ref_id, $ref_date);
            }
        }
    }
}

if (!function_exists('notif_send_all_ustadz')) {
    function notif_send_all_ustadz($conn, $judul, $pesan, $link = 'beranda.php', $ref_type = null, $ref_id = null, $ref_date = null) {
        if (!$conn) return;
        $q = mysqli_query($conn, "SELECT nip FROM tb_ustadz");
        if ($q) {
            while ($r = mysqli_fetch_assoc($q)) {
                notif_send($conn, 'ustadz', $r['nip'], $judul, $pesan, $link, $ref_type, $ref_id, $ref_date);
            }
        }
    }
}

if (!function_exists('notif_cleanup_executed')) {
    /**
     * Menghapus/menghilangkan notifikasi yang kegiatannya / tugasnya sudah dilaksanakan:
     * 1. Kalender yang statusnya selesai/completed atau tanggalnya sudah lewat.
     * 2. Pembayaran admin yang sudah diverifikasi / tidak lagi 'Menunggu Verifikasi'.
     * 3. Tagihan santri yang sudah Lunas.
     */
    function notif_cleanup_executed($conn) {
        if (!$conn) return;
        $today = date('Y-m-d');

        // 1. Hapus notif acara kalender yang sudah lewat atau selesai/completed atau acaranya dihapus
        @mysqli_query($conn, "
            DELETE n FROM tb_notifikasi n
            LEFT JOIN tb_kalender k ON n.ref_id = CAST(k.id_acara AS CHAR)
            WHERE n.ref_type IN ('kalender', 'kegiatan')
              AND (
                  k.id_acara IS NULL
                  OR k.status_acara IN ('selesai', 'completed')
                  OR k.tanggal < '$today'
              )
        ");

        // 2. Hapus notif pengajuan bayar admin jika tagihan tidak lagi 'Menunggu Verifikasi'
        @mysqli_query($conn, "
            DELETE n FROM tb_notifikasi n
            LEFT JOIN tb_tagihan t ON n.ref_id = CAST(t.id_tagihan AS CHAR)
            WHERE n.ref_type = 'bayar'
              AND (t.id_tagihan IS NULL OR t.status_bayar != 'Menunggu Verifikasi')
        ");

        // 3. Hapus notif tagihan belum bayar jika tagihan sudah Lunas
        @mysqli_query($conn, "
            DELETE n FROM tb_notifikasi n
            LEFT JOIN tb_tagihan t ON n.ref_id = CAST(t.id_tagihan AS CHAR)
            WHERE n.ref_type = 'tagihan'
              AND (t.id_tagihan IS NULL OR t.status_bayar = 'Lunas')
        ");
    }
}

if (!function_exists('notif_fetch_for_user')) {
    /**
     * Mengambil daftar notifikasi aktif & jumlah belum dibaca untuk header.
     */
    function notif_fetch_for_user($conn, $role, $user_id) {
        notif_cleanup_executed($conn);

        $role_esc = mysqli_real_escape_string($conn, $role);
        $uid_esc  = mysqli_real_escape_string($conn, $user_id);

        if ($role === 'santri') {
            $cond = "((target_role = 'santri' AND (target_id = '$uid_esc' OR nis = '$uid_esc')) OR (target_role IS NULL AND nis = '$uid_esc'))";
        } elseif ($role === 'ustadz') {
            $cond = "(target_role = 'ustadz' AND target_id = '$uid_esc')";
        } else {
            $cond = "(target_role = 'admin')";
        }

        $unread_row = mysqli_fetch_assoc(@mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tb_notifikasi WHERE $cond AND is_read = 0"));
        $unread_count = intval($unread_row['cnt'] ?? 0);

        $items = [];
        $q = @mysqli_query($conn, "SELECT * FROM tb_notifikasi WHERE $cond ORDER BY is_read ASC, created_at DESC, id_notifikasi DESC LIMIT 8");
        if ($q) {
            while ($row = mysqli_fetch_assoc($q)) {
                $items[] = [
                    'id'      => $row['id_notifikasi'],
                    'title'   => $row['judul'],
                    'desc'    => $row['pesan'],
                    'link'    => !empty($row['link']) ? $row['link'] : 'beranda.php',
                    'is_read' => intval($row['is_read']),
                    'time'    => date('d M H:i', strtotime($row['created_at'])),
                ];
            }
        }

        return ['unread_count' => $unread_count, 'items' => $items];
    }
}
?>
