<?php
// File: admin/hapus_penyewa.php

session_start();
include '../includes/koneksi.php';

// 1. Cek Level Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

// 2. TANGKAP ID (Bisa 'id' atau 'id_penyewa' agar fleksibel)
$id_penyewa = null;
if (isset($_GET['id_penyewa'])) {
    $id_penyewa = mysqli_real_escape_string($koneksi, $_GET['id_penyewa']);
} elseif (isset($_GET['id'])) {
    $id_penyewa = mysqli_real_escape_string($koneksi, $_GET['id']);
}

// 3. TANGKAP ASAL HALAMAN (Untuk Redirect)
$from_kamar = isset($_GET['from_kamar']) ? mysqli_real_escape_string($koneksi, $_GET['from_kamar']) : null;

if ($id_penyewa) {
    // --- METODE PAKSA HAPUS (NUCLEAR OPTION) ---
    // Cara ini mematikan pengecekan Foreign Key sementara agar penghapusan tidak diblokir.
    
    mysqli_begin_transaction($koneksi);

    try {
        // A. Matikan Pengecekan Kunci Asing
        mysqli_query($koneksi, "SET FOREIGN_KEY_CHECKS=0");

        // B. Update Kamar (Kosongkan status kamar yang ditempati penyewa ini)
        // Kita set NULL pada id_penyewa di tabel kamar
        $sql_kamar = "UPDATE kamar SET status = 'Kosong', id_penyewa = NULL WHERE id_penyewa = '$id_penyewa'";
        if (!mysqli_query($koneksi, $sql_kamar)) {
            throw new Exception("Gagal update kamar: " . mysqli_error($koneksi));
        }

        // C. Hapus Riwayat Pembayaran (Bersihkan data anak)
        $sql_bayar = "DELETE FROM pembayaran WHERE id_penyewa = '$id_penyewa'";
        if (!mysqli_query($koneksi, $sql_bayar)) {
            throw new Exception("Gagal hapus pembayaran: " . mysqli_error($koneksi));
        }

        // D. Hapus Akun User Login (Jika ada)
        // Ambil ID User dulu sebelum penyewa dihapus
        $cek_user = mysqli_query($koneksi, "SELECT id_user FROM penyewa WHERE id_penyewa = '$id_penyewa'");
        if ($row = mysqli_fetch_assoc($cek_user)) {
            $id_user_terkait = $row['id_user'];
            if ($id_user_terkait) {
                // Hapus data di tabel user
                mysqli_query($koneksi, "DELETE FROM user WHERE id_user = '$id_user_terkait'");
            }
        }

        // E. HAPUS PENYEWA (Target Utama)
        $sql_penyewa = "DELETE FROM penyewa WHERE id_penyewa = '$id_penyewa'";
        if (!mysqli_query($koneksi, $sql_penyewa)) {
            throw new Exception("Gagal hapus penyewa: " . mysqli_error($koneksi));
        }

        // F. Nyalakan Kembali Pengecekan Kunci Asing
        mysqli_query($koneksi, "SET FOREIGN_KEY_CHECKS=1");

        // Simpan Perubahan
        mysqli_commit($koneksi);
        $_SESSION['alert_success'] = "Data penyewa, pembayaran, dan akun user berhasil dihapus TOTAL.";

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        // Pastikan FK check nyala lagi meski error
        mysqli_query($koneksi, "SET FOREIGN_KEY_CHECKS=1");
        $_SESSION['alert_error'] = "Gagal Menghapus: " . $e->getMessage();
    }
} else {
    $_SESSION['alert_error'] = "ID Penyewa tidak ditemukan.";
}

// --- LOGIKA REDIRECT PINTAR ---
// Jika ada parameter from_kamar (dari halaman kelola_penyewa_per_kamar.php), kembalikan kesana
if (!empty($from_kamar)) {
    header("Location: kelola_penyewa_per_kamar.php?id_kamar=" . $from_kamar);
} else {
    // Jika tidak ada info, kembalikan ke dashboard default
    header("Location: dashboard.php"); 
}
exit();
?>