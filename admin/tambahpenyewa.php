<?php
// File: admin/tambahpenyewa.php
// Update: Fix Navbar Hilang & Perbaikan Tampilan Tombol

session_start();
include '../includes/koneksi.php';

// 1. Cek Level Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

$error = "";
$success = "";

// ==========================================
// A. LOGIKA SIMPAN DATA BARU (CREATE)
// ==========================================
if (isset($_POST['simpan'])) {
    $username = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jk       = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $no_hp    = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $alamat   = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $tgl_masuk = mysqli_real_escape_string($koneksi, $_POST['tgl_masuk']);
    
    // ID Kamar (Bisa Kosong/NULL)
    $id_kamar = !empty($_POST['id_kamar']) ? mysqli_real_escape_string($koneksi, $_POST['id_kamar']) : NULL;

    // Validasi Username
    $cek_user = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username = '$username'");
    if (mysqli_num_rows($cek_user) > 0) {
        $error = "Username '$username' sudah terdaftar! Mohon gunakan username lain.";
    } else {
        mysqli_begin_transaction($koneksi);
        try {
            // 1. Insert User Login
            $pass_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql_user = "INSERT INTO user (username, password, name, jk, notelp, level) VALUES ('$username', '$pass_hash', '$nama', '$jk', '$no_hp', '0')";
            if (!mysqli_query($koneksi, $sql_user)) throw new Exception("Gagal membuat user login.");
            $new_id_user = mysqli_insert_id($koneksi);

            // 2. Insert Penyewa
            $val_id_kamar = is_null($id_kamar) ? "NULL" : "'$id_kamar'";
            $sql_penyewa = "INSERT INTO penyewa (nama, alamat, no_hp, id_kamar, tgl_masuk, id_user) 
                            VALUES ('$nama', '$alamat', '$no_hp', $val_id_kamar, '$tgl_masuk', '$new_id_user')";
            if (!mysqli_query($koneksi, $sql_penyewa)) throw new Exception("Gagal menyimpan data penyewa.");
            $new_id_penyewa = mysqli_insert_id($koneksi);

            // 3. Update Kamar (Hanya jika memilih kamar)
            if (!is_null($id_kamar)) {
                $sql_kamar = "UPDATE kamar SET status='Terisi', id_penyewa='$new_id_penyewa' WHERE id_kamar='$id_kamar'";
                if (!mysqli_query($koneksi, $sql_kamar)) throw new Exception("Gagal update status kamar.");
            }

            mysqli_commit($koneksi);
            $_SESSION['alert_success'] = "Penyewa berhasil ditambahkan!";
            header("Location: tambahpenyewa.php");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// ==========================================
// B. LOGIKA UPDATE DATA (EDIT)
// ==========================================
if (isset($_POST['update'])) {
    $id_penyewa = mysqli_real_escape_string($koneksi, $_POST['id_penyewa']);
    $id_user    = !empty($_POST['id_user']) ? mysqli_real_escape_string($koneksi, $_POST['id_user']) : NULL;
    
    $username   = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $password   = mysqli_real_escape_string($koneksi, $_POST['password']);
    $nama       = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jk         = mysqli_real_escape_string($koneksi, $_POST['jk']);
    $no_hp      = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $alamat     = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $tgl_masuk  = mysqli_real_escape_string($koneksi, $_POST['tgl_masuk']);
    
    $id_kamar_baru = !empty($_POST['id_kamar']) ? mysqli_real_escape_string($koneksi, $_POST['id_kamar']) : NULL;

    // Validasi Username Unik
    $q_cek = "SELECT id_user FROM user WHERE username='$username'";
    if ($id_user) { $q_cek .= " AND id_user != '$id_user'"; }
    
    $cek_usn = mysqli_query($koneksi, $q_cek);
    if (mysqli_num_rows($cek_usn) > 0) {
        $error = "Username '$username' sudah dipakai orang lain. Silakan ganti.";
    } else {
        mysqli_begin_transaction($koneksi);
        try {
            // 1. Update/Create User
            if (!$id_user) {
                $pass_hash = password_hash($password ?: $username, PASSWORD_DEFAULT);
                $sql_u = "INSERT INTO user (username, password, name, jk, notelp, level) VALUES ('$username', '$pass_hash', '$nama', '$jk', '$no_hp', '0')";
                if (!mysqli_query($koneksi, $sql_u)) throw new Exception("Gagal create user.");
                $id_user = mysqli_insert_id($koneksi);
            } else {
                $sql_pass = !empty($password) ? ", password='" . password_hash($password, PASSWORD_DEFAULT) . "'" : "";
                $sql_u = "UPDATE user SET username='$username', name='$nama', jk='$jk', notelp='$no_hp' $sql_pass WHERE id_user='$id_user'";
                if (!mysqli_query($koneksi, $sql_u)) throw new Exception("Gagal update user.");
            }

            // 2. Update Status Kamar
            $q_old = mysqli_query($koneksi, "SELECT id_kamar FROM penyewa WHERE id_penyewa='$id_penyewa'");
            $d_old = mysqli_fetch_assoc($q_old);
            $id_kamar_lama = $d_old['id_kamar'];

            if ($id_kamar_lama && $id_kamar_lama != $id_kamar_baru) {
                mysqli_query($koneksi, "UPDATE kamar SET status='Kosong', id_penyewa=NULL WHERE id_kamar='$id_kamar_lama'");
            }
            if ($id_kamar_baru && $id_kamar_baru != $id_kamar_lama) {
                mysqli_query($koneksi, "UPDATE kamar SET status='Terisi', id_penyewa='$id_penyewa' WHERE id_kamar='$id_kamar_baru'");
            }

            // 3. Update Penyewa
            $val_kamar = is_null($id_kamar_baru) ? "NULL" : "'$id_kamar_baru'";
            $sql_p = "UPDATE penyewa SET nama='$nama', alamat='$alamat', no_hp='$no_hp', id_kamar=$val_kamar, tgl_masuk='$tgl_masuk', id_user='$id_user' WHERE id_penyewa='$id_penyewa'";
            if (!mysqli_query($koneksi, $sql_p)) throw new Exception("Gagal update penyewa.");

            mysqli_commit($koneksi);
            $_SESSION['alert_success'] = "Data penyewa diperbarui!";
            header("Location: tambahpenyewa.php");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $error = "Gagal Update: " . $e->getMessage();
        }
    }
}

// ==========================================
// SETUP LAYOUT (FIX NAVBAR)
// ==========================================
$view = isset($_GET['view']) ? $_GET['view'] : 'list';
$page_title = 'Kelola Penyewa';
$layout = 'app';     // Memuat CSS utama
$show_topbar = false; // Menampilkan Navbar
ob_start();
include '../includes/admin_nav.php'; // Load Navbar
$custom_nav = ob_get_clean();
include '../includes/layout_top.php';
echo $custom_nav;
?>

<style>
    /* Tombol Primary (Biru) -> Untuk Tambah/Simpan */
    .btn-primary {
        background-color: #2563eb !important; 
        color: #ffffff !important;
        border: 1px solid #2563eb !important;
        opacity: 1 !important;
    }
    .btn-primary:hover {
        background-color: #000000 !important; /* Hitam saat hover */
        border-color: #000000 !important;
        color: #ffffff !important;
        transform: translateY(-2px);
    }

    /* Tombol Success (Hijau) -> Untuk Edit */
    .btn-success {
        background-color: #10b981 !important;
        color: #ffffff !important;
        border: 1px solid #10b981 !important;
    }
    .btn-success:hover {
        background-color: #000000 !important; /* Hitam saat hover */
        border-color: #000000 !important;
    }

    /* Tombol Ghost (Abu-abu) -> Untuk Kembali */
    .btn-ghost {
        background-color: #f3f4f6 !important;
        color: #1f2937 !important;
        border: 1px solid #d1d5db !important;
    }
    .btn-ghost:hover {
        background-color: #e5e7eb !important;
        color: #000000 !important;
    }
</style>



<?php if ($error) : ?>
    <div class="alert alert-danger mb-4"><?php echo $error; ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['alert_success'])) : ?>
    <div class="alert alert-success mb-4"><?php echo $_SESSION['alert_success']; unset($_SESSION['alert_success']); ?></div>
<?php endif; ?>

<?php if ($view == 'list') : ?>
    <?php
    $query = "SELECT p.*, k.nomor_kamar, u.username 
              FROM penyewa p 
              LEFT JOIN kamar k ON p.id_kamar = k.id_kamar 
              LEFT JOIN user u ON p.id_user = u.id_user 
              ORDER BY p.id_penyewa DESC";
    $result = mysqli_query($koneksi, $query);
    ?>
    <div class="card">
        <div class="card-header" style="display:flex; flex-direction: row !important; justify-content:space-between; align-items:center;">
             <div>
                <h2 class="card-title">Kelola Data Penyewa</h2>
                <p class="card-subtitle">Manajemen data penghuni kos, akun, dan penempatan kamar.</p>
             </div>
             <div>
            
                <a href="?view=add" class="btn btn-primary">
                    <i class="fas fa-user-plus me-2"></i> Tambah Penyewa
                </a>
             </div>
        </div>
        <div class="card-body">
            <?php if (mysqli_num_rows($result) > 0) : ?>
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
                            <?php while($row = mysqli_fetch_assoc($result)) : ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['nama']); ?></strong><br>
                                        <span class="badge badge-info" style="font-size: 11px;">
                                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($row['username'] ?? 'No User'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['nomor_kamar']) : ?>
                                            <span class="badge badge-success">No. <?php echo $row['nomor_kamar']; ?></span>
                                        <?php else : ?>
                                            <span class="badge badge-warning" style="background: #f59e0b; color: white;">Waiting List</span>
                                        <?php endif; ?>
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
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <div class="empty-state"><p class="muted">Belum ada data penyewa.</p></div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($view == 'add') : ?>
    <?php
    $kamar_kosong = mysqli_query($koneksi, "
        SELECT k.*, COUNT(p.id_penyewa) as terisi, k.kapasitas 
        FROM kamar k LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar 
        GROUP BY k.id_kamar ORDER BY CAST(nomor_kamar AS UNSIGNED) ASC
    ");
    ?>
    <div class="card">
        <div class="card-header" style="display:flex; flex-direction: row !important; justify-content:space-between; align-items:center;">
             <div>
                <h2 class="card-title">Tambah Penyewa Baru</h2>
                <p class="card-subtitle">Formulir pendaftaran penghuni baru.</p>
             </div>
             <div>
                <a href="?view=list" class="btn btn-ghost">
                    <i class="fas fa-arrow-left me-2"></i> Kembali ke Kelola Penyewa
                </a>
             </div>
        </div>
        <div class="card-body">
            <form action="" method="POST" class="form">
                
                <h4 class="mb-3" style="border-bottom:1px solid #eee; padding-bottom:5px;">1. Akun Login</h4>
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

                <h4 class="mt-4 mb-3" style="border-bottom:1px solid #eee; padding-bottom:5px;">2. Data Diri</h4>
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

                <h4 class="mt-4 mb-3" style="border-bottom:1px solid #eee; padding-bottom:5px;">3. Penempatan</h4>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label>Pilih Kamar (Opsional)</label>
                        <select name="id_kamar" class="input">
                            <option value="">-- Waiting List (Belum Masuk Kamar) --</option>
                            <?php while($k = mysqli_fetch_assoc($kamar_kosong)) : 
                                $kap = isset($k['kapasitas']) ? $k['kapasitas'] : 1;
                                if ($k['status'] != 'Perbaikan' && ($kap - $k['terisi']) > 0) : ?>
                                    <option value="<?php echo $k['id_kamar']; ?>">No. <?php echo $k['nomor_kamar']; ?></option>
                            <?php endif; endwhile; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="required">Tanggal Masuk</label>
                        <input type="date" name="tgl_masuk" class="input" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" name="simpan" class="btn btn-primary">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($view == 'edit') : ?>
    <?php
    $id_edit = mysqli_real_escape_string($koneksi, $_GET['id']);
    $q_edit = "SELECT p.*, u.username, u.jk 
               FROM penyewa p 
               LEFT JOIN user u ON p.id_user = u.id_user 
               WHERE p.id_penyewa = '$id_edit'";
    $data = mysqli_fetch_assoc(mysqli_query($koneksi, $q_edit));

    if (!$data) {
        echo "<div class='alert alert-danger'>Data tidak ditemukan.</div>";
    } else {
        $kamar_kosong = mysqli_query($koneksi, "
            SELECT k.*, COUNT(p.id_penyewa) as terisi, k.kapasitas 
            FROM kamar k LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar 
            GROUP BY k.id_kamar ORDER BY CAST(nomor_kamar AS UNSIGNED) ASC
        ");
        
        $cur_kamar = $data['id_kamar'];
        $label_cur = "Belum Ada (Waiting List)";
        if ($cur_kamar) {
            $d_k = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nomor_kamar FROM kamar WHERE id_kamar='$cur_kamar'"));
            $label_cur = "Kamar No. " . $d_k['nomor_kamar'];
        }
    ?>
    <div class="card">
        <div class="card-header" style="display:flex; flex-direction: row !important; justify-content:space-between; align-items:center;">
             <div>
                <h2 class="card-title">Edit Data Penyewa</h2>
                <p class="card-subtitle">Perbarui informasi penyewa.</p>
             </div>
             <div>
                <a href="?view=list" class="btn btn-ghost">
                    <i class="fas fa-arrow-left me-2"></i> Kembali ke Daftar
                </a>
             </div>
        </div>
        <div class="card-body">
            <form action="" method="POST" class="form">
                <input type="hidden" name="id_penyewa" value="<?php echo $data['id_penyewa']; ?>">
                <input type="hidden" name="id_user" value="<?php echo $data['id_user'] ?? ''; ?>">

                <h4 class="mb-3" style="border-bottom:1px solid #eee; padding-bottom:5px;">Edit Akun</h4>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label class="required">Username</label>
                        <input type="text" name="username" class="input" value="<?php echo htmlspecialchars($data['username'] ?? ''); ?>" required>
                    </div>
                    <div class="field">
                        <label>Password Baru <span class="muted">(Isi jika ingin ganti)</span></label>
                        <input type="password" name="password" class="input">
                    </div>
                </div>

                <h4 class="mt-4 mb-3" style="border-bottom:1px solid #eee; padding-bottom:5px;">Edit Data Diri</h4>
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

                <h4 class="mt-4 mb-3" style="border-bottom:1px solid #eee; padding-bottom:5px;">Penempatan Kamar</h4>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label>Pilih Kamar (Pindah/Masuk)</label>
                        <select name="id_kamar" class="input">
                            <option value="">-- Masukkan ke Waiting List --</option>
                            <?php if ($cur_kamar) : ?>
                                <option value="<?php echo $cur_kamar; ?>" selected>
                                    <?php echo $label_cur; ?> (Saat Ini)
                                </option>
                            <?php endif; ?>
                            <?php while($k = mysqli_fetch_assoc($kamar_kosong)) : 
                                $kap = isset($k['kapasitas']) ? $k['kapasitas'] : 1;
                                if ($k['status'] != 'Perbaikan' && ($kap - $k['terisi']) > 0 && $k['id_kamar'] != $cur_kamar) : ?>
                                    <option value="<?php echo $k['id_kamar']; ?>">No. <?php echo $k['nomor_kamar']; ?></option>
                            <?php endif; endwhile; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="required">Tanggal Masuk</label>
                        <input type="date" name="tgl_masuk" class="input" value="<?php echo $data['tgl_masuk']; ?>" required>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" name="update" class="btn btn-success">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    <?php } ?>
<?php endif; ?>

<?php include '../includes/layout_bottom.php'; ?>