<?php
// File: admin/profil.php
// Update: Menambahkan Input Alamat

session_start();
include '../includes/koneksi.php';

// 1. Cek Level Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$success = "";
$error = "";

// 2. PROSES UPDATE PROFIL
if (isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $jk = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']); // Tambahan Alamat
    
    // Cek Username (pastikan tidak bentrok dengan user lain)
    $cek = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username='$username' AND id_user != '$id_user'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "Username '$username' sudah digunakan pengguna lain!";
    } else {
        // Cek Password
        $sql_pass = "";
        if (!empty($_POST['password'])) {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql_pass = ", password='$hash'";
        }

        // Update Tabel User (Pastikan kolom 'alamat' ada di tabel user)
        $query = "UPDATE user SET 
                  name='$nama', 
                  username='$username', 
                  notelp='$no_hp', 
                  jk='$jk'
                  $sql_pass 
                  WHERE id_user='$id_user'";
        
        if (mysqli_query($koneksi, $query)) {
            $_SESSION['name'] = $nama; 
            $success = "Profil admin berhasil diperbarui!";
        } else {
            $error = "Gagal update: " . mysqli_error($koneksi);
        }
    }
}

// 3. AMBIL DATA ADMIN SAAT INI
$data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM user WHERE id_user='$id_user'"));

// ==========================================
// SETUP LAYOUT
// ==========================================
$page_title = 'Profil Admin';
$layout = 'app';
$show_topbar = false;
ob_start();
include '../includes/admin_nav.php';
$custom_nav = ob_get_clean();

include '../includes/layout_top.php';
echo $custom_nav;
?>

<style>
    .btn-primary:hover {
        background-color: #000000 !important;
        border-color: #000000 !important;
        color: #ffffff !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0,0,0,0.2);
    }
</style>

<?php if ($success) : ?>
    <div class="alert alert-success mb-4"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($error) : ?>
    <div class="alert alert-danger mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h2 class="card-title">Pengaturan Akun</h2>
        <p class="card-subtitle">Kelola informasi profil dan keamanan akun admin Anda.</p>
    </div>
    <div class="card-body">
        <form action="" method="POST" class="form">
            
            <h4 style="color: var(--jb-accent); margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
                <i class="fas fa-user-shield me-2"></i> Data Login
            </h4>

            <div class="grid grid-2" style="gap: 1.5rem;">
                <div class="field">
                    <label class="required">Username</label>
                    <input type="text" name="username" class="input" value="<?php echo htmlspecialchars($data['username']); ?>" required>
                </div>
                <div class="field">
                    <label>Password Baru <span class="muted" style="font-size: 12px; font-weight: normal;">(Biarkan kosong jika tidak ganti)</span></label>
                    <input type="password" name="password" class="input" placeholder="********">
                </div>
            </div>

            <h4 style="color: var(--jb-accent); margin-top: 2rem; margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
                <i class="fas fa-id-card me-2"></i> Identitas Admin
            </h4>

            <div class="field">
                <label class="required">Nama Lengkap (Ditampilkan di Dashboard)</label>
                <input type="text" name="nama" class="input" value="<?php echo htmlspecialchars($data['name']); ?>" required>
            </div>

            <div class="grid grid-2" style="gap: 1.5rem;">
                <div class="field">
                    <label class="required">Jenis Kelamin</label>
                    <select name="jk" class="input" required>
                        <option value="L" <?php echo ($data['jk'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="P" <?php echo ($data['jk'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                <div class="field">
                    <label class="required">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" class="input" value="<?php echo htmlspecialchars($data['notelp']); ?>" required>
                </div>
            </div>



            <div class="mt-4 text-end">
                <button type="submit" name="update" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i> Simpan Perubahan
                </button>
            </div>

        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>