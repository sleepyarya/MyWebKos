<?php
// File: admin/dashboard.php

session_start();
// Pastikan path koneksi.php sudah benar, disesuaikan dengan struktur folder
include '../includes/koneksi.php'; 

// Cek otorisasi Admin (level = '1')
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php"); 
    exit();
}

$nama_admin = $_SESSION['name'];

// --- PENGATURAN PAGINATION ---
$limit = 10; // Jumlah baris per halaman
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $limit;

// 1. QUERY UNTUK MENGHITUNG TOTAL KAMAR (untuk pagination)
$sql_count = "SELECT COUNT(DISTINCT id_kamar) AS total FROM kamar";
$result_count = mysqli_query($koneksi, $sql_count);
$total_rows = mysqli_fetch_assoc($result_count)['total'];
$total_pages = ceil($total_rows / $limit);

// 2. QUERY UNTUK MENGAMBIL DATA KAMAR PER HALAMAN
$sql_kamar_penyewa = "
    SELECT 
        k.id_kamar,
        k.nomor_kamar,
        k.status,
        -- Menggabungkan Nama, Alamat, dan No. HP dari SEMUA penyewa di kamar ini
        GROUP_CONCAT(p.nama ORDER BY p.nama ASC SEPARATOR '<br>') AS list_nama_penyewa,
        GROUP_CONCAT(DATE_FORMAT(p.tgl_masuk, '%d-%m-%Y') ORDER BY p.nama ASC SEPARATOR '<br>') AS list_tgl_masuk,
        GROUP_CONCAT(p.alamat ORDER BY p.nama ASC SEPARATOR '<br>') AS list_alamat_penyewa,
        GROUP_CONCAT(p.no_hp ORDER BY p.nama ASC SEPARATOR '<br>') AS list_nohp_penyewa,
        
        -- Mengambil ID penyewa pertama untuk keperluan link aksi (jika diperlukan)
        MAX(p.id_penyewa) AS id_penyewa_utama
    FROM kamar k
    LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar
    
    -- Mengelompokkan hasil berdasarkan Kamar
    GROUP BY k.id_kamar, k.nomor_kamar, k.status
    
    -- Mengurutkan berdasarkan Nomor Kamar secara numerik
    ORDER BY CAST(k.nomor_kamar AS SIGNED) ASC
    
    -- Klausa LIMIT dan OFFSET untuk pagination
    LIMIT $limit OFFSET $offset"; 

$result_data = mysqli_query($koneksi, $sql_kamar_penyewa);

