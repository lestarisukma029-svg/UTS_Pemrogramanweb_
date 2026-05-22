<?php
// Mundur 2 tingkat ke root folder untuk mengambil database
require_once '../../config/database.php';
$error = "";

if (isset($_POST['simpan'])) {
    // Ambil data input form
    $nama      = $_POST['nama_ruangan'] ?? '';
    $kapasitas = $_POST['kapasitas'] ?? '';
    $fasilitas = $_POST['fasilitas'] ?? '';

    if (!empty($nama) && !empty($kapasitas)) {
        try {
            // 1. Cek apakah ruangan sudah terdaftar menggunakan PDO
            $query_cek = "SELECT id_ruangan FROM m_ruangan WHERE nama_ruangan = :nama";
            $stmt_cek = $pdo->prepare($query_cek);
            $stmt_cek->execute([':nama' => $nama]);
            
            if ($stmt_cek->rowCount() > 0) {
                $error = "Ruangan sudah terdaftar!";
            } else {
                // 2. Jika belum ada, insert data baru menggunakan Prepared Statement PDO (Sangat Aman)
                $query_insert = "INSERT INTO m_ruangan (nama_ruangan, kapasitas, fasilitas) VALUES (:nama, :kapasitas, :fasilitas)";
                $stmt_insert = $pdo->prepare($query_insert);
                $stmt_insert->execute([
                    ':nama'      => $nama,
                    ':kapasitas' => $kapasitas,
                    ':fasilitas' => $fasilitas
                ]);

                // Redirect kembali ke halaman utama master ruangan
                header("Location: index.php");
                exit();
            }
        } catch (PDOException $e) {
            $error = "Gagal memproses data: " . $e->getMessage();
        }
    } else {
        $error = "Harap isi semua bidang form!";
    }
}

include '../../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-10 px-4">
    <div class="bg-white rounded-lg shadow-md border border-gray-100 p-6 md:p-8">
        
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800">Tambah Ruangan</h2>
            <p class="text-sm text-gray-500 mt-1">Silakan isi spesifikasi ruangan rapat baru di bawah ini.</p>
        </div>

        <?php if ($error != ""): ?>
            <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded text-sm text-red-700">
                <p class="font-bold">Perhatian</p>
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Ruangan</label>
                <input type="text" name="nama_ruangan" value="<?= htmlspecialchars($nama ?? '') ?>" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm"
                       placeholder="Contoh: Ruang Meeting A">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Kapasitas (Orang)</label>
                <input type="number" name="kapasitas" value="<?= htmlspecialchars($kapasitas ?? '') ?>" required min="1"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm"
                       placeholder="Masukkan jumlah kapasitas">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Fasilitas</label>
                <textarea name="fasilitas" rows="3" required
                          class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-sm"
                          placeholder="Contoh: AC, Proyektor, TV, Whiteboard"><?= htmlspecialchars($fasilitas ?? '') ?></textarea>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                <button type="submit" name="simpan" 
                        class="bg-teal-600 hover:bg-teal-700 text-white font-medium text-sm px-5 py-2.5 rounded-md shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500">
                    Simpan Ruangan
                </button>
                <a href="index.php" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium text-sm px-5 py-2.5 rounded-md transition-colors text-center">
                    Batal
                </a>
            </div>

        </form>
    </div>
</div>

<?php 
include '../../includes/footer.php'; 
?>