<?php
// File: admin/hapus_pembayaran.php

session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

if (isset($_GET['id_tagihan'])) {
    $id_tagihan = mysqli_real_escape_string($koneksi, $_GET['id_tagihan']);
    $delete = mysqli_query($koneksi, "DELETE FROM pembayaran WHERE id_tagihan='$id_tagihan'");
    
    if ($delete) {
        $_SESSION['alert_success'] = "Data pembayaran berhasil dihapus!";
    } else {
        $_SESSION['alert_success'] = "❌ Gagal menghapus data: " . mysqli_error($koneksi);
    }
}

header("Location: kelola_pembayaran.php");
exit();
?>