// --- QUERY TAMBAHAN: Data Statistik Dashboard ---
$total_kamar = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_kamar) AS total FROM kamar"))['total'];
$total_penyewa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_penyewa) AS total FROM penyewa"))['total'];
// Ambil total transaksi bulan ini
$bulan_ini = date('Y-m');
$q_transaksi_bulan_ini = mysqli_query($koneksi, "
    SELECT SUM(jumlah_bayar) AS total_transaksi 
    FROM pembayaran 
    WHERE status_bayar = 'Lunas' AND DATE_FORMAT(tgl_bayar, '%Y-%m') = '$bulan_ini'
");
$total_transaksi_bulan_ini = mysqli_fetch_assoc($q_transaksi_bulan_ini)['total_transaksi'] ?? 0;

$page_title = 'Dashboard Admin | Kos Management';
$layout = 'app';
$show_topbar = true;
ob_start();
include '../includes/admin_nav.php';
$topbar_nav = ob_get_clean();
include '../includes/layout_top.php';
?>

<style>
/* Dashboard-specific styles */
.app-shell {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.container {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: var(--space-5);
}

/* Perbesar teks sapaan di kartu dashboard utama */
.card.mb-20 .card-subtitle {
    font-size: 16px;
}

.card:nth-child(2) {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;
}

.card:nth-child(2) .card-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;
}

.table-wrap {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
}

.row-actions {
    display: flex;
    gap: var(--space-2);
    flex-wrap: wrap;
}

/* Highlight stat icons agar tidak blend dengan background */
.stat .icon {
    background: #e0e7ff !important;
    color: #1f2937 !important;
    border: 1px solid #c7d2fe;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

/* Fix navbar hover issue */
.topbar {
    position: sticky !important;
    top: 0 !important;
    z-index: 1000 !important;
    overflow: visible !important;
}

.topbar-inner {
    position: relative;
    overflow: visible !important;
}

.nav {
    position: relative;
    z-index: 1001;
    overflow: visible !important;
}

.nav .btn {
    position: relative;
    z-index: 1002;
    opacity: 1 !important;
    background: #f8fafc !important;
    border: 1px solid #e5e7eb !important;
    color: #4b5563 !important;
}

.nav .btn-ghost {
    background: #f8fafc !important;
    border: 1px solid #e5e7eb !important;
    color: #4b5563 !important;
    opacity: 1 !important;
}

.nav .btn-success {
    background: #16a34a !important;
    border: 1px solid #16a34a !important;
    color: #ffffff !important;
    opacity: 1 !important;
}

.nav .btn-danger {
    background: #ef4444 !important;
    border: 1px solid #ef4444 !important;
    color: #ffffff !important;
    opacity: 1 !important;
}

.nav .btn-active {
    background: #111827 !important;
    border: 1px solid #111827 !important;
    color: #ffffff !important;
    opacity: 1 !important;
}

.nav .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    z-index: 1003;
    opacity: 1 !important;
}

.nav .btn-ghost:hover {
    color: #1f2933 !important;
    background: #eaeff5 !important;
    border-color: #d1d5db !important;
    opacity: 1 !important;
}

.nav .btn-success:hover {
    color: #ffffff !important;
    background: #059669 !important;
    border-color: #059669 !important;
    opacity: 1 !important;
}

.nav .btn-danger:hover {
    color: #ffffff !important;
    background: #dc2626 !important;
    border-color: #dc2626 !important;
    opacity: 1 !important;
}

.nav .btn-active:hover {
    color: #ffffff !important;
    background: #111827 !important;
    border-color: #111827 !important;
    opacity: 1 !important;
}
</style>
<?php
if (isset($_SESSION['alert_success'])) {
    echo '<div class="alert alert-success mb-4">' . htmlspecialchars($_SESSION['alert_success']) . '</div>';
    unset($_SESSION['alert_success']);
}
?>

<div class="card mb-20">
    <div class="card-header">
        <h2 class="card-title">Dashboard Admin</h2>
        <p class="card-subtitle">Selamat datang kembali, <?php echo htmlspecialchars($nama_admin); ?>.</p>
    </div>
    <div class="card-body">
        <div class="grid grid-3">
            <div class="stat">
                <div class="label"><span class="icon"><i class="fa-solid fa-bed"></i></span> Total Kamar</div>
                <div class="value"><?php echo (int)$total_kamar; ?></div>
            </div>
            <div class="stat">
                <div class="label"><span class="icon"><i class="fa-solid fa-users"></i></span> Total Penyewa</div>
                <div class="value"><?php echo (int)$total_penyewa; ?></div>
            </div>
            <div class="stat">
                <div class="label"><span class="icon"><i class="fa-solid fa-receipt"></i></span> Transaksi Bulan Ini</div>
                <div class="value">Rp <?php echo number_format($total_transaksi_bulan_ini, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Penghuni Kos per Kamar</h2>
        <p class="card-subtitle">Data penyewa yang terdaftar pada setiap kamar (Halaman <?php echo $current_page; ?> dari <?php echo $total_pages; ?>)</p>
    </div>
    <div class="card-body">
        <?php if ($total_rows > 0) : ?>
            
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kamar</th>
                            <th>Nama Lengkap</th>
                            <th>Tgl Masuk</th>
                            <th>Alamat</th>
                            <th>No. HP</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = $offset + 1; // Nomor urut dimulai dari offset + 1
                        while($data_kamar = mysqli_fetch_assoc($result_data)) :
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><strong><?php echo htmlspecialchars($data_kamar['nomor_kamar'] ?? 'N/A'); ?></strong></td>
                                <td>
                                    <?php
                                    if ($data_kamar['list_nama_penyewa']) {
                                        echo $data_kamar['list_nama_penyewa'];
                                    } else {
                                        echo "<span class='muted'>Kosong</span>";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($data_kamar['list_tgl_masuk']) {
                                        echo $data_kamar['list_tgl_masuk'];
                                    } else {
                                        echo "-";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($data_kamar['list_alamat_penyewa']) {
                                        echo $data_kamar['list_alamat_penyewa'];
                                    } else {
                                        echo "-";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($data_kamar['list_nohp_penyewa']) {
                                        echo $data_kamar['list_nohp_penyewa'];
                                    } else {
                                        echo "-";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $penyewa_count = $data_kamar['list_nama_penyewa'] ? substr_count($data_kamar['list_nama_penyewa'], '<br>') + 1 : 0;
                                    ?>
                                    <div class="row row-actions">
                                        <?php if ($data_kamar['list_nama_penyewa']) : ?>
                                            <a href="kelola_penyewa_per_kamar.php?id_kamar=<?php echo $data_kamar['id_kamar']; ?>" class="btn btn-warning btn-sm">Kelola (<?php echo $penyewa_count; ?>)</a>
                                        <?php endif; ?>

                                        <?php // Batasi hanya 2 penyewa per kamar ?>
                                        <?php if ($penyewa_count < 2 && (($data_kamar['status'] ?? '') !== 'Perbaikan')) : ?>
                                            <a href="tambahpenyewa.php?id_kamar=<?php echo $data_kamar['id_kamar']; ?>" class="btn btn-success btn-sm">Tambah Slot</a>
                                        <?php endif; ?>

                                        <a href="hapus_kamar.php?id_kamar=<?php echo $data_kamar['id_kamar']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('PERINGATAN! Anda akan menghapus Kamar <?php echo htmlspecialchars($data_kamar['nomor_kamar']); ?> beserta SEMUA data penyewa di dalamnya. Lanjutkan?')">Hapus</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1) : ?>
            <div class="pagination-nav">
                <span class="muted">Menampilkan <?php echo ($offset + 1); ?>-<?php echo min($offset + $limit, $total_rows); ?> dari <?php echo $total_rows; ?> total kamar.</span>
                <div class="page-links">
                    <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                        <?php $active_class = ($i == $current_page) ? 'active' : ''; ?>
                        <a href="dashboard.php?page=<?php echo $i; ?>" class="btn-pagination <?php echo $active_class; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>

        <?php else : ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-inbox"></i>
                </div>
                <div class="empty-state-title">Belum ada data kamar</div>
                <div class="empty-state-text">Silakan kelola kamar terlebih dahulu untuk menampilkan data.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>