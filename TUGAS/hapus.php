<?php
require_once 'config.php';
require_once 'AuthHelper.php';

AuthHelper::requireLogin($koneksi);

// Pastikan request menggunakan POST dan CSRF valid
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !AuthHelper::validateCsrfToken($_POST['csrf_token'] ?? '')) {
    header("Location: index.php");
    exit;
}

// Ambil ID dan validasi
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

try {
    $koneksi->beginTransaction();

    // 1. Ambil info foto sebelum dihapus dari DB
    $query_select = "SELECT foto, foto_thumb FROM tabel_barang WHERE id_barang = :id";
    $stmt_select = $koneksi->prepare($query_select);
    $stmt_select->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt_select->execute();
    $data = $stmt_select->fetch();

    if ($data) {
        // 2. Hapus file foto dari folder uploads jika ada
        $upload_dir = "uploads/";
        $thumb_dir = $upload_dir . "thumbs/";
        
        if ($data['foto'] && file_exists($upload_dir . $data['foto'])) {
            unlink($upload_dir . $data['foto']);
        }
        if ($data['foto_thumb'] && file_exists($thumb_dir . $data['foto_thumb'])) {
            unlink($thumb_dir . $data['foto_thumb']);
        }

        // 3. Hapus data dari database
        $query_delete = "DELETE FROM tabel_barang WHERE id_barang = :id";
        $stmt_delete = $koneksi->prepare($query_delete);
        $stmt_delete->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt_delete->execute();

        $koneksi->commit();

        echo "<script>alert('Data berhasil dihapus!'); window.location.href='index.php';</script>";
    } else {
        // Jika data tidak ditemukan, rollback (meskipun tidak ada perubahan)
        $koneksi->rollBack();
        echo "<script>alert('Data tidak ditemukan!'); window.location.href='index.php';</script>";
    }

} catch (Exception $e) {
    // Rollback transaksi jika terjadi error
    $koneksi->rollBack();
    die("Error: " . $e->getMessage());
}
?>
