<?php

class AuthHelper {
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            // Set session cookie parameters for better security
            $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            session_start();
        }
    }

    public static function checkLogin($koneksi) {
        self::startSession();

        // Cek Session
        if (isset($_SESSION['user_id'])) {
            return true;
        }

        // Cek Cookie Remember Me
        if (isset($_COOKIE['remember_token'])) {
            $token = $_COOKIE['remember_token'];
            
            try {
                $query = "SELECT * FROM users WHERE remember_token = :token LIMIT 1";
                $stmt = $koneksi->prepare($query);
                $stmt->bindParam(':token', $token);
                $stmt->execute();
                $user = $stmt->fetch();

                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    return true;
                }
            } catch (PDOException $e) {
                return false;
            }
        }

        return false;
    }

    public static function login($koneksi, $username, $password, $remember = false) {
        try {
            $query = "SELECT * FROM users WHERE username = :username LIMIT 1";
            $stmt = $koneksi->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                self::startSession();
                
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];

                // Generate CSRF token
                self::generateCsrfToken();

                // Update last login
                $update_query = "UPDATE users SET last_login = NOW() WHERE id = :id";
                $update_stmt = $koneksi->prepare($update_query);
                $update_stmt->bindParam(':id', $user['id']);
                $update_stmt->execute();

                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    
                    // Determine if secure flag should be set
                    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
                    
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', $secure, true); // 30 hari

                    $token_query = "UPDATE users SET remember_token = :token WHERE id = :id";
                    $token_stmt = $koneksi->prepare($token_query);
                    $token_stmt->bindParam(':token', $token);
                    $token_stmt->bindParam(':id', $user['id']);
                    $token_stmt->execute();
                }

                return true;
            }
        } catch (PDOException $e) {
            return false;
        }

        return false;
    }

    public static function logout($koneksi) {
        self::startSession();
        
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            // Clear token in DB
            try {
                $query = "UPDATE users SET remember_token = NULL WHERE id = :id";
                $stmt = $koneksi->prepare($query);
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
            } catch (PDOException $e) {
                // Ignore error
            }
        }

        // Clear session
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();

        // Clear remember me cookie
        setcookie('remember_token', '', time() - 3600, '/');
    }

    public static function requireLogin($koneksi) {
        if (!self::checkLogin($koneksi)) {
            header("Location: login.php");
            exit;
        }
    }

    public static function generateCsrfToken() {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrfToken($token) {
        self::startSession();
        if (isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
            return true;
        }
        return false;
    }
}
