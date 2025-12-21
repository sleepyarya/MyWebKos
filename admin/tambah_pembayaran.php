<?php
// File: admin/tambah_pembayaran.php

session_start();
include '../includes/koneksi.php'; 

if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

$pesan = "";

if (isset($_POST['tambah_pembayaran'])) {
    // ID Tagihan unik buatan (dipertahankan karena ada di DB Anda)
    $id_tagihan = substr(md5(uniqid(rand(), true)), 0, 10); 
    
    $id_penyewa = mysqli_real_escape_string($koneksi, trim($_POST['id_penyewa'] ?? ''));
    $bulan_bayar_nama = mysqli_real_escape_string($koneksi, trim($_POST['bulan_bayar_nama'] ?? ''));
    $tahun_bayar = mysqli_real_escape_string($koneksi, trim($_POST['tahun_bayar'] ?? ''));
    $jumlah_bayar = mysqli_real_escape_string($koneksi, trim($_POST['jumlah_bayar'] ?? ''));
    $metode_bayar = mysqli_real_escape_string($koneksi, trim($_POST['metode_bayar'] ?? ''));
    $keterangan_input = mysqli_real_escape_string($koneksi, trim($_POST['keterangan'] ?? '')); // Catatan tambahan dari user
    $status_bayar = mysqli_real_escape_string($koneksi, trim($_POST['status_bayar'] ?? ''));
    $tgl_bayar = date("Y-m-d"); 

    // --- PENTING: OTOMATIS MEMBUAT KETERANGAN LENGKAP ---
    $keterangan_auto = "Pembayaran sewa bulan {$bulan_bayar_nama} {$tahun_bayar}";
    // Gabungkan dengan keterangan input jika ada
    if (!empty($keterangan_input)) {
        $keterangan_auto .= " (" . $keterangan_input . ")";
    }
    
    if (empty($id_penyewa) || empty($bulan_bayar_nama) || empty($tahun_bayar) || empty($jumlah_bayar) || empty($metode_bayar) || empty($status_bayar)) {
        $pesan = "<span style='color:red;'>Semua field wajib diisi.</span>";
    } else {
        // --- VALIDASI DUPLIKASI (untuk mencegah bayar ganda di bulan yang sama) ---
        // Kita cek apakah ada tagihan LUNAS yang menggunakan bulan/tahun yang sama untuk penyewa ini
        $cek_duplikat_q = mysqli_query($koneksi, "
            SELECT COUNT(*) 
            FROM pembayaran 
            WHERE id_penyewa='$id_penyewa' 
            AND status_bayar = 'Lunas'
            AND keterangan LIKE '%bulan {$bulan_bayar_nama} {$tahun_bayar}%'
        ");
        $count_duplikat = mysqli_fetch_row($cek_duplikat_q)[0];

        if ($count_duplikat > 0) {
            $pesan = "<span style='color:red;'>Pembayaran untuk bulan **{$bulan_bayar_nama} {$tahun_bayar}** oleh penyewa ini sudah tercatat sebagai LUNAS.</span>";
        } else {
            
            $sql_insert = "INSERT INTO pembayaran 
                           (id_tagihan, id_penyewa, tgl_bayar, jumlah_bayar, metode_bayar, keterangan, status_bayar) 
                           VALUES 
                           ('$id_tagihan', '$id_penyewa', '$tgl_bayar', '$jumlah_bayar', '$metode_bayar', '$keterangan_auto', '$status_bayar')"; // Menggunakan $keterangan_auto

            if (mysqli_query($koneksi, $sql_insert)) {
                $q_nama = mysqli_query($koneksi, "SELECT nama FROM penyewa WHERE id_penyewa='$id_penyewa'");
                $nama_penyewa = mysqli_fetch_assoc($q_nama)['nama'] ?? 'Penyewa';
                $_SESSION['alert_success'] = "Transaksi pembayaran {$bulan_bayar_nama} {$tahun_bayar} dari **" . htmlspecialchars($nama_penyewa) . "** berhasil dicatat!";
                header("Location: kelola_pembayaran.php?view=list"); 
                exit();
            } else {
                $pesan = "<span style='color:red;'>Gagal mencatat pembayaran: " . mysqli_error($koneksi) . "</span><br><small>Pastikan Primary Key di tabel pembayaran adalah AUTO_INCREMENT.</small>";
            }
        }
    }
}

// ... (Bagian array dan query tetap sama)
$query_penyewa = mysqli_query($koneksi, "SELECT id_penyewa, nama FROM penyewa ORDER BY nama ASC");
$metode_bayar_array = ['Transfer Bank', 'Tunai', 'E-Wallet'];
$status_bayar_map = ['Lunas' => 'Lunas', 'Pending' => 'Menunggu Pembayaran'];
$bulan_array = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
?>

<?php
$page_title = 'Catat Pembayaran | Kos Management';
$layout = 'app';
$show_topbar = false;
ob_start();
include '../includes/admin_nav.php';
$custom_nav = ob_get_clean();
include '../includes/layout_top.php';
echo $custom_nav;
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Catat Pembayaran</h2>
        <p class="card-subtitle">Input transaksi pembayaran sewa untuk penyewa</p>
    </div>
    <div class="card-body">
        <?php if ($pesan) { echo "<div class='alert alert-danger mb-16'>" . $pesan . "</div>"; } ?>

        <form method="POST" action="tambah_pembayaran.php" class="form">
            <div class="field">
                <label for="id_penyewa">Pilih Penyewa</label>
                <select id="id_penyewa" name="id_penyewa" required>
                    <option value="">-- Pilih Penyewa --</option>
                    <?php
                    mysqli_data_seek($query_penyewa, 0);
                    while ($p = mysqli_fetch_array($query_penyewa)) {
                        $selected = (($_POST['id_penyewa'] ?? '') == $p['id_penyewa']) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($p['id_penyewa']) . "' {$selected}>" . htmlspecialchars($p['nama']) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="bulan_bayar_nama">Bulan Transaksi</label>
                    <select id="bulan_bayar_nama" name="bulan_bayar_nama" required>
                        <option value="">-- Pilih Bulan --</option>
                        <?php
                        foreach ($bulan_array as $bulan) {
                            $selected = (($_POST['bulan_bayar_nama'] ?? '') == $bulan) ? 'selected' : '';
                            echo "<option value='{$bulan}' {$selected}>{$bulan}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tahun_bayar">Tahun Transaksi</label>
                    <select id="tahun_bayar" name="tahun_bayar" required>
                         <option value="">-- Pilih Tahun --</option>
                        <?php
                        $tahun_sekarang = date("Y");
                        for ($i = $tahun_sekarang; $i >= $tahun_sekarang - 2; $i--) {
                             $selected = (($_POST['tahun_bayar'] ?? '') == $i) ? 'selected' : '';
                            echo "<option value='{$i}' {$selected}>{$i}</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="jumlah_bayar">Jumlah Pembayaran (Rp.)</label>
                <input class="input" type="number" id="jumlah_bayar" name="jumlah_bayar" placeholder="Contoh: 500000" required min="1000" value="<?php echo htmlspecialchars($_POST['jumlah_bayar'] ?? ''); ?>">
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="metode_bayar">Metode Pembayaran</label>
                    <select id="metode_bayar" name="metode_bayar" required>
                        <option value="">-- Pilih Metode --</option>
                        <?php foreach ($metode_bayar_array as $metode) { $selected = (($_POST['metode_bayar'] ?? '') == $metode) ? 'selected' : ''; echo "<option value='{$metode}' {$selected}>{$metode}</option>"; } ?>
                    </select>
                </div>
                <div class="field">
                    <label for="status_bayar">Status Pembayaran</label>
                    <select id="status_bayar" name="status_bayar" required>
                        <option value="">-- Pilih Status --</option>
                        <?php foreach ($status_bayar_map as $db_value => $display_value) { $selected = (($_POST['status_bayar'] ?? 'Pending') == $db_value) ? 'selected' : ''; echo "<option value='{$db_value}' {$selected}>{$display_value}</option>"; } ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="keterangan">Keterangan Tambahan (Opsional)</label>
                <textarea id="keterangan" name="keterangan" rows="3" placeholder="Contoh: Deposit kunci, atau catatan khusus lainnya. (Bulan/Tahun akan otomatis dicatat)."><?php echo htmlspecialchars($_POST['keterangan'] ?? ''); ?></textarea>
            </div>

            <p class="muted mt-0">Tanggal Catat Transaksi: <strong><?php echo date("d M Y"); ?></strong> (Otomatis Hari Ini)</p>

            <div class="row mt-16">
                <button type="submit" name="tambah_pembayaran" class="btn btn-primary" onclick="return confirm('Catat transaksi ini?')">Catat Pembayaran</button>
                <a href="kelola_pembayaran.php?view=list" class="btn btn-ghost">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>