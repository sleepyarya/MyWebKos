<?php
// File: admin/kamar.php

session_start();
include '../includes/koneksi.php';

// Cek Level Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php"); 
    exit();
}

$nama_admin = $_SESSION['name'];

// --- [BARU] AUTO-FIX STATUS KAMAR ---
// Logika: Jika status kamar 'Terisi', TAPI tidak ada data di tabel penyewa yang menempati kamar tersebut,
// maka ubah statusnya menjadi 'Kosong' dan hapus link id_penyewa di tabel kamar.
// Note: Status 'Perbaikan' TIDAK akan diganggu.
mysqli_query($koneksi, "
    UPDATE kamar k
    SET k.status = 'Kosong', k.id_penyewa = NULL
    WHERE k.status = 'Terisi'
    AND NOT EXISTS (
        SELECT 1 FROM penyewa p WHERE p.id_kamar = k.id_kamar
    )
");

// --- PENGATURAN PAGINATION ---
$limit = 10; // Jumlah baris per halaman
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $limit;

// 1. QUERY UNTUK MENGHITUNG TOTAL KAMAR (untuk pagination)
$sql_count = "SELECT COUNT(id_kamar) AS total FROM kamar";
$result_count = mysqli_query($koneksi, $sql_count);
$total_rows = mysqli_fetch_assoc($result_count)['total'];
$total_pages = ceil($total_rows / $limit);


// 2. QUERY UNTUK MENGAMBIL DATA KAMAR PER HALAMAN
$sql_kamar = "
    SELECT 
        k.id_kamar,
        k.nomor_kamar,
        k.harga_sewa,
        k.status,
        k.id_penyewa AS id_penyewa_utama,
        main_penyewa.nama AS nama_penyewa_utama,
        -- Menggunakan DISTINCT di GROUP_CONCAT agar nama penyewa tidak terduplikasi
        GROUP_CONCAT(
            DISTINCT CONCAT(p.nama, ' (ID: ', p.id_penyewa, ')') 
            ORDER BY p.id_penyewa 
            SEPARATOR ' | '
        ) AS list_penyewa,
        
        -- Kita tetap menjumlahkan semua pembayaran, termasuk yang ganda
        COALESCE(SUM(pembayaran_sub.jumlah_bayar), 0) AS total_dibayarkan_kamar
        
    FROM kamar k
    LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar
    LEFT JOIN penyewa main_penyewa ON k.id_penyewa = main_penyewa.id_penyewa
    -- JOIN ke pembayaran tetap dilakukan untuk menghitung total pembayaran
    LEFT JOIN pembayaran pembayaran_sub ON p.id_penyewa = pembayaran_sub.id_penyewa
    
    -- GROUP BY Kunci Kamar
    GROUP BY k.id_kamar, k.nomor_kamar, k.harga_sewa, k.status
    ORDER BY CAST(k.nomor_kamar AS SIGNED) ASC
    LIMIT $limit OFFSET $offset"; 

$result_kamar = mysqli_query($koneksi, $sql_kamar);

function format_rupiah($angka){
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

$page_title = 'Kelola Kamar | Kos Management';
$layout = 'app';
$show_topbar = false;
ob_start();
include '../includes/admin_nav.php';
$custom_nav = ob_get_clean();
include '../includes/layout_top.php';
echo $custom_nav;
?>

<style>
/* Kamar page-specific styles */
.app-shell {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.container {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.card {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;
}

.card-body {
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

/* Tambahkan style untuk badge Perbaikan */
.badge-warning {
    background-color: #f59e0b; /* Warna kuning/oranye */
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85em;
    font-weight: 600;
}
</style>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Kelola Kamar</h2>
        <p class="card-subtitle">Informasi kamar, status, dan ringkasan pembayaran (Halaman <?php echo $current_page; ?> dari <?php echo $total_pages; ?>)</p>
    </div>
    <div class="card-body">
        <?php if ($total_rows > 0) : ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID Kamar</th>
                            <th>Nomor Kamar</th>
                            <th>Penyewa Utama</th>
                            <th>Harga Sewa</th>
                            <th>Status</th>
                            <th>Penyewa Saat Ini (ID)</th>
                            <th>Total Pembayaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($data_kamar = mysqli_fetch_assoc($result_kamar)) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($data_kamar['id_kamar']); ?></td>
                                <td><strong><?php echo htmlspecialchars($data_kamar['nomor_kamar']); ?></strong></td>
                                <td>
                                    <?php 
                                    if (!empty($data_kamar['nama_penyewa_utama'])) {
                                        echo htmlspecialchars($data_kamar['nama_penyewa_utama']) . " (ID: " . htmlspecialchars($data_kamar['id_penyewa_utama']) . ")";
                                    } else {
                                        echo "<span class='muted'>Belum disetel</span>";
                                    }
                                    ?>
                                </td>
                                <td><?php echo format_rupiah($data_kamar['harga_sewa']); ?></td>
                                <td>
                                    <?php 
                                    $status_kamar = $data_kamar['status'] ?? '';

                                    if ($status_kamar === 'Terisi') : 
                                    ?>
                                        <span class="badge badge-success">Terisi</span>
                                    <?php elseif ($status_kamar === 'Perbaikan') : ?>
                                        <span class="badge badge-warning">Perbaikan</span>
                                    <?php else : // Kosong ?>
                                        <span class="badge badge-info">Kosong</span>
                                    <?php endif; ?>
                                    </td>
                                <td>
                                    <?php
                                    if ($data_kamar['list_penyewa']) {
                                        // Ganti pemisah ' | ' dengan <br> untuk tampilan baris baru
                                        $penyewa_formatted = str_replace(' | ', '<br>', htmlspecialchars($data_kamar['list_penyewa']));
                                        echo $penyewa_formatted;
                                    } else {
                                        echo "<span class='muted'>Belum Ada Penyewa</span>";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $total_bayar = $data_kamar['total_dibayarkan_kamar'] ?? 0;
                                    echo format_rupiah($total_bayar);
                                    ?>
                                </td>
                                <td>
                                    <div class="action-links">
                                        <a href="edit_kamar.php?id_kamar=<?php echo $data_kamar['id_kamar']; ?>" class="btn btn-success btn-sm">
                                            <i class="fas fa-edit"></i>
                                            <span>Edit</span>
                                        </a>
                                        <a href="hapus_kamar.php?id_kamar=<?php echo $data_kamar['id_kamar']; ?>" 
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Yakin ingin menghapus kamar nomor <?php echo htmlspecialchars($data_kamar['nomor_kamar']); ?> beserta seluruh datanya?');">
                                            <i class="fas fa-trash"></i>
                                            <span>Hapus</span>
                                        </a>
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
                        <a href="kamar.php?page=<?php echo $i; ?>" class="btn-pagination <?php echo $active_class; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>

        <?php else : ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="empty-state-title">Belum ada data kamar</div>
                <div class="empty-state-text">Silakan tambahkan kamar terlebih dahulu untuk menampilkan data.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>