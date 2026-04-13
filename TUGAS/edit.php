<?php
require_once 'config.php';
require_once 'Validator.php';
require_once 'AuthHelper.php';
require_once 'ImageHelper.php';

AuthHelper::requireLogin($koneksi);

// Ambil ID dari URL dan validasi
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil data lama menggunakan PDO Prepared Statement
try {
    $query_select = "SELECT * FROM tabel_barang WHERE id_barang = :id";
    $stmt_select = $koneksi->prepare($query_select);
    $stmt_select->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt_select->execute();
    $data = $stmt_select->fetch();
} catch (PDOException $e) {
    die("Error mengambil data: " . $e->getMessage());
}

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location.href='index.php';</script>";
    exit;
}

if (isset($_POST['update'])) {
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

    $foto_db = $data['foto']; // Default ke foto lama
    $thumb_db = $data['foto_thumb'];

    // Cek apakah user mengupload foto baru
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0 && $_FILES['foto']['size'] > 0) {
        $foto_name = $_FILES['foto']['name'];
        $foto_tmp  = $_FILES['foto']['tmp_name'];
        $foto_size = $_FILES['foto']['size'];
        
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_ext)) {
            $errors[] = "Format foto tidak didukung.";
        }
        
        if ($foto_size > 2 * 1024 * 1024) { // 2MB
            $errors[] = "Ukuran foto terlalu besar (Max 2MB).";
        }

        if (empty($errors)) {
            $new_foto_name = uniqid('IMG-', true) . '.' . $ext;
            $new_thumb_name = 'thumb_' . $new_foto_name;
            $upload_dir = "uploads/";
            $thumb_dir = $upload_dir . "thumbs/";

            // Hapus foto lama jika ada
            if ($data['foto'] && file_exists($upload_dir . $data['foto'])) {
                unlink($upload_dir . $data['foto']);
            }
            if ($data['foto_thumb'] && file_exists($thumb_dir . $data['foto_thumb'])) {
                unlink($thumb_dir . $data['foto_thumb']);
            }

            if (move_uploaded_file($foto_tmp, $upload_dir . $new_foto_name)) {
                // Periksa apakah GD aktif
                if (!function_exists('imagecreatetruecolor')) {
                    $errors[] = "Ekstensi PHP GD tidak aktif. Silakan aktifkan di php.ini agar sistem dapat membuat thumbnail.";
                } else {
                    // Generate thumbnail
                    if (ImageHelper::createThumbnail($upload_dir . $new_foto_name, $thumb_dir . $new_thumb_name, 150, 150)) {
                        $foto_db = $new_foto_name;
                        $thumb_db = $new_thumb_name;
                    } else {
                        $errors[] = "Gagal membuat thumbnail baru.";
                    }
                }

                // Jika ada error pada proses di atas, hapus file original yang baru diupload
                if (!empty($errors)) {
                    if (file_exists($upload_dir . $new_foto_name)) {
                        unlink($upload_dir . $new_foto_name);
                    }
                }
            } else {
                $errors[] = "Gagal mengupload foto baru.";
            }
        }
    }

    if (empty($errors)) {
        try {
            // Gunakan transaksi untuk keamanan dan konsistensi
            $koneksi->beginTransaction();

            $query_update = "UPDATE tabel_barang SET 
                             kode_barang = :kode, nama_barang = :nama, satuan = :satuan, 
                             harga_beli = :beli, harga_jual = :jual, jumlah = :jml, 
                             tanggal_masuk = :tgl, keterangan = :ket, foto = :foto, foto_thumb = :thumb
                             WHERE id_barang = :id";

            $stmt_update = $koneksi->prepare($query_update);

            $stmt_update->bindParam(':kode', $kode_barang);
            $stmt_update->bindParam(':nama', $nama_barang);
            $stmt_update->bindParam(':satuan', $satuan);
            $stmt_update->bindParam(':beli', $harga_beli);
            $stmt_update->bindParam(':jual', $harga_jual);
            $stmt_update->bindParam(':jml', $jumlah, PDO::PARAM_INT);
            $stmt_update->bindParam(':tgl', $tanggal_masuk);
            $stmt_update->bindParam(':ket', $keterangan);
            $stmt_update->bindParam(':foto', $foto_db);
            $stmt_update->bindParam(':thumb', $thumb_db);
            $stmt_update->bindParam(':id', $id, PDO::PARAM_INT);

            $stmt_update->execute();
            
            // Commit transaksi jika berhasil
            $koneksi->commit();

            echo "<script>alert('Data berhasil diperbarui!'); window.location.href='index.php';</script>";
            exit;

        } catch (PDOException $e) {
            // Rollback jika terjadi kegagalan
            if ($koneksi->inTransaction()) {
                $koneksi->rollBack();
            }
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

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
    <title>Edit Barang - Sistem Inventaris</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .img-preview { width: 100px; height: 100px; object-fit: cover; border-radius: var(--border-radius); margin-bottom: 10px; border: 1px solid var(--border-color); }
    </style>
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
        <h1>Edit Data Barang</h1>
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
                <input type="text" class="form-control" name="kode_barang" id="kode_barang" value="<?php echo htmlspecialchars($data['kode_barang']); ?>" required minlength="3">
            </div>
            <div class="form-group">
                <label for="nama_barang" class="form-label">Nama Barang</label>
                <input type="text" class="form-control" name="nama_barang" id="nama_barang" value="<?php echo htmlspecialchars($data['nama_barang']); ?>" required pattern="^[a-zA-Z\s]+$" title="Hanya huruf dan spasi">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="satuan" class="form-label">Satuan</label>
                    <select class="form-control" name="satuan" id="satuan" required>
                        <option value="Pcs" <?php echo ($data['satuan'] == 'Pcs') ? 'selected' : ''; ?>>Pcs</option>
                        <option value="Box" <?php echo ($data['satuan'] == 'Box') ? 'selected' : ''; ?>>Box</option>
                        <option value="Unit" <?php echo ($data['satuan'] == 'Unit') ? 'selected' : ''; ?>>Unit</option>
                        <option value="Kg" <?php echo ($data['satuan'] == 'Kg') ? 'selected' : ''; ?>>Kg</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="jumlah" class="form-label">Jumlah (Stok)</label>
                    <input type="number" class="form-control" name="jumlah" id="jumlah" value="<?php echo htmlspecialchars($data['jumlah']); ?>" required min="0">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="harga_beli" class="form-label">Harga Beli (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="harga_beli" id="harga_beli" value="<?php echo htmlspecialchars($data['harga_beli']); ?>" required min="0">
                </div>
                <div class="form-group">
                    <label for="harga_jual" class="form-label">Harga Jual (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="harga_jual" id="harga_jual" value="<?php echo htmlspecialchars($data['harga_jual']); ?>" required min="0">
                </div>
            </div>
            <div class="form-group">
                <label for="tanggal_masuk" class="form-label">Tanggal Masuk</label>
                <input type="date" class="form-control" name="tanggal_masuk" id="tanggal_masuk" value="<?php echo htmlspecialchars($data['tanggal_masuk']); ?>" required>
            </div>
            <div class="form-group">
                <label for="keterangan" class="form-label">Keterangan</label>
                <textarea class="form-control" name="keterangan" id="keterangan" rows="4"><?php echo htmlspecialchars($data['keterangan']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="foto" class="form-label">Foto Barang</label>
                <br>
                <?php if($data['foto']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($data['foto']); ?>" class="img-preview" alt="Foto Lama">
                    <br>
                    <small class="text-secondary">Biarkan kosong jika tidak ingin mengganti foto.</small>
                <?php endif; ?>
                <input type="file" class="form-control mt-2" name="foto" id="foto" accept="image/*">
            </div>
            
            <button type="submit" name="update" class="btn btn-primary" style="width: 100%;">Update Data</button>
        </form>
    </div>
</main>

</body>
</html>
