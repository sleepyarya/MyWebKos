<?php
// File: pages/dashboard_penyewa.php

session_start();
include '../includes/koneksi.php';

// 1. Cek Login
if (!isset($_SESSION['id_user']) || !isset($_SESSION['level']) || $_SESSION['level'] != '0') {
    header("Location: ../login.php");
    exit();
}

// --- AUTO-FIX STATUS KAMAR ---
// Pastikan status sinkron dengan data penyewa
mysqli_query($koneksi, "UPDATE kamar SET status = 'Kosong' WHERE id_penyewa IS NULL");

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['name'];

// 2. Ambil Data Penyewa (Cek apakah user ini sudah punya kamar)
$query_info = "SELECT p.*, k.nomor_kamar, k.harga_sewa 
               FROM penyewa p 
               LEFT JOIN kamar k ON p.id_kamar = k.id_kamar 
               WHERE p.id_user = '$id_user'";

$result_info = mysqli_query($koneksi, $query_info);
$data = mysqli_fetch_assoc($result_info);

// Cek apakah user terdaftar sebagai penyewa DAN memiliki kamar
$sudah_punya_kamar = ($data !== null && !empty($data['id_kamar']));

// 3. HITUNG JUMLAH KAMAR KOSONG (AVAILABLE)
$query_cek_available = mysqli_query($koneksi, "
    SELECT k.status, k.kapasitas, COUNT(p.id_penyewa) as terisi 
    FROM kamar k 
    LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar 
    GROUP BY k.id_kamar
");

$jumlah_kamar_tersedia = 0;
while($row = mysqli_fetch_assoc($query_cek_available)) {
    $kapasitas = isset($row['kapasitas']) ? (int)$row['kapasitas'] : 1;
    $terisi = (int)$row['terisi'];
    
    if ($terisi > $kapasitas) $kapasitas = $terisi;
    
    if ($row['status'] != 'Perbaikan' && $terisi < $kapasitas) {
        $jumlah_kamar_tersedia++;
    }
}

// 4. Ambil Riwayat Pembayaran (Jika penyewa ada)
$result_bayar = false;
if ($sudah_punya_kamar) {
    $id_penyewa = $data['id_penyewa'];
    $query_bayar = "SELECT * FROM pembayaran 
                    WHERE id_penyewa = '$id_penyewa' 
                    ORDER BY tgl_bayar DESC";
    $result_bayar = mysqli_query($koneksi, $query_bayar);
}

// --- SETUP LAYOUT ---
$page_title = 'Dashboard Penyewa';
ob_start();
?>
<style>
    /* --- CSS FIX: AGAR TULISAN TERLIHAT SAAT HOVER --- */
    
    /* 1. Tombol Dashboard (Hitam/Gelap) */
    .nav .btn-active {
        background-color: #111827 !important;
        color: #ffffff !important;
        border: 1px solid #111827 !important;
    }
    .nav .btn-active:hover {
        background-color: #374151 !important; 
        color: #ffffff !important;
    }

    /* 2. Tombol Profil (Biru) - BARU DITAMBAHKAN */
    .nav .btn-primary {
        background-color: #3b82f6 !important;
        border-color: #3b82f6 !important;
        color: #ffffff !important;
    }
    .nav .btn-primary:hover {
        background-color: #2563eb !important;
        color: #ffffff !important;
        transform: translateY(-2px);
    }

    /* 3. Tombol Logout (Merah) */
    .nav .btn-danger {
        background-color: #ef4444 !important;
        color: #ffffff !important;
        border: 1px solid #ef4444 !important;
        opacity: 1 !important;
    }
    .nav .btn-danger:hover {
        background-color: #dc2626 !important;
        color: #ffffff !important;
        transform: translateY(-2px);
    }

    /* 4. Reset umum untuk tombol */
    .btn-primary:hover, .btn-success:hover, .btn-danger:hover {
        color: #ffffff !important;
        opacity: 0.9;
    }
</style>

<nav class="nav">
    <a href="dashboard_penyewa.php" class="btn btn-active">
        <i class="fas fa-home"></i> Dashboard
    </a>
    
    <a href="profil.php" class="btn btn-primary">
        <i class="fas fa-user-circle"></i> Profil Saya
    </a>

    <a href="logout.php" class="btn btn-danger">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</nav>
<?php
$topbar_nav = ob_get_clean();
$show_topbar = true;
include '../includes/layout_top.php';
?>

<?php if (isset($_SESSION['alert_success'])) : ?>
    <div class="alert alert-success mb-4">
        <i class="fas fa-check-circle me-2"></i> <?php echo $_SESSION['alert_success']; ?>
    </div>
    <?php unset($_SESSION['alert_success']); ?>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <div class="row" style="align-items: center; justify-content: space-between;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; color: var(--jb-primary);">Halo, <?php echo htmlspecialchars($nama_user); ?>!</h2>
                <p class="muted">Selamat datang di dashboard penyewa.</p>
            </div>
            <div style="text-align: right;">
                <?php if ($sudah_punya_kamar) : ?>
                    <span class="badge badge-success" style="padding: 8px 16px;">
                        <i class="fas fa-check-circle"></i> Penghuni Aktif
                    </span>
                <?php else : ?>
                    <span class="badge badge-warning" style="padding: 8px 16px;">
                        <i class="fas fa-door-open"></i> Belum Punya Kamar (<?php echo $jumlah_kamar_tersedia; ?> Tersedia)
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!$sudah_punya_kamar) : ?>
    
    <div class="card">
        <div class="card-body center" style="padding: 4rem 2rem;">
            <div style="font-size: 5rem; color: #cbd5e1; margin-bottom: 1.5rem;">
                <i class="fas fa-door-open"></i>
            </div>
            <h2 class="mb-3">Anda Belum Memilih Kamar</h2>
            
            <?php if ($jumlah_kamar_tersedia > 0) : ?>
                <p class="muted mb-4" style="max-width: 500px; margin-left: auto; margin-right: auto;">
                    Saat ini terdapat <strong><?php echo $jumlah_kamar_tersedia; ?> kamar</strong> yang tersedia untuk Anda.
                    Silakan pilih kamar yang sesuai dengan keinginan Anda.
                </p>
                <a href="pilih_kamar.php" class="btn btn-primary" style="padding: 12px 30px; font-size: 16px;">
                    <i class="fas fa-search-location me-2"></i> Lihat & Pilih Kamar
                </a>
            <?php else : ?>
                <p class="muted mb-4" style="max-width: 500px; margin-left: auto; margin-right: auto; color: #ef4444;">
                    Mohon maaf, saat ini <strong>SEMUA KAMAR PENUH</strong>.
                    Silakan hubungi admin untuk informasi daftar tunggu (waiting list).
                </p>
                <a href="https://wa.me/6281335369420" target="_blank" class="btn btn-success">
                    <i class="fab fa-whatsapp me-2"></i> Hubungi Admin
                </a>
            <?php endif; ?>

        </div>
    </div>

