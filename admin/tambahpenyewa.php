<?php
// File: admin/tambahpenyewa.php

session_start();
include '../includes/koneksi.php';

// Cek Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

// Ambil data kamar kosong untuk dropdown
$kamar_kosong = mysqli_query($koneksi, "
    SELECT k.*, COUNT(p.id_penyewa) as terisi, k.kapasitas 
    FROM kamar k 
    LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar 
    GROUP BY k.id_kamar 
    ORDER BY CAST(nomor_kamar AS UNSIGNED) ASC
");

// --- PROSES SIMPAN DATA ---
if (isset($_POST['simpan'])) {
    // 1. Data Akun Login
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    
    // 2. Data Penyewa
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jk = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    
    // 3. Data Sewa
    $id_kamar = mysqli_real_escape_string($koneksi, $_POST['id_kamar']);
    $tgl_masuk = mysqli_real_escape_string($koneksi, $_POST['tgl_masuk']);

    // Validasi Username Unik
    $cek_user = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username = '$username'");
    
    if (mysqli_num_rows($cek_user) > 0) {
        $error = "Username '$username' sudah terdaftar! Gunakan username lain.";
    } else {
        // Mulai Transaksi (Agar data User & Penyewa masuk bersamaan)
        mysqli_begin_transaction($koneksi);
        
        try {
            // A. Insert ke tabel USER
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql_user = "INSERT INTO user (username, password, name, jk, notelp, level) 
                         VALUES ('$username', '$password_hash', '$nama', '$jk', '$no_hp', '0')";
            
            if (!mysqli_query($koneksi, $sql_user)) {
                throw new Exception("Gagal membuat akun user: " . mysqli_error($koneksi));
            }
            $new_id_user = mysqli_insert_id($koneksi); // Ambil ID User baru

            // B. Insert ke tabel PENYEWA
            $sql_penyewa = "INSERT INTO penyewa (nama, alamat, no_hp, id_kamar, tgl_masuk, id_user) 
                            VALUES ('$nama', '$alamat', '$no_hp', '$id_kamar', '$tgl_masuk', '$new_id_user')";
            
            if (!mysqli_query($koneksi, $sql_penyewa)) {
                throw new Exception("Gagal menyimpan data penyewa: " . mysqli_error($koneksi));
            }
            $new_id_penyewa = mysqli_insert_id($koneksi);

            // C. Update Status KAMAR
            $sql_kamar = "UPDATE kamar SET status='Terisi', id_penyewa='$new_id_penyewa' WHERE id_kamar='$id_kamar'";
            if (!mysqli_query($koneksi, $sql_kamar)) {
                throw new Exception("Gagal update status kamar.");
            }

            // Commit Transaksi
            mysqli_commit($koneksi);
            $_SESSION['alert_success'] = "Berhasil menambahkan penyewa & akun login baru!";
            header("Location: dashboard.php");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

$page_title = 'Tambah Penyewa Baru';
ob_start();
include '../includes/admin_nav.php';
$topbar_nav = ob_get_clean();
include '../includes/layout_top.php';
?>

<div class="row mb-4 align-items-center" style="display: flex; justify-content: space-between;">
    <div>
        <h2>Tambah Penyewa</h2>
        <p class="muted">Form ini akan membuatkan <strong>Akun Login</strong> dan data <strong>Penyewa</strong> sekaligus.</p>
    </div>
    <a href="dashboard.php" class="btn btn-ghost">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

<?php if (isset($error)) : ?>
    <div class="alert alert-danger mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="" method="POST" class="form">
            
            <h4 style="color: var(--jb-accent); margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
                <i class="fas fa-lock me-2"></i> 1. Buat Akun Login
            </h4>
            <div class="grid grid-2" style="gap: 1.5rem;">
                <div class="field">
                    <label class="required">Username</label>
                    <input type="text" name="username" class="input" placeholder="Username untuk login" required>
                </div>
                <div class="field">
                    <label class="required">Password</label>
                    <input type="password" name="password" class="input" placeholder="Password akun" required>
                </div>
            </div>

            <h4 style="color: var(--jb-accent); margin-top: 2rem; margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
                <i class="fas fa-user me-2"></i> 2. Data Diri Penyewa
            </h4>
            
            <div class="field">
                <label class="required">Nama Lengkap</label>
                <input type="text" name="nama" class="input" placeholder="Sesuai KTP" required>
            </div>

            <div class="grid grid-2" style="gap: 1.5rem;">
                <div class="field">
                    <label class="required">Jenis Kelamin</label>
                    <select name="jk" class="input" required>
                        <option value="P">Perempuan</option>
                        <option value="L">Laki-laki</option>
                    </select>
                </div>
                <div class="field">
                    <label class="required">No. Handphone (WhatsApp)</label>
                    <input type="text" name="no_hp" class="input" placeholder="08..." required>
                </div>
            </div>

            <div class="field">
                <label class="required">Alamat Asal</label>
                <textarea name="alamat" class="input" rows="2" placeholder="Alamat lengkap asal penyewa..." required></textarea>
            </div>

            <h4 style="color: var(--jb-accent); margin-top: 2rem; margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
                <i class="fas fa-bed me-2"></i> 3. Pilih Kamar
            </h4>
            
            <div class="grid grid-2" style="gap: 1.5rem;">
                <div class="field">
                    <label class="required">Pilih Kamar</label>
                    <select name="id_kamar" class="input" required>
                        <option value="">-- Pilih Kamar Tersedia --</option>
                        <?php while($k = mysqli_fetch_assoc($kamar_kosong)) : ?>
                            <?php 
                                // Cek kapasitas real
                                $kapasitas = isset($k['kapasitas']) ? $k['kapasitas'] : 1;
                                $terisi = $k['terisi'];
                                $sisa = $kapasitas - $terisi;
                                
                                // Tampilkan hanya jika status bukan perbaikan & masih ada slot
                                if ($k['status'] != 'Perbaikan' && $sisa > 0) :
                            ?>
                                <option value="<?php echo $k['id_kamar']; ?>">
                                    Kamar No. <?php echo $k['nomor_kamar']; ?> (Rp <?php echo number_format($k['harga_sewa'],0,',','.'); ?>) - Sisa Slot: <?php echo $sisa; ?>
                                </option>
                            <?php endif; endwhile; ?>
                    </select>
                </div>
                <div class="field">
                    <label class="required">Tanggal Masuk</label>
                    <input type="date" name="tgl_masuk" class="input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>

            <div class="mt-4 text-end">
                <button type="submit" name="simpan" class="btn btn-success btn-lg">
                    <i class="fas fa-save me-2"></i> Simpan Data Penyewa
                </button>
            </div>

        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>