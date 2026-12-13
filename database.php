<?php
// Koneksi database Wedora menggunakan PDO.
// Sesuaikan DB_NAME dengan nama database yang ada di phpMyAdmin.

$dbHost = 'localhost';
$dbName = 'wedora'; // GANTI jika nama database kamu berbeda
$dbUser = 'root';
$dbPass = '';       // Umumnya kosong pada XAMPP

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // Jangan tampilkan detail koneksi database kepada pengunjung.
    exit('Koneksi database gagal. Periksa pengaturan config/database.php.');
}
