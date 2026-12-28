<?php
// Jalankan backup tanpa login (untuk cron job)
require __DIR__ . '/config.php';

$folder = __DIR__ . '/backup';
if (!is_dir($folder)) mkdir($folder, 0777, true);

$filename = 'auto_backup_' . date('Ymd_His') . '.sql';
$filepath = $folder . '/' . $filename;

$mysqldump = 'C:\xampp\mysql\bin\mysqldump.exe';
if (!file_exists($mysqldump)) $mysqldump = 'mysqldump';

$cmd = "\"$mysqldump\" -h $DB_HOST -u $DB_USER " . ($DB_PASS ? "-p$DB_PASS " : '')
     . "$DB_NAME > \"$filepath\" 2>&1";
exec($cmd, $output, $return);

// Hapus backup otomatis >30 hari
foreach (glob($folder . '/auto_backup_*.sql') as $f) {
    if (filemtime($f) < time() - 30 * 86400) unlink($f);
}

echo $return === 0 ? "OK\n" : "FAILED\n";
?>