<?php
// Pengaturan koneksi database
$host = "localhost"; // Biasanya 'localhost' untuk server lokal
$user = "root";      // Username default XAMPP/WAMP
$pass = "";          // Password default XAMPP/WAMP (kosong)
$db = "trydinamis";  // Nama database Anda sesuai permintaan

// Membuat koneksi
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
// Koneksi berhasil, tidak perlu menampilkan pesan sukses
?>