<?php
// Mundur 2 tingkat ke root folder untuk mengambil koneksi database
require_once '../../config/database.php';

// Pastikan data dikirim melalui method POST dari form
if (isset($_POST['simpan'])) {
    
    // Ambil data dari form input (jabatan dihapus)
    $nik           = $_POST['nik'] ?? '';
    $nama_karyawan = $_POST['nama_karyawan'] ?? '';
    $divisi        = $_POST['divisi'] ?? '';

    // Validasi agar field utama tidak kosong
    if (!empty($nik) && !empty($nama_karyawan) && !empty($divisi)) {
        try {
            // Query SQL disesuaikan: jabatan dihapus dari kolom dan values
            $sql = "INSERT INTO m_karyawan (nik, nama_karyawan, divisi) VALUES (:nik, :nama_karyawan, :divisi)";
            $stmt = $pdo->prepare($sql);
            
            // Eksekusi query dengan parameter data yang tersisa
            $stmt->execute([
                ':nik'           => $nik,
                ':nama_karyawan' => $nama_karyawan,
                ':divisi'        => $divisi
            ]);

            // Jika sukses, alihkan kembali ke halaman master karyawan
            header("Location: index.php");
            exit();

        } catch (PDOException $e) {
            // Jika ada error pada database, tampilkan pesannya
            echo "Gagal menyimpan data ke database: " . $e->getMessage();
        }
    } else {
        echo "Harap isi semua bidang form yang wajib (NIK, Nama, dan Divisi)!";
    }
} else {
    // Jika file ini diakses langsung tanpa submit form, kembalikan ke index
    header("Location: index.php");
    exit();
}