<?php
// Menggunakan __DIR__ agar path selalu benar dari posisi file ini berada
require_once __DIR__ . '/../config/database.php'; 

$id = $_GET['id'] ?? null;
if (!$id) { 
    header("Location: ../index.php"); 
    exit; 
}

$error = '';

try {
    // Mengambil data booking yang akan diedit
    $stmt = $pdo->prepare("SELECT * FROM t_booking WHERE id_booking = ?");
    $stmt->execute([$id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) { 
        die("Data booking tidak ditemukan."); 
    }

    // AMBIL DATA LIST UNTUK DROPDOWN OPTION
    $karyawanList = $pdo->query("SELECT id_karyawan, nama_karyawan FROM m_karyawan ORDER BY nama_karyawan ASC")->fetchAll(PDO::FETCH_ASSOC);
    $ruanganList  = $pdo->query("SELECT id_ruangan, nama_ruangan FROM m_ruangan ORDER BY nama_ruangan ASC")->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_karyawan   = $_POST['id_karyawan'] ?? '';
        $id_ruang      = $_POST['id_ruang'] ?? '';
        $tanggal_rapat = $_POST['tanggal_rapat'] ?? '';
        $jam_mulai     = $_POST['jam_mulai'] ?? '';
        $jam_selesai   = $_POST['jam_selesai'] ?? '';
        $agenda        = $_POST['agenda'] ?? '';

        if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
            $error = "Gagal: Jam Mulai tidak boleh lebih besar atau sama dengan Jam Selesai!";
        } else {
            // Cek bentrok jadwal ruangan dengan query aman
            $queryBentrok = "SELECT b.*, k.divisi FROM t_booking b 
                             JOIN m_karyawan k ON b.id_karyawan = k.id_karyawan
                             WHERE b.id_ruang = ? AND b.tanggal_rapat = ? AND b.id_booking != ?
                             AND ((? >= b.jam_mulai AND ? < b.jam_selesai) OR 
                                  (? > b.jam_mulai AND ? <= b.jam_selesai) OR 
                                  (? <= b.jam_mulai AND ? >= b.jam_selesai))";
            
            $stmtBentrok = $pdo->prepare($queryBentrok);
            $stmtBentrok->execute([$id_ruang, $tanggal_rapat, $id, $jam_mulai, $jam_mulai, $jam_selesai, $jam_selesai, $jam_mulai, $jam_selesai]);
            $bentrok = $stmtBentrok->fetch(PDO::FETCH_ASSOC);

            if ($bentrok) {
                $error = "Maaf, ruangan sudah digunakan oleh Divisi [" . $bentrok['divisi'] . "] untuk agenda [" . $bentrok['agenda'] . "]!";
            } else {
                $sqlUpdate = "UPDATE t_booking SET id_karyawan = ?, id_ruang = ?, tanggal_rapat = ?, jam_mulai = ?, jam_selesai = ?, agenda = ? WHERE id_booking = ?";
                $pdo->prepare($sqlUpdate)->execute([$id_karyawan, $id_ruang, $tanggal_rapat, $jam_mulai, $jam_selesai, $agenda, $id]);
                
                // Catat log audit aktivitas
                $pdo->prepare("INSERT INTO t_log_aktivitas (keterangan) VALUES (?)")->execute(["Mengedit data booking ID #$id"]);
                
                header("Location: ../index.php");
                exit;
            }
        }
    }
} catch (PDOException $e) {
    $error = "Terjadi kesalahan database: " . $e->getMessage();
}

