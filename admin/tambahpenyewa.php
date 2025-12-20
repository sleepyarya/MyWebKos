<?php
// File: admin/kelola_penyewa.php (Dulunya tambahpenyewa.php)

session_start();
include '../includes/koneksi.php';

// Cek Admin
if (!isset($_SESSION['level']) || $_SESSION['level'] != '1') {
    header("Location: ../index.php");
    exit();
}

// --- LOGIKA 1: MENYIMPAN DATA BARU (CREATE) ---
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

    // Validasi Username
    $cek_user = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username = '$username'");
    if (mysqli_num_rows($cek_user) > 0) {
        $error = "Username '$username' sudah terdaftar!";
    } else {
        mysqli_begin_transaction($koneksi);
        try {
            // A. Insert User
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql_user = "INSERT INTO user (username, password, name, jk, notelp, level) 
                         VALUES ('$username', '$password_hash', '$nama', '$jk', '$no_hp', '0')";
            mysqli_query($koneksi, $sql_user);
            $new_id_user = mysqli_insert_id($koneksi);

            // B. Insert Penyewa
            $sql_penyewa = "INSERT INTO penyewa (nama, alamat, no_hp, id_kamar, tgl_masuk, id_user) 
                            VALUES ('$nama', '$alamat', '$no_hp', '$id_kamar', '$tgl_masuk', '$new_id_user')";
            mysqli_query($koneksi, $sql_penyewa);
            $new_id_penyewa = mysqli_insert_id($koneksi);

            // C. Update Kamar (Tandai Terisi)
            // Cek kapasitas dulu (opsional), tapi disini kita langsung update status
            $sql_kamar = "UPDATE kamar SET status='Terisi', id_penyewa='$new_id_penyewa' WHERE id_kamar='$id_kamar'";
            mysqli_query($koneksi, $sql_kamar);

            mysqli_commit($koneksi);
            $_SESSION['alert_success'] = "Berhasil menambahkan penyewa baru!";
            
            // Redirect ke halaman LIST (diri sendiri)
            header("Location: " . basename($_SERVER['PHP_SELF']));
            exit();

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $error = "Gagal menyimpan: " . $e->getMessage();
        }
    }
}

// --- LOGIKA 2: TENTUKAN TAMPILAN (LIST vs TAMBAH) ---
$view = isset($_GET['view']) ? $_GET['view'] : 'list';

// Judul Halaman
$page_title = ($view == 'add') ? 'Tambah Penyewa Baru' : 'Kelola Data Penyewa';

ob_start();
include '../includes/admin_nav.php';
$topbar_nav = ob_get_clean();
include '../includes/layout_top.php';
?>

<div class="row mb-4 align-items-center" style="display: flex; justify-content: space-between;">
    <div>
        <h2><?php echo $page_title; ?></h2>
        <p class="muted">
            <?php echo ($view == 'add') ? 'Isi formulir lengkap untuk mendaftarkan penyewa baru.' : 'Daftar seluruh penyewa aktif di kos Anda.'; ?>
        </p>
    </div>
    <div>
        <?php if ($view == 'list') : ?>
            <a href="?view=add" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i> Tambah Penyewa
            </a>
        <?php else : ?>
            <a href="?view=list" class="btn btn-ghost">
                <i class="fas fa-arrow-left me-2"></i> Kembali ke Daftar
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($error)) : ?>
    <div class="alert alert-danger mb-4"><?php echo $error; ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['alert_success'])) : ?>
    <div class="alert alert-success mb-4"><?php echo $_SESSION['alert_success']; unset($_SESSION['alert_success']); ?></div>
<?php endif; ?>


<?php if ($view == 'list') : ?>
    <?php
    // Query Ambil Semua Data Penyewa + Info Kamar
    $query_penyewa = "SELECT p.*, k.nomor_kamar, k.harga_sewa 
                      FROM penyewa p 
                      LEFT JOIN kamar k ON p.id_kamar = k.id_kamar 
                      ORDER BY p.id_penyewa DESC";
    $result_penyewa = mysqli_query($koneksi, $query_penyewa);
    ?>

    <div class="card">
        <div class="card-body">
            <?php if (mysqli_num_rows($result_penyewa) > 0) : ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama Penyewa</th>
                                <th>Kamar</th>
                                <th>No. HP</th>
                                <th>Tgl Masuk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($result_penyewa)) : ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['nama']); ?></strong>
                                        <div class="muted" style="font-size: 12px;">ID: <?php echo $row['id_penyewa']; ?></div>
                                    </td>
                                    <td>
                                        <?php if ($row['nomor_kamar']) : ?>
                                            <span class="badge badge-success">Kamar <?php echo $row['nomor_kamar']; ?></span>
                                        <?php else : ?>
                                            <span class="badge badge-warning">Belum Pilih</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['no_hp']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['tgl_masuk'])); ?></td>
                                    <td>
                                        <div class="action-links">
                                            <a href="edit_penyewa.php?id_penyewa=<?php echo $row['id_penyewa']; ?>" class="btn btn-sm btn-success" title="Edit Data">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="hapus_penyewa.php?id_penyewa=<?php echo $row['id_penyewa']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Yakin hapus <?php echo htmlspecialchars($row['nama']); ?>? Data pembayaran & akun login juga akan terhapus.');"
                                               title="Hapus Permanen">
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
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-users-slash"></i></div>
                    <div class="empty-state-title">Belum Ada Penyewa</div>
                    <div class="empty-state-text">Klik tombol "Tambah Penyewa" untuk mulai menambahkan data.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($view == 'add') : ?>
    <?php
    // Ambil kamar kosong untuk dropdown
    $kamar_kosong = mysqli_query($koneksi, "
        SELECT k.*, COUNT(p.id_penyewa) as terisi, k.kapasitas 
        FROM kamar k 
        LEFT JOIN penyewa p ON k.id_kamar = p.id_kamar 
        GROUP BY k.id_kamar 
        ORDER BY CAST(nomor_kamar AS UNSIGNED) ASC
    ");
    ?>

    <div class="card">
        <div class="card-body">
            <form action="" method="POST" class="form">
                
                <h4 style="color: var(--jb-accent); margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
                    <i class="fas fa-lock me-2"></i> 1. Buat Akun Login
                </h4>
                <div class="grid grid-2" style="gap: 1.5rem;">
                    <div class="field">
                        <label class="required">Username</label>
                        <input type="text" name="username" class="input" placeholder="Username login" required>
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
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="required">No. Handphone</label>
                        <input type="text" name="no_hp" class="input" placeholder="08..." required>
                    </div>
                </div>

                <div class="field">
                    <label class="required">Alamat Asal</label>
                    <textarea name="alamat" class="input" rows="2" placeholder="Alamat lengkap..." required></textarea>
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
                                    $kapasitas = isset($k['kapasitas']) ? $k['kapasitas'] : 1;
                                    $terisi = $k['terisi'];
                                    $sisa = $kapasitas - $terisi;
                                    
                                    if ($k['status'] != 'Perbaikan' && $sisa > 0) :
                                ?>
                                    <option value="<?php echo $k['id_kamar']; ?>">
                                        No. <?php echo $k['nomor_kamar']; ?> (Rp <?php echo number_format($k['harga_sewa'],0,',','.'); ?>) - Sisa Slot: <?php echo $sisa; ?>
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
                        <i class="fas fa-save me-2"></i> Simpan Data
                    </button>
                </div>

            </form>
        </div>
    </div>
<?php endif; ?>

<?php include '../includes/layout_bottom.php'; ?>