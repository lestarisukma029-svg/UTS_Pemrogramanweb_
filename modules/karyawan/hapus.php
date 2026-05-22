<?php
// 1. Mundur 2 tingkat ke root folder untuk mengambil koneksi database PDO
require_once '../../config/database.php';

// 2. Ambil ID dari URL secara aman
$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // 3. Gunakan Prepared Statement PDO untuk menghapus data (Aman dari SQL Injection)
        $stmt = $pdo->prepare("DELETE FROM m_karyawan WHERE id_karyawan = :id");
        $stmt->execute([':id' => $id]);
        
        // 4. Jika berhasil, langsung alihkan kembali ke halaman utama (index.php)
        header("Location: index.php");
        exit();
        
    } catch (PDOException $e) {
        // Tampilkan pesan jika gagal karena masalah database (misal: data sedang dipakai di tabel t_booking)
        die("Gagal menghapus data: " . $e->getMessage());
    }
} else {
    // Jika tidak ada ID di URL, langsung kembalikan ke halaman utama
    header("Location: index.php");
    exit();
}
?>