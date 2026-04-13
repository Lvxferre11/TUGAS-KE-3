<?php
require_once 'config.php';
require_once 'AuthHelper.php';

AuthHelper::requireLogin($koneksi);

// Ambil statistik
try {
    // Total barang
    $stmt_count = $koneksi->query("SELECT COUNT(*) as total FROM tabel_barang");
    $total_barang = $stmt_count->fetch()['total'];

    // Total stok
    $stmt_stok = $koneksi->query("SELECT SUM(jumlah) as total_stok FROM tabel_barang");
    $total_stok = $stmt_stok->fetch()['total_stok'] ?: 0;

    // Total nilai aset (harga beli * jumlah)
    $stmt_aset = $koneksi->query("SELECT SUM(harga_beli * jumlah) as total_aset FROM tabel_barang");
    $total_aset = $stmt_aset->fetch()['total_aset'] ?: 0;

    // Ambil data user saat ini
    $stmt_user = $koneksi->prepare("SELECT * FROM users WHERE id = :id");
    $stmt_user->bindParam(':id', $_SESSION['user_id']);
    $stmt_user->execute();
    $user_data = $stmt_user->fetch();

} catch (PDOException $e) {
    die("Error mengambil statistik: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Inventaris</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-header">
        Inventaris App
    </div>
    <ul class="sidebar-nav">
        <li class="nav-item">
            <a href="dashboard.php" class="active">Dashboard</a>
        </li>
        <li class="nav-item">
            <a href="index.php">Daftar Barang</a>
        </li>
        <li class="nav-item">
            <a href="user_management.php">Manajemen User</a>
        </li>
        <li class="nav-item">
            <a href="user_profile.php">Profil Saya</a>
        </li>
    </ul>
    <div class="sidebar-footer">
        <a href="logout.php" onclick="return confirm('Yakin ingin logout?')">Logout</a>
    </div>
</aside>

<main class="main-content">
    <header class="page-header">
        <h1>Dashboard</h1>
        <div class="user-info">
            Halo, <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></strong>
        </div>
    </header>

    <div class="grid-container mb-4">
        <div class="card stat-card">
            <h5>Total Jenis Barang</h5>
            <h2><?php echo $total_barang; ?></h2>
            <small class="text-secondary">Unit/Tipe</small>
        </div>
        <div class="card stat-card">
            <h5>Total Stok Barang</h5>
            <h2><?php echo $total_stok; ?></h2>
            <small class="text-secondary">Item Tersedia</small>
        </div>
        <div class="card stat-card">
            <h5>Nilai Aset (Beli)</h5>
            <h2>Rp <?php echo number_format($total_aset, 0, ',', '.'); ?></h2>
            <small class="text-secondary">Berdasarkan harga beli</small>
        </div>
    </div>

    <div class="card mt-4">
        <h3 style="margin-bottom: 1rem;">Informasi Akun</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($user_data['username']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user_data['email']); ?></p>
            </div>
            <div>
                <p><strong>Nama Lengkap:</strong> <?php echo htmlspecialchars($user_data['nama_lengkap']); ?></p>
                <p><strong>Terakhir Login:</strong> <?php echo $user_data['last_login'] ?: 'Belum pernah login'; ?></p>
            </div>
        </div>
        <div style="margin-top: 1.5rem;">
            <a href="user_profile.php" class="btn btn-secondary">Edit Profil</a>
        </div>
    </div>
</main>

</body>
</html>
