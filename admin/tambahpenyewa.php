<?php
// File: admin/tambahpenyewa.php

session_start();
include '../includes/koneksi.php'; 
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Cek otorisasi Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php"); 
    exit();
}

$pesan = "";
$default_id_kamar = null;
$kamar_disabled = false;

// Cek apakah ada parameter id_kamar dari URL (misal: dari dashboard)
if (isset($_GET['id_kamar'])) {
    $default_id_kamar = mysqli_real_escape_string($koneksi, $_GET['id_kamar']);
    $kamar_disabled = true; // Set flag untuk menonaktifkan dropdown
}

// --- Bagian 1: Proses INSERT data ---
if (isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $tgl_masuk = isset($_POST['tgl_masuk']) && $_POST['tgl_masuk'] !== ''
        ? mysqli_real_escape_string($koneksi, $_POST['tgl_masuk'])
        : date('Y-m-d'); // default ke hari ini jika tidak diisi
    $id_kamar = mysqli_real_escape_string($koneksi, $_POST['id_kamar']); // Ambil dari hidden input
    $inserted_id_penyewa = null;

    // Cek status kamar (maintenance / perbaikan)
    $sql_status_kamar = "SELECT status, nomor_kamar FROM kamar WHERE id_kamar = '$id_kamar' LIMIT 1";
    $res_status_kamar = mysqli_query($koneksi, $sql_status_kamar);
    $kamar_row = $res_status_kamar ? mysqli_fetch_assoc($res_status_kamar) : null;

    if ($kamar_row && ($kamar_row['status'] ?? '') === 'Perbaikan') {
        $pesan = "<span style='color:red;'>Gagal menambahkan penyewa. Kamar " . htmlspecialchars($kamar_row['nomor_kamar'] ?? '') . " sedang Perbaikan (maintenance) sehingga tidak bisa diinput data.</span>";
    } else {

        // Validasi sederhana: Pastikan kamar tidak over-capacity (Opsional, tapi disarankan)
        $sql_count = "SELECT COUNT(*) AS total_penyewa FROM penyewa WHERE id_kamar = '$id_kamar'";
        $res_count = mysqli_query($koneksi, $sql_count);
        $count = mysqli_fetch_assoc($res_count)['total_penyewa'];

        if ($count >= 2) { // Asumsi max 2 orang per kamar
            $pesan = "<span style='color:red;'>Gagal menambahkan penyewa. Kamar ini sudah terisi penuh (2 orang)!</span>";
        } else {
            // Query INSERT data (termasuk tgl_masuk)
            $sql_insert_penyewa = "INSERT INTO penyewa (nama, alamat, no_hp, id_kamar, tgl_masuk) 
                                   VALUES ('$nama', '$alamat', '$no_hp', '$id_kamar', '$tgl_masuk')";

            if (mysqli_query($koneksi, $sql_insert_penyewa)) {
                // Simpan id penyewa yang baru dibuat
                $inserted_id_penyewa = mysqli_insert_id($koneksi);

                // Set kamar.id_penyewa jika belum ada penunjuk utama
                $sql_update_kamar_pointer = "
                    UPDATE kamar 
                    SET id_penyewa = '$inserted_id_penyewa'
                    WHERE id_kamar = '$id_kamar' AND (id_penyewa IS NULL OR id_penyewa = '')
                ";
                mysqli_query($koneksi, $sql_update_kamar_pointer);

                $_SESSION['alert_success'] = "Penyewa **" . htmlspecialchars($nama) . "** berhasil ditambahkan di Kamar " . htmlspecialchars($_POST['nomor_kamar_display']) . "!";
                header("Location: dashboard.php");
                exit();
            } else {
                $pesan = "<span style='color:red;'>Gagal menambahkan data: " . mysqli_error($koneksi) . "</span>";
            }
        }
    }
}
?>

