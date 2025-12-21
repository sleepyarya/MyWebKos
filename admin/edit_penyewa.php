<?php
// File: admin/edit_penyewa.php

session_start();
include '../includes/koneksi.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Cek otorisasi Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php"); 
    exit();
}

$mode = 'list'; 
$pesan = "";
$data_penyewa = null;
$id_penyewa = null;
$id_kamar = null;
$nomor_kamar = "N/A";

/**
 * Ambil salah satu penyewa (id paling kecil) di kamar tertentu.
 */
function get_first_penyewa_id(mysqli $koneksi, $id_kamar_target) {
    $sql = "SELECT id_penyewa FROM penyewa WHERE id_kamar = '$id_kamar_target' ORDER BY id_penyewa ASC LIMIT 1";
    $res = mysqli_query($koneksi, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        return $row['id_penyewa'];
    }
    return null;
}

// --- Bagian 1: Proses UPDATE data ---
if (isset($_POST['edit'])) {
    $id_penyewa = mysqli_real_escape_string($koneksi, $_POST['id_penyewa']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']); 
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $tgl_masuk = isset($_POST['tgl_masuk']) && $_POST['tgl_masuk'] !== ''
        ? mysqli_real_escape_string($koneksi, $_POST['tgl_masuk'])
        : date('Y-m-d');
    $id_kamar_new = mysqli_real_escape_string($koneksi, $_POST['id_kamar']);
    $redirect_id_kamar = mysqli_real_escape_string($koneksi, $_POST['redirect_id_kamar']); 

    // ----------------------------------------------------
    // START: LOGIKA VALIDASI KAPASITAS KAMAR (BARU)
    // ----------------------------------------------------
    $can_update = true;

    // Cek status kamar tujuan (maintenance / perbaikan)
    $sql_status_kamar = "SELECT status, nomor_kamar FROM kamar WHERE id_kamar = '$id_kamar_new' LIMIT 1";
    $res_status_kamar = mysqli_query($koneksi, $sql_status_kamar);
    $kamar_row = $res_status_kamar ? mysqli_fetch_assoc($res_status_kamar) : null;

    if ($kamar_row && ($kamar_row['status'] ?? '') === 'Perbaikan') {
        $pesan = "<span style='color:red;'>Gagal mengupdate: Kamar No. **" . htmlspecialchars($kamar_row['nomor_kamar'] ?? '') . "** sedang Perbaikan (maintenance) sehingga tidak bisa diinput data.</span>";
        $can_update = false;
    }

    // Cek apakah kamar diubah (jika id_kamar_new berbeda dari kamar asal (redirect_id_kamar))
    // Jika kamar diubah DAN kamar baru ini bukan kamar asal, lakukan pengecekan kapasitas
    if ($id_kamar_new != $redirect_id_kamar) {
        
        // 1. Hitung penyewa di kamar tujuan (id_kamar_new)
        $sql_count = "SELECT COUNT(id_penyewa) as total_penyewa FROM penyewa WHERE id_kamar = '$id_kamar_new'";
        $result_count = mysqli_query($koneksi, $sql_count);
        $data_count = mysqli_fetch_assoc($result_count);
        $total_penyewa_di_kamar_tujuan = $data_count['total_penyewa'];

        // 2. Cek apakah sudah penuh (>= 2)
        if ($total_penyewa_di_kamar_tujuan >= 2) {
            
            // Ambil nomor kamar tujuan untuk pesan error
            $sql_nomor_kamar = "SELECT nomor_kamar FROM kamar WHERE id_kamar = '$id_kamar_new'";
            $res_nomor = mysqli_query($koneksi, $sql_nomor_kamar);
            $nmr = mysqli_fetch_assoc($res_nomor)['nomor_kamar'];
            
            $pesan = "<span style='color:red;'>Gagal mengupdate: Kamar No. **" . htmlspecialchars($nmr) . "** sudah penuh (maksimal 2 penyewa)!</span>";
            $can_update = false;
        }
    }
    // ----------------------------------------------------
    // END: LOGIKA VALIDASI KAPASITAS KAMAR
    // ----------------------------------------------------

    if ($can_update) {
        $sql_update_penyewa = "UPDATE penyewa SET 
                                nama = '$nama', 
                                alamat = '$alamat', 
                                no_hp = '$no_hp', 
                                tgl_masuk = '$tgl_masuk',
                                id_kamar = '$id_kamar_new'
                                WHERE id_penyewa = '$id_penyewa'";

        if (mysqli_query($koneksi, $sql_update_penyewa)) {
            // Pastikan pointer kamar.id_penyewa sinkron
            // 1) Set pointer kamar tujuan bila kosong
            $sql_set_pointer_target = "
                UPDATE kamar 
                SET id_penyewa = '$id_penyewa' 
                WHERE id_kamar = '$id_kamar_new' AND (id_penyewa IS NULL OR id_penyewa = '')
            ";
            mysqli_query($koneksi, $sql_set_pointer_target);

            // 2) Jika kamar berubah, perbarui pointer kamar asal
            if ($id_kamar_new != $redirect_id_kamar) {
                $replacement = get_first_penyewa_id($koneksi, $redirect_id_kamar);
                if ($replacement) {
                    mysqli_query($koneksi, "UPDATE kamar SET id_penyewa = '$replacement' WHERE id_kamar = '$redirect_id_kamar'");
                } else {
                    mysqli_query($koneksi, "UPDATE kamar SET id_penyewa = NULL WHERE id_kamar = '$redirect_id_kamar'");
                }
            }

            $_SESSION['alert_success'] = "Data penyewa **" . htmlspecialchars($nama) . "** berhasil diupdate!";
            // Redirect kembali ke daftar penyewa di kamar yang sesuai
            header("Location: kelola_penyewa_per_kamar.php?id_kamar=" . $id_kamar_new); // Menggunakan id_kamar_new
            exit();
        } else {
            $pesan = "<span style='color:red;'>Gagal mengupdate data: " . mysqli_error($koneksi) . "</span>";
        }
    }
    
    // Jika gagal update/validasi, kita perlu mengambil kembali data penyewa untuk mengisi form agar tidak kosong
    // KASUS: GAGAL VALIDASI, form harus dimuat ulang
    $sql_get = "SELECT id_penyewa, nama, alamat, no_hp, id_kamar, tgl_masuk FROM penyewa WHERE id_penyewa = '$id_penyewa'";
    $result_get = mysqli_query($koneksi, $sql_get);
    if (mysqli_num_rows($result_get) > 0) {
        $data_penyewa = mysqli_fetch_assoc($result_get);
        $id_kamar = $data_penyewa['id_kamar'];
    }
    $mode = 'form'; // Pastikan mode kembali ke form edit jika ada error
}

// KASUS A: Tampilkan FORM EDIT individual
elseif (isset($_GET['id_penyewa'])) {
    $mode = 'form';
    $id_penyewa = mysqli_real_escape_string($koneksi, $_GET['id_penyewa']);
    
    $sql_get = "SELECT id_penyewa, nama, alamat, no_hp, id_kamar, tgl_masuk FROM penyewa WHERE id_penyewa = '$id_penyewa'";
    $result_get = mysqli_query($koneksi, $sql_get);

    if (mysqli_num_rows($result_get) > 0) {
        $data_penyewa = mysqli_fetch_assoc($result_get);
        $id_kamar = $data_penyewa['id_kamar'];
    } else {
        $pesan = "<span style='color:red;'>Data penyewa tidak ditemukan!</span>";
        $mode = 'error';
    }

// KASUS B: Tampilkan DAFTAR penyewa di kamar
} elseif (isset($_GET['id_kamar'])) {
    $mode = 'list';
    $id_kamar = mysqli_real_escape_string($koneksi, $_GET['id_kamar']);
    
    $sql_kamar = "SELECT nomor_kamar FROM kamar WHERE id_kamar = '$id_kamar'";
    $res_kamar = mysqli_query($koneksi, $sql_kamar);
    if ($k = mysqli_fetch_assoc($res_kamar)) {
        $nomor_kamar = $k['nomor_kamar'];
    }

    // Ambil data penyewa yang terikat ke kamar ini
    $sql_get_penyewa = "
        SELECT 
            p.id_penyewa, 
            p.nama, 
            p.alamat, 
            p.no_hp
        FROM penyewa p
        WHERE p.id_kamar = '$id_kamar'
        ORDER BY p.nama ASC";

    $result_penyewa = mysqli_query($koneksi, $sql_get_penyewa);
    
} else {
    header("Location: dashboard.php");
    exit();
}
?>

<?php
$page_title = ($mode == 'form')
    ? 'Edit Penyewa | Kos Management'
    : 'Kelola Penyewa | Kos Management';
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
</style>

<?php if ($mode == 'form' && $data_penyewa) : ?>
<div class="page-header">
    <div>
        <span class="eyebrow">Penyewa</span>
        <h1>Edit Data Penyewa</h1>
        <p class="subhead">Perbarui profil penyewa dan alokasi kamar tanpa mengubah logika sistem.</p>
    </div>
    <div class="section-actions">
        <a href="kelola_penyewa_per_kamar.php?id_kamar=<?php echo htmlspecialchars($data_penyewa['id_kamar']); ?>" class="btn btn-ghost">
            <i class="fas fa-arrow-left"></i>
            <span>Kembali ke kamar</span>
        </a>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <?php if ($mode == 'list' && $id_kamar) : ?>
            <h2 class="card-title">Daftar Penyewa Kamar No. <?php echo htmlspecialchars($nomor_kamar); ?></h2>
            <p class="card-subtitle">Kelola data penyewa untuk kamar ini</p>
        <?php elseif ($mode == 'form' && $data_penyewa) : ?>
            <h2 class="card-title">Edit Data Penyewa</h2>
            <p class="card-subtitle"><?php echo htmlspecialchars($data_penyewa['nama']); ?></p>
        <?php else : ?>
            <h2 class="card-title">Kelola Penyewa</h2>
            <p class="card-subtitle">Data tidak tersedia</p>
        <?php endif; ?>
    </div>

    <div class="card-body">
        <?php 
        // Menampilkan alert success/error dari SESSION (hanya tampil jika redirect dari sukses)
        if (isset($_SESSION['alert_success'])) {
            echo "<div class='alert alert-success'>" . $_SESSION['alert_success'] . "</div>";
            unset($_SESSION['alert_success']);
        }
        // Menampilkan alert error (jika gagal validasi atau gagal query)
        if ($pesan) { echo "<div class='alert alert-danger'>" . $pesan . "</div>"; } 
        ?>

        <?php if ($mode == 'list' && $id_kamar) : ?>
            <div class="ghost-card">
                <div class="row">
                    <span class="pill">Mode daftar penyewa</span>
                    <span>Silakan kelola penyewa langsung dari halaman kamar untuk pengalaman yang lebih fokus.</span>
                </div>
                <div class="row mt-3">
                    <a href="kelola_penyewa_per_kamar.php?id_kamar=<?php echo htmlspecialchars($id_kamar); ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        <span>Kembali ke kamar</span>
                    </a>
                    <a href="dashboard.php" class="btn btn-ghost btn-sm">Dashboard</a>
                </div>
            </div>
        <?php elseif ($mode == 'form' && $data_penyewa) : ?>
            <?php
            // Pastikan kita menggunakan $data_penyewa yang dimuat ulang setelah POST/error
            $current_id_kamar = $data_penyewa['id_kamar']; 
            ?>

            <form method="POST" action="edit_penyewa.php" class="form">
                <input type="hidden" name="id_penyewa" value="<?php echo htmlspecialchars($id_penyewa); ?>">
                <input type="hidden" name="redirect_id_kamar" value="<?php echo htmlspecialchars($current_id_kamar); ?>"> 

                <div class="grid grid-2">
                    <div class="field">
                        <label for="nama">Nama Lengkap</label>
                        <input class="input" type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($data_penyewa['nama']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="no_hp">Nomor Telepon</label>
                        <input class="input" type="number" id="no_hp" name="no_hp" value="<?php echo htmlspecialchars($data_penyewa['no_hp']); ?>" required pattern="[0-9]*" title="Hanya angka yang diperbolehkan">
                    </div>
                </div>

                <div class="field">
                    <label for="alamat">Alamat</label>
                    <input class="input" type="text" id="alamat" name="alamat" value="<?php echo htmlspecialchars($data_penyewa['alamat']); ?>" required>
                </div>

                <div class="field">
                    <label for="tgl_masuk">Tanggal Masuk</label>
                    <input class="input" type="date" id="tgl_masuk" name="tgl_masuk" value="<?php echo htmlspecialchars($data_penyewa['tgl_masuk']); ?>" required>
                </div>

                <div class="field">
                    <label for="id_kamar">Nomor Kamar</label>
                    <select id="id_kamar" name="id_kamar" required>
                        <?php
                        // Ambil semua kamar untuk dropdown
                        $sql_kamar = "SELECT id_kamar, nomor_kamar FROM kamar ORDER BY CAST(nomor_kamar AS SIGNED)";
                        $result_kamar = mysqli_query($koneksi, $sql_kamar);
                        while ($kamar = mysqli_fetch_assoc($result_kamar)) {
                            $selected = ($kamar['id_kamar'] == $current_id_kamar) ? 'selected' : '';
                            echo "<option value='" . $kamar['id_kamar'] . "' $selected>Kamar No. " . htmlspecialchars($kamar['nomor_kamar']) . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="row mt-4">
                    <button type="submit" name="edit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        <span>Update Data</span>
                    </button>
                    <a href="kelola_penyewa_per_kamar.php?id_kamar=<?php echo htmlspecialchars($current_id_kamar); ?>" class="btn btn-ghost">Batal</a>
                </div>
            </form>

        <?php else : ?>
            <div class="alert alert-danger">Halaman tidak ditemukan.</div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>