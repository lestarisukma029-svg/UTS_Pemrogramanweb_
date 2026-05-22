<?php
// Mundur 2 tingkat ke root folder untuk mengambil config database
require_once '../../config/database.php';

include '../../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-10 px-4">
    <div class="bg-[#1e1e38] rounded-2xl shadow-xl p-6 md:p-8 border border-gray-800">
        
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-white">Tambah Karyawan</h2>
            <p class="text-sm text-gray-400 mt-1">Silakan isi data karyawan baru di bawah ini.</p>
        </div>

        <form action="proses_tambah.php" method="POST" class="space-y-5">
            
            <div>
                <label for="nik" class="block text-sm font-medium text-gray-300 mb-1.5">NIK</label>
                <input type="text" id="nik" name="nik" required 
                       class="w-full px-4 py-3 bg-[#2d2d44] border border-gray-700 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm"
                       placeholder="Masukkan NIK">
            </div>

            <div>
                <label for="nama_karyawan" class="block text-sm font-medium text-gray-300 mb-1.5">Nama Karyawan</label>
                <input type="text" id="nama_karyawan" name="nama_karyawan" required 
                       class="w-full px-4 py-3 bg-[#2d2d44] border border-gray-700 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm"
                       placeholder="Masukkan Nama Karyawan">
            </div>

            <div>
                <label for="divisi" class="block text-sm font-medium text-gray-300 mb-1.5">Divisi</label>
                <input type="text" id="divisi" name="divisi" required 
                       class="w-full px-4 py-3 bg-[#2d2d44] border border-gray-700 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm"
                       placeholder="Masukkan Divisi">
            </div>

            <div class="flex items-center gap-3 pt-4">
                <button type="submit" name="simpan" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-6 py-2.5 rounded-xl shadow-md transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500">
                    Simpan Karyawan
                </button>
                <a href="index.php" 
                   class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold text-sm px-6 py-2.5 rounded-xl transition-colors text-center">
                    Batal
                </a>
            </div>

        </form>
    </div>
</div>

<?php 
include '../../includes/footer.php'; 
?>