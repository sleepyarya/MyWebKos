<?php
// File: admin/edit_kamar.php

session_start();
include '../includes/koneksi.php';

// Hanya admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

$pesan = "";
$data_kamar = null;

// --- A. Ambil Data Kamar DENGAN id_penyewa ---
// Ambil data kamar berdasarkan id_kamar (GET)
if (isset($_GET['id_kamar'])) {
    $id_kamar = mysqli_real_escape_string($koneksi, $_GET['id_kamar']);
    
    // **Tambahkan id_penyewa untuk pengecekan status kamar terisi**
    $sql_get = "SELECT id_kamar, nomor_kamar, harga_sewa, status, id_penyewa FROM kamar WHERE id_kamar = '$id_kamar' LIMIT 1";
    $result_get = mysqli_query($koneksi, $sql_get);

    if ($result_get && mysqli_num_rows($result_get) > 0) {
        $data_kamar = mysqli_fetch_assoc($result_get);
    } else {
        $pesan = "<span style='color:red;'>Data kamar tidak ditemukan!</span>";
    }
}

// Proses update (POST)
if (isset($_POST['edit_kamar'])) {
    $id_kamar = mysqli_real_escape_string($koneksi, $_POST['id_kamar']);
    $harga_sewa = mysqli_real_escape_string($koneksi, $_POST['harga_sewa']);
    $status_baru = mysqli_real_escape_string($koneksi, $_POST['status']);
    
    // Ambil ulang data kamar termasuk id_penyewa sebelum update
    $sql_check = "SELECT status, id_penyewa FROM kamar WHERE id_kamar = '$id_kamar' LIMIT 1";
    $result_check = mysqli_query($koneksi, $sql_check);
    $kamar_saat_ini = mysqli_fetch_assoc($result_check);
    
    $is_occupied = !empty($kamar_saat_ini['id_penyewa']); // TRUE jika id_penyewa ada

    // --- B. IMPLEMENTASI LOGIKA CONDITIONAL ---
    $valid_update = true;
    
    // 1. Tidak bisa ganti status jika kamar sedang Terisi
    if ($is_occupied && $kamar_saat_ini['status'] == 'Terisi' && $status_baru != 'Terisi') {
        $pesan = "<span style='color:red;'>Kamar sedang ditempati penyewa (ID: {$kamar_saat_ini['id_penyewa']}). Status tidak dapat diubah dari 'Terisi'. Harap pindahkan penyewa terlebih dahulu.</span>";
        $valid_update = false;
        $status_baru = 'Terisi'; // Paksa status tetap 'Terisi'
    }

    // 2. Tidak bisa diisi manual jadi Terisi jika id_penyewa NULL
    if (!$is_occupied && $status_baru == 'Terisi') {
        $pesan = "<span style='color:red;'>Kamar tidak memiliki penyewa. Status 'Terisi' hanya bisa diatur otomatis saat ada penempatan penyewa baru. Status dikembalikan ke 'Kosong'.</span>";
        $valid_update = false;
        $status_baru = 'Kosong'; // Paksa status kembali ke 'Kosong'
    }

    // 3. Bisa diubah ke Perbaikan jika kamar Kosong (sudah diizinkan jika valid_update = true)
    // Logika ini sudah tercakup. Jika kamar Kosong (!is_occupied), dia boleh diubah menjadi 'Kosong' atau 'Perbaikan'.

    // Lakukan update hanya jika lolos pengecekan
    if ($valid_update) {
        $sql_update = "
            UPDATE kamar 
            SET harga_sewa = '$harga_sewa',
                status = '$status_baru'
            WHERE id_kamar = '$id_kamar'
        ";

        if (mysqli_query($koneksi, $sql_update)) {
            $_SESSION['alert_success'] = "Data kamar berhasil diupdate!";
            header("Location: kamar.php");
            exit();
        } else {
            $pesan = "<span style='color:red;'>Gagal mengupdate data: " . mysqli_error($koneksi) . "</span>";
        }
    }
    
    // Reload data kamar untuk mengisi form setelah POST gagal atau ditolak
    $sql_get = "SELECT id_kamar, nomor_kamar, harga_sewa, status, id_penyewa FROM kamar WHERE id_kamar = '$id_kamar' LIMIT 1";
    $result_get = mysqli_query($koneksi, $sql_get);
    if ($result_get && mysqli_num_rows($result_get) > 0) {
        $data_kamar = mysqli_fetch_assoc($result_get);
        // Pastikan status pada form adalah status yang sudah divalidasi/dipaksa
        $data_kamar['status'] = $status_baru; 
    }
} 
// End Proses update (POST)

