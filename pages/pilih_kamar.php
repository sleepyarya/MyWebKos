<?php
// File: pages/pilih_kamar.php
session_start();
include '../includes/koneksi.php';

// 1. Cek Login & Level Penyewa
if (!isset($_SESSION['id_user']) || $_SESSION['level'] != '0') {
    header("Location: ../login.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['name'];

// 2. Cek apakah user sudah punya kamar?
$cek_sewa = mysqli_query($koneksi, "SELECT * FROM penyewa WHERE id_user = '$id_user'");
if (mysqli_num_rows($cek_sewa) > 0) {
    header("Location: dashboard_penyewa.php");
    exit();
}

// 3. Proses jika tombol 'Pilih Kamar' diklik
if (isset($_POST['pilih_kamar'])) {
    $id_kamar = mysqli_real_escape_string($koneksi, $_POST['id_kamar']);
    $tgl_masuk = date('Y-m-d'); // Hari ini

    // Mulai Transaksi
    mysqli_begin_transaction($koneksi);
    
    try {
        // Ambil info kapasitas real-time
        $cek_room = mysqli_query($koneksi, "
            SELECT k.kapasitas, COUNT(p.id_penyewa) as terisi 
            FROM kamar k 
            LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar 
            WHERE k.id_kamar = '$id_kamar'
            GROUP BY k.id_kamar
        ");
        $room_data = mysqli_fetch_assoc($cek_room);
        
        // Default kapasitas 1 jika kolom belum ada
        $max_capacity = isset($room_data['kapasitas']) ? (int)$room_data['kapasitas'] : 1;
        $current_filled = (int)$room_data['terisi'];

        // AUTO-ADJUST: Jika isi lebih banyak dari kapasitas DB, ikuti isi (agar tidak error)
        if ($current_filled > $max_capacity) {
            $max_capacity = $current_filled;
        }

        // Validasi: Jika Penuh
        if ($current_filled >= $max_capacity) {
            throw new Exception("Maaf, kamar ini sudah penuh.");
        }

        // A. Masukkan data ke tabel penyewa
        $sql_penyewa = "INSERT INTO penyewa (nama, alamat, no_hp, id_kamar, tgl_masuk, id_user) 
                        VALUES ('$nama_user', '-', '-', '$id_kamar', '$tgl_masuk', '$id_user')";
        
        if (!mysqli_query($koneksi, $sql_penyewa)) {
            throw new Exception("Gagal simpan penyewa");
        }
        
        $id_penyewa_baru = mysqli_insert_id($koneksi);

        // B. Update status kamar
        $sql_kamar = "UPDATE kamar SET status='Terisi', id_penyewa='$id_penyewa_baru' WHERE id_kamar='$id_kamar'";
        if (!mysqli_query($koneksi, $sql_kamar)) {
            throw new Exception("Gagal update kamar");
        }

        mysqli_commit($koneksi);
        
        $_SESSION['alert_success'] = "Berhasil memilih kamar! Silakan lengkapi profil Anda.";
        header("Location: dashboard_penyewa.php");
        exit();

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $error_msg = "Terjadi kesalahan: " . $e->getMessage();
    }
}

// 4. Ambil Daftar Kamar + Hitung Penghuni
$query_kamar = "
    SELECT k.*, COUNT(p.id_penyewa) as jumlah_penyewa
    FROM kamar k
    LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar
    GROUP BY k.id_kamar
    ORDER BY CAST(k.nomor_kamar AS UNSIGNED) ASC
";
$result_kamar = mysqli_query($koneksi, $query_kamar);

// Setup Layout
$page_title = 'Pilih Kamar';
include '../includes/layout_top.php';
?>

<div class="card mb-4">
    <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; margin-bottom: 0.5rem; font-weight: 700;">Pilih Kamar Kos</h1>
            <p class="muted" style="margin: 0;">Halo <?php echo htmlspecialchars($nama_user); ?>, silakan pilih kamar yang tersedia.</p>
        </div>
        <a href="dashboard_penyewa.php" class="btn" style="background: #f1f5f9; color: #1e293b; border: 1px solid #cbd5e1;">
            <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Kembali ke Dashboard
        </a>
    </div>
</div>

<?php if (isset($error_msg)) : ?>
    <div class="alert alert-danger mb-4"><?php echo $error_msg; ?></div>
<?php endif; ?>

<div class="grid grid-3">
    <?php if (mysqli_num_rows($result_kamar) > 0) : ?>
        <?php while($kamar = mysqli_fetch_assoc($result_kamar)) : ?>
            <?php
                // --- LOGIKA UTAMA ---
                $isi = (int)$kamar['jumlah_penyewa'];
                $kapasitas_db = isset($kamar['kapasitas']) ? (int)$kamar['kapasitas'] : 1;
                $status_db = $kamar['status'];

                // Fix Tampilan 2/2
                $max_slot = ($isi > $kapasitas_db) ? $isi : $kapasitas_db;

                $is_available = false;
                $status_label = "";
                $status_color = "";
                $tombol_text = "";
                $tombol_icon = "";

                if ($status_db == 'Perbaikan') {
                    $is_available = false;
                    $status_label = "Perbaikan";
                    $status_color = "badge-danger";
                    $tombol_text = "Sedang Perbaikan";
                    $tombol_icon = "fa-tools";

                } elseif ($isi >= $max_slot) {
                    $is_available = false;
                    $status_label = "Penuh ($isi/$max_slot)";
                    $status_color = "badge-danger";
                    $tombol_text = "Kamar Penuh";
                    $tombol_icon = "fa-ban";

                } else {
                    $is_available = true;
                    if ($isi == 0) {
                        $status_label = "Kosong ($isi/$max_slot)";
                        $status_color = "badge-success";
                    } else {
                        $status_label = "Tersedia ($isi/$max_slot)";
                        $status_color = "badge-warning";
                    }
                    $tombol_text = "Pilih Kamar Ini";
                    $tombol_icon = "fa-check-circle";
                }
            ?>

            <div class="card" style="position: relative; overflow: hidden; <?php echo (!$is_available) ? 'background-color: #f1f5f9; border-color: #cbd5e1;' : ''; ?>">
                <div class="card-body center">
                    <span class="badge <?php echo $status_color; ?>" style="position: absolute; top: 12px; right: 12px; font-size: 0.75rem;">
                        <?php echo $status_label; ?>
                    </span>

                    <div style="font-size: 3rem; color: var(--jb-accent); margin-bottom: 1rem; opacity: <?php echo (!$is_available) ? '0.4' : '1'; ?>;">
                        <i class="fas <?php echo ($status_db == 'Perbaikan') ? 'fa-tools' : 'fa-bed'; ?>"></i>
                    </div>
                    
                    <h3 style="font-size: 1.5rem; margin-bottom: 0.5rem; <?php echo (!$is_available) ? 'color: #64748b;' : ''; ?>">
                        Kamar <?php echo $kamar['nomor_kamar']; ?>
                    </h3>
                    
                    <p class="muted mb-2">
                        Harga: <strong>Rp <?php echo number_format($kamar['harga_sewa'], 0, ',', '.'); ?></strong>
                    </p>
                    
                    <div style="margin-bottom: 1.5rem; font-size: 0.9rem; color: #64748b;">
                        Kapasitas: <strong><?php echo $max_slot; ?> Orang</strong>
                    </div>
                    
                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin memilih Kamar <?php echo $kamar['nomor_kamar']; ?>?');">
                        <input type="hidden" name="id_kamar" value="<?php echo $kamar['id_kamar']; ?>">
                        
                        <?php if ($is_available) : ?>
                            <button type="submit" name="pilih_kamar" class="btn btn-primary w-full">
                                <i class="fas <?php echo $tombol_icon; ?> me-2"></i> <?php echo $tombol_text; ?>
                            </button>
                        <?php else : ?>
                            <button type="button" class="btn w-full" disabled style="background-color: #e2e8f0; color: #94a3b8; cursor: not-allowed; border: 1px solid #cbd5e1;">
                                <i class="fas <?php echo $tombol_icon; ?> me-2"></i> <?php echo $tombol_text; ?>
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else : ?>
        <div class="card" style="grid-column: 1 / -1;">
            <div class="card-body center">
                <p class="muted">Belum ada data kamar yang diinput oleh Admin.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="mt-4 center">
    <a href="logout.php" class="btn btn-danger">
        <i class="fas fa-sign-out-alt" style="margin-right: 8px;"></i> Batal / Logout
    </a>
</div>

<?php include '../includes/layout_bottom.php'; ?>