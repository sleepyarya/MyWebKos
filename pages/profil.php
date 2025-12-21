<?php
// File: pages/profil.php

session_start();
include '../includes/koneksi.php';

// 1. Cek Login (Hanya Penyewa / Level 0 yang boleh akses)
if (!isset($_SESSION['id_user']) || $_SESSION['level'] != '0') {
    header("Location: ../login.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$success_msg = "";
$error_msg = "";

// --- LOGIKA UPDATE PROFIL ---
if (isset($_POST['update_profile'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $jk = mysqli_real_escape_string($koneksi, $_POST['jk']);

    // Validasi: Cek apakah Username sudah dipakai orang lain
    $cek_user = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username = '$username' AND id_user != '$id_user'");
    if (mysqli_num_rows($cek_user) > 0) {
        $error_msg = "Username '$username' sudah digunakan oleh pengguna lain.";
    } else {
        // Mulai Transaksi (Agar update tabel User & Penyewa aman)
        mysqli_begin_transaction($koneksi);

        try {
            // 1. Siapkan Query Password (Update hanya jika kolom diisi)
            $query_pass = "";
            if (!empty($_POST['password'])) {
                $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $query_pass = ", password='$password_hash'";
            }

            // 2. Update Tabel USER (Untuk Login)
            $sql_user = "UPDATE user SET name='$nama', username='$username', notelp='$no_hp', jk='$jk' $query_pass WHERE id_user='$id_user'";
            if (!mysqli_query($koneksi, $sql_user)) {
                throw new Exception("Gagal update data akun login.");
            }

            // 3. Update Tabel PENYEWA (Untuk Data Penghuni)
            // Kita update berdasarkan id_user agar sinkron
            $sql_penyewa = "UPDATE penyewa SET nama='$nama', no_hp='$no_hp', alamat='$alamat' WHERE id_user='$id_user'";
            if (!mysqli_query($koneksi, $sql_penyewa)) {
                throw new Exception("Gagal update data penyewa.");
            }

            // Commit Transaksi (Simpan Permanen)
            mysqli_commit($koneksi);
            
            // Update Session Nama agar langsung berubah di pojok kanan atas
            $_SESSION['name'] = $nama;
            $success_msg = "Profil Anda berhasil diperbarui!";

        } catch (Exception $e) {
            // Batalkan jika ada error
            mysqli_rollback($koneksi);
            $error_msg = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// --- AMBIL DATA USER SAAT INI ---
// Menggabungkan data dari tabel user dan penyewa
$query_me = "SELECT u.*, p.alamat 
             FROM user u 
             LEFT JOIN penyewa p ON u.id_user = p.id_user 
             WHERE u.id_user = '$id_user'";
$result_me = mysqli_query($koneksi, $query_me);
$me = mysqli_fetch_assoc($result_me);

// Setup Layout
$page_title = 'Edit Profil Saya';
ob_start();
?>

<nav class="nav" style="background:transparent; border:none; box-shadow:none;">
    <a href="dashboard_penyewa.php" class="btn btn-ghost" style="margin-right: 8px;">
        <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
    </a>
    <a href="logout.php" class="btn btn-danger" style="background-color: #ef4444 !important; color: white !important; border: 1px solid #ef4444 !important; opacity: 1 !important;">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</nav>

<?php
$topbar_nav = ob_get_clean();
$show_topbar = true;
include '../includes/layout_top.php';
?>

<div class="row mb-4 align-items-center" style="display: flex; justify-content: space-between;">
    <div>
        <h2 style="font-weight: 700; color: var(--jb-primary);">Edit Profil</h2>
        <p class="muted">Perbarui informasi akun dan data diri Anda.</p>
    </div>
</div>

<?php if ($success_msg) : ?>
    <div class="alert alert-success mb-4">
        <i class="fas fa-check-circle me-2"></i> <?php echo $success_msg; ?>
    </div>
<?php endif; ?>

<?php if ($error_msg) : ?>
    <div class="alert alert-danger mb-4">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_msg; ?>
    </div>
<?php endif; ?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-body">
        <form action="" method="POST" class="form">
            
            <h4 style="color: var(--jb-accent); margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
                <i class="fas fa-user-circle me-2"></i> Data Akun Login
            </h4>

            <div class="field">
                <label class="required">Nama Lengkap</label>
                <input type="text" name="nama" class="input" value="<?php echo htmlspecialchars($me['name']); ?>" required>
            </div>
            
            <div class="grid grid-2" style="gap: 1.5rem;">
                <div class="field">
                    <label class="required">Username</label>
                    <input type="text" name="username" class="input" value="<?php echo htmlspecialchars($me['username']); ?>" required>
                </div>
                <div class="field">
                    <label>Password Baru <span class="muted" style="font-size: 12px; font-weight: normal;">(Biarkan kosong jika tidak diganti)</span></label>
                    <input type="password" name="password" class="input" placeholder="Masukkan password baru...">
                </div>
            </div>

            <h4 style="color: var(--jb-accent); margin-top: 2rem; margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
                <i class="fas fa-address-card me-2"></i> Data Pribadi
            </h4>

            <div class="grid grid-2" style="gap: 1.5rem;">
                <div class="field">
                    <label class="required">Jenis Kelamin</label>
                    <select name="jk" class="input" required>
                        <option value="L" <?php echo ($me['jk'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="P" <?php echo ($me['jk'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                <div class="field">
                    <label class="required">No. WhatsApp / HP</label>
                    <input type="text" name="no_hp" class="input" value="<?php echo htmlspecialchars($me['notelp']); ?>" required>
                </div>
            </div>

            <div class="field">
                <label class="required">Alamat Asal</label>
                <textarea name="alamat" class="input" rows="3" placeholder="Alamat lengkap..." required><?php echo htmlspecialchars($me['alamat'] ?? '-'); ?></textarea>
            </div>

            <div class="mt-4 text-end">
                <button type="submit" name="update_profile" class="btn btn-primary" style="padding: 10px 24px;">
                    <i class="fas fa-save me-2"></i> Simpan Perubahan
                </button>
            </div>

        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>