<?php
require_once '../config/database.php';

$id = $_GET['id'] ?? null;
// Mengembalikan ke halaman utama jika tidak ada ID yang dipilih
if (!$id) { header("Location: ../index.php"); exit; }

$error = '';

try {
    // Ambil info data peminjaman lama sebelum datanya terhapus permanen
    $stmt = $pdo->prepare("SELECT b.*, k.nama_karyawan, r.nama_ruangan FROM t_booking b 
                            LEFT JOIN m_karyawan k ON b.id_karyawan = k.id_karyawan 
                            LEFT JOIN m_ruangan r ON b.id_ruang = r.id_ruangan WHERE b.id_booking = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $konfirmasi = $_POST['konfirmasi_teks'] ?? '';

        if ($konfirmasi === "HAPUS") {
            // 1. Menyusun teks log audit aktivitas
            $namaRuangan = $data['nama_ruangan'] ?? 'Tidak Diketahui';
            $namaKaryawan = $data['nama_karyawan'] ?? 'Tidak Diketahui';
            $logKeterangan = "Jadwal Booking ID " . $id . " di Ruangan [" . $namaRuangan . "] oleh Karyawan [" . $namaKaryawan . "] telah DIHAPUS.";
            
            // 2. Tulis bukti audit log ke t_log_aktivitas (Menghapus id_booking_terhapus agar tidak menyebabkan kolom not found)
            $stmtLog = $pdo->prepare("INSERT INTO t_log_aktivitas (keterangan) VALUES (?)");
            $stmtLog->execute([$logKeterangan]);

            // 3. Hapus data dari tabel utama t_booking
            $stmtDelete = $pdo->prepare("DELETE FROM t_booking WHERE id_booking = ?");
            $stmtDelete->execute([$id]);

            // Kembali ke halaman utama setelah berhasil menghapus
            header("Location: ../index.php");
            exit;
        } else {
            $error = "Gagal! Kata konfirmasi yang diketikkan salah (Wajib menggunakan huruf kapital 'HAPUS').";
        }
    }
} catch (PDOException $e) {
    $error = "Terjadi kesalahan database: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Hapus Rapat</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">

    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-6 md:p-8 text-center border border-gray-100">
        <div class="mx-auto flex items-center justify-center h-14 w-14 rounded-full bg-red-100 mb-4">
            <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
        </div>

        <h2 class="text-2xl font-bold text-gray-800 mb-2">Konfirmasi Hapus Rapat</h2>
        <p class="text-sm text-gray-500 mb-6">Anda yakin ingin menghapus data peminjaman dengan ID: <strong class="text-red-600"><?= htmlspecialchars($id); ?></strong>?</p>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 mb-5 rounded-r-xl text-xs text-left">
                <span class="font-bold">Gagal:</span> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <p class="text-xs font-medium text-gray-600">
                Ketik kata <span class="font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded border border-red-200">HAPUS</span> di bawah untuk melanjutkan:
            </p>
            
            <input type="text" name="konfirmasi_teks" required autocomplete="off" placeholder="Ketik HAPUS disini" 
                   class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-800 text-center font-bold tracking-widest focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm transition-all uppercase placeholder:tracking-normal placeholder:font-normal placeholder:text-gray-400">

            <div class="flex justify-center gap-3 pt-4 border-t border-gray-100">
                <a href="../index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-5 py-2.5 rounded-xl transition-all w-1/2">
                    Batal
                </a>
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-semibold text-sm px-5 py-2.5 rounded-xl shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-red-500 w-1/2">
                    Hapus Permanen
                </button>
            </div>
        </form>
    </div>

</body>
</html>