<?php
// File: admin/dashboard.php
// Update: Fix CSS Navbar Button agar terlihat jelas

session_start();
include '../includes/koneksi.php'; 

// Cek otorisasi Admin (level = '1')
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php"); 
    exit();
}

$nama_admin = $_SESSION['name'];

// ==========================================
// 1. LOGIKA: SIMPAN PENYEWA KE KAMAR (DARI MODAL)
// ==========================================
if (isset($_POST['simpan_ke_kamar'])) {
    $id_kamar_target = mysqli_real_escape_string($koneksi, $_POST['id_kamar']);
    $id_penyewa_target = mysqli_real_escape_string($koneksi, $_POST['id_penyewa']);

    if (!empty($id_kamar_target) && !empty($id_penyewa_target)) {
        mysqli_begin_transaction($koneksi);
        try {
            // A. Update Penyewa: Set Kamar & Tanggal Masuk Hari Ini
            $tgl_sekarang = date('Y-m-d');
            $sql_p = "UPDATE penyewa SET id_kamar = '$id_kamar_target', tgl_masuk = '$tgl_sekarang' WHERE id_penyewa = '$id_penyewa_target'";
            if (!mysqli_query($koneksi, $sql_p)) throw new Exception("Gagal update data penyewa.");

            // B. Update Status Kamar: Set Status Terisi
            // Cek apakah kamar ini sudah punya "penyewa utama"?
            $cek_k = mysqli_query($koneksi, "SELECT id_penyewa FROM kamar WHERE id_kamar = '$id_kamar_target'");
            $dat_k = mysqli_fetch_assoc($cek_k);
            
            // Jika kosong, set penyewa ini sebagai yang utama
            if (empty($dat_k['id_penyewa'])) {
                $sql_k = "UPDATE kamar SET status = 'Terisi', id_penyewa = '$id_penyewa_target' WHERE id_kamar = '$id_kamar_target'";
            } else {
                // Jika sudah ada, hanya pastikan status Terisi
                $sql_k = "UPDATE kamar SET status = 'Terisi' WHERE id_kamar = '$id_kamar_target'";
            }
            
            if (!mysqli_query($koneksi, $sql_k)) throw new Exception("Gagal update status kamar.");

            mysqli_commit($koneksi);
            $_SESSION['alert_success'] = "Berhasil menambahkan penyewa ke kamar!";
            
            // Refresh halaman
            header("Location: dashboard.php");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $_SESSION['alert_error'] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// --- PENGATURAN PAGINATION ---
$limit = 10; 
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $limit;

// --- DATA PENDUKUNG ---
// 1. Ambil Penyewa yang Belum Punya Kamar
$q_calon = mysqli_query($koneksi, "SELECT * FROM penyewa WHERE id_kamar IS NULL OR id_kamar = 0 ORDER BY nama ASC");
$list_calon_penyewa = [];
while($r = mysqli_fetch_assoc($q_calon)) {
    $list_calon_penyewa[] = $r;
}

// 2. Total Kamar untuk Pagination
$sql_count = "SELECT COUNT(DISTINCT id_kamar) AS total FROM kamar";
$result_count = mysqli_query($koneksi, $sql_count);
$total_rows = mysqli_fetch_assoc($result_count)['total'];
$total_pages = ceil($total_rows / $limit);

// 3. Query Utama Data Kamar + Penghuni
$sql_kamar_penyewa = "
    SELECT 
        k.id_kamar,
        k.nomor_kamar,
        k.status,
        k.kapasitas,
        GROUP_CONCAT(p.nama ORDER BY p.nama ASC SEPARATOR '<br>') AS list_nama_penyewa,
        GROUP_CONCAT(DATE_FORMAT(p.tgl_masuk, '%d-%m-%Y') ORDER BY p.nama ASC SEPARATOR '<br>') AS list_tgl_masuk,
        GROUP_CONCAT(p.alamat ORDER BY p.nama ASC SEPARATOR '<br>') AS list_alamat_penyewa,
        GROUP_CONCAT(p.no_hp ORDER BY p.nama ASC SEPARATOR '<br>') AS list_nohp_penyewa,
        COUNT(p.id_penyewa) as jumlah_penghuni
    FROM kamar k
    LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar
    GROUP BY k.id_kamar, k.nomor_kamar, k.status, k.kapasitas
    ORDER BY CAST(k.nomor_kamar AS SIGNED) ASC
    LIMIT $limit OFFSET $offset"; 

$result_data = mysqli_query($koneksi, $sql_kamar_penyewa);

// 4. Statistik Dashboard
$total_kamar = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_kamar) AS total FROM kamar"))['total'];
$total_penyewa_stat = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_penyewa) AS total FROM penyewa"))['total'];
$bulan_ini = date('Y-m');
$q_transaksi_bulan_ini = mysqli_query($koneksi, "SELECT SUM(jumlah_bayar) AS total_transaksi FROM pembayaran WHERE status_bayar = 'Lunas' AND DATE_FORMAT(tgl_bayar, '%Y-%m') = '$bulan_ini'");
$total_transaksi_bulan_ini = mysqli_fetch_assoc($q_transaksi_bulan_ini)['total_transaksi'] ?? 0;

$page_title = 'Dashboard Admin | Kos Management';
$layout = 'app';
$show_topbar = false; // Disable default topbar wrapper
ob_start();
include '../includes/admin_nav.php';
$custom_nav = ob_get_clean();

include '../includes/layout_top.php';
echo $custom_nav; // Output the navbar manually
?>

<style>
/* --- FIX NAVBAR BUTTON VISIBILITY --- */
/* Tombol Biasa (Misal: Kelola Penyewa, dll) */
.nav .btn {
    background-color: #f3f4f6 !important; /* Abu-abu terang */
    color: #1f2937 !important;           /* Teks Gelap */
    border: 1px solid #d1d5db !important;
}
.nav .btn:hover {
    background-color: #e5e7eb !important;
    color: #000000 !important;
}

/* Tombol Aktif (Dashboard) */
.nav .btn-active {
    background-color: #111827 !important; /* Hitam/Gelap */
    color: #ffffff !important;           /* Teks Putih */
    border-color: #111827 !important;
}
.nav .btn-active:hover {
    background-color: #000000 !important;
    color: #ffffff !important;
}

/* Tombol Logout (Merah) */
.nav .btn-danger {
    background-color: #ef4444 !important; /* Merah */
    color: #ffffff !important;           /* Teks Putih */
    border-color: #ef4444 !important;
}
.nav .btn-danger:hover {
    background-color: #dc2626 !important;
    color: #ffffff !important;
}

/* Style Modal Popup */
.modal-overlay {
    display: none;
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    align-items: center; justify-content: center;
}
.modal-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    width: 90%; max-width: 500px;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}
.modal-active { display: flex; }

