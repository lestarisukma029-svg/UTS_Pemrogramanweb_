<?php
require_once 'config/database.php';
include 'includes/header.php';

try {
    // 1. Coba query tanpa ORDER BY terlebih dahulu
    $logs = $pdo->query("SELECT * FROM t_log_aktivitas")->fetchAll();
} catch (PDOException $e) {
    die("Error Database: " . $e->getMessage());
}
?>

<tbody class="divide-y divide-gray-200 bg-white">
    <?php if(empty($logs)): ?>
        <tr><td colspan="3" class="px-6 py-4 text-center text-gray-500">Belum ada log terekam.</td></tr>
    <?php else: ?>
        <?php foreach($logs as $log): ?>
            <tr class="bg-amber-50/30">
                <td class="px-6 py-4 text-sm text-gray-500">#<?= htmlspecialchars($log['id_log'] ?? 'N/A'); ?></td>
                <td class="px-6 py-4 text-sm font-medium text-gray-800"><?= htmlspecialchars($log['keterangan'] ?? 'N/A'); ?></td>
                
                <td class="px-6 py-4 text-sm text-gray-500">
                    <?php 
                    // Cari nama kolom yang mengandung kata 'waktu' atau 'time'
                    foreach($log as $key => $value) {
                        if (strpos(strtolower($key), 'waktu') !== false || strpos(strtolower($key), 'time') !== false) {
                            echo htmlspecialchars($value);
                        }
                    }
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>