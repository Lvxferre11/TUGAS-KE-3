<?php
require_once 'config.php';
require_once 'Validator.php';
require_once 'AuthHelper.php';

AuthHelper::requireLogin($koneksi);

$success = '';
$error = '';

// Handle Create User
if (isset($_POST['add_user'])) {
    // CSRF Validation
    if (!AuthHelper::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        die("CSRF Token Validation Failed.");
    }

    $validator = new Validator($_POST);
    $username = $validator->validate('username', 'Username', 'required');
    $password = $validator->validate('password', 'Password', 'required|strong_password');
    $nama_lengkap = $validator->validate('nama_lengkap', 'Nama Lengkap', 'required');
    $email = $validator->validate('email', 'Email', 'required');

    if (!$validator->hasErrors()) {
        try {
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (username, password, nama_lengkap, email) VALUES (:user, :pass, :nama, :email)";
            $stmt = $koneksi->prepare($query);
            $stmt->bindParam(':user', $username);
            $stmt->bindParam(':pass', $hashed_pass);
            $stmt->bindParam(':nama', $nama_lengkap);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $success = "User baru berhasil ditambahkan.";
        } catch (PDOException $e) {
            $error = "Error adding user: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $validator->getAllErrorMessages());
    }
}

// Handle Delete User
if (isset($_POST['delete_user'])) {
    // CSRF Validation
    if (!AuthHelper::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        die("CSRF Token Validation Failed.");
    }

    $id_to_delete = (int)$_POST['id'];
    
    // Prevent self-deletion
    if ($id_to_delete == $_SESSION['user_id']) {
        $error = "Anda tidak dapat menghapus akun yang sedang digunakan.";
    } else {
        try {
            $query = "DELETE FROM users WHERE id = :id";
            $stmt = $koneksi->prepare($query);
            $stmt->bindParam(':id', $id_to_delete);
            $stmt->execute();
            $success = "User berhasil dihapus.";
        } catch (PDOException $e) {
            $error = "Error deleting user: " . $e->getMessage();
        }
    }
}

// Read all users
try {
    $stmt = $koneksi->query("SELECT id, username, nama_lengkap, email, last_login, created_at FROM users ORDER BY id ASC");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - Sistem Inventaris</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Simple Modal CSS */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: var(--card-bg); margin: 10% auto; padding: 2rem; border-radius: var(--border-radius); width: 90%; max-width: 500px; position: relative; }
        .close-btn { position: absolute; right: 1.5rem; top: 1.5rem; font-size: 1.5rem; cursor: pointer; color: var(--text-secondary); }
        .action-buttons { display: flex; gap: 0.5rem; }
        .btn-sm { padding: 0.4rem 0.8rem; font-size: 0.875rem; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-header">Inventaris App</div>
    <ul class="sidebar-nav">
        <li class="nav-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a href="index.php">Daftar Barang</a></li>
        <li class="nav-item"><a href="user_management.php" class="active">Manajemen User</a></li>
        <li class="nav-item"><a href="user_profile.php">Profil Saya</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="logout.php" onclick="return confirm('Yakin ingin logout?')">Logout</a>
    </div>
</aside>

<main class="main-content">
    <header class="page-header">
        <h1>Manajemen User</h1>
        <button type="button" class="btn btn-primary" onclick="document.getElementById('addUserModal').style.display='block'">
            + Tambah User
        </button>
    </header>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Nama Lengkap</th>
                    <th>Email</th>
                    <th>Terakhir Login</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($u['nama_lengkap']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo $u['last_login'] ?: 'Belum pernah'; ?></td>
                    <td>
                        <div class="action-buttons">
                            <a href="user_profile.php" class="btn btn-warning btn-sm">Edit</a>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <form action="" method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                    <input type="hidden" name="csrf_token" value="<?php echo AuthHelper::generateCsrfToken(); ?>">
                                    <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" name="delete_user" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            <?php else: ?>
                                <span class="btn btn-secondary btn-sm" style="opacity: 0.5; cursor: not-allowed;">Hapus</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="document.getElementById('addUserModal').style.display='none'">&times;</span>
        <h3 style="margin-bottom: 1.5rem;">Tambah User Baru</h3>
        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo AuthHelper::generateCsrfToken(); ?>">
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" name="username" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" name="nama_lengkap" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" required minlength="6">
            </div>
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="document.getElementById('addUserModal').style.display='none'">Batal</button>
                <button type="submit" name="add_user" class="btn btn-primary" style="flex: 1;">Simpan User</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Close modal when clicking outside of it
    window.onclick = function(event) {
        var modal = document.getElementById('addUserModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>
</body>
</html>
