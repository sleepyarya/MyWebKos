<?php
// File: login.php

session_start();
// Struktur folder menunjukkan 'includes' ada di root, sejajar dengan 'login.php'
include 'includes/koneksi.php';

// Cek session login
if(isset($_SESSION['level'])) {
    if($_SESSION['level'] == '1') {
        header("Location: admin/dashboard.php"); 
    } else {
        header("Location: pages/dashboard_penyewa.php"); 
    }
    exit();
}

$pesan = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password_input = $_POST['password'];

    $sql = "SELECT id_user, username, password, name, level FROM user WHERE username='$username' LIMIT 1";
    $result = mysqli_query($koneksi, $sql);

    if (mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_assoc($result);
        
        // Verifikasi password menggunakan password_verify karena Anda menggunakan password hashing
        if (password_verify($password_input, $data['password'])) { 
                
            // Set session data
            $_SESSION['id_user'] = $data['id_user'];
            $_SESSION['username'] = $data['username'];
            $_SESSION['name'] = $data['name'];
            $_SESSION['level'] = $data['level']; 
                
            $_SESSION['alert_success'] = "Selamat datang, " . $data['name'] . "! Anda berhasil login.";
                
            // Redirect berdasarkan level
            if ($data['level'] == '1') {
                header("Location: admin/dashboard.php"); // Admin
            } else {
                header("Location: pages/dashboard_penyewa.php"); // Penyewa
            }
            exit();
        } else {
            $pesan = "Password salah!";
        }
    } else {
        $pesan = "Username tidak ditemukan!";
    }
}
?>

<?php
$page_title = 'Login | Kos Management';
$layout = 'auth';
// Asumsi 'includes/layout_top.php' ada di root sejajar dengan 'login.php'
include 'includes/layout_top.php'; 
?>

<div class="card-header center">
    <div style="margin-bottom: var(--space-4);">
        <div class="brand-badge" style="margin: 0 auto var(--space-4); width: 64px; height: 64px;">
            <img src="<?php echo htmlspecialchars($app_base . '/public/assets/images/koslogo.png'); ?>" 
                 alt="Logo Kos" 
                 style="width: 100%; height: 100%; object-fit: cover; border-radius: var(--radius);">
        </div>
    </div>
    <h2 class="card-title">Masuk ke Sistem</h2>
    <p class="card-subtitle">Web Kelola Kos - Administrasi & Pembayaran</p>
</div>
<div class="card-body">
    <?php if ($pesan) { echo '<div class="alert alert-danger mb-4">' . htmlspecialchars($pesan) . '</div>'; } ?>

    <form method="POST" action="login.php" class="form">
        <div class="field">
            <label for="username" class="required">Username</label>
            <input id="username" class="input" type="text" name="username" placeholder="Masukkan username" required autocomplete="username">
        </div>
        <div class="field">
            <label for="password" class="required">Password</label>
            <input id="password" class="input" type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
        </div>
        <button type="submit" name="login" class="btn btn-primary w-full">
            <i class="fas fa-sign-in-alt"></i>
            <span>Masuk</span>
        </button>
        <div class="divider"></div>
        <p class="muted center mb-0" style="font-size: 12px;">Pastikan akun Anda memiliki akses Admin/Penyewa.</p>
    </form>
</div>

<?php 
// Asumsi 'includes/layout_bottom.php' ada di root sejajar dengan 'login.php'
include 'includes/layout_bottom.php'; 
?>