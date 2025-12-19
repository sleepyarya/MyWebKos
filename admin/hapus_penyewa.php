<?php
// File: admin/hapus_penyewa.php

session_start();
include '../includes/koneksi.php';

// Cek otorisasi Admin (level = '1')
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php"); 
    exit();
}

if (isset($_GET['id_penyewa'])) {
    $id_penyewa = mysqli_real_escape_string($koneksi, $_GET['id_penyewa']);
    $from_kamar = isset($_GET['from_kamar']) ? mysqli_real_escape_string($koneksi, $_GET['from_kamar']) : null;

    // Ambil kamar asal sebelum delete
    $sql_get_kamar = "SELECT id_kamar FROM penyewa WHERE id_penyewa = '$id_penyewa' LIMIT 1";
    $res_kamar = mysqli_query($koneksi, $sql_get_kamar);
    $kamar_asal = null;
    if ($res_kamar && mysqli_num_rows($res_kamar) > 0) {
        $kamar_asal = mysqli_fetch_assoc($res_kamar)['id_kamar'];
    }

    $sql_delete = "DELETE FROM penyewa WHERE id_penyewa = '$id_penyewa'";
    
    if (mysqli_query($koneksi, $sql_delete)) {
        // Perbarui pointer kamar.id_penyewa jika mengacu ke penyewa yang dihapus
        if ($kamar_asal) {
            $sql_pengganti = "
                SELECT id_penyewa 
                FROM penyewa 
                WHERE id_kamar = '$kamar_asal' 
                ORDER BY id_penyewa ASC 
                LIMIT 1
            ";
            $res_pengganti = mysqli_query($koneksi, $sql_pengganti);
            if ($res_pengganti && mysqli_num_rows($res_pengganti) > 0) {
                $pengganti = mysqli_fetch_assoc($res_pengganti)['id_penyewa'];
                mysqli_query($koneksi, "UPDATE kamar SET id_penyewa = '$pengganti' WHERE id_kamar = '$kamar_asal'");
            } else {
                mysqli_query($koneksi, "UPDATE kamar SET id_penyewa = NULL WHERE id_kamar = '$kamar_asal'");
            }
        }

        $_SESSION['alert_success'] = "Data penyewa berhasil dihapus!";
    } else {
        $_SESSION['alert_success'] = "Gagal menghapus data: " . mysqli_error($koneksi);
    }
    
    // Jika dari_kamar ada, redirect ke edit_penyewa dengan id_kamar
    if ($from_kamar) {
        header("Location: edit_penyewa.php?id_kamar=" . $from_kamar);
    } else {
        header("Location: dashboard.php");
    }
    exit();
} else {
    $_SESSION['alert_success'] = "ID penyewa tidak ditemukan!";
    header("Location: dashboard.php");
    exit();
}
?>