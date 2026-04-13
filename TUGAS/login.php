<?php
require_once 'config.php';
require_once 'Validator.php';
require_once 'AuthHelper.php';

AuthHelper::startSession();

// Jika sudah login, redirect ke dashboard
if (AuthHelper::checkLogin($koneksi)) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if (isset($_POST['login'])) {
    $validator = new Validator($_POST);
    $username = $validator->validate('username', 'Username', 'required');
    $password = $validator->validate('password', 'Password', 'required');
    $remember = isset($_POST['remember']);

    if (!$validator->hasErrors()) {
        if (AuthHelper::login($koneksi, $username, $password, $remember)) {
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Username atau password salah.";
        }
    } else {
        $error = implode("<br>", $validator->getAllErrorMessages());
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Inventaris</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background-color: var(--bg-color); }
        .login-card { width: 100%; max-width: 400px; padding: 2.5rem; }
        .login-header { text-align: center; margin-bottom: 2rem; }
        .login-header h2 { font-weight: 700; color: var(--primary-color); }
        .form-check { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem; }
        .btn-block { width: 100%; }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="card login-card">
        <div class="login-header">
            <h2>Inventaris App</h2>
            <p class="text-secondary">Silakan login untuk melanjutkan</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" name="username" id="username" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" name="password" id="password" required autocomplete="current-password">
            </div>
            <div class="form-check">
                <input type="checkbox" name="remember" id="remember">
                <label for="remember" style="color: var(--text-secondary); font-size: 0.9rem;">Ingat Saya</label>
            </div>
            <button type="submit" name="login" class="btn btn-primary btn-block">Login</button>
        </form>
        
    
    </div>
</div>

</body>
</html>