<?php
$page_title = 'Tambah Penyewa | Kos Management';
$layout = 'app';
$show_topbar = true;
ob_start();
include '../includes/admin_nav.php';
$topbar_nav = ob_get_clean();
include '../includes/layout_top.php';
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

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Tambah Penyewa</h2>
        <p class="card-subtitle">Tambahkan data penyewa baru dan pilih kamar</p>
    </div>
    <div class="card-body">
        <?php if ($pesan) { echo '<div class="alert alert-danger mb-4">' . $pesan . '</div>'; } ?>

        <form method="POST" action="tambahpenyewa.php" class="form">
            <div class="field">
                <label for="nama" class="required">Nama Lengkap</label>
                <input class="input" type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" required>
            </div>

            <div class="field">
                <label for="alamat" class="required">Alamat</label>
                <textarea class="input" id="alamat" name="alamat" rows="3" placeholder="Masukkan alamat lengkap" required></textarea>
            </div>

            <div class="field">
                <label for="no_hp" class="required">Nomor Telepon</label>
                <input class="input" type="tel" id="no_hp" name="no_hp" placeholder="08xxxxxxxxxx" required pattern="[0-9]*" title="Hanya angka yang diperbolehkan">
                <div class="field-helper">Masukkan nomor telepon tanpa spasi atau tanda baca</div>
            </div>

            <div class="field">
                <label for="tgl_masuk" class="required">Tanggal Masuk</label>
                <input class="input" type="date" id="tgl_masuk" name="tgl_masuk" value="<?php echo date('Y-m-d'); ?>" required>
            </div>

            <div class="field">
                <label for="id_kamar_display" class="required">Nomor Kamar</label>
                <select id="id_kamar_display" name="id_kamar_display" class="input" required <?php echo $kamar_disabled ? 'disabled' : ''; ?>>
                    <option value="">Pilih Kamar</option>
                    <?php
                    $sql_kamar = "SELECT id_kamar, nomor_kamar FROM kamar ORDER BY CAST(nomor_kamar AS SIGNED)";
                    $result_kamar = mysqli_query($koneksi, $sql_kamar);
                    $selected_kamar_name = '';

                    while ($kamar = mysqli_fetch_assoc($result_kamar)) {
                        $selected = ($kamar['id_kamar'] == $default_id_kamar) ? 'selected' : '';
                        if ($selected) {
                            $selected_kamar_name = $kamar['nomor_kamar'];
                        }
                        echo "<option value='" . htmlspecialchars($kamar['id_kamar']) . "' $selected>Kamar " . htmlspecialchars($kamar['nomor_kamar']) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <?php
            if ($kamar_disabled && $default_id_kamar) {
                echo '<input type="hidden" name="id_kamar" value="' . htmlspecialchars($default_id_kamar) . '">';
                echo '<input type="hidden" name="nomor_kamar_display" value="' . htmlspecialchars($selected_kamar_name) . '">';
            } else {
                echo '<input type="hidden" name="id_kamar" value="" id="hidden_id_kamar">';
                echo '<input type="hidden" name="nomor_kamar_display" value="" id="hidden_nomor_kamar">';
            }
            ?>

            <div class="row mt-4">
                <button type="submit" name="tambah" class="btn btn-success">
                    <i class="fas fa-save"></i>
                    <span>Simpan Penyewa</span>
                </button>
                <a href="dashboard.php" class="btn btn-ghost">
                    <i class="fas fa-times"></i>
                    <span>Batal</span>
                </a>
            </div>
        </form>
    </div>
</div>

<?php if (!$kamar_disabled) : ?>
<script>
    document.getElementById('id_kamar_display').addEventListener('change', updateHiddenFields);
    document.addEventListener('DOMContentLoaded', updateHiddenFields);

    function updateHiddenFields() {
        const select = document.getElementById('id_kamar_display');
        const selectedOption = select.options[select.selectedIndex];

        if (select.disabled === false) {
            document.getElementById('hidden_id_kamar').value = selectedOption.value;
            document.getElementById('hidden_nomor_kamar').value = selectedOption.text;
        }
    }
</script>
<?php endif; ?>

<?php include '../includes/layout_bottom.php'; ?>