/* Dashboard Styles */
.app-shell { min-height: 100vh; display: flex; flex-direction: column; }
.container { flex: 1; display: flex; flex-direction: column; gap: var(--space-5); }
.card.mb-20 .card-subtitle { font-size: 16px; }
.table-wrap { flex: 1; min-height: 0; overflow-y: auto; }
.row-actions { display: flex; gap: var(--space-2); flex-wrap: wrap; }
.stat .icon { background: #e0e7ff !important; color: #1f2937 !important; border: 1px solid #c7d2fe; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); }

/* Fix Navbar Z-Index */
.topbar { position: sticky !important; top: 0 !important; z-index: 1000 !important; overflow: visible !important; }
.nav { position: relative; z-index: 1001; overflow: visible !important; }
</style>

<?php
if (isset($_SESSION['alert_success'])) {
    echo '<div class="alert alert-success mb-4">' . htmlspecialchars($_SESSION['alert_success']) . '</div>';
    unset($_SESSION['alert_success']);
}
if (isset($_SESSION['alert_error'])) {
    echo '<div class="alert alert-danger mb-4">' . htmlspecialchars($_SESSION['alert_error']) . '</div>';
    unset($_SESSION['alert_error']);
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
                <div class="value"><?php echo (int)$total_penyewa_stat; ?></div>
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
                        $no = $offset + 1;
                        while($data_kamar = mysqli_fetch_assoc($result_data)) :
                            $kapasitas = isset($data_kamar['kapasitas']) ? (int)$data_kamar['kapasitas'] : 1;
                            $terisi = (int)$data_kamar['jumlah_penghuni'];
                            
                            if ($terisi > $kapasitas) $kapasitas = $terisi;
                            $sisa_slot = $kapasitas - $terisi;
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($data_kamar['nomor_kamar'] ?? 'N/A'); ?></strong><br>
                                    <span class="badge <?php echo ($sisa_slot > 0) ? 'badge-success' : 'badge-danger'; ?>" style="font-size: 10px;">
                                        <?php echo ($sisa_slot > 0) ? "Sisa $sisa_slot Slot" : "Penuh"; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo $data_kamar['list_nama_penyewa'] ? $data_kamar['list_nama_penyewa'] : "<span class='muted'>Kosong</span>"; ?>
                                </td>
                                <td>
                                    <?php echo $data_kamar['list_tgl_masuk'] ? $data_kamar['list_tgl_masuk'] : "-"; ?>
                                </td>
                                <td>
                                    <?php echo $data_kamar['list_alamat_penyewa'] ? $data_kamar['list_alamat_penyewa'] : "-"; ?>
                                </td>
                                <td>
                                    <?php echo $data_kamar['list_nohp_penyewa'] ? $data_kamar['list_nohp_penyewa'] : "-"; ?>
                                </td>
                                <td>
                                    <div class="row row-actions">
                                        <?php if ($data_kamar['list_nama_penyewa']) : ?>
                                            <a href="kelola_penyewa_per_kamar.php?id_kamar=<?php echo $data_kamar['id_kamar']; ?>" class="btn btn-warning btn-sm">Kelola (<?php echo $terisi; ?>)</a>
                                        <?php endif; ?>

                                        <?php if ($sisa_slot > 0 && ($data_kamar['status'] !== 'Perbaikan')) : ?>
                                            <button type="button" class="btn btn-success btn-sm" 
                                                    onclick="bukaModal('<?php echo $data_kamar['id_kamar']; ?>', '<?php echo $data_kamar['nomor_kamar']; ?>')">
                                                <i class="fas fa-plus"></i> Tambah
                                            </button>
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
                <span class="muted">Halaman <?php echo $current_page; ?> dari <?php echo $total_pages; ?></span>
                <div class="page-links">
                    <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                        <a href="dashboard.php?page=<?php echo $i; ?>" class="btn-pagination <?php echo ($i == $current_page) ? 'active' : ''; ?>"><?php echo $i; ?></a>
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

<div id="modalPilihPenyewa" class="modal-overlay">
    <div class="modal-box">
        <h3 class="mb-2" style="font-weight:700;">Isi Kamar No. <span id="spanNomorKamar"></span></h3>
        <p class="muted mb-4">Pilih penyewa untuk dimasukkan ke kamar ini.</p>
        
        <form action="" method="POST">
            <input type="hidden" name="id_kamar" id="inputIdKamar">
            
            <div class="field mb-4">
                <label class="required" style="font-weight:600; margin-bottom:5px; display:block;">Pilih Penyewa</label>
                <select name="id_penyewa" class="input" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                    <option value="">-- Pilih Penyewa --</option>
                    <?php if (count($list_calon_penyewa) > 0) : ?>
                        <?php foreach($list_calon_penyewa as $c) : ?>
                            <option value="<?php echo $c['id_penyewa']; ?>">
                                <?php echo htmlspecialchars($c['nama']); ?> (HP: <?php echo $c['no_hp']; ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <option value="" disabled>Semua penyewa sudah punya kamar</option>
                    <?php endif; ?>
                </select>
                <div style="margin-top:8px; font-size:13px; color:#64748b;">
                    <i class="fas fa-info-circle"></i> Tidak ada nama di list? 
                    <a href="tambahpenyewa.php?view=add" style="color:#3b82f6; text-decoration:none; font-weight:600;">Input Penyewa Baru</a>
                </div>
            </div>

            <div style="text-align: right; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-ghost" onclick="tutupModal()">Batal</button>
                <button type="submit" name="simpan_ke_kamar" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModal(idKamar, noKamar) {
    document.getElementById('inputIdKamar').value = idKamar;
    document.getElementById('spanNomorKamar').innerText = noKamar;
    document.getElementById('modalPilihPenyewa').classList.add('modal-active');
}

function tutupModal() {
    document.getElementById('modalPilihPenyewa').classList.remove('modal-active');
}

window.onclick = function(e) {
    var modal = document.getElementById('modalPilihPenyewa');
    if (e.target == modal) {
        tutupModal();
    }
}
</script>

<?php include '../includes/layout_bottom.php'; ?>