<?php
// File: admin/edit_pembayaran.php

session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

$pesan = "";
$data_pembayaran = null;
$id_tagihan = null;

if (isset($_GET['id_tagihan'])) {
    $id_tagihan = mysqli_real_escape_string($koneksi, $_GET['id_tagihan']);
    $sql_get = "SELECT * FROM pembayaran WHERE id_tagihan = '$id_tagihan'";
    $result_get = mysqli_query($koneksi, $sql_get);
    if (mysqli_num_rows($result_get) > 0) {
        $data_pembayaran = mysqli_fetch_assoc($result_get);
    } else {
        $pesan = "<span style='color:red;'>Data pembayaran tidak ditemukan!</span>";
    }
}

if (isset($_POST['edit_pembayaran'])) {
    $id_tagihan = mysqli_real_escape_string($koneksi, $_POST['id_tagihan']);
    $jumlah_bayar = mysqli_real_escape_string($koneksi, $_POST['jumlah_bayar']);
    $metode_bayar = mysqli_real_escape_string($koneksi, $_POST['metode_bayar']);
    $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    $status_bayar = mysqli_real_escape_string($koneksi, $_POST['status_bayar']);

    $sql_update = "UPDATE pembayaran SET 
                   jumlah_bayar = '$jumlah_bayar', 
                   metode_bayar = '$metode_bayar', 
                   keterangan = '$keterangan', 
                   status_bayar = '$status_bayar'
                   WHERE id_tagihan = '$id_tagihan'";

    if (mysqli_query($koneksi, $sql_update)) {
        $_SESSION['alert_success'] = "Data pembayaran berhasil diupdate!";
        header("Location: kelola_pembayaran.php?view=list");
        exit();
    } else {
        $pesan = "<span style='color:red;'>Gagal mengupdate data: " . mysqli_error($koneksi) . "</span>";
    }
}
?>

<?php
$page_title = 'Edit Pembayaran | Kos Management';
$layout = 'app';
$show_topbar = false;
ob_start();
include '../includes/admin_nav.php';
$custom_nav = ob_get_clean();
include '../includes/layout_top.php';
echo $custom_nav;
?>

<style>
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

/* Perjelas background nav dan tombol */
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
</style>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Edit Pembayaran</h2>
        <p class="card-subtitle">Perbarui metode, status, jumlah, dan catatan transaksi</p>
    </div>
    <div class="card-body">
        <?php if ($pesan) { echo "<div class='alert alert-danger mb-16'>" . $pesan . "</div>"; } ?>

        <?php if ($data_pembayaran) : ?>
        <form method="POST" action="edit_pembayaran.php" class="form">
            <input type="hidden" name="id_tagihan" value="<?php echo htmlspecialchars($data_pembayaran['id_tagihan']); ?>">

            <div class="field">
                <label for="jumlah_bayar">Jumlah Pembayaran (Rp.)</label>
                <input class="input" type="number" id="jumlah_bayar" name="jumlah_bayar" value="<?php echo htmlspecialchars($data_pembayaran['jumlah_bayar']); ?>" required min="1000">
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="metode_bayar">Metode Pembayaran</label>
                    <select id="metode_bayar" name="metode_bayar" required>
                        <option value="Transfer Bank" <?php echo ($data_pembayaran['metode_bayar'] == 'Transfer Bank' ? 'selected' : ''); ?>>Transfer Bank</option>
                        <option value="Tunai" <?php echo ($data_pembayaran['metode_bayar'] == 'Tunai' ? 'selected' : ''); ?>>Tunai</option>
                        <option value="E-Wallet" <?php echo ($data_pembayaran['metode_bayar'] == 'E-Wallet' ? 'selected' : ''); ?>>E-Wallet</option>
                    </select>
                </div>
                <div class="field">
                    <label for="status_bayar">Status Pembayaran</label>
                    <select id="status_bayar" name="status_bayar" required>
                        <option value="Lunas" <?php echo ($data_pembayaran['status_bayar'] == 'Lunas' ? 'selected' : ''); ?>>Lunas</option>
                        <option value="Pending" <?php echo ($data_pembayaran['status_bayar'] == 'Pending' ? 'selected' : ''); ?>>Pending</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="keterangan">Keterangan/Catatan</label>
                <textarea id="keterangan" name="keterangan" rows="3" required><?php echo htmlspecialchars($data_pembayaran['keterangan']); ?></textarea>
            </div>

            <div class="row mt-16">
                <button type="submit" name="edit_pembayaran" class="btn btn-primary">Simpan Perubahan</button>
                <a href="kelola_pembayaran.php?view=list" class="btn btn-ghost">Batal</a>
            </div>
        </form>
        <?php else : ?>
            <div class="alert alert-danger">Data pembayaran tidak ditemukan.</div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>