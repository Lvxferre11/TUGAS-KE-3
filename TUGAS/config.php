<?php
// Konfigurasi database
$db_driver = "mysql"; // Driver bisa diganti ke "pgsql" atau "sqlite"
$host = "localhost";
$db_name = "db_inventaris";
$user = "root";
$pass = "";

// Opsi koneksi PDO
$options = [
    PDO::ATTR_PERSISTENT => true, // Koneksi persisten untuk performa
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Mode error untuk melempar exception
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Mode fetch default
    PDO::ATTR_EMULATE_PREPARES => false, // Nonaktifkan emulasi prepared statements
];

// Membuat koneksi PDO
try {
    $dsn = "$db_driver:host=$host;dbname=$db_name;charset=utf8mb4";
    $koneksi = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Tangani error koneksi
    die("Koneksi database gagal: " . $e->getMessage());
}
?>
