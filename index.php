<?php
require_once 'config/database.php';

// 1. Ambil Data untuk Ringkasan Statistik Kartu (Card View)
try {
    // Menghitung total semua ruangan yang ada di master data m_ruangan
    $total_ruangan = $pdo->query("SELECT COUNT(*) FROM m_ruangan")->fetchColumn();
    
    // PERBAIKAN: Menggunakan id_ruang (bukan id_ruangan) sesuai struktur tabel t_booking
    $ruangan_digunakan = $pdo->query("SELECT COUNT(DISTINCT id_ruang) FROM t_booking WHERE tanggal_rapat = CURDATE()")->fetchColumn();
    
    // Sisa ruangan yang tersedia
    $ruangan_tersedia = $total_ruangan - $ruangan_digunakan;
    
    // Mencegah nilai minus jika ada anomali data
    if ($ruangan_tersedia < 0) {
        $ruangan_tersedia = 0;
    }
} catch (\PDOException $e) {
    $total_ruangan = 0;
    $ruangan_digunakan = 0;
    $ruangan_tersedia = 0;
}

// 2. Ambil Data Rapat dengan JOIN untuk Menggabungkan Nama Ruangan & Karyawan
$bookings = [];
try {
    $query = "SELECT b.*, r.nama_ruangan, k.nama_karyawan, k.divisi 
              FROM t_booking b
              JOIN m_ruangan r ON b.id_ruang = r.id_ruangan 
              JOIN m_karyawan k ON b.id_karyawan = k.id_karyawan
              ORDER BY b.tanggal_rapat DESC, b.jam_mulai DESC";
    $stmt = $pdo->query($query);
    $bookings = $stmt->fetchAll();
} catch (\PDOException $e) {
    // Jika ada error query, tangkap agar halaman tidak mati total
    $error_msg = $e->getMessage();
}

// Memuat komponen header/navigasi atas
include 'includes/header.php';
?>

<div class="space-y-8">
    
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b pb-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Dashboard Utama</h1>
            <p class="text-sm text-gray-500">Sistem Informasi Peminjaman Ruang Rapat (Smart-Meeting System)</p>
        </div>
        <a href="booking/proses_tambah.php" class="bg-teal-600 hover:bg-teal-700 text-white font-medium px-5 py-2.5 rounded-lg shadow transition duration-150 flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Peminjaman
        </a>
    </div>

    <?php if (isset($error_msg)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm">
            <p class="font-bold">Sistem mendeteksi galat kueri database:</p>
            <p class="text-sm code"><?= htmlspecialchars($error_msg); ?></p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-400 uppercase tracking-wider">Total Ruangan</p>
                <h3 class="text-3xl font-bold text-gray-800 mt-1"><?= $total_ruangan; ?></h3>
            </div>
            <div class="p-3 bg-blue-50 text-blue-600 rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-400 uppercase tracking-wider">Digunakan Hari Ini</p>
                <h3 class="text-3xl font-bold text-amber-600 mt-1"><?= $ruangan_digunakan; ?></h3>
            </div>
            <div class="p-3 bg-amber-50 text-amber-600 rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-400 uppercase tracking-wider">Ruangan Tersedia</p>
                <h3 class="text-3xl font-bold text-teal-600 mt-1"><?= $ruangan_tersedia; ?></h3>
            </div>
            <div class="p-3 bg-teal-50 text-teal-600 rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 bg-gray-50/70 border-b flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <h2 class="font-bold text-gray-700 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                Jadwal Peminjaman Ruangan
            </h2>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <label for="filter_tanggal" class="text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Filter Tanggal:</label>
                <input type="date" id="filter_tanggal" class="border rounded-lg px-3 py-1.5 text-sm outline-none focus:ring-2 focus:ring-teal-500 bg-white shadow-sm w-full sm:w-48">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">No</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Ruangan</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Peminjam</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Divisi</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Waktu</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Agenda</th>
                        <th class="px-6 py-3.5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody id="booking_table_body" class="bg-white divide-y divide-gray-100">
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-400">Belum ada data peminjaman ruangan yang tercatat.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($bookings as $b): ?>
                            <tr class="booking-row hover:bg-gray-50/80 transition duration-150" data-tanggal="<?= $b['tanggal_rapat']; ?>">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-medium"><?= $no++; ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-800"><?= htmlspecialchars($b['nama_ruangan']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?= htmlspecialchars($b['nama_karyawan']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <span class="px-2.5 py-1 bg-gray-100 text-gray-700 text-xs font-medium rounded-full"><?= htmlspecialchars($b['divisi']); ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?= date('d M Y', strtotime($b['tanggal_rapat'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 font-mono">
                                    <?= substr($b['jam_mulai'], 0, 5); ?> - <?= substr($b['jam_selesai'], 0, 5); ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 max-w-xs truncate" title="<?= htmlspecialchars($b['agenda']); ?>">
                                    <?= htmlspecialchars($b['agenda']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center font-medium space-x-2">
                                    <a href="booking/edit.php?id=<?= $b['id_booking']; ?>" class="text-teal-600 hover:text-teal-900 inline-flex items-center gap-1">
                                        Edit
                                    </a>
                                    <span class="text-gray-300">|</span>
                                    <a href="booking/hapus.php?id=<?= $b['id_booking']; ?>" class="text-red-600 hover:text-red-900 inline-flex items-center gap-1">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// Memuat komponen footer/navigasi bawah sekaligus menyertakan script.js
include 'includes/footer.php';
?>