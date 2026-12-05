<?php
// Set zona waktu global ke WIB (UTC+7)
date_default_timezone_set('Asia/Jakarta');

$host = "localhost"; // Atau "103.67.244.101" jika beda 
// server
$user = "root"; // Ganti dengan user dari hosting/admin 
$pass = "Ngawi@2026"; // Ganti dengan password dari hosting/admin
$dbname = "hrms_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>
