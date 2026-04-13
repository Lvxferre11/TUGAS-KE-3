<?php
require_once 'config.php';
require_once 'Validator.php';
require_once 'AuthHelper.php';

AuthHelper::requireLogin($koneksi);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Ambil data user
try {
    $stmt = $koneksi->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

if (isset($_POST['update_profile'])) {
    // CSRF Validation
    if (!AuthHelper::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        die("CSRF Token Validation Failed.");
    }

    $validator = new Validator($_POST);
    $nama_lengkap = $validator->validate('nama_lengkap', 'Nama Lengkap', 'required');
    $email = $validator->validate('email', 'Email', 'required');
    $username = $validator->validate('username', 'Username', 'required');

    if (!$validator->hasErrors()) {
        try {
            $query = "UPDATE users SET nama_lengkap = :nama, email = :email, username = :username WHERE id = :id";
            $stmt = $koneksi->prepare($query);
            $stmt->bindParam(':nama', $nama_lengkap);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':id', $user_id);
            $stmt->execute();

            $_SESSION['nama_lengkap'] = $nama_lengkap;
            $_SESSION['username'] = $username;
            $success = "Profil berhasil diperbarui.";
            
            // Refresh data user
            $user['nama_lengkap'] = $nama_lengkap;
            $user['email'] = $email;
            $user['username'] = $username;
        } catch (PDOException $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $validator->getAllErrorMessages());
    }
}

if (isset($_POST['update_password'])) {
    // CSRF Validation
    if (!AuthHelper::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        die("CSRF Token Validation Failed.");
    }

    $validator = new Validator($_POST);
    $old_pass = $_POST['old_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if (empty($old_pass) || empty($new_pass) || empty($confirm_pass)) {
        $error = "Semua field password wajib diisi.";
    } elseif (!password_verify($old_pass, $user['password'])) {
        $error = "Password lama salah.";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "Konfirmasi password baru tidak cocok.";
    } else {
        $validator->validate('new_password', 'Password baru', 'strong_password');
        if ($validator->hasErrors()) {
            $error = implode("<br>", $validator->getAllErrorMessages());
        } else {
            try {
                $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
                $query = "UPDATE users SET password = :pass WHERE id = :id";
                $stmt = $koneksi->prepare($query);
                $stmt->bindParam(':pass', $hashed_pass);
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
                $success = "Password berhasil diperbarui.";
            } catch (PDOException $e) {
                $error = "Error updating password: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Profil - Sistem Inventaris</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-header">Inventaris App</div>
    <ul class="sidebar-nav">
        <li class="nav-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a href="index.php">Daftar Barang</a></li>
        <li class="nav-item"><a href="user_management.php">Manajemen User</a></li>
        <li class="nav-item"><a href="user_profile.php" class="active">Profil Saya</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="logout.php" onclick="return confirm('Yakin ingin logout?')">Logout</a>
    </div>
</aside>

<main class="main-content">
    <header class="page-header">
        <h1>Manajemen Profil</h1>
    </header>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="grid-container">
        <div class="card">
            <h3>Data Profil</h3>
            <hr style="margin: 1rem 0;">
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo AuthHelper::generateCsrfToken(); ?>">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" name="nama_lengkap" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary" style="width: 100%;">Simpan Perubahan</button>
            </form>
        </div>

        <div class="card">
            <h3>Ganti Password</h3>
            <hr style="margin: 1rem 0;">
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo AuthHelper::generateCsrfToken(); ?>">
                <div class="form-group">
                    <label class="form-label">Password Lama</label>
                    <input type="password" class="form-control" name="old_password" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="password" class="form-control" name="new_password" required minlength="6">
                </div>
                <div class="form-group">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control" name="confirm_password" required minlength="6">
                </div>
                <button type="submit" name="update_password" class="btn btn-warning" style="width: 100%;">Ganti Password</button>
            </form>
        </div>
    </div>
</main>

</body>
</html>
