<?php
// File: index.php - Landing Page Website Kos (JetBrains Style)
session_start();

// --- KONEKSI DATABASE ---
require_once __DIR__ . '/includes/koneksi.php';

// --- AMBIL DATA STATISTIK KAMAR DARI DATABASE ---
// Total kamar
$sql_total_kamar = "SELECT COUNT(*) AS total FROM kamar";
$result_total = mysqli_query($koneksi, $sql_total_kamar);
$row_total = $result_total ? mysqli_fetch_assoc($result_total) : ['total' => 0];
$total_kamar = (int) ($row_total['total'] ?? 0);

// Kamar kosong = kamar yang TIDAK punya penyewa sama sekali
$sql_kosong = "
    SELECT COUNT(*) AS total 
    FROM kamar k
    LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar
    WHERE p.id_penyewa IS NULL
";
$result_kosong = mysqli_query($koneksi, $sql_kosong);
$row_kosong = $result_kosong ? mysqli_fetch_assoc($result_kosong) : ['total' => 0];
$kamar_tersedia = (int) ($row_kosong['total'] ?? 0);

// Kamar terisi = total kamar - kamar kosong
$kamar_terisi = max($total_kamar - $kamar_tersedia, 0);

$nama_kos = "Kos Putri";
$deskripsi_kos = "Tempat tinggal modern dan nyaman untuk mahasiswa. Dengan fasilitas lengkap, lingkungan yang aman, dan lokasi strategis dekat kampus.";
$alamat_kos = "Jl. Raya Kampus No. 123, Kelurahan Sukamaju, Kecamatan Sukajaya, Kota Bandung 40123";
$no_telp = "0813-3536-9420";
$email = "jjill2479@gmail.com";

// Fasilitas
$fasilitas = [
    ["icon" => "wifi", "title" => "Free WiFi", "desc" => "Internet high speed 24/7"],
    ["icon" => "bath", "title" => "Kamar Mandi", "desc" => "Kamar mandi dalam setiap unit"],
    ["icon" => "snowflake", "title" => "AC & Fan", "desc" => "Pendingin ruangan tersedia"],
    ["icon" => "bolt", "title" => "Listrik Gratis", "desc" => "Biaya listrik sudah termasuk"],
    ["icon" => "car", "title" => "Parkir", "desc" => "Area parkir luas dan aman"],
    ["icon" => "shield-alt", "title" => "Keamanan", "desc" => "Keamanan 24 jam"],
];

