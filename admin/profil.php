<?php
// File: admin/profil.php

session_start();
include '../includes/koneksi.php';

// Cek Level Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$success_msg = "";
$error_msg = "";

// --- LOGIKA UPDATE PROFIL SENDIRI ---
if (isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($koneksi, $_POST['name']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $notelp = mysqli_real_escape_string($koneksi, $_POST['notelp']);
    $jk = mysqli_real_escape_string($koneksi, $_POST['jk']);
    
    // Cek username conflict (kecuali punya sendiri)
    $cek_user = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username = '$username' AND id_user != '$id_user'");
    if (mysqli_num_rows($cek_user) > 0) {
        $error_msg = "Username '$username' sudah digunakan oleh user lain.";
    } else {
        $query_pass = "";
        // Jika password diisi, update password
        if (!empty($_POST['password'])) {
            $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $query_pass = ", password='$password_hash'";
        }

        $sql_update = "UPDATE user SET name='$name', username='$username', notelp='$notelp', jk='$jk' $query_pass WHERE id_user='$id_user'";
        
        if (mysqli_query($koneksi, $sql_update)) {
            $success_msg = "Profil Anda berhasil diperbarui.";
            $_SESSION['name'] = $name;
            $_SESSION['username'] = $username;
        } else {
            $error_msg = "Gagal memperbarui profil: " . mysqli_error($koneksi);
        }
    }
}

// Ambil Data Profil Admin Saat Ini
$query_me = mysqli_query($koneksi, "SELECT * FROM user WHERE id_user='$id_user'");
$me = mysqli_fetch_assoc($query_me);

// Setup Layout
$page_title = 'Profil Admin';
ob_start();
include '../includes/admin_nav.php';
$topbar_nav = ob_get_clean();
include '../includes/layout_top.php';
?>

<div class="row mb-4 align-items-center" style="display: flex; justify-content: space-between; align-items: center;">
    <div style="flex: 1;">
        <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 5px;">Profil Saya</h2>
        <p class="muted" style="margin: 0;">Kelola data diri akun administrator Anda.</p>
    </div>
    <div>
        <a href="dashboard.php" class="btn btn-ghost">
            <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Kembali ke Dashboard
        </a>
    </div>
</div>

<?php if ($success_msg) : ?>
    <div class="alert alert-success mb-4"><?php echo $success_msg; ?></div>
<?php endif; ?>
<?php if ($error_msg) : ?>
    <div class="alert alert-danger mb-4"><?php echo $error_msg; ?></div>
<?php endif; ?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-user-edit" style="margin-right: 8px;"></i> Edit Data Diri</h3>
    </div>
    <div class="card-body">
        <form action="" method="POST" class="form">
            <div class="field">
                <label class="required">Nama Lengkap</label>
                <input type="text" name="name" class="input" value="<?php echo htmlspecialchars($me['name']); ?>" required>
            </div>
            
            <div class="field">
                <label class="required">Username</label>
                <input type="text" name="username" class="input" value="<?php echo htmlspecialchars($me['username']); ?>" required>
            </div>

            <div class="grid grid-2" style="gap: 1rem;">
                <div class="field">
                    <label class="required">Jenis Kelamin</label>
                    <select name="jk" class="input" required>
                        <option value="L" <?php echo ($me['jk'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="P" <?php echo ($me['jk'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                <div class="field">
                    <label class="required">No. Telepon</label>
                    <input type="text" name="notelp" class="input" value="<?php echo htmlspecialchars($me['notelp']); ?>" required>
                </div>
            </div>

            <div class="field mt-2">
                <label>Ganti Password <span class="muted" style="font-weight: normal; font-size: 12px;">(Kosongkan jika tidak ingin mengganti)</span></label>
                <input type="password" name="password" class="input" placeholder="Password baru...">
            </div>

            <div class="mt-4 text-end">
                <button type="submit" name="update_profile" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>