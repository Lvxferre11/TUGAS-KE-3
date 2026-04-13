<?php
require_once 'config.php';
require_once 'Validator.php';
require_once 'AuthHelper.php';
require_once 'ImageHelper.php';

AuthHelper::requireLogin($koneksi);

if (isset($_POST['submit'])) {
    // CSRF Validation
    if (!AuthHelper::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        die("CSRF Token Validation Failed.");
    }

    $validator = new Validator($_POST);
    
    // Validasi input
    $kode_barang    = $validator->validate('kode_barang', 'Kode barang', 'required|min_length:3');
    $nama_barang    = $validator->validate('nama_barang', 'Nama barang', 'required|alpha_spaces');
    $satuan         = $validator->validate('satuan', 'Satuan', 'required');
    $harga_beli     = (float)$validator->validate('harga_beli', 'Harga beli', 'required|positive_numeric');
    $harga_jual     = (float)$validator->validate('harga_jual', 'Harga jual', 'required|positive_numeric');
    $jumlah         = (int)$validator->validate('jumlah', 'Jumlah stok', 'required|positive_numeric');
    $tanggal_masuk  = $validator->validate('tanggal_masuk', 'Tanggal masuk', 'required');
    $keterangan     = $validator->validate('keterangan', 'Keterangan', '');

    $errors = $validator->getAllErrorMessages();

    // Proses Upload Foto
    $new_foto_name = null;
    $new_thumb_name = null;
    $upload_dir = "uploads/";
    $thumb_dir = $upload_dir . "thumbs/";

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $foto_name = $_FILES['foto']['name'];
        $foto_tmp  = $_FILES['foto']['tmp_name'];
        $foto_size = $_FILES['foto']['size'];
        
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_ext)) {
            $errors[] = "Format foto tidak didukung (Gunakan: jpg, jpeg, png, gif).";
        }
        
        if ($foto_size > 2 * 1024 * 1024) { // 2MB
            $errors[] = "Ukuran foto terlalu besar (Max 2MB).";
        }

        if (empty($errors)) {
            $new_foto_name = uniqid('IMG-', true) . '.' . $ext;
            $new_thumb_name = 'thumb_' . $new_foto_name;

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            if (!is_dir($thumb_dir)) {
                mkdir($thumb_dir, 0777, true);
            }

            if (move_uploaded_file($foto_tmp, $upload_dir . $new_foto_name)) {
                // Periksa apakah GD aktif
                if (!function_exists('imagecreatetruecolor')) {
                    $errors[] = "Ekstensi PHP GD tidak aktif. Silakan aktifkan di php.ini agar sistem dapat membuat thumbnail.";
                } else {
                    // Generate thumbnail
                    if (!ImageHelper::createThumbnail($upload_dir . $new_foto_name, $thumb_dir . $new_thumb_name, 150, 150)) {
                        $errors[] = "Gagal membuat thumbnail.";
                    }
                }

                // Jika ada error pada proses di atas, hapus file original
                if (!empty($errors)) {
                    unlink($upload_dir . $new_foto_name);
                    $new_foto_name = null;
                    $new_thumb_name = null;
                }
            } else {
                $errors[] = "Gagal memindahkan file foto.";
                $new_foto_name = null;
            }
        }
    } else {
        $errors[] = "Foto wajib diunggah.";
    }

    // Jika tidak ada error, lanjutkan dengan transaksi database
    if (empty($errors)) {
        try {
            $koneksi->beginTransaction();

            $query = "INSERT INTO tabel_barang (kode_barang, nama_barang, satuan, harga_beli, harga_jual, jumlah, tanggal_masuk, keterangan, foto, foto_thumb) 
                      VALUES (:kode, :nama, :satuan, :beli, :jual, :jml, :tgl, :ket, :foto, :thumb)";
            
            $stmt = $koneksi->prepare($query);
            
            $stmt->bindParam(':kode', $kode_barang);
            $stmt->bindParam(':nama', $nama_barang);
            $stmt->bindParam(':satuan', $satuan);
            $stmt->bindParam(':beli', $harga_beli);
            $stmt->bindParam(':jual', $harga_jual);
            $stmt->bindParam(':jml', $jumlah, PDO::PARAM_INT);
            $stmt->bindParam(':tgl', $tanggal_masuk);
            $stmt->bindParam(':ket', $keterangan);
            $stmt->bindParam(':foto', $new_foto_name);
            $stmt->bindParam(':thumb', $new_thumb_name);
            
            $stmt->execute();

            $koneksi->commit();

            echo "<script>alert('Data berhasil ditambahkan!'); window.location.href='index.php';</script>";
            exit;

        } catch (PDOException $e) {
            $koneksi->rollBack();
            // Hapus file yang sudah terupload jika transaksi gagal
            if ($new_foto_name && file_exists($upload_dir . $new_foto_name)) {
                unlink($upload_dir . $new_foto_name);
            }
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // Tampilkan semua error jika ada
    if (!empty($errors)) {
        echo "<script>alert('" . implode("\n", $errors) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang - Sistem Inventaris</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-header">
        Inventaris App
    </div>
    <ul class="sidebar-nav">
        <li class="nav-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a href="index.php" class="active">Daftar Barang</a></li>
        <li class="nav-item"><a href="user_management.php">Manajemen User</a></li>
        <li class="nav-item"><a href="user_profile.php">Profil Saya</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="logout.php" onclick="return confirm('Yakin ingin logout?')">Logout</a>
    </div>
</aside>

<main class="main-content">
    <header class="page-header">
        <h1>Tambah Barang Baru</h1>
        <a href="index.php" class="btn btn-secondary">← Kembali ke Daftar</a>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $err): ?>
                <p><?php echo $err; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo AuthHelper::generateCsrfToken(); ?>">
            <div class="form-group">
                <label for="kode_barang" class="form-label">Kode Barang</label>
                <input type="text" class="form-control" name="kode_barang" id="kode_barang" required minlength="3">
            </div>
            <div class="form-group">
                <label for="nama_barang" class="form-label">Nama Barang</label>
                <input type="text" class="form-control" name="nama_barang" id="nama_barang" required pattern="^[a-zA-Z\s]+$" title="Hanya huruf dan spasi">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="satuan" class="form-label">Satuan</label>
                    <select class="form-control" name="satuan" id="satuan" required>
                        <option value="">Pilih Satuan</option>
                        <option value="Pcs">Pcs</option>
                        <option value="Box">Box</option>
                        <option value="Unit">Unit</option>
                        <option value="Kg">Kg</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="jumlah" class="form-label">Jumlah (Stok)</label>
                    <input type="number" class="form-control" name="jumlah" id="jumlah" required min="0">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="harga_beli" class="form-label">Harga Beli (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="harga_beli" id="harga_beli" required min="0">
                </div>
                <div class="form-group">
                    <label for="harga_jual" class="form-label">Harga Jual (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="harga_jual" id="harga_jual" required min="0">
                </div>
            </div>
            <div class="form-group">
                <label for="tanggal_masuk" class="form-label">Tanggal Masuk</label>
                <input type="date" class="form-control" name="tanggal_masuk" id="tanggal_masuk" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label for="keterangan" class="form-label">Keterangan</label>
                <textarea class="form-control" name="keterangan" id="keterangan" rows="4" placeholder="Deskripsi detail barang..."></textarea>
            </div>
            <div class="form-group">
                <label for="foto" class="form-label">Foto Barang (Wajib)</label>
                <input type="file" class="form-control" name="foto" id="foto" accept="image/*" required>
            </div>
            
            <button type="submit" name="submit" class="btn btn-primary" style="width: 100%;">Simpan Data</button>
        </form>
    </div>
</main>

</body>
</html>