$page_title = "Selamat Datang | " . $nama_kos;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="icon" type="image/png" href="public/assets/images/koslogo.png">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts - JetBrains Style -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --jb-primary: #000000;
            --jb-secondary: #1e1e1e;
            --jb-accent: #ff6b35;
            --jb-text: #2c2c2c;
            --jb-text-light: #6b7280;
            --jb-bg: #ffffff;
            --jb-bg-light: #f8f9fa;
            --jb-border: #e5e7eb;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--jb-text);
            line-height: 1.6;
            background: var(--jb-bg);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        /* Navigation - JetBrains Style */
        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--jb-border);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .navbar.scrolled {
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--jb-primary) !important;
            letter-spacing: -0.5px;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .navbar-brand:hover {
            transform: scale(1.08) rotate(-2deg);
        }
        
        .nav-link {
            font-weight: 500;
            color: var(--jb-text) !important;
            margin: 0 0.5rem;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            position: relative;
        }
        
        /* Animated Underline */
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 8px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 2px;
            background-color: var(--jb-accent);
            transition: width 0.3s ease-in-out;
            border-radius: 2px;
            opacity: 0.8;
        }
        
        .nav-link:hover {
            background: rgba(255, 107, 53, 0.08);
            color: var(--jb-accent) !important;
            transform: translateY(-2px);
        }

        .nav-link:hover::after {
            width: 60%;
        }
        
        .btn-primary-jb {
            background: var(--jb-primary);
            color: white;
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary-jb:hover {
            background: #333;
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
            color: white;
        }
        
        /* Hero Section - JetBrains Style */
        .hero-section {
            background: linear-gradient(180deg, #ffffff 0%, #f8f9fa 100%);
            padding: 120px 0 80px;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            background: radial-gradient(circle at center, rgba(255, 107, 53, 0.05) 0%, transparent 70%);
            pointer-events: none;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .hero-title {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            color: var(--jb-primary);
            letter-spacing: -1.5px;
        }
        
        .hero-subtitle {
            font-size: 1.35rem;
            color: var(--jb-text-light);
            margin-bottom: 2.5rem;
            line-height: 1.6;
            max-width: 600px;
        }
        
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--jb-bg-light);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            color: var(--jb-text);
            margin-bottom: 2rem;
            border: 1px solid var(--jb-border);
        }
        
        .hero-badge .badge-dot {
            width: 8px;
            height: 8px;
            background: var(--jb-accent);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        .hero-badge .badge-dot-danger {
            background: #ef4444;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .btn-hero {
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-hero-primary {
            background: var(--jb-primary);
            color: white;
            border: none;
        }
        
        .btn-hero-primary:hover {
            background: #333;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            color: white;
        }
        
        .btn-hero-secondary {
            background: transparent;
            color: var(--jb-text);
            border: 2px solid var(--jb-border);
        }
        
        .btn-hero-secondary:hover {
            border-color: var(--jb-primary);
            background: var(--jb-bg-light);
            color: var(--jb-primary);
        }
        
        /* Stats Section */
        .stats-section {
            background: var(--jb-bg);
            padding: 60px 0;
            border-top: 1px solid var(--jb-border);
            border-bottom: 1px solid var(--jb-border);
        }
        
        .stat-item {
            text-align: center;
            padding: 2rem;
        }
        
        .stat-number {
            font-size: 3.5rem;
            font-weight: 800;
            color: var(--jb-primary);
            line-height: 1;
            margin-bottom: 0.5rem;
            letter-spacing: -2px;
        }
        
        .stat-label {
            font-size: 1rem;
            color: var(--jb-text-light);
            font-weight: 500;
        }
        
        /* Features Section - JetBrains Style */
        .features-section {
            padding: 100px 0;
            background: var(--jb-bg);
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }
        
        .section-title {
            font-size: 3rem;
            font-weight: 800;
            color: var(--jb-primary);
            margin-bottom: 1rem;
            letter-spacing: -1px;
        }
        
        .section-subtitle {
            font-size: 1.2rem;
            color: var(--jb-text-light);
            max-width: 700px;
            margin: 0 auto;
        }
        
        .feature-card {
            background: var(--jb-bg);
            border: 1px solid var(--jb-border);
            border-radius: 12px;
            padding: 2.5rem;
            height: 100%;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--jb-accent), transparent);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .feature-card:hover {
            border-color: var(--jb-primary);
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.08);
        }
        
        .feature-card:hover::before {
            transform: scaleX(1);
        }
        
        .feature-icon {
            width: 56px;
            height: 56px;
            background: var(--jb-bg-light);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--jb-primary);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .feature-card:hover .feature-icon {
            background: var(--jb-primary);
            color: white;
            transform: scale(1.1);
        }
        
        .feature-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--jb-primary);
            margin-bottom: 0.75rem;
        }
        
        .feature-desc {
            color: var(--jb-text-light);
            line-height: 1.7;
        }
        
        /* Info Section */
        .info-section {
            padding: 100px 0;
            background: var(--jb-bg-light);
        }
        
        .info-card {
            background: var(--jb-bg);
            border: 1px solid var(--jb-border);
            border-radius: 12px;
            padding: 3rem;
            height: 100%;
        }
        
        .info-card h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--jb-primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .info-card h3 i {
            color: var(--jb-accent);
        }
        
        .info-card p {
            color: var(--jb-text-light);
            line-height: 1.8;
            margin-bottom: 0;
        }
        
        /* Contact Section */
        .contact-section {
            padding: 100px 0;
            background: var(--jb-primary);
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .contact-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(255, 107, 53, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .contact-content {
            position: relative;
            z-index: 1;
        }
        
        .contact-title {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            letter-spacing: -1px;
        }
        
        .contact-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 3rem;
        }
        
        .contact-item {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .contact-item:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateX(8px);
        }
        
        .contact-item i {
            font-size: 1.5rem;
            margin-right: 1rem;
            color: var(--jb-accent);
        }
        
        .whatsapp-btn {
            background: #25d366;
            color: white;
            padding: 1rem 2.5rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
            margin-top: 1.5rem;
            border: none;
        }
        
        .whatsapp-btn:hover {
            background: #128c7e;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(37, 211, 102, 0.4);
            color: white;
        }
        
        /* Footer */
        footer {
            background: var(--jb-secondary);
            color: #9ca3af;
            padding: 3rem 0 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 2rem;
        }
        
        .footer-links {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }
        
        .footer-links a {
            color: #9ca3af;
            text-decoration: none;
            transition: color 0.2s ease;
        }
        
        .footer-links a:hover {
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-subtitle {
                font-size: 1.1rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }
            
            .contact-title {
                font-size: 2rem;
            }
        }

        /* --- NEW ANIMATIONS --- */
        
        /* 1. Reveal on Scroll */
        .reveal {
            position: relative;
            transform: translateY(30px);
            opacity: 0;
            transition: all 0.8s cubic-bezier(0.5, 0, 0, 1);
        }
        
        .reveal.active {
            transform: translateY(0);
            opacity: 1;
        }

        /* Stagger delays */
        .delay-100 { transition-delay: 0.1s; }
        .delay-200 { transition-delay: 0.2s; }
        .delay-300 { transition-delay: 0.3s; }
        
        /* 2. Floating Animation for Hero Icon */
        .floating-icon {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }

        /* 3. Button Shine Effect */
        .btn-shine {
            position: relative;
            overflow: hidden;
        }
        
        .btn-shine::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 50%;
            height: 100%;
            background: linear-gradient(
                120deg, 
                transparent, 
                rgba(255, 255, 255, 0.3), 
                transparent
            );
            transform: skewX(-25deg);
            transition: 0.5s;
        }
        
        .btn-shine:hover::after {
            animation: shine 0.75s;
        }
        
        @keyframes shine {
            100% { left: 125%; }
        }

        /* 4. Enhanced Hover for Feature Cards */
        .feature-card {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); /* Bouncy effect */
        }
        
        .feature-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.1);
            border-color: var(--jb-accent);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center w-100">
                <a class="navbar-brand" href="#">
                    <i class="fas fa-home me-2"></i><?php echo htmlspecialchars($nama_kos); ?>
                </a>
                <div class="d-flex align-items-center">
                    <ul class="navbar-nav d-flex flex-row me-3">
                        <li class="nav-item">
                            <a class="nav-link" href="#home">Beranda</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#info">Informasi</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#fasilitas">Fasilitas</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#kontak">Kontak</a>
                        </li>
                    </ul>
                    <a href="login.php" class="btn btn-primary-jb btn-shine">
                        <i class="fas fa-sign-in-alt me-1"></i>Login (Admin)
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="hero-content">
                <div class="row align-items-center">
                    <div class="col-lg-7">
                        <div class="hero-badge reveal">
                            <?php if ($kamar_tersedia > 0) : ?>
                                <span class="badge-dot"></span>
                                <span><?php echo $kamar_tersedia; ?> Kamar Kosong</span>
                            <?php else : ?>
                                <span class="badge-dot badge-dot-danger"></span>
                                <span>Tidak ada kamar kosong</span>
                            <?php endif; ?>
                        </div>
                        <h1 class="hero-title reveal delay-100">
                            Tempat Tinggal Modern<br>
                            untuk Mahasiswa
                        </h1>
                        <p class="hero-subtitle reveal delay-200">
                            <?php echo htmlspecialchars($deskripsi_kos); ?>
                        </p>
                        <div class="d-flex gap-3 flex-wrap reveal delay-300">
                            <a href="#kontak" class="btn btn-hero btn-hero-primary btn-shine">
                                Hubungi Kami
                                <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="#fasilitas" class="btn btn-hero btn-hero-secondary">
                                Lihat Fasilitas
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-5 text-center mt-5 mt-lg-0">
                        <div class="reveal delay-200" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 20px; padding: 3rem; box-shadow: 0 20px 60px rgba(0,0,0,0.1);">
                            <i class="fas fa-home floating-icon" style="font-size: 8rem; color: var(--jb-accent); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <div class="stat-item reveal">
                        <div class="stat-number" data-target="<?php echo $total_kamar; ?>">0</div>
                        <div class="stat-label">Total Unit Kamar</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-item reveal delay-100">
                        <div class="stat-number" data-target="<?php echo $kamar_tersedia; ?>">0</div>
                        <div class="stat-label">Kamar Tersedia</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-item reveal delay-200">
                        <div class="stat-number" data-target="<?php echo $kamar_terisi; ?>">0</div>
                        <div class="stat-label">Kamar Terisi</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="fasilitas" class="features-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Fasilitas Lengkap</h2>
                <p class="section-subtitle">Semua yang Anda butuhkan untuk kenyamanan tinggal</p>
            </div>
            <div class="row g-4">
                <?php $delay = 0; ?>
                <?php foreach($fasilitas as $item): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card reveal delay-<?php echo $delay; ?>">
                        <div class="feature-icon">
                            <i class="fas fa-<?php echo $item['icon']; ?>"></i>
                        </div>
                        <h3 class="feature-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                        <p class="feature-desc"><?php echo htmlspecialchars($item['desc']); ?></p>
                    </div>
                </div>
                <?php $delay += 100; if($delay > 300) $delay = 0; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Info Section -->
    <section id="info" class="info-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="info-card reveal">
                        <h3><i class="fas fa-info-circle"></i> Tentang Kos</h3>
                        <p><?php echo htmlspecialchars($deskripsi_kos); ?></p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="info-card reveal delay-200">
                        <h3><i class="fas fa-map-marker-alt"></i> Lokasi</h3>
                        <p>Jl. Bend. Sutami Gg. V No. 465 (Depan Masjid Dakwatul Khoirot), Sumbersari, Kec. Lowokwaru, Kota Malang, Jawa Timur 65145</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="kontak" class="contact-section">
        <div class="container">
            <div class="contact-content text-center">
                <h2 class="contact-title reveal">Hubungi Kami</h2>
                <p class="contact-subtitle reveal delay-100">Siap membantu Anda menemukan tempat tinggal yang tepat</p>
                
                <div class="row justify-content-center">
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="contact-item text-start reveal delay-200">
                            <i class="fas fa-phone"></i>
                            <strong><?php echo htmlspecialchars($no_telp); ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="contact-item text-start reveal delay-300">
                            <i class="fas fa-envelope"></i>
                            <strong><?php echo htmlspecialchars($email); ?></strong>
                        </div>
                    </div>
                </div>
                
                <a href="https://wa.link/h9y16a" target="_blank" class="whatsapp-btn reveal delay-400 btn-shine">
                    <i class="fab fa-whatsapp"></i>
                    Hubungi via WhatsApp
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div>
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($nama_kos); ?>. All rights reserved.</p>
                </div>
                <div class="footer-links">
                    <a href="#home">Beranda</a>
                    <a href="#info">Informasi</a>
                    <a href="#fasilitas">Fasilitas</a>
                    <a href="#kontak">Kontak</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Smooth Scroll & Effects -->
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 10) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Smooth scroll untuk anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    const offsetTop = target.offsetTop - 80;
                    window.scrollTo({
                        top: offsetTop,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // 1. REVEAL AND COUNT ANIMATION LOGIC
        
        function animateValue(obj, start, end, duration) {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                obj.innerHTML = Math.floor(progress * (end - start) + start);
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        }

        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    // Add active class to start CSS transition
                    entry.target.classList.add('active');
                    
                    // Check if this element needs number counting
                    const statNumber = entry.target.querySelector('.stat-number');
                    if(statNumber) {
                        const target = parseInt(statNumber.getAttribute('data-target'));
                        animateValue(statNumber, 0, target, 2000);
                    } else if (entry.target.classList.contains('stat-number')) {
                        // In case the .stat-number itself is the target
                         const target = parseInt(entry.target.getAttribute('data-target'));
                         animateValue(entry.target, 0, target, 2000);
                    }
                    
                    // Stop observing once animated
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        // Apply observer to all reveal elements
        document.querySelectorAll('.reveal').forEach(el => {
            observer.observe(el);
        });
        
    </script>
</body>
</html>
