<?php
$host = 'db'; // Wajib sesuai dengan nama service di docker-compose.yml
$db   = 'db_office_smart';
$user = 'root';
$pass = 'root';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Gagal menyambungkan ke database Smart-Meeting: " . $e->getMessage());
}
?>