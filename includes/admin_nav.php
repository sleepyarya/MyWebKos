<?php
$current = basename($_SERVER['PHP_SELF']);
function nav_active($current, $file) {
    return $current === $file ? ' btn-active' : '';
}

if (isset($app_base)) {
    $base = $app_base;
} else {
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    if (preg_match('#/(admin|pages)$#', $base)) {
        $base = rtrim(dirname($base), '/');
    }
    if ($base === '/') {
        $base = '';
    }
}
?>
<nav class="nav" role="navigation" aria-label="Main navigation">
    <a href="<?php echo htmlspecialchars($base . '/admin/dashboard.php'); ?>" class="btn btn-ghost<?php echo nav_active($current, 'dashboard.php'); ?>" aria-current="<?php echo $current === 'dashboard.php' ? 'page' : 'false'; ?>">
        <i class="fas fa-chart-line"></i>
        <span>Dashboard</span>
    </a>
    <a href="<?php echo htmlspecialchars($base . '/admin/tambahpenyewa.php'); ?>" class="btn btn-success<?php echo nav_active($current, 'tambahpenyewa.php'); ?>" aria-current="<?php echo $current === 'tambahpenyewa.php' ? 'page' : 'false'; ?>">
        <i class="fas fa-user-plus"></i>
        <span>Tambah Penyewa</span>
    </a>
    <a href="<?php echo htmlspecialchars($base . '/admin/kelola_pembayaran.php'); ?>" class="btn btn-ghost<?php echo nav_active($current, 'kelola_pembayaran.php'); ?>" aria-current="<?php echo $current === 'kelola_pembayaran.php' ? 'page' : 'false'; ?>">
        <i class="fas fa-receipt"></i>
        <span>Pembayaran</span>
    </a>
    <a href="<?php echo htmlspecialchars($base . '/admin/kamar.php'); ?>" class="btn btn-ghost<?php echo nav_active($current, 'kamar.php'); ?>" aria-current="<?php echo $current === 'kamar.php' ? 'page' : 'false'; ?>">
        <i class="fas fa-door-open"></i>
        <span>Kamar</span>
    </a>
    <a href="<?php echo htmlspecialchars($base . '/admin/logout.php'); ?>" class="btn btn-danger">
        <i class="fas fa-sign-out-alt"></i>
        <span>Logout</span>
    </a>
</nav>
