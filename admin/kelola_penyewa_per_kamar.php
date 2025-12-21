<?php
// File: admin/kelola_penyewa_per_kamar.php

session_start();
include '../includes/koneksi.php';

// Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php"); 
    exit();
}

$nama_admin = $_SESSION['name'];

// --- 1. AMBIL ID KAMAR DARI URL ---
$id_kamar = isset($_GET['id_kamar']) ? mysqli_real_escape_string($koneksi, $_GET['id_kamar']) : null;

if (empty($id_kamar)) {
    header("Location: kamar.php");
    exit();
}

// --- 2. QUERY INFORMASI KAMAR ---
$sql_kamar_info = "
    SELECT 
        k.nomor_kamar, 
        k.harga_sewa,
        k.id_penyewa AS id_penyewa_utama,
        p_main.nama AS nama_penyewa_utama
    FROM kamar k
    LEFT JOIN penyewa p_main ON k.id_penyewa = p_main.id_penyewa
    WHERE k.id_kamar = '$id_kamar'
";
$result_kamar_info = mysqli_query($koneksi, $sql_kamar_info);
$kamar_info = mysqli_fetch_assoc($result_kamar_info);

if (!$kamar_info) {
    die("Kamar tidak ditemukan.");
}

$nomor_kamar = htmlspecialchars($kamar_info['nomor_kamar']);
$harga_sewa_rp = format_rupiah($kamar_info['harga_sewa']);
$penyewa_utama = $kamar_info['nama_penyewa_utama'] ? htmlspecialchars($kamar_info['nama_penyewa_utama']) : null;


// --- 3. QUERY DATA PENYEWA UNTUK KAMAR INI ---
$sql_penyewa = "
    SELECT 
        p.id_penyewa,
        p.nama,
        p.no_hp,          
        p.alamat,          
        p.tgl_masuk,
        COALESCE(SUM(b.jumlah_bayar), 0) AS total_dibayar
    FROM penyewa p
    LEFT JOIN pembayaran b ON p.id_penyewa = b.id_penyewa
    WHERE p.id_kamar = '$id_kamar'
    GROUP BY p.id_penyewa, p.nama, p.no_hp, p.alamat
    ORDER BY p.id_penyewa ASC 
";

$result_penyewa = mysqli_query($koneksi, $sql_penyewa);
$total_penyewa = mysqli_num_rows($result_penyewa);

function format_rupiah($angka){
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

$page_title = 'Penyewa Kamar ' . $nomor_kamar . ' | Kos Management';
$layout = 'app';
$show_topbar = false;
ob_start();
include '../includes/admin_nav.php';
$custom_nav = ob_get_clean();
include '../includes/layout_top.php';
echo $custom_nav;
?>

<style>
/* Penyewa per kamar page-specific styles */
.app-shell {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.container {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: var(--space-4);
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

.back-link {
    display: inline-flex;
    align-items: center;
    gap: var(--space-2);
    padding: var(--space-2) var(--space-4);
    background: var(--bg);
    color: var(--text-secondary);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    transition: var(--transition);
    margin-bottom: var(--space-4);
}

.back-link:hover {
    background: var(--surface);
    border-color: var(--border);
    color: var(--text);
}

/* Fix navbar transparency */
.topbar {
    position: sticky !important;
    top: 0 !important;
    z-index: 1000 !important;
    background: #ffffff !important;
    border-bottom: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
}

.topbar-inner {
    position: relative;
    overflow: visible !important;
    background: #ffffff !important;
}

.nav {
    position: relative;
    z-index: 1001;
    overflow: visible !important;
}

/* Perjelas nav container dan tombol */
.nav {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: var(--radius-lg);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
}

.nav .btn {
    background: #f8fafc !important;
    border: 1px solid #e5e7eb !important;
    color: #4b5563 !important;
    opacity: 1 !important;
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

.action-links {
    display: flex;
    gap: var(--space-2);
    flex-wrap: wrap;
}

.info-box {
    background: var(--bg);
    padding: var(--space-4);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    margin-bottom: var(--space-4);
    display: flex;
    justify-content: space-between;
    gap: var(--space-4);
    flex-wrap: wrap;
}

.info-box > div {
    display: flex;
    flex-direction: column;
    gap: var(--space-1);
}

.info-box strong {
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.info-box span {
    font-size: 14px;
    font-weight: 500;
    color: var(--text);
}
</style>

<a href="dashboard.php" class="back-link">
    <i class="fas fa-arrow-left"></i>
    <span>Kembali ke Dashboard</span>
</a>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Penyewa Kamar <?php echo htmlspecialchars($nomor_kamar); ?></h2>
        <p class="card-subtitle">Manajemen data penyewa yang menempati Kamar No. <?php echo htmlspecialchars($nomor_kamar); ?>.</p>
    </div>
    <div class="card-body">
        
        <?php 
        if (isset($_SESSION['alert_success'])) {
            echo '<div class="alert alert-success mb-4">' . htmlspecialchars($_SESSION['alert_success']) . '</div>';
            unset($_SESSION['alert_success']);
        }
        ?>
        <div class="info-box">
            <div>
                <strong>Nomor Kamar</strong>
                <span><?php echo $nomor_kamar; ?></span>
            </div>
            <div>
                <strong>Harga Sewa</strong>
                <span><?php echo $harga_sewa_rp; ?></span>
            </div>
            <div>
                <strong>Penyewa Utama</strong>
                <span>
                    <?php 
                    if ($penyewa_utama) {
                        echo $penyewa_utama;
                    } else {
                        echo "<span class='muted'>Belum disetel</span>";
                    }
                    ?>
                </span>
            </div>
            <div>
                <strong>Total Penyewa</strong>
                <span><?php echo $total_penyewa; ?></span>
            </div>
        </div>

        <?php if ($total_penyewa > 0) : ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID Penyewa</th>
                            <th>Nama</th>
                            <th>Tgl Masuk</th>
                            <th>No. HP</th>
                            <th>Alamat</th>
                            <th>Total Dibayar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($data_penyewa = mysqli_fetch_assoc($result_penyewa)) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($data_penyewa['id_penyewa']); ?></td>
                                <td><strong><?php echo htmlspecialchars($data_penyewa['nama']); ?></strong></td>
                                <td><?php echo htmlspecialchars(date('d-m-Y', strtotime($data_penyewa['tgl_masuk']))); ?></td>
                                <td><?php echo htmlspecialchars($data_penyewa['no_hp']); ?></td>
                                <td><?php echo htmlspecialchars($data_penyewa['alamat']); ?></td>
                                <td>
                                    <?php echo format_rupiah($data_penyewa['total_dibayar']); ?>
                                </td>
                                
                                <td>
                                    <div class="action-links">
                                        <a href="edit_penyewa.php?id_penyewa=<?php echo $data_penyewa['id_penyewa']; ?>" class="btn btn-success btn-sm">
                                            <i class="fas fa-edit"></i>
                                            <span>Edit</span>
                                        </a>
                                        
                                        <a href="hapus_penyewa.php?id_penyewa=<?php echo $data_penyewa['id_penyewa']; ?>&from_kamar=<?php echo $id_kamar; ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Yakin ingin menghapus data penyewa: <?php echo htmlspecialchars($data_penyewa['nama']); ?>?');">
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

        <?php else : ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-user-slash"></i>
                </div>
                <div class="empty-state-title">Tidak ada penyewa</div>
                <div class="empty-state-text">Kamar Nomor <?php echo htmlspecialchars($nomor_kamar); ?> saat ini tidak memiliki penyewa yang terdaftar.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>