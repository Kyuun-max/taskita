<?php
// Direktori backup DI LUAR public/ agar tidak bisa diakses lewat browser
define('BACKUP_DIR', __DIR__ . '/../../storage/backups/');
define('MYSQLDUMP_BIN', 'C:/xampp/mysql/bin/mysqldump.exe');

function ensure_backup_dir() {
    if (!is_dir(BACKUP_DIR)) {
        mkdir(BACKUP_DIR, 0750, true);
    }
    // Lapisan kedua: blokir akses HTTP kalau folder tak sengaja ada di dalam webroot
    $htaccess = BACKUP_DIR . '.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "Require all denied\n");
    }
}

function db_credentials() {
    // Samakan dengan config/database.php, jangan hardcode ulang
    return [
        'host' => 'localhost',
        'name' => 'taskita',
        'user' => 'root',
        'pass' => '',
    ];
}

function run_mysqldump($outputFile, array $extraArgs = [], array $tables = []) {
    $cred = db_credentials();
    $optionsStr = implode(' ', $extraArgs);
    $tablesStr = implode(' ', array_map('escapeshellarg', $tables));
    $cmd = sprintf(
        '%s --host=%s --user=%s %s %s %s %s > %s 2>&1',
        escapeshellarg(MYSQLDUMP_BIN),
        escapeshellarg($cred['host']),
        escapeshellarg($cred['user']),
        $cred['pass'] !== '' ? '--password=' . escapeshellarg($cred['pass']) : '',
        $optionsStr,
        escapeshellarg($cred['name']),
        $tablesStr,
        escapeshellarg($outputFile)
    );
    exec($cmd, $out, $exitCode);
    return $exitCode === 0;
}

// FULL BACKUP: seluruh database
function run_full_backup($pdo) {
    ensure_backup_dir();
    $filename = 'full_' . date('Ymd_His') . '.sql';
    $path = BACKUP_DIR . $filename;

    $ok = run_mysqldump($path);
    return finalize_backup($pdo, $ok, $path, $filename, 'full');
}

// DIFFERENTIAL: semua perubahan sejak backup FULL terakhir
function run_differential_backup($pdo) {
    ensure_backup_dir();
    $stmt = $pdo->query("SELECT created_at FROM backup_logs WHERE type='full' AND status='success' ORDER BY created_at DESC LIMIT 1");
    $lastFull = $stmt->fetchColumn();
    if (!$lastFull) {
        die('⚠️ Belum ada Full Backup. Jalankan Full Backup terlebih dahulu.');
    }
    return run_partial_backup($pdo, 'differential', $lastFull);
}

// INCREMENTAL: semua perubahan sejak backup TERAKHIR (jenis apa pun)
function run_incremental_backup($pdo) {
    ensure_backup_dir();
    $stmt = $pdo->query("SELECT created_at FROM backup_logs WHERE status='success' ORDER BY created_at DESC LIMIT 1");
    $lastAny = $stmt->fetchColumn();
    if (!$lastAny) {
        die('⚠️ Belum ada backup sebelumnya. Jalankan Full Backup terlebih dahulu.');
    }
    return run_partial_backup($pdo, 'incremental', $lastAny);
}

// Catatan jujur: mysqldump tidak punya mode "sejak tanggal X" bawaan,
// jadi partial backup di sini mengekspor baris yang created_at-nya
// setelah checkpoint, per tabel yang punya kolom created_at.
function run_partial_backup($pdo, $type, $sinceTimestamp) {
    $filename = $type . '_' . date('Ymd_His') . '.sql';
    $path = BACKUP_DIR . $filename;
    $tables = ['orders', 'users']; // tambah tabel lain yang punya created_at bila perlu

    $extraArgs = [
        '--no-create-info',
        '--skip-lock-tables',
        '--where=' . escapeshellarg("created_at > '" . $sinceTimestamp . "'"),
    ];
    $ok = run_mysqldump($path, $extraArgs, $tables);
    return finalize_backup($pdo, $ok, $path, $filename, $type);
}

function finalize_backup($pdo, $ok, $path, $filename, $type) {
    $size = file_exists($path) ? filesize($path) : 0;
    $checksum = $ok && $size > 0 ? hash_file('sha256', $path) : '';

    $stmt = $pdo->prepare("INSERT INTO backup_logs (type, filename, checksum, size_bytes, status, triggered_by, notes)
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $type, $filename, $checksum, $size,
        $ok ? 'success' : 'failed',
        $_SESSION['user_id'] ?? null,
        $ok ? '' : 'mysqldump gagal dieksekusi, cek konfigurasi server.'
    ]);

    log_audit('RUN_BACKUP', ucfirst($type) . " backup: $filename", $ok ? 'success' : 'failed');
    return $ok;
}