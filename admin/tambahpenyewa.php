<?php
// File: admin/tambahpenyewa.php
// Versi UPDATE: Auto-Insert User jika belum ada, atau Update jika sudah ada.

session_start();
include '../includes/koneksi.php';

// Cek Level Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

$error = "";
$success = "";

// ==========================================
// 1. LOGIKA SIMPAN DATA BARU (CREATE)
// ==========================================
if (isset($_POST['simpan'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jk = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $id_kamar = mysqli_real_escape_string($koneksi, $_POST['id_kamar']);
    $tgl_masuk = mysqli_real_escape_string($koneksi, $_POST['tgl_masuk']);

    // Cek Username
    $cek_user = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username = '$username'");
    if (mysqli_num_rows($cek_user) > 0) {
        $error = "Username '$username' sudah terdaftar! Silakan cari username lain.";
    } else {
        mysqli_begin_transaction($koneksi);
        try {
            // A. Insert User
            $pass_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql_user = "INSERT INTO user (username, password, name, jk, notelp, level) VALUES ('$username', '$pass_hash', '$nama', '$jk', '$no_hp', '0')";
            if (!mysqli_query($koneksi, $sql_user)) throw new Exception("Gagal buat user");
            $new_id_user = mysqli_insert_id($koneksi);

            // B. Insert Penyewa
            $sql_penyewa = "INSERT INTO penyewa (nama, alamat, no_hp, id_kamar, tgl_masuk, id_user) VALUES ('$nama', '$alamat', '$no_hp', '$id_kamar', '$tgl_masuk', '$new_id_user')";
            if (!mysqli_query($koneksi, $sql_penyewa)) throw new Exception("Gagal simpan penyewa");
            $new_id_penyewa = mysqli_insert_id($koneksi);

            // C. Update Kamar
            $sql_kamar = "UPDATE kamar SET status='Terisi', id_penyewa='$new_id_penyewa' WHERE id_kamar='$id_kamar'";
            mysqli_query($koneksi, $sql_kamar);

            mysqli_commit($koneksi);
            $_SESSION['alert_success'] = "Berhasil menambahkan penyewa baru!";
            header("Location: tambahpenyewa.php");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $error = "Gagal menyimpan: " . $e->getMessage();
        }
    }
}

// ==========================================
// 2. LOGIKA UPDATE DATA (EDIT) - DENGAN AUTO USER HANDLER
// ==========================================
if (isset($_POST['update'])) {
    $id_penyewa = mysqli_real_escape_string($koneksi, $_POST['id_penyewa']);
    // Ambil id_user (bisa jadi kosong jika data lama tidak punya user)
    $id_user = isset($_POST['id_user']) ? mysqli_real_escape_string($koneksi, $_POST['id_user']) : '';
    
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jk = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $tgl_masuk = mysqli_real_escape_string($koneksi, $_POST['tgl_masuk']);

    // Validasi Username Unik
    // Kita cek apakah username ini dipakai oleh user LAIN (bukan user ini sendiri)
    $query_cek = "SELECT id_user FROM user WHERE username='$username'";
    if (!empty($id_user)) {
        $query_cek .= " AND id_user != '$id_user'";
    }
    $cek_usn = mysqli_query($koneksi, $query_cek);

    if (mysqli_num_rows($cek_usn) > 0) {
        $error = "Username '$username' sudah dipakai orang lain! Ganti username.";
    } else {
        mysqli_begin_transaction($koneksi);
        try {
            // --- LOGIKA USER (INSERT ATAU UPDATE) ---
            
            // KASUS A: Belum punya User (id_user kosong/nol) -> INSERT BARU
            if (empty($id_user) || $id_user == '0') {
                $pass_hash = password_hash($password, PASSWORD_DEFAULT); // Wajib password jika baru
                // Jika password kosong saat buat baru, pakai default '12345' atau username
                if(empty($password)) $pass_hash = password_hash($username, PASSWORD_DEFAULT);

                $sql_create_user = "INSERT INTO user (username, password, name, jk, notelp, level) 
                                    VALUES ('$username', '$pass_hash', '$nama', '$jk', '$no_hp', '0')";
                if (!mysqli_query($koneksi, $sql_create_user)) throw new Exception("Gagal membuat user baru.");
                $id_user = mysqli_insert_id($koneksi); // Update variabel id_user dengan yang baru
            
            // KASUS B: Sudah punya User -> UPDATE
            } else {
                $sql_pass = "";
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql_pass = ", password='$hash'";
                }
                $sql_update_user = "UPDATE user SET username='$username', name='$nama', jk='$jk', notelp='$no_hp' $sql_pass WHERE id_user='$id_user'";
                if (!mysqli_query($koneksi, $sql_update_user)) throw new Exception("Gagal update data user.");
            }

            // --- UPDATE TABEL PENYEWA ---
            // Pastikan id_user yang (baru/lama) tersimpan di tabel penyewa
            $q_penyewa = "UPDATE penyewa SET nama='$nama', alamat='$alamat', no_hp='$no_hp', tgl_masuk='$tgl_masuk', id_user='$id_user' WHERE id_penyewa='$id_penyewa'";
            if (!mysqli_query($koneksi, $q_penyewa)) throw new Exception("Gagal update data penyewa.");

            mysqli_commit($koneksi);
            $_SESSION['alert_success'] = "Data penyewa & akun login berhasil diperbarui!";
            header("Location: tambahpenyewa.php");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $error = "Error Update: " . $e->getMessage();
        }
    }
}

// Tentukan Tampilan
$view = isset($_GET['view']) ? $_GET['view'] : 'list';
$page_title = 'Kelola Penyewa';

ob_start();
include '../includes/admin_nav.php';
$topbar_nav = ob_get_clean();
include '../includes/layout_top.php';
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

<div class="row mb-4 align-items-center" style="display: flex; justify-content: space-between;">
    <div>
        <h2>
            <?php 
            if ($view == 'add') { echo 'Tambah Penyewa Baru'; }
            elseif ($view == 'edit') { echo 'Edit Data Penyewa'; }
            else { echo 'Kelola Data Penyewa'; }
            ?>
        </h2>
        <p class="muted">Manajemen data penghuni kos, akun login, dan kamar.</p>
    </div>
    
    <div>
        <?php if ($view == 'list') { ?>
            <a href="dashboard.php" class="btn btn-ghost" style="margin-right: 8px;">
                <i class="fas fa-arrow-left me-2"></i> Dashboard
            </a>
            <a href="?view=add" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i> Tambah Penyewa
            </a>
        <?php } else { ?>
            <a href="?view=list" class="btn btn-ghost">
                <i class="fas fa-arrow-left me-2"></i> Kembali ke Daftar
            </a>
        <?php } ?>
    </div>
</div>

<?php if ($error) { ?>
    <div class="alert alert-danger mb-4"><?php echo $error; ?></div>
<?php } ?>

<?php if (isset($_SESSION['alert_success'])) { ?>
    <div class="alert alert-success mb-4"><?php echo $_SESSION['alert_success']; unset($_SESSION['alert_success']); ?></div>
<?php } ?>

<?php 
// 1. LIST VIEW
if ($view == 'list') { 
    $query = "SELECT p.*, k.nomor_kamar, u.username 
              FROM penyewa p 
              LEFT JOIN kamar k ON p.id_kamar = k.id_kamar 
              LEFT JOIN user u ON p.id_user = u.id_user 
              ORDER BY p.id_penyewa DESC";
    $result = mysqli_query($koneksi, $query);
?>
    <div class="card">
        <div class="card-body">
            <?php if (mysqli_num_rows($result) > 0) { ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama / Username</th>
                                <th>Kamar</th>
                                <th>Kontak</th>
                                <th>Tgl Masuk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($result)) { ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['nama']); ?></strong><br>
                                        <span class="badge badge-info" style="font-size: 11px;">
                                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($row['username'] ?? 'Belum ada User'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['nomor_kamar']) { ?>
                                            <span class="badge badge-success">No. <?php echo $row['nomor_kamar']; ?></span>
                                        <?php } else { ?>
                                            <span class="badge badge-warning">None</span>
                                        <?php } ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['no_hp']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['tgl_masuk'])); ?></td>
                                    <td>
                                        <div class="action-links">
                                            <a href="?view=edit&id=<?php echo $row['id_penyewa']; ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="hapus_penyewa.php?id_penyewa=<?php echo $row['id_penyewa']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Hapus penyewa ini? Akun dan pembayaran juga akan dihapus.');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } else { ?>
                <div class="empty-state"><p class="muted">Belum ada data penyewa.</p></div>
            <?php } ?>
        </div>
    </div>

