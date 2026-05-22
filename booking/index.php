<?php
// Mundur 1 tingkat keluar dari folder booking, lalu masuk ke config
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
        try {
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
            $bentrok = $stmtBentrok->fetch(PDO::FETCH_ASSOC);

            if ($bentrok) {
                $error = "Maaf, ruangan sudah digunakan oleh Divisi [" . $bentrok['divisi'] . "] untuk agenda [" . $bentrok['agenda'] . "]!";
            } else {
                // Simpan Data jika aman
                $sqlInsert = "INSERT INTO t_booking (id_karyawan, id_ruang, tanggal_rapat, jam_mulai, jam_selesai, agenda, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmtInsert = $pdo->prepare($sqlInsert);
                $stmtInsert->execute([$id_karyawan, $id_ruang, $tanggal_rapat, $jam_mulai, $jam_selesai, $agenda, $status]);
                
                // Otomatis mencatat aktivitas ke tabel log audit
                $keterangan_log = "Berhasil membooking ruang ID #$id_ruang untuk agenda: $agenda";
                $stmtLog = $pdo->prepare("INSERT INTO t_log_aktivitas (keterangan) VALUES (?)");
                $stmtLog->execute([$keterangan_log]);

                // Berhasil simpan, arahkan ke dashboard utama luar folder booking
                header("Location: ../index.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Ambil data untuk opsi dropdown form
try {
    $karyawan = $pdo->query("SELECT * FROM m_karyawan")->fetchAll(PDO::FETCH_ASSOC);
    $ruangan = $pdo->query("SELECT * FROM m_ruangan")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Gagal mengambil data form: " . $e->getMessage());
}

// Mundur 1 tingkat untuk mengambil file layout header
include '../includes/header.php'; 
?>

<div class="max-w-2xl mx-auto bg-white rounded-lg shadow-md p-6 my-6" style="margin-top: 20px; margin-bottom: 20px;">
    <h2 class="text-xl font-bold text-gray-800 mb-6 border-b pb-3">Form Tambah Peminjaman</h2>

    <?php if ($error): ?>
        <div style="background-color: #fee2e2; border-left: 4px solid #ef4444; color: #b91c1c; padding: 15px; margin-bottom: 15px; border-radius: 4px;">
            <?= $error; ?>
        </div>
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
            <input type="text" id="divisi_view" disabled placeholder="Otomatis terisi saat nama peminjam dipilih..." class="w-full bg-gray-100 border text-gray-500 rounded px-3 py-2 outline-none" style="background-color: #f3f4f6;">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Agenda</label>
            <textarea name="agenda" required rows="3" class="w-full border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-teal-500"></textarea>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
            <a href="../index.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium" style="text-decoration: none; display: inline-block; background-color: #e5e7eb; padding: 8px 16px; border-radius: 6px; color: #4b5563;">Batal</a>
            <button type="submit" class="bg-teal-600 text-white px-5 py-2 rounded-lg font-medium shadow" style="background-color: #0d9488; color: white; padding: 8px 20px; border: none; border-radius: 6px; cursor: pointer;">Simpan</button>
        </div>
    </form>
</div>

<script>
    document.getElementById('id_karyawan').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const divisi = selectedOption.getAttribute('data-divisi') || '';
        document.getElementById('divisi_view').value = divisi;
    });
</script>

<?php 
include '../includes/footer.php'; 
?>