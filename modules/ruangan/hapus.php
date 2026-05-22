<?php
// 1. Mundur 2 tingkat ke root folder untuk mengambil koneksi database PDO ($pdo)
require_once '../../config/database.php';

// 2. Ambil parameter ID ruangan dari URL secara aman
$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // 3. Gunakan Prepared Statement PDO untuk menghapus data ruangan (Aman dari SQL Injection)
        $stmt = $pdo->prepare("DELETE FROM m_ruangan WHERE id_ruangan = :id");
        $stmt->execute([':id' => $id]);
        
        // 4. Jika berhasil dihapus, langsung alihkan kembali ke halaman utama master ruangan
        header("Location: index.php");
        exit();
        
    } catch (PDOException $e) {
        // Tampilkan pesan error jika data gagal dihapus (misal: karena ruangan sedang digunakan di tabel booking)
        die("Gagal menghapus data ruangan: " . $e->getMessage());
    }
} else {
    // Jika tidak ada parameter ID di URL, langsung kembalikan ke halaman utama ruangan
    header("Location: index.php");
    exit();
}
?>