// Menggunakan __DIR__ agar penarikan header komponen tidak salah path lagi
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-10 px-4">
    <div class="bg-white rounded-xl shadow-md p-6 md:p-8 border border-gray-100 text-gray-800">
        
        <div class="mb-6 flex items-center justify-between border-b pb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 tracking-wide">Edit Jadwal Peminjaman</h2>
                <p class="text-sm text-gray-500 mt-1">Silakan sesuaikan kembali informasi peminjaman ruangan di bawah ini.</p>
            </div>
            <a href="../index.php" class="text-teal-600 hover:text-teal-800 text-sm font-medium transition-colors">← Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-r-xl mb-5 text-sm">
                <span class="font-semibold">Peringatan:</span> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <div>
                <label for="id_karyawan" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Karyawan</label>
                <select id="id_karyawan" name="id_karyawan" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Karyawan --</option>
                    <?php foreach ($karyawanList as $k): ?>
                        <option value="<?= $k['id_karyawan'] ?>" <?= $k['id_karyawan'] == $booking['id_karyawan'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_karyawan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="id_ruang" class="block text-sm font-medium text-gray-700 mb-1.5">Ruangan</label>
                <select id="id_ruang" name="id_ruang" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Ruangan --</option>
                    <?php foreach ($ruanganList as $r): ?>
                        <option value="<?= $r['id_ruangan'] ?>" <?= $r['id_ruangan'] == $booking['id_ruang'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['nama_ruangan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="tanggal_rapat" class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Rapat</label>
                <input type="date" id="tanggal_rapat" name="tanggal_rapat" value="<?= htmlspecialchars($booking['tanggal_rapat'] ?? '') ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="jam_mulai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Mulai</label>
                    <input type="time" id="jam_mulai" name="jam_mulai" value="<?= htmlspecialchars($booking['jam_mulai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
                <div>
                    <label for="jam_selesai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Selesai</label>
                    <input type="time" id="jam_selesai" name="jam_selesai" value="<?= htmlspecialchars($booking['jam_selesai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
            </div>

            <div>
                <label for="agenda" class="block text-sm font-medium text-gray-700 mb-1.5">Agenda / Keperluan</label>
                <textarea id="agenda" name="agenda" rows="4" required
                          class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all" placeholder="Masukkan detail keperluan rapat..."><?= htmlspecialchars($booking['agenda'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                <button type="submit" 
                        class="bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm px-6 py-2.5 rounded-xl shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500">
                    Simpan Perubahan
                </button>
                <a href="../index.php" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-6 py-2.5 rounded-xl transition-colors text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<?php 
// Menggunakan __DIR__ agar penarikan footer tidak salah path lagi
include __DIR__ . '/../includes/footer.php'; 
?><?php
// Menggunakan __DIR__ agar path selalu benar dari posisi file ini berada
require_once __DIR__ . '/../config/database.php'; 

$id = $_GET['id'] ?? null;
if (!$id) { 
    header("Location: ../index.php"); 
    exit; 
}

$error = '';

try {
    // Mengambil data booking yang akan diedit
    $stmt = $pdo->prepare("SELECT * FROM t_booking WHERE id_booking = ?");
    $stmt->execute([$id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) { 
        die("Data booking tidak ditemukan."); 
    }

    // AMBIL DATA LIST UNTUK DROPDOWN OPTION
    $karyawanList = $pdo->query("SELECT id_karyawan, nama_karyawan FROM m_karyawan ORDER BY nama_karyawan ASC")->fetchAll(PDO::FETCH_ASSOC);
    $ruanganList  = $pdo->query("SELECT id_ruangan, nama_ruangan FROM m_ruangan ORDER BY nama_ruangan ASC")->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_karyawan   = $_POST['id_karyawan'] ?? '';
        $id_ruang      = $_POST['id_ruang'] ?? '';
        $tanggal_rapat = $_POST['tanggal_rapat'] ?? '';
        $jam_mulai     = $_POST['jam_mulai'] ?? '';
        $jam_selesai   = $_POST['jam_selesai'] ?? '';
        $agenda        = $_POST['agenda'] ?? '';

        if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
            $error = "Gagal: Jam Mulai tidak boleh lebih besar atau sama dengan Jam Selesai!";
        } else {
            // Cek bentrok jadwal ruangan dengan query aman
            $queryBentrok = "SELECT b.*, k.divisi FROM t_booking b 
                             JOIN m_karyawan k ON b.id_karyawan = k.id_karyawan
                             WHERE b.id_ruang = ? AND b.tanggal_rapat = ? AND b.id_booking != ?
                             AND ((? >= b.jam_mulai AND ? < b.jam_selesai) OR 
                                  (? > b.jam_mulai AND ? <= b.jam_selesai) OR 
                                  (? <= b.jam_mulai AND ? >= b.jam_selesai))";
            
            $stmtBentrok = $pdo->prepare($queryBentrok);
            $stmtBentrok->execute([$id_ruang, $tanggal_rapat, $id, $jam_mulai, $jam_mulai, $jam_selesai, $jam_selesai, $jam_mulai, $jam_selesai]);
            $bentrok = $stmtBentrok->fetch(PDO::FETCH_ASSOC);

            if ($bentrok) {
                $error = "Maaf, ruangan sudah digunakan oleh Divisi [" . $bentrok['divisi'] . "] untuk agenda [" . $bentrok['agenda'] . "]!";
            } else {
                $sqlUpdate = "UPDATE t_booking SET id_karyawan = ?, id_ruang = ?, tanggal_rapat = ?, jam_mulai = ?, jam_selesai = ?, agenda = ? WHERE id_booking = ?";
                $pdo->prepare($sqlUpdate)->execute([$id_karyawan, $id_ruang, $tanggal_rapat, $jam_mulai, $jam_selesai, $agenda, $id]);
                
                // Catat log audit aktivitas
                $pdo->prepare("INSERT INTO t_log_aktivitas (keterangan) VALUES (?)")->execute(["Mengedit data booking ID #$id"]);
                
                header("Location: ../index.php");
                exit;
            }
        }
    }
} catch (PDOException $e) {
    $error = "Terjadi kesalahan database: " . $e->getMessage();
}

// Menggunakan __DIR__ agar penarikan header komponen tidak salah path lagi
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-10 px-4">
    <div class="bg-white rounded-xl shadow-md p-6 md:p-8 border border-gray-100 text-gray-800">
        
        <div class="mb-6 flex items-center justify-between border-b pb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 tracking-wide">Edit Jadwal Peminjaman</h2>
                <p class="text-sm text-gray-500 mt-1">Silakan sesuaikan kembali informasi peminjaman ruangan di bawah ini.</p>
            </div>
            <a href="../index.php" class="text-teal-600 hover:text-teal-800 text-sm font-medium transition-colors">← Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-r-xl mb-5 text-sm">
                <span class="font-semibold">Peringatan:</span> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <div>
                <label for="id_karyawan" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Karyawan</label>
                <select id="id_karyawan" name="id_karyawan" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Karyawan --</option>
                    <?php foreach ($karyawanList as $k): ?>
                        <option value="<?= $k['id_karyawan'] ?>" <?= $k['id_karyawan'] == $booking['id_karyawan'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_karyawan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="id_ruang" class="block text-sm font-medium text-gray-700 mb-1.5">Ruangan</label>
                <select id="id_ruang" name="id_ruang" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Ruangan --</option>
                    <?php foreach ($ruanganList as $r): ?>
                        <option value="<?= $r['id_ruangan'] ?>" <?= $r['id_ruangan'] == $booking['id_ruang'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['nama_ruangan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="tanggal_rapat" class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Rapat</label>
                <input type="date" id="tanggal_rapat" name="tanggal_rapat" value="<?= htmlspecialchars($booking['tanggal_rapat'] ?? '') ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="jam_mulai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Mulai</label>
                    <input type="time" id="jam_mulai" name="jam_mulai" value="<?= htmlspecialchars($booking['jam_mulai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
                <div>
                    <label for="jam_selesai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Selesai</label>
                    <input type="time" id="jam_selesai" name="jam_selesai" value="<?= htmlspecialchars($booking['jam_selesai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
            </div>

            <div>
                <label for="agenda" class="block text-sm font-medium text-gray-700 mb-1.5">Agenda / Keperluan</label>
                <textarea id="agenda" name="agenda" rows="4" required
                          class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all" placeholder="Masukkan detail keperluan rapat..."><?= htmlspecialchars($booking['agenda'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                <button type="submit" 
                        class="bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm px-6 py-2.5 rounded-xl shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500">
                    Simpan Perubahan
                </button>
                <a href="../index.php" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-6 py-2.5 rounded-xl transition-colors text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<?php 
// Menggunakan __DIR__ agar penarikan footer tidak salah path lagi
include __DIR__ . '/../includes/footer.php'; 
?><?php
// Menggunakan __DIR__ agar path selalu benar dari posisi file ini berada
require_once __DIR__ . '/../config/database.php'; 

$id = $_GET['id'] ?? null;
if (!$id) { 
    header("Location: ../index.php"); 
    exit; 
}

$error = '';

try {
    // Mengambil data booking yang akan diedit
    $stmt = $pdo->prepare("SELECT * FROM t_booking WHERE id_booking = ?");
    $stmt->execute([$id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) { 
        die("Data booking tidak ditemukan."); 
    }

    // AMBIL DATA LIST UNTUK DROPDOWN OPTION
    $karyawanList = $pdo->query("SELECT id_karyawan, nama_karyawan FROM m_karyawan ORDER BY nama_karyawan ASC")->fetchAll(PDO::FETCH_ASSOC);
    $ruanganList  = $pdo->query("SELECT id_ruangan, nama_ruangan FROM m_ruangan ORDER BY nama_ruangan ASC")->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_karyawan   = $_POST['id_karyawan'] ?? '';
        $id_ruang      = $_POST['id_ruang'] ?? '';
        $tanggal_rapat = $_POST['tanggal_rapat'] ?? '';
        $jam_mulai     = $_POST['jam_mulai'] ?? '';
        $jam_selesai   = $_POST['jam_selesai'] ?? '';
        $agenda        = $_POST['agenda'] ?? '';

        if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
            $error = "Gagal: Jam Mulai tidak boleh lebih besar atau sama dengan Jam Selesai!";
        } else {
            // Cek bentrok jadwal ruangan dengan query aman
            $queryBentrok = "SELECT b.*, k.divisi FROM t_booking b 
                             JOIN m_karyawan k ON b.id_karyawan = k.id_karyawan
                             WHERE b.id_ruang = ? AND b.tanggal_rapat = ? AND b.id_booking != ?
                             AND ((? >= b.jam_mulai AND ? < b.jam_selesai) OR 
                                  (? > b.jam_mulai AND ? <= b.jam_selesai) OR 
                                  (? <= b.jam_mulai AND ? >= b.jam_selesai))";
            
            $stmtBentrok = $pdo->prepare($queryBentrok);
            $stmtBentrok->execute([$id_ruang, $tanggal_rapat, $id, $jam_mulai, $jam_mulai, $jam_selesai, $jam_selesai, $jam_mulai, $jam_selesai]);
            $bentrok = $stmtBentrok->fetch(PDO::FETCH_ASSOC);

            if ($bentrok) {
                $error = "Maaf, ruangan sudah digunakan oleh Divisi [" . $bentrok['divisi'] . "] untuk agenda [" . $bentrok['agenda'] . "]!";
            } else {
                $sqlUpdate = "UPDATE t_booking SET id_karyawan = ?, id_ruang = ?, tanggal_rapat = ?, jam_mulai = ?, jam_selesai = ?, agenda = ? WHERE id_booking = ?";
                $pdo->prepare($sqlUpdate)->execute([$id_karyawan, $id_ruang, $tanggal_rapat, $jam_mulai, $jam_selesai, $agenda, $id]);
                
                // Catat log audit aktivitas
                $pdo->prepare("INSERT INTO t_log_aktivitas (keterangan) VALUES (?)")->execute(["Mengedit data booking ID #$id"]);
                
                header("Location: ../index.php");
                exit;
            }
        }
    }
} catch (PDOException $e) {
    $error = "Terjadi kesalahan database: " . $e->getMessage();
}

// Menggunakan __DIR__ agar penarikan header komponen tidak salah path lagi
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-10 px-4">
    <div class="bg-white rounded-xl shadow-md p-6 md:p-8 border border-gray-100 text-gray-800">
        
        <div class="mb-6 flex items-center justify-between border-b pb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 tracking-wide">Edit Jadwal Peminjaman</h2>
                <p class="text-sm text-gray-500 mt-1">Silakan sesuaikan kembali informasi peminjaman ruangan di bawah ini.</p>
            </div>
            <a href="../index.php" class="text-teal-600 hover:text-teal-800 text-sm font-medium transition-colors">← Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-r-xl mb-5 text-sm">
                <span class="font-semibold">Peringatan:</span> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <div>
                <label for="id_karyawan" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Karyawan</label>
                <select id="id_karyawan" name="id_karyawan" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Karyawan --</option>
                    <?php foreach ($karyawanList as $k): ?>
                        <option value="<?= $k['id_karyawan'] ?>" <?= $k['id_karyawan'] == $booking['id_karyawan'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_karyawan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="id_ruang" class="block text-sm font-medium text-gray-700 mb-1.5">Ruangan</label>
                <select id="id_ruang" name="id_ruang" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Ruangan --</option>
                    <?php foreach ($ruanganList as $r): ?>
                        <option value="<?= $r['id_ruangan'] ?>" <?= $r['id_ruangan'] == $booking['id_ruang'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['nama_ruangan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="tanggal_rapat" class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Rapat</label>
                <input type="date" id="tanggal_rapat" name="tanggal_rapat" value="<?= htmlspecialchars($booking['tanggal_rapat'] ?? '') ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="jam_mulai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Mulai</label>
                    <input type="time" id="jam_mulai" name="jam_mulai" value="<?= htmlspecialchars($booking['jam_mulai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
                <div>
                    <label for="jam_selesai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Selesai</label>
                    <input type="time" id="jam_selesai" name="jam_selesai" value="<?= htmlspecialchars($booking['jam_selesai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
            </div>

            <div>
                <label for="agenda" class="block text-sm font-medium text-gray-700 mb-1.5">Agenda / Keperluan</label>
                <textarea id="agenda" name="agenda" rows="4" required
                          class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all" placeholder="Masukkan detail keperluan rapat..."><?= htmlspecialchars($booking['agenda'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                <button type="submit" 
                        class="bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm px-6 py-2.5 rounded-xl shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500">
                    Simpan Perubahan
                </button>
                <a href="../index.php" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-6 py-2.5 rounded-xl transition-colors text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<?php 
// Menggunakan __DIR__ agar penarikan footer tidak salah path lagi
include __DIR__ . '/../includes/footer.php'; 
?><?php
// Menggunakan __DIR__ agar path selalu benar dari posisi file ini berada
require_once __DIR__ . '/../config/database.php'; 

$id = $_GET['id'] ?? null;
if (!$id) { 
    header("Location: ../index.php"); 
    exit; 
}

$error = '';

try {
    // Mengambil data booking yang akan diedit
    $stmt = $pdo->prepare("SELECT * FROM t_booking WHERE id_booking = ?");
    $stmt->execute([$id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) { 
        die("Data booking tidak ditemukan."); 
    }

    // AMBIL DATA LIST UNTUK DROPDOWN OPTION
    $karyawanList = $pdo->query("SELECT id_karyawan, nama_karyawan FROM m_karyawan ORDER BY nama_karyawan ASC")->fetchAll(PDO::FETCH_ASSOC);
    $ruanganList  = $pdo->query("SELECT id_ruangan, nama_ruangan FROM m_ruangan ORDER BY nama_ruangan ASC")->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_karyawan   = $_POST['id_karyawan'] ?? '';
        $id_ruang      = $_POST['id_ruang'] ?? '';
        $tanggal_rapat = $_POST['tanggal_rapat'] ?? '';
        $jam_mulai     = $_POST['jam_mulai'] ?? '';
        $jam_selesai   = $_POST['jam_selesai'] ?? '';
        $agenda        = $_POST['agenda'] ?? '';

        if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
            $error = "Gagal: Jam Mulai tidak boleh lebih besar atau sama dengan Jam Selesai!";
        } else {
            // Cek bentrok jadwal ruangan dengan query aman
            $queryBentrok = "SELECT b.*, k.divisi FROM t_booking b 
                             JOIN m_karyawan k ON b.id_karyawan = k.id_karyawan
                             WHERE b.id_ruang = ? AND b.tanggal_rapat = ? AND b.id_booking != ?
                             AND ((? >= b.jam_mulai AND ? < b.jam_selesai) OR 
                                  (? > b.jam_mulai AND ? <= b.jam_selesai) OR 
                                  (? <= b.jam_mulai AND ? >= b.jam_selesai))";
            
            $stmtBentrok = $pdo->prepare($queryBentrok);
            $stmtBentrok->execute([$id_ruang, $tanggal_rapat, $id, $jam_mulai, $jam_mulai, $jam_selesai, $jam_selesai, $jam_mulai, $jam_selesai]);
            $bentrok = $stmtBentrok->fetch(PDO::FETCH_ASSOC);

            if ($bentrok) {
                $error = "Maaf, ruangan sudah digunakan oleh Divisi [" . $bentrok['divisi'] . "] untuk agenda [" . $bentrok['agenda'] . "]!";
            } else {
                $sqlUpdate = "UPDATE t_booking SET id_karyawan = ?, id_ruang = ?, tanggal_rapat = ?, jam_mulai = ?, jam_selesai = ?, agenda = ? WHERE id_booking = ?";
                $pdo->prepare($sqlUpdate)->execute([$id_karyawan, $id_ruang, $tanggal_rapat, $jam_mulai, $jam_selesai, $agenda, $id]);
                
                // Catat log audit aktivitas
                $pdo->prepare("INSERT INTO t_log_aktivitas (keterangan) VALUES (?)")->execute(["Mengedit data booking ID #$id"]);
                
                header("Location: ../index.php");
                exit;
            }
        }
    }
} catch (PDOException $e) {
    $error = "Terjadi kesalahan database: " . $e->getMessage();
}

// Menggunakan __DIR__ agar penarikan header komponen tidak salah path lagi
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-10 px-4">
    <div class="bg-white rounded-xl shadow-md p-6 md:p-8 border border-gray-100 text-gray-800">
        
        <div class="mb-6 flex items-center justify-between border-b pb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 tracking-wide">Edit Jadwal Peminjaman</h2>
                <p class="text-sm text-gray-500 mt-1">Silakan sesuaikan kembali informasi peminjaman ruangan di bawah ini.</p>
            </div>
            <a href="../index.php" class="text-teal-600 hover:text-teal-800 text-sm font-medium transition-colors">← Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-r-xl mb-5 text-sm">
                <span class="font-semibold">Peringatan:</span> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <div>
                <label for="id_karyawan" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Karyawan</label>
                <select id="id_karyawan" name="id_karyawan" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Karyawan --</option>
                    <?php foreach ($karyawanList as $k): ?>
                        <option value="<?= $k['id_karyawan'] ?>" <?= $k['id_karyawan'] == $booking['id_karyawan'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_karyawan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="id_ruang" class="block text-sm font-medium text-gray-700 mb-1.5">Ruangan</label>
                <select id="id_ruang" name="id_ruang" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Ruangan --</option>
                    <?php foreach ($ruanganList as $r): ?>
                        <option value="<?= $r['id_ruangan'] ?>" <?= $r['id_ruangan'] == $booking['id_ruang'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['nama_ruangan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="tanggal_rapat" class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Rapat</label>
                <input type="date" id="tanggal_rapat" name="tanggal_rapat" value="<?= htmlspecialchars($booking['tanggal_rapat'] ?? '') ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="jam_mulai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Mulai</label>
                    <input type="time" id="jam_mulai" name="jam_mulai" value="<?= htmlspecialchars($booking['jam_mulai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
                <div>
                    <label for="jam_selesai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Selesai</label>
                    <input type="time" id="jam_selesai" name="jam_selesai" value="<?= htmlspecialchars($booking['jam_selesai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
            </div>

            <div>
                <label for="agenda" class="block text-sm font-medium text-gray-700 mb-1.5">Agenda / Keperluan</label>
                <textarea id="agenda" name="agenda" rows="4" required
                          class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all" placeholder="Masukkan detail keperluan rapat..."><?= htmlspecialchars($booking['agenda'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                <button type="submit" 
                        class="bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm px-6 py-2.5 rounded-xl shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500">
                    Simpan Perubahan
                </button>
                <a href="../index.php" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-6 py-2.5 rounded-xl transition-colors text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<?php 
// Menggunakan __DIR__ agar penarikan footer tidak salah path lagi
include __DIR__ . '/../includes/footer.php'; 
?><?php
// Menggunakan __DIR__ agar path selalu benar dari posisi file ini berada
require_once __DIR__ . '/../config/database.php'; 

$id = $_GET['id'] ?? null;
if (!$id) { 
    header("Location: ../index.php"); 
    exit; 
}

$error = '';

try {
    // Mengambil data booking yang akan diedit
    $stmt = $pdo->prepare("SELECT * FROM t_booking WHERE id_booking = ?");
    $stmt->execute([$id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) { 
        die("Data booking tidak ditemukan."); 
    }

    // AMBIL DATA LIST UNTUK DROPDOWN OPTION
    $karyawanList = $pdo->query("SELECT id_karyawan, nama_karyawan FROM m_karyawan ORDER BY nama_karyawan ASC")->fetchAll(PDO::FETCH_ASSOC);
    $ruanganList  = $pdo->query("SELECT id_ruangan, nama_ruangan FROM m_ruangan ORDER BY nama_ruangan ASC")->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_karyawan   = $_POST['id_karyawan'] ?? '';
        $id_ruang      = $_POST['id_ruang'] ?? '';
        $tanggal_rapat = $_POST['tanggal_rapat'] ?? '';
        $jam_mulai     = $_POST['jam_mulai'] ?? '';
        $jam_selesai   = $_POST['jam_selesai'] ?? '';
        $agenda        = $_POST['agenda'] ?? '';

        if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
            $error = "Gagal: Jam Mulai tidak boleh lebih besar atau sama dengan Jam Selesai!";
        } else {
            // Cek bentrok jadwal ruangan dengan query aman
            $queryBentrok = "SELECT b.*, k.divisi FROM t_booking b 
                             JOIN m_karyawan k ON b.id_karyawan = k.id_karyawan
                             WHERE b.id_ruang = ? AND b.tanggal_rapat = ? AND b.id_booking != ?
                             AND ((? >= b.jam_mulai AND ? < b.jam_selesai) OR 
                                  (? > b.jam_mulai AND ? <= b.jam_selesai) OR 
                                  (? <= b.jam_mulai AND ? >= b.jam_selesai))";
            
            $stmtBentrok = $pdo->prepare($queryBentrok);
            $stmtBentrok->execute([$id_ruang, $tanggal_rapat, $id, $jam_mulai, $jam_mulai, $jam_selesai, $jam_selesai, $jam_mulai, $jam_selesai]);
            $bentrok = $stmtBentrok->fetch(PDO::FETCH_ASSOC);

            if ($bentrok) {
                $error = "Maaf, ruangan sudah digunakan oleh Divisi [" . $bentrok['divisi'] . "] untuk agenda [" . $bentrok['agenda'] . "]!";
            } else {
                $sqlUpdate = "UPDATE t_booking SET id_karyawan = ?, id_ruang = ?, tanggal_rapat = ?, jam_mulai = ?, jam_selesai = ?, agenda = ? WHERE id_booking = ?";
                $pdo->prepare($sqlUpdate)->execute([$id_karyawan, $id_ruang, $tanggal_rapat, $jam_mulai, $jam_selesai, $agenda, $id]);
                
                // Catat log audit aktivitas
                $pdo->prepare("INSERT INTO t_log_aktivitas (keterangan) VALUES (?)")->execute(["Mengedit data booking ID #$id"]);
                
                header("Location: ../index.php");
                exit;
            }
        }
    }
} catch (PDOException $e) {
    $error = "Terjadi kesalahan database: " . $e->getMessage();
}

// Menggunakan __DIR__ agar penarikan header komponen tidak salah path lagi
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-10 px-4">
    <div class="bg-white rounded-xl shadow-md p-6 md:p-8 border border-gray-100 text-gray-800">
        
        <div class="mb-6 flex items-center justify-between border-b pb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 tracking-wide">Edit Jadwal Peminjaman</h2>
                <p class="text-sm text-gray-500 mt-1">Silakan sesuaikan kembali informasi peminjaman ruangan di bawah ini.</p>
            </div>
            <a href="../index.php" class="text-teal-600 hover:text-teal-800 text-sm font-medium transition-colors">← Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-r-xl mb-5 text-sm">
                <span class="font-semibold">Peringatan:</span> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <div>
                <label for="id_karyawan" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Karyawan</label>
                <select id="id_karyawan" name="id_karyawan" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Karyawan --</option>
                    <?php foreach ($karyawanList as $k): ?>
                        <option value="<?= $k['id_karyawan'] ?>" <?= $k['id_karyawan'] == $booking['id_karyawan'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_karyawan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="id_ruang" class="block text-sm font-medium text-gray-700 mb-1.5">Ruangan</label>
                <select id="id_ruang" name="id_ruang" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                    <option value="">-- Pilih Ruangan --</option>
                    <?php foreach ($ruanganList as $r): ?>
                        <option value="<?= $r['id_ruangan'] ?>" <?= $r['id_ruangan'] == $booking['id_ruang'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['nama_ruangan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="tanggal_rapat" class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Rapat</label>
                <input type="date" id="tanggal_rapat" name="tanggal_rapat" value="<?= htmlspecialchars($booking['tanggal_rapat'] ?? '') ?>" required 
                       class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="jam_mulai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Mulai</label>
                    <input type="time" id="jam_mulai" name="jam_mulai" value="<?= htmlspecialchars($booking['jam_mulai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
                <div>
                    <label for="jam_selesai" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Selesai</label>
                    <input type="time" id="jam_selesai" name="jam_selesai" value="<?= htmlspecialchars($booking['jam_selesai'] ?? '') ?>" required 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all">
                </div>
            </div>

            <div>
                <label for="agenda" class="block text-sm font-medium text-gray-700 mb-1.5">Agenda / Keperluan</label>
                <textarea id="agenda" name="agenda" rows="4" required
                          class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm transition-all" placeholder="Masukkan detail keperluan rapat..."><?= htmlspecialchars($booking['agenda'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                <button type="submit" 
                        class="bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm px-6 py-2.5 rounded-xl shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500">
                    Simpan Perubahan
                </button>
                <a href="../index.php" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-6 py-2.5 rounded-xl transition-colors text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<?php 
// Menggunakan __DIR__ agar penarikan footer tidak salah path lagi
include __DIR__ . '/../includes/footer.php'; 
?>