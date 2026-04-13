<?php
require_once 'config.php';
require_once 'AuthHelper.php';

AuthHelper::requireLogin($koneksi);

// Ambil data dari database menggunakan PDO Prepared Statement
$query = "SELECT * FROM tabel_barang ORDER BY id_barang DESC";
$stmt = $koneksi->prepare($query);
$stmt->execute();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Barang - Sistem Inventaris</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .img-thumbnail-custom { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; }
        .keterangan-container { max-width: 200px; position: relative; }
        .keterangan-content { max-height: 3em; overflow: hidden; transition: max-height 0.3s ease; font-size: 0.9rem; }
        .keterangan-content.expanded { max-height: 500px; }
        .btn-read-more { font-size: 0.8rem; color: var(--primary-color); cursor: pointer; display: inline-block; margin-top: 4px; }
        .btn-read-more:hover { text-decoration: underline; }
        .action-buttons { display: flex; gap: 0.5rem; justify-content: center; }
        .btn-sm { padding: 0.4rem 0.8rem; font-size: 0.875rem; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-header">
        Inventaris App
    </div>
    <ul class="sidebar-nav">
        <li class="nav-item">
            <a href="dashboard.php">Dashboard</a>
        </li>
        <li class="nav-item">
            <a href="index.php" class="active">Daftar Barang</a>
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
        <h1>Daftar Inventaris Barang</h1>
        <a href="tambah.php" class="btn btn-primary">+ Tambah Barang</a>
    </header>
    
    <div class="card table-container">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Thumbnail</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Satuan</th>
                    <th style="text-align: center;">Stok</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if ($stmt->rowCount() > 0) {
                    while($row = $stmt->fetch()) { ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td>
                            <?php if($row['foto_thumb']): ?>
                                <img src="uploads/thumbs/<?php echo htmlspecialchars($row['foto_thumb']); ?>" 
                                     class="img-thumbnail-custom" 
                                     alt="Thumb" 
                                     style="cursor: pointer;"
                                     onclick="viewOriginal('uploads/<?php echo htmlspecialchars($row['foto']); ?>', '<?php echo htmlspecialchars($row['nama_barang']); ?>')">
                            <?php else: ?>
                                <span style="color: var(--text-secondary); font-size: 0.85rem;">No Photo</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($row['kode_barang']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                        <td><?php echo htmlspecialchars($row['satuan']); ?></td>
                        <td style="text-align: center;">
                            <span style="background: var(--bg-color); padding: 2px 8px; border-radius: 12px; font-weight: 600;">
                                <?php echo htmlspecialchars($row['jumlah']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-secondary btn-sm" onclick="viewOriginal('uploads/<?php echo htmlspecialchars($row['foto']); ?>', '<?php echo htmlspecialchars($row['nama_barang']); ?>')">View Original</button>
                                <a href="edit.php?id=<?php echo htmlspecialchars($row['id_barang']); ?>" class="btn btn-warning btn-sm">Edit</a>
                                <form action="hapus.php" method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                    <input type="hidden" name="csrf_token" value="<?php echo AuthHelper::generateCsrfToken(); ?>">
                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($row['id_barang']); ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } 
                } else { ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-secondary);">Belum ada data barang.</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Modal for Viewing Original Image -->
<div id="imageModal" class="modal" style="display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.9); overflow: auto;">
    <span onclick="closeModal()" style="position: absolute; top: 20px; right: 35px; color: #f1f1f1; font-size: 40px; font-weight: bold; cursor: pointer;">&times;</span>
    <div style="margin: auto; display: block; width: 80%; max-width: 800px; text-align: center; padding: 40px 0;">
        <img id="modalImg" style="width: 100%; border-radius: 8px; box-shadow: 0 0 20px rgba(255,255,255,0.1);">
        <div id="caption" style="margin-top: 15px; color: #ccc; font-size: 1.2rem; font-weight: 500;"></div>
    </div>
</div>

<script>
    function viewOriginal(src, name) {
        const modal = document.getElementById('imageModal');
        const modalImg = document.getElementById('modalImg');
        const caption = document.getElementById('caption');
        
        modal.style.display = "block";
        modalImg.src = src;
        caption.innerHTML = name;
    }

    function closeModal() {
        document.getElementById('imageModal').style.display = "none";
    }

    // Close modal on escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === "Escape") {
            closeModal();
        }
    });

    // Close modal when clicking outside image
    window.onclick = function(event) {
        const modal = document.getElementById('imageModal');
        if (event.target == modal) {
            closeModal();
        }
    }
    function toggleKeterangan(id, btn) {
        const content = document.getElementById('ket-' + id);
        const isExpanded = content.classList.contains('expanded');
        
        if (isExpanded) {
            content.classList.remove('expanded');
            btn.innerText = 'Lihat Selengkapnya';
        } else {
            content.classList.add('expanded');
            btn.innerText = 'Sembunyikan';
        }
    }
</script>
</body>
</html>
