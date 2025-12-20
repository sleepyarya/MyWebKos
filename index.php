<?php
// File: index.php - Landing Page (Dark Mode + Auto Scroll Top Fix)
session_start();

// --- KONEKSI DATABASE ---
require_once __DIR__ . '/includes/koneksi.php';

// --- AMBIL DATA STATISTIK ---
// Total kamar
$sql_total_kamar = "SELECT COUNT(*) AS total FROM kamar";
$result_total = mysqli_query($koneksi, $sql_total_kamar);
$row_total = $result_total ? mysqli_fetch_assoc($result_total) : ['total' => 0];
$total_kamar = (int) ($row_total['total'] ?? 0);

// Kamar kosong
$sql_kosong = "
    SELECT COUNT(*) AS total 
    FROM kamar k
    LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar
    WHERE p.id_penyewa IS NULL
";
$result_kosong = mysqli_query($koneksi, $sql_kosong);
$row_kosong = $result_kosong ? mysqli_fetch_assoc($result_kosong) : ['total' => 0];
$kamar_tersedia = (int) ($row_kosong['total'] ?? 0);

// Kamar terisi
$kamar_terisi = max($total_kamar - $kamar_tersedia, 0);

$nama_kos = "Kos Putri";
$deskripsi_kos = "Tempat tinggal modern dan nyaman untuk mahasiswa. Dengan fasilitas lengkap, lingkungan yang aman, dan lokasi strategis dekat kampus.";
$no_telp = "0813-3536-9420";
$email = "jjill2479@gmail.com";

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
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="icon" type="image/png" href="public/assets/images/koslogo.png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* --- CSS VARIABLES & THEMES --- */
        :root {
            /* Light Mode Defaults */
            --jb-primary: #000000;
            --jb-secondary: #1e1e1e;
            --jb-accent: #ff6b35;
            --jb-text: #2c2c2c;
            --jb-text-light: #6b7280;
            --jb-bg: #ffffff;
            --jb-bg-light: #f8f9fa;
            --jb-border: #e5e7eb;
            --jb-navbar-bg: rgba(255, 255, 255, 0.98);
            --jb-card-shadow: 0 12px 40px rgba(0, 0, 0, 0.08);
            --jb-hero-overlay: radial-gradient(circle at center, rgba(255, 107, 53, 0.05) 0%, transparent 70%);
        }

        /* Dark Mode Overrides */
        [data-theme="dark"] {
            --jb-primary: #ffffff;
            --jb-secondary: #000000;
            --jb-text: #e1e1e1;
            --jb-text-light: #a0a0a0;
            --jb-bg: #121212;
            --jb-bg-light: #1e1e1e;
            --jb-border: #333333;
            --jb-navbar-bg: rgba(18, 18, 18, 0.95);
            --jb-card-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
            --jb-hero-overlay: radial-gradient(circle at center, rgba(255, 107, 53, 0.15) 0%, transparent 70%);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            color: var(--jb-text);
            line-height: 1.6;
            background: var(--jb-bg);
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        
        /* Navigation */
        .navbar {
            background: var(--jb-navbar-bg);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--jb-border);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: background-color 0.3s ease;
        }
        
        .navbar.scrolled {
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--jb-primary) !important;
            letter-spacing: -0.5px;
            transition: transform 0.3s ease;
        }

        .navbar-brand:hover { transform: scale(1.05); }
        
        .nav-link {
            font-weight: 500;
            color: var(--jb-text) !important;
            margin: 0 0.5rem;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 8px; left: 50%; transform: translateX(-50%);
            width: 0; height: 2px;
            background-color: var(--jb-accent);
            transition: width 0.3s ease;
        }
        
        .nav-link:hover { color: var(--jb-accent) !important; }
        .nav-link:hover::after { width: 60%; }
        
        /* Dark Mode Toggle Button */
        .btn-theme-toggle {
            background: transparent;
            border: 1px solid var(--jb-border);
            color: var(--jb-text);
            width: 40px; height: 40px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            margin-right: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-theme-toggle:hover {
            background: var(--jb-bg-light);
            color: var(--jb-accent);
            border-color: var(--jb-accent);
        }

        /* Buttons */
        .btn-primary-jb {
            background: var(--jb-primary);
            color: var(--jb-bg);
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary-jb:hover {
            background: var(--jb-text);
            color: var(--jb-bg);
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(180deg, var(--jb-bg) 0%, var(--jb-bg-light) 100%);
            padding: 120px 0 80px;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0; right: 0;
            width: 50%; height: 100%;
            background: var(--jb-hero-overlay);
            pointer-events: none;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            color: var(--jb-primary);
        }
        
        .hero-badge {
            display: inline-flex; align-items: center; gap: 0.5rem;
            background: var(--jb-bg-light);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            color: var(--jb-text);
            margin-bottom: 2rem;
            border: 1px solid var(--jb-border);
        }
        
        .hero-badge .badge-dot {
            width: 8px; height: 8px;
            background: var(--jb-accent);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        .hero-badge .badge-dot-danger { background: #ef4444; }
        
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        
        /* Stats Section */
        .stats-section {
            background: var(--jb-bg);
            padding: 60px 0;
            border-top: 1px solid var(--jb-border);
            border-bottom: 1px solid var(--jb-border);
        }
        
        .stat-number {
            font-size: 3.5rem;
            font-weight: 800;
            color: var(--jb-primary);
        }
        
        .stat-label { color: var(--jb-text-light); font-weight: 500; }
        
        /* Feature Cards */
        .features-section { padding: 100px 0; background: var(--jb-bg); }
        .section-title { font-size: 2.5rem; font-weight: 800; color: var(--jb-primary); }
        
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
        
        .feature-card:hover {
            border-color: var(--jb-primary);
            transform: translateY(-4px);
            box-shadow: var(--jb-card-shadow);
        }
        
        .feature-icon {
            width: 56px; height: 56px;
            background: var(--jb-bg-light);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            color: var(--jb-primary);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .feature-title { font-weight: 700; color: var(--jb-primary); margin-bottom: 0.75rem; }
        .feature-desc { color: var(--jb-text-light); }
        
        /* Info & Contact */
        .info-section { padding: 100px 0; background: var(--jb-bg-light); }
        .info-card {
            background: var(--jb-bg);
            border: 1px solid var(--jb-border);
            border-radius: 12px;
            padding: 3rem;
            height: 100%;
        }
        .info-card h3 { color: var(--jb-primary); font-weight: 700; }
        .info-card p { color: var(--jb-text-light); }
        
        .contact-section { padding: 100px 0; background: var(--jb-primary); color: var(--jb-bg); }
        [data-theme="dark"] .contact-section { background: var(--jb-bg-light); color: var(--jb-text); }
        
        .contact-item {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .whatsapp-btn {
            background: #25d366; color: white;
            padding: 1rem 2.5rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex; align-items: center; gap: 0.75rem;
            transition: all 0.3s ease;
            margin-top: 1.5rem;
        }
        .whatsapp-btn:hover { background: #128c7e; color: white; transform: translateY(-2px); }
        
        footer { background: var(--jb-secondary); color: #9ca3af; padding: 3rem 0 2rem; }
        .footer-links a { color: #9ca3af; text-decoration: none; margin-left: 1rem; }
        .footer-links a:hover { color: white; }

        /* Animations */
        .reveal { opacity: 0; transform: translateY(30px); transition: all 0.8s cubic-bezier(0.5, 0, 0, 1); }
        .reveal.active { opacity: 1; transform: translateY(0); }
        .delay-100 { transition-delay: 0.1s; }
        .delay-200 { transition-delay: 0.2s; }
        .btn-shine { position: relative; overflow: hidden; }
        .btn-shine::after {
            content: ''; position: absolute; top: 0; left: -100%; width: 50%; height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255,255,255,0.3), transparent);
            transform: skewX(-25deg); transition: 0.5s;
        }
        .btn-shine:hover::after { animation: shine 0.75s; }
        @keyframes shine { 100% { left: 125%; } }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-md">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-home me-2"></i><?php echo htmlspecialchars($nama_kos); ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item"><a class="nav-link" href="#home">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#info">Informasi</a></li>
                    <li class="nav-item"><a class="nav-link" href="#fasilitas">Fasilitas</a></li>
                    <li class="nav-item"><a class="nav-link" href="#kontak">Kontak</a></li>
                    
                    <li class="nav-item ms-md-3 my-2 my-md-0">
                        <button class="btn-theme-toggle mx-auto" id="theme-toggle" title="Ganti Mode">
                            <i class="fas fa-moon"></i>
                        </button>
                    </li>
                    
                    <li class="nav-item ms-md-2">
                        <a href="login.php" class="btn btn-primary-jb btn-shine w-100">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <section id="home" class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <div class="hero-badge reveal">
                        <?php if ($kamar_tersedia > 0) : ?>
                            <span class="badge-dot"></span> <span><?php echo $kamar_tersedia; ?> Kamar Kosong</span>
                        <?php else : ?>
                            <span class="badge-dot badge-dot-danger"></span> <span>Penuh</span>
                        <?php endif; ?>
                    </div>
                    <h1 class="hero-title reveal delay-100">Tempat Tinggal Modern<br>untuk Mahasiswa</h1>
                    <p class="text-muted mb-4 reveal delay-200 fs-5"><?php echo htmlspecialchars($deskripsi_kos); ?></p>
                    <div class="d-flex gap-3 reveal delay-200">
                        <a href="#kontak" class="btn btn-primary-jb p-3">Hubungi Kami</a>
                    </div>
                </div>
                <div class="col-lg-5 text-center mt-5 mt-lg-0">
                    <div class="reveal delay-200" style="background: var(--jb-bg-light); border-radius: 20px; padding: 3rem;">
                        <i class="fas fa-home" style="font-size: 8rem; color: var(--jb-accent); opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-4 text-center mb-4 mb-md-0">
                    <div class="stat-number reveal" data-target="<?php echo $total_kamar; ?>">0</div>
                    <div class="stat-label">Total Unit</div>
                </div>
                <div class="col-md-4 text-center mb-4 mb-md-0">
                    <div class="stat-number reveal delay-100" data-target="<?php echo $kamar_tersedia; ?>">0</div>
                    <div class="stat-label">Tersedia</div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="stat-number reveal delay-200" data-target="<?php echo $kamar_terisi; ?>">0</div>
                    <div class="stat-label">Terisi</div>
                </div>
            </div>
        </div>
    </section>

    <section id="fasilitas" class="features-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title reveal">Fasilitas Lengkap</h2>
            </div>
            <div class="row g-4">
                <?php foreach($fasilitas as $item): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card reveal">
                        <div class="feature-icon"><i class="fas fa-<?php echo $item['icon']; ?>"></i></div>
                        <h4 class="feature-title"><?php echo $item['title']; ?></h4>
                        <p class="feature-desc"><?php echo $item['desc']; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="info" class="info-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="info-card reveal">
                        <h3><i class="fas fa-info-circle me-2"></i>Tentang Kos</h3>
                        <p><?php echo htmlspecialchars($deskripsi_kos); ?></p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="info-card reveal delay-100">
                        <h3><i class="fas fa-map-marker-alt me-2"></i>Lokasi</h3>
                        <p>Jl. Raya Kampus No. 123, Kelurahan Sukamaju, Kecamatan Sukajaya, Kota Bandung.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="kontak" class="contact-section">
        <div class="container text-center">
            <h2 class="mb-4 reveal">Hubungi Kami</h2>
            <div class="row justify-content-center g-3 reveal delay-100">
                <div class="col-md-4">
                    <div class="contact-item"><i class="fas fa-phone me-2"></i><?php echo $no_telp; ?></div>
                </div>
                <div class="col-md-4">
                    <div class="contact-item"><i class="fas fa-envelope me-2"></i><?php echo $email; ?></div>
                </div>
            </div>
            <a href="https://wa.link/h9y16a" target="_blank" class="whatsapp-btn reveal delay-200">
                <i class="fab fa-whatsapp"></i> Chat WhatsApp
            </a>
        </div>
    </section>

    <footer>
        <div class="container text-center">
            <p>&copy; <?php echo date('Y'); ?> <?php echo $nama_kos; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // --- 1. FORCE SCROLL TO TOP ON REFRESH (Solusi Masalah Anda) ---
        // Mematikan restorasi scroll otomatis browser
        if (history.scrollRestoration) {
            history.scrollRestoration = 'manual';
        }
        
        // Memaksa pindah ke atas saat loading selesai
        window.addEventListener('load', function() {
            window.scrollTo(0, 0);
            // Opsional: Hapus hash (#fasilitas) dari URL agar bersih
            if(window.location.hash) {
                history.replaceState(null, null, window.location.pathname);
            }
        });

        // --- 2. DARK MODE LOGIC ---
        const themeToggle = document.getElementById('theme-toggle');
        const themeIcon = themeToggle.querySelector('i');
        const htmlElement = document.documentElement;

        const savedTheme = localStorage.getItem('theme') || 'light';
        htmlElement.setAttribute('data-theme', savedTheme);
        updateIcon(savedTheme);

        themeToggle.addEventListener('click', () => {
            const currentTheme = htmlElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            htmlElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateIcon(newTheme);
        });

        function updateIcon(theme) {
            if (theme === 'dark') {
                themeIcon.classList.replace('fa-moon', 'fa-sun');
            } else {
                themeIcon.classList.replace('fa-sun', 'fa-moon');
            }
        }

        // --- 3. ANIMATION LOGIC ---
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                    const statNum = entry.target.querySelector('.stat-number') || entry.target;
                    if(statNum.classList.contains('stat-number')) {
                        const target = +statNum.getAttribute('data-target');
                        let count = 0;
                        const speed = 2000 / (target || 1); 
                        if(target > 0) {
                            const updateCount = () => {
                                if(count < target) {
                                    count = Math.ceil(count + (target/50)); // Fast count
                                    if(count > target) count = target;
                                    statNum.innerText = count;
                                    setTimeout(updateCount, 40);
                                } else { statNum.innerText = target; }
                            };
                            updateCount();
                        }
                    }
                }
            });
        });
        document.querySelectorAll('.reveal, .stat-number').forEach(el => observer.observe(el));
    </script>
</body>
</html>