$page_title = 'Edit Kamar | Kos Management';
$layout = 'app';
$show_topbar = false;
ob_start();
include '../includes/admin_nav.php';
$custom_nav = ob_get_clean();
include '../includes/layout_top.php';
echo $custom_nav;

// Cek ulang status terisi untuk front-end (HTML)
$is_kamar_terisi = ($data_kamar && !empty($data_kamar['id_penyewa']) && $data_kamar['status'] == 'Terisi');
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
        <h2 class="card-title">Edit Kamar</h2>
        <p class="card-subtitle">Perbarui harga sewa dan status kamar</p>
    </div>
    <div class="card-body">
        <?php if ($pesan) { echo "<div class='alert alert-danger mb-4'>" . $pesan . "</div>"; } ?>
        
        <?php if ($data_kamar) : ?>
        <form method="POST" action="edit_kamar.php" class="form">
            <input type="hidden" name="id_kamar" value="<?php echo htmlspecialchars($data_kamar['id_kamar']); ?>">

            <div class="field">
                <label>Nomor Kamar</label>
                <input class="input" type="text" value="<?php echo htmlspecialchars($data_kamar['nomor_kamar']); ?>" disabled>
            </div>

            <div class="field">
                <label for="harga_sewa">Harga Sewa (Rp.)</label>
                <input class="input" type="number" id="harga_sewa" name="harga_sewa" 
                        value="<?php echo htmlspecialchars($data_kamar['harga_sewa']); ?>" required min="0">
            </div>

            <div class="field">
                <label for="status">Status Kamar</label>
                <?php if ($is_kamar_terisi) : ?>
                    <input class="input" type="text" value="Terisi (ID Penyewa: <?php echo htmlspecialchars($data_kamar['id_penyewa']); ?>)" disabled>
                    <input type="hidden" name="status" value="Terisi">
                    <p class="text-danger mt-2">⚠️ Status tidak bisa diubah karena kamar sedang ditempati.</p>
                <?php else : ?>
                    <select id="status" name="status" required>
                        <?php
                        // Jika kamar tidak terisi (Kosong atau Perbaikan)
                        // Pilihan yang valid adalah 'Kosong' dan 'Perbaikan'
                        $status_options = ['Kosong', 'Perbaikan']; 
                        
                        // Tambahkan 'Terisi' ke opsi HANYA jika kamar sudah memang Terisi (sebagai fallback/pencegah error)
                        // Namun karena di logika POST sudah ada pengecekan, kita fokus pada opsi yang valid untuk kamar kosong.
                        if ($data_kamar['status'] == 'Terisi') {
                            $status_options = ['Terisi', 'Kosong', 'Perbaikan'];
                        }
                        
                        foreach ($status_options as $opt) {
                            // Status 'Terisi' tidak boleh dipilih secara manual jika kamar kosong
                            if (empty($data_kamar['id_penyewa']) && $opt == 'Terisi') {
                                continue;
                            }
                            
                            $selected = ($data_kamar['status'] === $opt) ? 'selected' : '';
                            echo "<option value=\"{$opt}\" {$selected}>{$opt}</option>";
                        }
                        ?>
                    </select>
                <?php endif; ?>
            </div>

            <div class="row mt-4">
                <button type="submit" name="edit_kamar" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <span>Simpan Perubahan</span>
                </button>
                <a href="kamar.php" class="btn btn-ghost">Batal</a>
            </div>
        </form>
        <?php else : ?>
            <div class="alert alert-danger">Data kamar tidak ditemukan.</div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>