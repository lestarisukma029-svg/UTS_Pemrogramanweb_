<?php
// Mundur 2 tingkat ke root folder
require_once '../../config/database.php';

// Ambil data karyawan
try {
    $query = "SELECT * FROM m_karyawan ORDER BY nama_karyawan ASC";
    $stmt = $pdo->query($query);
    $karyawan = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error query: " . $e->getMessage());
}

include '../../includes/header.php';
?>

<div class="max-w-6xl mx-auto my-10 px-4">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Master Data Karyawan</h2>
        <div class="flex items-center gap-4">
            <a href="tambah.php" class="bg-teal-600 hover:bg-teal-700 text-white font-medium text-sm px-4 py-2 rounded-md shadow-sm transition-colors">
                + Tambah Karyawan
            </a>
            <a href="../../index.php" class="text-teal-600 hover:text-teal-900 font-medium text-sm">← Kembali ke Dashboard</a>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-100 text-gray-700 border-b">
                    <th class="p-4 font-semibold text-sm">NO</th>
                    <th class="p-4 font-semibold text-sm">NIK</th>
                    <th class="p-4 font-semibold text-sm">NAMA LENGKAP</th>
                    <th class="p-4 font-semibold text-sm">DIVISI</th>
                    <th class="p-4 font-semibold text-sm">ACTION</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (count($karyawan) > 0): ?>
                    <?php $no = 1; foreach($karyawan as $row): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="p-4 text-sm text-gray-600"><?= $no++; ?></td>
                        <td class="p-4 text-sm text-gray-600"><?= htmlspecialchars($row['nik']); ?></td>
                        <td class="p-4 text-sm text-gray-600"><?= htmlspecialchars($row['nama_karyawan']); ?></td>
                        <td class="p-4 text-sm text-gray-600"><?= htmlspecialchars($row['divisi']); ?></td>
                        <td class="p-4 text-sm">
                            <a href="edit.php?id=<?= $row['id_karyawan']; ?>" class="text-blue-600 hover:underline mr-3">Edit</a>
                            <a href="hapus.php?id=<?= $row['id_karyawan']; ?>" class="text-red-600 hover:underline" onclick="return confirm('Yakin hapus?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="p-4 text-center text-gray-500">Belum ada data karyawan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>