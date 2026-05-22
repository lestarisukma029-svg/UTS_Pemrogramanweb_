<?php
// 1. Mundur 2 tingkat ke root folder untuk memuat koneksi database PDO ($pdo)
require_once '../../config/database.php';

// 2. Ambil parameter ID ruangan dari URL secara aman
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: index.php");
    exit();
}

$error = "";

try {
    // 3. Ambil data ruangan lama berdasarkan ID menggunakan PDO
    $stmt = $pdo->prepare("SELECT * FROM m_ruangan WHERE id_ruangan = :id");
    $stmt->execute([':id' => $id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    // Jika data ruangan tidak ditemukan, kembalikan ke index
    if (!$data) {
        header("Location: index.php");
        exit();
    }

    // 4. Proses pembaruan data ketika tombol update ditekan
    if (isset($_POST['update'])) {
        $nama = $_POST['nama_ruangan'] ?? '';
        $kap  = $_POST['kapasitas'] ?? '';
        $fas  = $_POST['fasilitas'] ?? '';

        if (!empty($nama) && !empty($kap)) {
            // Cek apakah nama ruangan sudah dipakai oleh ruangan lain
            $checkStmt = $pdo->prepare("SELECT id_ruangan FROM m_ruangan WHERE nama_ruangan = :nama AND id_ruangan != :id");
            $checkStmt->execute([':nama' => $nama, ':id' => $id]);
            
            if ($checkStmt->rowCount() > 0) {
                $error = "Nama ruangan sudah digunakan!";
            } else {
                // Jalankan query UPDATE dengan parameter mengikat PDO (Aman dari SQL Injection)
                $updateStmt = $pdo->prepare("UPDATE m_ruangan SET nama_ruangan = :nama, kapasitas = :kap, fasilitas = :fas WHERE id_ruangan = :id");
                $updateStmt->execute([
                    ':nama' => $nama,
                    ':kap'  => $kap,
                    ':fas'  => $fas,
                    ':id'   => $id
                ]);
                
                // Jika sukses, arahkan kembali ke halaman utama master ruangan
                header("Location: index.php");
                exit();
            }
        } else {
            $error = "Nama ruangan dan kapasitas wajib diisi!";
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
                <h2 class="text-2xl font-bold text-gray-800">Edit Data Ruangan</h2>
                <p class="text-sm text-gray-500 mt-1">Silakan ubah informasi fasilitas ruangan di bawah ini.</p>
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
                <label for="nama_ruangan" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Ruangan</label>
                <input type="text" id="nama_ruangan" name="nama_ruangan" value="<?= htmlspecialchars($data['nama_ruangan'] ?? '') ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm">
            </div>

            <div>
                <label for="kapasitas" class="block text-sm font-medium text-gray-700 mb-1.5">Kapasitas (Orang)</label>
                <input type="number" id="kapasitas" name="kapasitas" value="<?= htmlspecialchars($data['kapasitas'] ?? '') ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm">
            </div>

            <div>
                <label for="fasilitas" class="block text-sm font-medium text-gray-700 mb-1.5">Fasilitas</label>
                <textarea id="fasilitas" name="fasilitas" rows="4" required 
                          class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm" placeholder="Contoh: AC, Proyektor, Wi-Fi"><?= htmlspecialchars($data['fasilitas'] ?? '') ?></textarea>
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