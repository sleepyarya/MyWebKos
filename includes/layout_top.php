<?php
// File: ../includes/layout_top.php (Layout Header Aplikasi)

// Set nilai default jika variabel belum didefinisikan
if (!isset($page_title) || !$page_title) {
    $page_title = 'Kos Management';
}
if (!isset($layout)) {
    $layout = 'app'; // Default layout adalah 'app' (dengan Topbar)
}

// Logika untuk menentukan base path aplikasi ($app_base)
// Memastikan semua link aset dan navigasi dimulai dari root aplikasi
$app_base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
if (preg_match('#/(admin|pages)$#', $app_base)) {
    $app_base = rtrim(dirname($app_base), '/');
}
if ($app_base === '/') {
    $app_base = '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <link rel="stylesheet" href="<?php echo htmlspecialchars($app_base . '/public/assets/app.css'); ?>?v=<?php echo time(); ?>">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($app_base . '/public/assets/images/koslogo.png'); ?>">
    
    <style>
        /* Animations for Topbar */
        .topbar {
            transition: all 0.3s ease;
        }
        
        .brand {
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            display: flex;
            align-items: center;
            text-decoration: none;
            color: inherit;
        }
        
        .brand:hover {
            transform: scale(1.05) translateX(5px);
        }
        
        .brand-badge img {
            transition: transform 0.5s ease;
        }
        
        .brand:hover .brand-badge img {
            transform: rotate(10deg) scale(1.1);
        }
        
        /* Navigation Links in Topbar */
        .topbar-inner a:not(.brand) {
            position: relative;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .topbar-inner a:not(.brand):hover {
            transform: translateY(-2px);
            color: var(--jb-accent, #ff6b35); /* Fallback color */
        }
        
        .topbar-inner a:not(.brand)::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--jb-accent, #ff6b35);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }
        
        .topbar-inner a:not(.brand):hover::after {
            width: 80%;
        }
    </style>
</head>
<body>
<?php if ($layout === 'auth') : ?>
    <div class="auth">
        <div class="card auth-card">
<?php else : ?>
    <div class="app-shell">
<?php if (isset($show_topbar) && $show_topbar) : ?>
        <div class="topbar">
            <div class="topbar-inner">
                <a class="brand" href="<?php echo htmlspecialchars($app_base . '/index.php'); ?>">
                    <div class="brand-badge">
                        <img src="<?php echo htmlspecialchars($app_base . '/public/assets/images/koslogo.png'); ?>" 
                             alt="Logo Kos" 
                             style="max-height: 40px; border-radius: 4px;"> 
                    </div>
                    <div class="brand-text">
                        <strong>Kos Management</strong>
                        <span>Administrasi &amp; Pembayaran</span>
                    </div>
                </a>
                <?php if (isset($topbar_nav) && $topbar_nav) { echo $topbar_nav; } ?>
            </div>
        </div>
<?php endif; ?>
        <div class="container">
<?php endif; ?>