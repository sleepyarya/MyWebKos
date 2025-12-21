<?php
// File: admin/kelola_pembayaran.php

session_start();
include '../includes/koneksi.php'; 

if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

// Alert messages will be displayed in the template

$view = isset($_GET['view']) ? $_GET['view'] : 'list';

$status_bayar_map = [
    'Lunas' => 'Lunas',
    'Pending' => 'Menunggu Pembayaran'
];

$page_title = 'Kelola Pembayaran | Kos Management';
$layout = 'app';
$show_topbar = false;
ob_start();
include '../includes/admin_nav.php';
$custom_nav = ob_get_clean();
include '../includes/layout_top.php';
echo $custom_nav;
?>

<style>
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

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Kelola Pembayaran</h2>
        <p class="card-subtitle">Daftar transaksi pembayaran dan pengelolaan tagihan</p>
    </div>
    <div class="card-body">
        <?php
        switch ($view) {
            case 'list':
                // --- PENGATURAN PAGINATION ---
                $limit = 15; // Jumlah baris per halaman
                $current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
                $offset = ($current_page - 1) * $limit;

                // 1. QUERY UNTUK MENGHITUNG TOTAL BARIS
                $sql_count = "
                    SELECT COUNT(p.id_tagihan) AS total 
                    FROM pembayaran p
                    JOIN penyewa s ON p.id_penyewa = s.id_penyewa
                ";
                $result_count = mysqli_query($koneksi, $sql_count);
                $total_rows = mysqli_fetch_assoc($result_count)['total'];
                $total_pages = ceil($total_rows / $limit);

                // 2. QUERY UNTUK MENGAMBIL DATA DENGAN LIMIT DAN OFFSET
                $query = mysqli_query($koneksi, "
                    SELECT p.*, s.nama AS nama_penyewa 
                    FROM pembayaran p
                    JOIN penyewa s ON p.id_penyewa = s.id_penyewa
                    ORDER BY p.tgl_bayar DESC
                    LIMIT $limit OFFSET $offset
                ");
                ?>
                <div class="row mb-4">
                    <a href="tambah_pembayaran.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        <span>Tambah Pembayaran</span>
                    </a>
                </div>
                
                <?php if($total_rows > 0) : ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>ID Tagihan</th>
                                <th>Nama Penyewa</th>
                                <th>Tanggal Bayar</th>
                                <th>Jumlah (Rp.)</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = $offset + 1; // Nomor urut dimulai dari offset + 1
                            while ($data = mysqli_fetch_array($query)) {
                                $db_status = $data['status_bayar'];
                                $display_status = $status_bayar_map[$db_status] ?? $db_status;
                                
                                // Tentukan kelas CSS berdasarkan status
                                $status_class = '';
                                if ($db_status === 'Lunas') {
                                    $status_class = 'status-lunas';
                                } elseif ($db_status === 'Pending') {
                                    $status_class = 'status-pending';
                                }
                                
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo htmlspecialchars($data['id_tagihan']); ?></td>
                                    <td><?php echo htmlspecialchars($data['nama_penyewa']); ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($data['tgl_bayar'])); ?></td>
                                    <td><?php echo number_format($data['jumlah_bayar'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($data['metode_bayar']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars($display_status); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($data['keterangan']); ?></td>
                                    <td>
                                        <div class="row">
                                            <a href="edit_pembayaran.php?id_tagihan=<?php echo $data['id_tagihan']; ?>" class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i>
                                                <span>Edit</span>
                                            </a>
                                            <a href="?view=hapus&id_tagihan=<?php echo $data['id_tagihan']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                                <i class="fas fa-trash"></i>
                                                <span>Hapus</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($total_pages > 1) : ?>
                <div class="pagination-nav">
                    <span class="muted">Menampilkan <?php echo ($offset + 1); ?>-<?php echo min($offset + $limit, $total_rows); ?> dari <?php echo $total_rows; ?> total transaksi.</span>
                    <div class="page-links">
                        <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                            <?php $active_class = ($i == $current_page) ? 'active' : ''; ?>
                            <a href="kelola_pembayaran.php?view=list&page=<?php echo $i; ?>" class="btn-pagination <?php echo $active_class; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php else : ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div class="empty-state-title">Tidak ada data pembayaran</div>
                        <div class="empty-state-text">Belum ada transaksi pembayaran yang tercatat.</div>
                    </div>
                <?php endif; ?>
                
                <?php
                break;

            case 'hapus':
                if (isset($_GET['id_tagihan'])) {
                    $id_tagihan = mysqli_real_escape_string($koneksi, $_GET['id_tagihan']);
                    // Pastikan Anda menggunakan Primary Key tabel pembayaran di sini jika Anda sudah memperbaikinya.
                    // Jika Primary Key Anda adalah id_tagihan (seperti yang ditunjukkan), query ini sudah benar.
                    $delete = mysqli_query($koneksi, "DELETE FROM pembayaran WHERE id_tagihan='$id_tagihan'");

                    if ($delete) {
                        $_SESSION['alert_success'] = "Data pembayaran dengan ID Tagihan {$id_tagihan} berhasil dihapus!";
                    } else {
                        $_SESSION['alert_success'] = "Gagal menghapus data: " . mysqli_error($koneksi);
                    }
                    echo '<meta http-equiv="refresh" content="0;url=kelola_pembayaran.php">';
                } else {
                    echo '<meta http-equiv="refresh" content="0;url=kelola_pembayaran.php">';
                }
                break;

            default:
                echo "<div class='alert alert-danger'>Halaman tidak ditemukan.</div>";
                break;
        }
        ?>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>