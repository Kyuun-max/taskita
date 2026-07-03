<?php
// Jalankan HANYA via command line: php restore.php nama_file_backup.sql
if (php_sapi_name() !== 'cli') {
    die('Script ini hanya boleh dijalankan lewat command line, bukan browser.');
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/backup_manager.php';

$filename = $argv[1] ?? null;
if (!$filename) die("Usage: php restore.php <nama_file_backup.sql>\n");

$path = BACKUP_DIR . basename($filename); // basename() cegah path traversal
if (!file_exists($path)) die("File backup tidak ditemukan: $filename\n");

echo "⚠️  Anda akan me-restore dari: $filename\n";
echo "Ketik 'YAKIN' untuk melanjutkan: ";
$confirm = trim(fgets(STDIN));
if ($confirm !== 'YAKIN') die("Dibatalkan.\n");

$cred = db_credentials();
$cmd = sprintf(
    'mysql --host=%s --user=%s %s %s < %s',
    escapeshellarg($cred['host']), escapeshellarg($cred['user']),
    $cred['pass'] !== '' ? '--password=' . escapeshellarg($cred['pass']) : '',
    escapeshellarg($cred['name']), escapeshellarg($path)
);
exec($cmd, $out, $code);
echo $code === 0 ? "✅ Restore berhasil.\n" : "❌ Restore gagal.\n";