<?php 
// 2. ADD VIEW
} elseif ($view == 'add') { 
    $kamar_kosong = mysqli_query($koneksi, "
        SELECT k.*, COUNT(p.id_penyewa) as terisi, k.kapasitas 
        FROM kamar k LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar 
        GROUP BY k.id_kamar ORDER BY CAST(nomor_kamar AS UNSIGNED) ASC
    ");
?>
    <div class="card">
        <div class="card-body">
            <form action="" method="POST" class="form">
                
                <h4 style="color: var(--jb-accent); margin-bottom: 1rem;"><i class="fas fa-lock me-2"></i> 1. Akun Login</h4>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label class="required">Username</label>
                        <input type="text" name="username" class="input" required>
                    </div>
                    <div class="field">
                        <label class="required">Password</label>
                        <input type="password" name="password" class="input" required>
                    </div>
                </div>

                <h4 style="color: var(--jb-accent); margin-top: 1.5rem; margin-bottom: 1rem;"><i class="fas fa-user me-2"></i> 2. Data Penyewa</h4>
                <div class="field">
                    <label class="required">Nama Lengkap</label>
                    <input type="text" name="nama" class="input" required>
                </div>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label class="required">Jenis Kelamin</label>
                        <select name="jk" class="input" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="required">No. HP</label>
                        <input type="text" name="no_hp" class="input" required>
                    </div>
                </div>
                <div class="field">
                    <label class="required">Alamat</label>
                    <textarea name="alamat" class="input" rows="2" required></textarea>
                </div>

                <h4 style="color: var(--jb-accent); margin-top: 1.5rem; margin-bottom: 1rem;"><i class="fas fa-bed me-2"></i> 3. Kamar</h4>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label class="required">Pilih Kamar</label>
                        <select name="id_kamar" class="input" required>
                            <option value="">-- Pilih --</option>
                            <?php while($k = mysqli_fetch_assoc($kamar_kosong)) { 
                                $kap = isset($k['kapasitas']) ? $k['kapasitas'] : 1;
                                if ($k['status'] != 'Perbaikan' && ($kap - $k['terisi']) > 0) { ?>
                                    <option value="<?php echo $k['id_kamar']; ?>">No. <?php echo $k['nomor_kamar']; ?></option>
                            <?php } } ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="required">Tanggal Masuk</label>
                        <input type="date" name="tgl_masuk" class="input" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="mt-4 text-end">
                    <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

<?php 
// 3. EDIT VIEW
} elseif ($view == 'edit') { 
    $id_edit = mysqli_real_escape_string($koneksi, $_GET['id']);
    $q_edit = "SELECT p.*, u.username, u.jk 
               FROM penyewa p 
               LEFT JOIN user u ON p.id_user = u.id_user 
               WHERE p.id_penyewa = '$id_edit'";
    $res_edit = mysqli_query($koneksi, $q_edit);
    $data = mysqli_fetch_assoc($res_edit);

    if (!$data) {
        echo "<div class='alert alert-danger'>Data tidak ditemukan!</div>";
    } else {
?>
    <div class="card">
        <div class="card-body">
            <form action="" method="POST" class="form">
                <input type="hidden" name="id_penyewa" value="<?php echo $data['id_penyewa']; ?>">
                <input type="hidden" name="id_user" value="<?php echo $data['id_user'] ?? ''; ?>">

                <h4 style="color: var(--jb-accent); margin-bottom: 1rem;"><i class="fas fa-key me-2"></i> Edit Akun Login</h4>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label class="required">Username</label>
                        <input type="text" name="username" class="input" value="<?php echo htmlspecialchars($data['username'] ?? ''); ?>" required placeholder="Masukkan username">
                    </div>
                    <div class="field">
                        <label>Password Baru <span class="muted">(Kosongkan jika tidak ganti)</span></label>
                        <input type="password" name="password" class="input" placeholder="Isi jika ingin buat/ganti password">
                    </div>
                </div>

                <h4 style="color: var(--jb-accent); margin-top: 1.5rem; margin-bottom: 1rem;"><i class="fas fa-user-edit me-2"></i> Edit Data Diri</h4>
                <div class="field">
                    <label class="required">Nama Lengkap</label>
                    <input type="text" name="nama" class="input" value="<?php echo htmlspecialchars($data['nama'] ?? ''); ?>" required>
                </div>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label class="required">Jenis Kelamin</label>
                        <select name="jk" class="input" required>
                            <option value="L" <?php echo (isset($data['jk']) && $data['jk'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                            <option value="P" <?php echo (isset($data['jk']) && $data['jk'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="required">No. HP</label>
                        <input type="text" name="no_hp" class="input" value="<?php echo htmlspecialchars($data['no_hp'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="field">
                    <label class="required">Alamat</label>
                    <input type="text" name="alamat" class="input" value="<?php echo htmlspecialchars($data['alamat'] ?? ''); ?>" required>
                </div>
                <div class="field">
                    <label class="required">Tanggal Masuk</label>
                    <input type="date" name="tgl_masuk" class="input" value="<?php echo $data['tgl_masuk'] ?? ''; ?>" required>
                </div>
                
                <div class="mt-4 text-end">
                    <button type="submit" name="update" class="btn btn-success">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
<?php 
    } 
} 
?>

<?php include '../includes/layout_bottom.php'; ?>