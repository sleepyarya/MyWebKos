<?php
// File: includes/admin_nav.php
// Update: Navbar Full Width, Mepet Atas (No Gap), & Reset Body Margin

$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
    /* 1. RESET PENTING: Hapus jarak bawaan browser agar mepet atas */
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        padding-top: 40px !important; /* Dorong konten ke bawah agar tidak tertutup navbar */
        background-color: #f9fafb;    /* Warna background abu muda */
    }

    /* 2. Style Navbar Fixed (Menempel di Langit-langit) */
    .fixed-top-navbar {
        position: fixed;         /* Kunci posisi */
        top: 0;                  /* Tempel ke atas */
        left: 0;                 /* Tempel ke kiri */
        width: 100%;             /* Lebar penuh */
        height: 70px;            /* Tinggi tetap */
        background: #ffffff;
        border-bottom: 1px solid #e5e7eb;
        z-index: 99999;          /* Pastikan paling depan */
        
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 25px;         /* Jarak isi navbar dari kiri-kanan */
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }

    /* 3. Style Logo (Kiri) */
    .nav-brand-area {
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        height: 100%;
    }
    .nav-brand-area img {
        height: 38px;
        width: auto;
    }
    .nav-brand-text {
        display: flex;
        flex-direction: column;
        justify-content: center;
        line-height: 1.1;
    }
    .brand-title {
        font-size: 18px;
        font-weight: 800;
        color: #111827;
        font-family: 'Segoe UI', sans-serif;
    }
    .brand-subtitle {
        font-size: 11px;
        color: #6b7280;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* 4. Style Menu (Kanan) */
    .nav-menu-area {
        display: flex;
        gap: 8px;
        align-items: center;
        height: 100%;
    }

    /* Style Tombol Menu */
    .top-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    /* Tombol Biasa */
    .btn-std {
        background-color: transparent;
        color: #4b5563;
        border: 1px solid transparent;
    }
    .btn-std:hover {
        background-color: #f3f4f6;
        color: #111827;
        border-color: #e5e7eb;
    }

    /* Tombol Aktif (Sedang Dibuka) */
    .btn-act {
        background-color: #1f2937;
        color: #ffffff;
        border: 1px solid #1f2937;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .btn-act:hover {
        background-color: #000000;
        color: #ffffff;
        border-color: #000000;
    }

    /* Tombol Logout */
    .btn-out {
        background-color: #fee2e2;
        color: #dc2626;
        border: 1px solid #fecaca;
        margin-left: 10px; /* Jarak pemisah */
    }
    .btn-out:hover {
        background-color: #ef4444;
        color: #ffffff;
        border-color: #ef4444;
    }

    /* Hapus Header Bawaan Template Lain (Jika ada) */
    header, .header, .app-header, .topbar {
        display: none !important;
    }

    /* Responsive: Mobile Layout */
    @media (max-width: 992px) {
        .fixed-top-navbar {
            height: auto;
            flex-direction: column;
            padding: 15px;
            gap: 15px;
        }
        html, body {
            padding-top: 150px !important; /* Tambah jarak di HP karena navbar jadi tinggi */
        }
        .nav-menu-area {
            flex-wrap: wrap;
            justify-content: center;
        }
    }

    /* --- ANIMATION UPDATES --- */
    
    /* Brand Animation */
    .nav-brand-area {
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .nav-brand-area:hover {
        transform: scale(1.05) translateX(5px);
    }
    .nav-brand-area img {
        transition: transform 0.5s ease;
    }
    .nav-brand-area:hover img {
        transform: rotate(10deg) scale(1.1);
    }

    /* Button Animation */
    .top-btn {
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); /* Smoother transition */
        position: relative; /* Needed for ::after */
    }
    .top-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    
    /* Animated Underline Effect for Standard/Active Buttons */
    .top-btn:not(.btn-out)::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        width: 0;
        height: 2px;
        background: #111827; /* Dark line matching brand */
        transition: all 0.3s ease;
        transform: translateX(-50%);
        border-radius: 2px;
    }
    
    .top-btn:not(.btn-out):hover::after {
        width: 80%; /* Expand line on hover */
    }
    
    /* Specific color for Active button underline */
    .btn-act::after {
        background: #ffffff; /* White line for dark button */
    }
</style>

<nav class="fixed-top-navbar">
    
    <a href="dashboard.php" class="nav-brand-area">
        <img src="../public/assets/images/koslogo.png" alt="Logo">
        <div class="nav-brand-text">
            <span class="brand-title">Kos Management</span>
            <span class="brand-subtitle">ADMIN PANEL</span>
        </div>
    </a>

    <div class="nav-menu-area">
        <a href="dashboard.php" class="top-btn <?php echo ($current_page == 'dashboard.php') ? 'btn-act' : 'btn-std'; ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>

        <a href="kamar.php" class="top-btn <?php echo ($current_page == 'kamar.php' || $current_page == 'edit_kamar.php') ? 'btn-act' : 'btn-std'; ?>">
            <i class="fas fa-bed"></i> Data Kamar
        </a>
        
        <a href="tambahpenyewa.php" class="top-btn <?php echo ($current_page == 'tambahpenyewa.php' || $current_page == 'kelola_penyewa_per_kamar.php') ? 'btn-act' : 'btn-std'; ?>">
            <i class="fas fa-users"></i> Kelola Penyewa
        </a>

        <a href="kelola_pembayaran.php" class="top-btn <?php echo ($current_page == 'kelola_pembayaran.php' || $current_page == 'tambah_pembayaran.php') ? 'btn-act' : 'btn-std'; ?>">
            <i class="fas fa-wallet"></i> Pembayaran
        </a>

        <a href="profil.php" class="top-btn <?php echo ($current_page == 'profil.php') ? 'btn-act' : 'btn-std'; ?>">
            <i class="fas fa-user-circle"></i> Profil Admin
        </a>
    
        <a href="logout.php" class="top-btn btn-out">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

</nav>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Hapus padding/margin pada body jika ada style inline
        document.body.style.margin = "0";
        document.body.style.paddingLeft = "0";
        document.body.style.paddingRight = "0";
        
        // Sembunyikan gambar logo lama yang mungkin muncul di background
        var imgs = document.getElementsByTagName('img');
        for (var i = 0; i < imgs.length; i++) {
            // Jika gambar bukan bagian dari navbar kita, sembunyikan jika itu logo
            if (!imgs[i].closest('.fixed-top-navbar') && imgs[i].src.includes('koslogo')) {
                imgs[i].style.display = 'none';
            }
        }
    });
</script>