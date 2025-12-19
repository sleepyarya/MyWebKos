<?php
// File: admin/hapus_kamar.php

session_start();
include '../includes/koneksi.php';

// Hanya admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

if (isset($_GET['id_kamar'])) {
    $id_kamar = mysqli_real_escape_string($koneksi, $_GET['id_kamar']);

    // Opsional: hapus dulu penyewa & pembayaran yang terkait kamar ini
    // Hapus pembayaran yang terkait penyewa di kamar ini
    $sql_penyewa_ids = "SELECT id_penyewa FROM penyewa WHERE id_kamar = '$id_kamar'";
    $res_penyewa_ids = mysqli_query($koneksi, $sql_penyewa_ids);

    if ($res_penyewa_ids) {
        while ($row = mysqli_fetch_assoc($res_penyewa_ids)) {
            $id_penyewa = $row['id_penyewa'];
            mysqli_query($koneksi, "DELETE FROM pembayaran WHERE id_penyewa = '$id_penyewa'");
        }
    }

    // Hapus penyewa yang terkait kamar ini
    mysqli_query($koneksi, "DELETE FROM penyewa WHERE id_kamar = '$id_kamar'");

    // Terakhir, hapus kamar
    $delete_kamar = mysqli_query($koneksi, "DELETE FROM kamar WHERE id_kamar = '$id_kamar'");

    if ($delete_kamar) {
        $_SESSION['alert_success'] = "Data kamar berhasil dihapus!";
    } else {
        $_SESSION['alert_success'] = "Gagal menghapus kamar: " . mysqli_error($koneksi);
    }
}

header("Location: kamar.php");
exit();


