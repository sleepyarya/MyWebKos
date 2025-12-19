<?php
session_start();
include '../includes/koneksi.php';

// Cek otorisasi Penyewa (level = '0')
if (!isset($_SESSION['level']) || $_SESSION['level'] != '0') {
    header("Location: ../index.php"); 
    exit();
}

$nama_penyewa = $_SESSION['name'];
?>

<?php
$page_title = 'Dashboard Penyewa | Kos Management';
$layout = 'app';
$show_topbar = true;

$app_base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
if (preg_match('#/(admin|pages)$#', $app_base)) {
    $app_base = rtrim(dirname($app_base), '/');
}
if ($app_base === '/') {
    $app_base = '';
}

$topbar_nav = '<div class="nav">'
    . '<a href="' . $app_base . '/pages/dashboard_penyewa.php" class="btn btn-ghost btn-active">Dashboard</a>'
    . '<a href="' . $app_base . '/pages/logout.php" class="btn btn-danger">Logout</a>'
    . '</div>';

include '../includes/layout_top.php';
?>

<div class="card mb-20">
    <div class="card-header">
        <h2 class="card-title">Selamat datang, <?php echo htmlspecialchars($nama_penyewa); ?></h2>
        <p class="card-subtitle">Ringkasan informasi kos dan status pembayaran Anda</p>
    </div>
    <div class="card-body">
        <div class="grid grid-2">
            <div class="stat">
                <div class="label">Status</div>
                <div class="value">Aktif</div>
            </div>
            <div class="stat">
                <div class="label">Info</div>
                <div class="value">Dashboard Penyewa</div>
            </div>
        </div>
        <div class="divider"></div>
        <p class="muted mb-0">Jika Anda ingin menambah fitur (riwayat pembayaran, tagihan berjalan, bukti bayar), saya bisa rapikan juga tampilannya mengikuti tema ini.</p>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>