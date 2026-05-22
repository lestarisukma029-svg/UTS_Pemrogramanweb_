<?php
// Mundur 2 tingkat ke root folder untuk mengambil config database PDO
require_once '../../config/database.php';

// Ambil ID dari URL dengan aman
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: index.php");
    exit();
}

$error = "";

try {
    // Ambil data karyawan berdasarkan ID menggunakan PDO
    $stmt = $pdo->prepare("SELECT * FROM m_karyawan WHERE id_karyawan = :id");
    $stmt->execute([':id' => $id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    // Jika data tidak ditemukan di database, kembalikan ke index
    if (!$data) {
        header("Location: index.php");
        exit();
    }

    // Proses ketika tombol update ditekan
    if (isset($_POST['update'])) {
        $nik   = $_POST['nik'] ?? '';
        $nama  = $_POST['nama_karyawan'] ?? '';
        $divisi = $_POST['divisi'] ?? '';

        if (!empty($nik) && !empty($nama) && !empty($divisi)) {
            // Cek apakah NIK sudah digunakan oleh karyawan lain
            $checkStmt = $pdo->prepare("SELECT id_karyawan FROM m_karyawan WHERE nik = :nik AND id_karyawan != :id");
            $checkStmt->execute([':nik' => $nik, ':id' => $id]);
            
            if ($checkStmt->rowCount() > 0) {
                $error = "NIK sudah digunakan oleh karyawan lain!";
            } else {
                // Proses update data karyawan
                $updateStmt = $pdo->prepare("UPDATE m_karyawan SET nik = :nik, nama_karyawan = :nama, divisi = :divisi WHERE id_karyawan = :id");
                $updateStmt->execute([
                    ':nik'    => $nik,
                    ':nama'   => $nama,
                    ':divisi' => $divisi,
                    ':id'     => $id
                ]);
                
                // Jika sukses, alihkan kembali ke halaman utama
                header("Location: index.php");
                exit();
            }
        } else {
            $error = "Semua bidang formulir wajib diisi!";
        }
    }
} catch (PDOException $e) {
    $error = "Terjadi kesalahan database: " . $e->getMessage();
}

include '../../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-10 px-4">
    <div class="bg-white rounded-xl shadow-md p-6 md:p-8 border border-gray-100">
        
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Edit Data Karyawan</h2>
                <p class="text-sm text-gray-500 mt-1">Silakan ubah informasi karyawan di bawah ini.</p>
            </div>
            <a href="index.php" class="text-teal-600 hover:text-teal-900 text-sm font-medium">← Kembali</a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-5 text-sm">
                <span class="font-semibold">Gagal:</span> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <div>
                <label for="nik" class="block text-sm font-medium text-gray-700 mb-1.5">NIK</label>
                <input type="text" id="nik" name="nik" value="<?= htmlspecialchars($data['nik']) ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm">
            </div>

            <div>
                <label for="nama_karyawan" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Karyawan</label>
                <input type="text" id="nama_karyawan" name="nama_karyawan" value="<?= htmlspecialchars($data['nama_karyawan']) ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm">
            </div>

            <div>
                <label for="divisi" class="block text-sm font-medium text-gray-700 mb-1.5">Divisi</label>
                <input type="text" id="divisi" name="divisi" value="<?= htmlspecialchars($data['divisi']) ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm">
            </div>

            <div class="flex items-center gap-3 pt-4">
                <button type="submit" name="update" 
                        class="bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm px-6 py-2.5 rounded-xl shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500">
                    Simpan Perubahan
                </button>
                <a href="index.php" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-6 py-2.5 rounded-xl transition-colors text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<?php 
include '../../includes/footer.php'; 
?>