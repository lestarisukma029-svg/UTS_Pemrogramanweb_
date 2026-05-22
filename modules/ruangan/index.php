<?php
// Mundur 2 tingkat ke root folder untuk mengambil database
require_once '../../config/database.php';

// Ambil data ruangan
$query = "SELECT * FROM m_ruangan ORDER BY nama_ruangan ASC";
$stmt = $pdo->query($query);
$ruangan = $stmt->fetchAll();

// Mundur 2 tingkat untuk include template layout
include '../../includes/header.php';
?>

<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
    <h2 class="text-xl font-bold text-gray-800">Master Data Ruangan Kantor</h2>
    
    <div class="flex items-center gap-4">
        <a href="tambah.php" class="bg-teal-600 hover:bg-teal-700 text-white font-medium text-sm px-4 py-2 rounded-md shadow-sm transition-colors">
            + Tambah Ruangan
        </a>
        <a href="/index.php" class="text-teal-600 hover:text-teal-900 font-medium text-sm">← Kembali ke Dashboard</a>
    </div>
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Ruangan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kapasitas</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fasilitas</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($ruangan)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">Belum ada data master ruangan.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($ruangan as $r): ?>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-500"><?= $no++; ?></td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($r['nama_ruangan']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-600"><?= (int)$r['kapasitas']; ?> Orang</td>
                            <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($r['fasilitas'] ?? '-'); ?></td>
                            <td class="px-6 py-4 text-sm font-medium space-x-3">
                                <a href="edit.php?id=<?= $r['id_ruangan']; ?>" class="text-teal-600 hover:text-teal-900">Edit</a>
                                <a href="hapus.php?id=<?= $r['id_ruangan']; ?>" onclick="return confirm('Yakin ingin menghapus ruangan ini?')" class="text-red-600 hover:text-red-900">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php 
include '../../includes/footer.php'; 
?>