<?php
// File: admin/hapus_kamar.php
// FUNGSI BARU: HANYA MENGOSONGKAN KAMAR (RESET), TIDAK MENGHAPUS DATA KAMARNYA.

session_start();
include '../includes/koneksi.php';

// Cek Level Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

if (isset($_GET['id_kamar'])) {
    $id_kamar = mysqli_real_escape_string($koneksi, $_GET['id_kamar']);

    mysqli_begin_transaction($koneksi);

    try {
        // 1. Matikan Foreign Key Checks (Agar tidak error constraint)
        mysqli_query($koneksi, "SET FOREIGN_KEY_CHECKS=0");

        // 2. PUTUSKAN HUBUNGAN KAMAR DENGAN PENYEWA (Update Kamar jadi Kosong dulu)
        // Kita set id_penyewa = NULL dan status = 'Kosong'
        $sql_reset_kamar = "UPDATE kamar SET status = 'Kosong', id_penyewa = NULL WHERE id_kamar = '$id_kamar'";
        if (!mysqli_query($koneksi, $sql_reset_kamar)) {
            throw new Exception("Gagal mereset status kamar.");
        }

        // 3. CARI SEMUA PENYEWA DI KAMAR INI
        // Kita akan menghapus data mereka (User, Pembayaran, Profil Penyewa)
        $query_penyewa = mysqli_query($koneksi, "SELECT id_penyewa, id_user FROM penyewa WHERE id_kamar = '$id_kamar'");
        
        while ($p = mysqli_fetch_assoc($query_penyewa)) {
            $id_penyewa_hapus = $p['id_penyewa'];
            $id_user_hapus = $p['id_user'];

            // A. Hapus Data Pembayaran
            mysqli_query($koneksi, "DELETE FROM pembayaran WHERE id_penyewa = '$id_penyewa_hapus'");

            // B. Hapus Data User Login (Jika ada)
            if (!empty($id_user_hapus)) {
                mysqli_query($koneksi, "DELETE FROM user WHERE id_user = '$id_user_hapus'");
            }

            // C. Hapus Data Penyewa
            mysqli_query($koneksi, "DELETE FROM penyewa WHERE id_penyewa = '$id_penyewa_hapus'");
        }

        // 4. Nyalakan Lagi Foreign Key Checks
        mysqli_query($koneksi, "SET FOREIGN_KEY_CHECKS=1");

        mysqli_commit($koneksi);
        $_SESSION['alert_success'] = "Kamar berhasil DIKOSONGKAN. Semua data penyewa di dalamnya telah dihapus.";

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        mysqli_query($koneksi, "SET FOREIGN_KEY_CHECKS=1");
        $_SESSION['alert_error'] = "Gagal mengosongkan kamar: " . $e->getMessage();
    }
} else {
    $_SESSION['alert_error'] = "ID Kamar tidak ditemukan.";
}

// Kembali ke Dashboard
header("Location: dashboard.php");
exit();
?>