<?php else : ?>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bed me-2"></i> Detail Kamar</h3>
            </div>
            <div class="card-body">
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <div style="font-size: 4rem; color: var(--jb-accent); margin-bottom: 0.5rem;">
                        <i class="fas fa-door-closed"></i>
                    </div>
                    <h2 style="font-size: 32px; font-weight: 800; color: var(--jb-primary);">
                        No. <?php echo htmlspecialchars($data['nomor_kamar']); ?>
                    </h2>
                    <p class="muted">Kamar Hunian Anda</p>
                </div>
                
                <div class="divider"></div>
                
                <div class="row" style="justify-content: space-between; margin-bottom: 10px;">
                    <span class="muted">Tanggal Masuk</span>
                    <strong><?php echo date('d F Y', strtotime($data['tgl_masuk'])); ?></strong>
                </div>
                <div class="row" style="justify-content: space-between;">
                    <span class="muted">Harga Sewa</span>
                    <strong style="color: var(--jb-accent);">Rp <?php echo number_format($data['harga_sewa'], 0, ',', '.'); ?> / bulan</strong>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-headset me-2"></i> Pusat Bantuan</h3>
            </div>
            <div class="card-body center" style="display: flex; flex-direction: column; justify-content: center; height: 100%;">
                <p class="mb-4">Mengalami kendala fasilitas atau pembayaran?</p>
                <a href="https://wa.me/6281335369420" target="_blank" class="btn btn-success w-full">
                    <i class="fab fa-whatsapp me-2"></i> Chat Admin (WhatsApp)
                </a>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-history me-2"></i> Riwayat Pembayaran</h3>
        </div>
        <div class="card-body">
            <?php if ($result_bayar && mysqli_num_rows($result_bayar) > 0) : ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while($bayar = mysqli_fetch_assoc($result_bayar)) : ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo date('d-m-Y', strtotime($bayar['tgl_bayar'])); ?></td>
                                <td><?php echo htmlspecialchars($bayar['keterangan']); ?></td>
                                <td>Rp <?php echo number_format($bayar['jumlah_bayar'], 0, ',', '.'); ?></td>
                                <td>
                                    <span class="badge <?php echo ($bayar['status_bayar'] == 'Lunas') ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo $bayar['status_bayar']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-receipt"></i></div>
                    <div class="empty-state-title">Belum Ada Transaksi</div>
                    <div class="empty-state-text">Data pembayaran Anda akan muncul di sini.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php endif; ?>

<?php include '../includes/layout_bottom.php'; ?>