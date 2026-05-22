<?php
require_once '../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_karyawan = $_POST['id_karyawan'];
    $id_ruang = $_POST['id_ruang'];
    $tanggal_rapat = $_POST['tanggal_rapat'];
    $jam_mulai = $_POST['jam_mulai'];
    $jam_selesai = $_POST['jam_selesai'];
    $agenda = $_POST['agenda'];
    $status = 'Pinjam';

    // 1. Validasi Jam Terbalik
    if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
        $error = "Gagal: Jam Mulai tidak boleh lebih besar atau sama dengan Jam Selesai!";
    } else {
        // 2. Validasi Bentrok Ruangan (Double Booking Prevention)
        $queryBentrok = "SELECT b.*, k.divisi FROM t_booking b 
                         JOIN m_karyawan k ON b.id_karyawan = k.id_karyawan
                         WHERE b.id_ruang = ? AND b.tanggal_rapat = ? 
                         AND (
                             (? >= b.jam_mulai AND ? < b.jam_selesai) OR 
                             (? > b.jam_mulai AND ? <= b.jam_selesai) OR 
                             (? <= b.jam_mulai AND ? >= b.jam_selesai)
                         )";
        $stmtBentrok = $pdo->prepare($queryBentrok);
        $stmtBentrok->execute([$id_ruang, $tanggal_rapat, $jam_mulai, $jam_mulai, $jam_selesai, $jam_selesai, $jam_mulai, $jam_selesai]);
        $bentrok = $stmtBentrok->fetch();

        if ($bentrok) {
            $error = "Maaf, ruangan sudah digunakan oleh Divisi [" . $bentrok['divisi'] . "] untuk agenda [" . $bentrok['agenda'] . "]!";
        } else {
            // Simpan Data jika aman
            $sqlInsert = "INSERT INTO t_booking (id_karyawan, id_ruang, tanggal_rapat, jam_mulai, jam_selesai, agenda, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmtInsert = $pdo->prepare($sqlInsert);
            $stmtInsert->execute([$id_karyawan, $id_ruang, $tanggal_rapat, $jam_mulai, $jam_selesai, $agenda, $status]);
            
            header("Location: /index.php");
            exit;
        }
    }
}

$karyawan = $pdo->query("SELECT * FROM m_karyawan")->fetchAll();
$ruangan = $pdo->query("SELECT * FROM m_ruangan")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Tambah Peminjaman</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-2xl mx-auto bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-6 border-b pb-3">Form Tambah Peminjaman</h2>

        <?php if ($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded shadow-sm"><?= $error; ?></div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Rapat</label>
                    <input type="date" name="tanggal_rapat" required class="w-full border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jam Mulai</label>
                        <input type="time" name="jam_mulai" required class="w-full border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-teal-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jam Selesai</label>
                        <input type="time" name="jam_selesai" required class="w-full border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-teal-500">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Ruangan</label>
                    <select name="id_ruang" required class="w-full border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="">-- Pilih Ruangan --</option>
                        <?php foreach($ruangan as $r): ?>
                            <option value="<?= $r['id_ruangan']; ?>"><?= htmlspecialchars($r['nama_ruangan']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Peminjam</label>
                    <select name="id_karyawan" id="id_karyawan" required class="w-full border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="">-- Pilih Karyawan --</option>
                        <?php foreach($karyawan as $k): ?>
                            <option value="<?= $k['id_karyawan']; ?>" data-divisi="<?= htmlspecialchars($k['divisi']); ?>"><?= htmlspecialchars($k['nama_karyawan']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Divisi</label>
                <input type="text" id="divisi_view" disabled placeholder="Otomatis terisi saat nama peminjam dipilih..." class="w-full bg-gray-100 border text-gray-500 rounded px-3 py-2 outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Agenda</label>
                <textarea name="agenda" required rows="3" class="w-full border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-teal-500"></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t">
                <a href="/index.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">Batal</a>
                <button type="submit" class="bg-teal-600 text-white px-5 py-2 rounded-lg font-medium shadow">Simpan</button>
            </div>
        </form>
    </div>

    <script>
        // JS Otomatis mengisi kolom divisi
        document.getElementById('id_karyawan').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const divisi = selectedOption.getAttribute('data-divisi') || '';
            document.getElementById('divisi_view').value = divisi;
        });
    </script>
</body>
</html>