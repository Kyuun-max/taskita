<?php
session_start();
require_once '../../config/database.php';
require_once '../../src/helpers.php';
require_once '../../src/backup/backup_manager.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: ../login.php");
    exit;
}

$msg = "";
if (isset($_POST['run_backup'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Registry Error: Sesi tidak valid, silakan muat ulang halaman.');
    }
    $allowed = ['full', 'incremental', 'differential'];
    $type = $_POST['backup_type'] ?? '';
    if (!in_array($type, $allowed, true)) {
        die('Registry Error: Jenis backup tidak dikenali.');
    }

    $ok = match ($type) {
        'full' => run_full_backup($pdo),
        'incremental' => run_incremental_backup($pdo),
        'differential' => run_differential_backup($pdo),
    };
    $msg = $ok ? "Backup ($type) berhasil." : "Backup ($type) gagal, cek audit log.";
    
}

$history = $pdo->query("SELECT * FROM backup_logs ORDER BY created_at DESC LIMIT 20")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup Control Node — <?= htmlspecialchars($_SESSION['fullname']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'taskita-earth': '#2C2C2A',
                        'taskita-clay': '#D4A373',
                        'taskita-neon': '#CCFF00',
                        'taskita-soft': '#F5F5F0',
                    },
                    fontFamily: {
                        'heading': ['Syne', 'sans-serif'],
                        'serif': ['"Playfair Display"', 'serif'],
                        'sans': ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #F5F5F0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
            background-blend-mode: overlay;
        }
        .process-loader {
            width: 40px; height: 40px;
            border: 2px solid #2C2C2A;
            border-bottom-color: #CCFF00;
            border-radius: 50%;
            display: inline-block;
            animation: rotation 1s linear infinite;
        }
        @keyframes rotation { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .btn-taskita { transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1); }
        .btn-taskita:hover { letter-spacing: 2px; transform: translateY(-2px); }
    </style>
</head>
<body class="font-sans text-taskita-earth min-h-screen selection:bg-taskita-neon" x-data="{ loading: false, type: '' }">

    <div x-show="loading" class="fixed inset-0 z-[100] flex items-center justify-center bg-taskita-earth/95 backdrop-blur-md" x-transition x-cloak>
        <div class="text-center">
            <span class="process-loader"></span>
            <h2 class="font-heading text-lg uppercase tracking-[0.4em] text-white mt-6 mb-2">Menjalankan Backup</h2>
            <p class="font-serif italic text-taskita-clay text-sm" x-text="type + ' backup sedang diproses...'"></p>
        </div>
    </div>

    <div class="max-w-6xl mx-auto px-6 py-20 relative">

        <header class="flex flex-col md:flex-row justify-between items-start md:items-end mb-16 gap-8">
            <div>
                <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-4">
                    <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">Data Protection Node</span>
                </div>
                <h1 class="font-heading text-5xl md:text-7xl uppercase tracking-tighter leading-none">Backup <br> <span class="font-serif italic lowercase tracking-normal text-taskita-clay text-4xl md:text-6xl">& Recovery.</span></h1>
            </div>
        </header>

        <?php if ($msg): ?>
            <div class="mb-16 p-8 bg-taskita-neon/10 border-l-2 border-taskita-neon">
                <h2 class="font-heading text-xs uppercase font-extrabold tracking-[0.4em] mb-2">Status</h2>
                <p class="font-serif italic text-lg"><?= e($msg) ?></p>
            </div>
        <?php endif; ?>

        <!-- 3 KARTU JENIS BACKUP -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-24">

            <!-- FULL BACKUP -->
            <div class="bg-white border border-taskita-earth/5 p-8 shadow-2xl">
                <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-clay mb-6 block">Level 01</span>
                <h3 class="font-heading text-2xl uppercase tracking-tight mb-3">Full <span class="font-serif italic lowercase opacity-40">Backup</span></h3>
                <p class="font-sans text-sm text-taskita-earth/60 mb-8 leading-relaxed">Menyalin seluruh database secara utuh. Jalankan mingguan.</p>
                <form method="POST" @submit="loading = true; type = 'Full'">
                    <input type="hidden" name="backup_type" value="full">
                    <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                    <button name="run_backup" class="btn-taskita w-full bg-taskita-earth text-white font-heading text-[11px] uppercase font-bold py-5 tracking-[0.3em] hover:bg-black hover:text-taskita-neon">
                        Jalankan Full Backup
                    </button>
                </form>
            </div>

            <!-- DIFFERENTIAL BACKUP -->
            <div class="bg-white border border-taskita-earth/5 p-8 shadow-2xl">
                <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-clay mb-6 block">Level 02</span>
                <h3 class="font-heading text-2xl uppercase tracking-tight mb-3">Differential</h3>
                <p class="font-sans text-sm text-taskita-earth/60 mb-8 leading-relaxed">Perubahan sejak Full Backup terakhir. Jalankan harian.</p>
                <form method="POST" @submit="loading = true; type = 'Differential'">
                    <input type="hidden" name="backup_type" value="differential">
                    <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                    <button name="run_backup" class="btn-taskita w-full bg-taskita-clay text-white font-heading text-[11px] uppercase font-bold py-5 tracking-[0.3em] hover:bg-black hover:text-taskita-neon">
                        Jalankan Differential
                    </button>
                </form>
            </div>

            <!-- INCREMENTAL BACKUP -->
            <div class="bg-white border border-taskita-earth/5 p-8 shadow-2xl">
                <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-clay mb-6 block">Level 03</span>
                <h3 class="font-heading text-2xl uppercase tracking-tight mb-3">Incremental</h3>
                <p class="font-sans text-sm text-taskita-earth/60 mb-8 leading-relaxed">Perubahan sejak backup terakhir apa pun. Jalankan per beberapa jam.</p>
                <form method="POST" @submit="loading = true; type = 'Incremental'">
                    <input type="hidden" name="backup_type" value="incremental">
                    <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                    <button name="run_backup" class="btn-taskita w-full bg-taskita-neon text-black font-heading text-[11px] uppercase font-bold py-5 tracking-[0.3em] hover:bg-black hover:text-white">
                        Jalankan Incremental
                    </button>
                </form>
            </div>

        </div>

        <!-- TABEL RIWAYAT BACKUP -->
        <div class="bg-white border border-taskita-earth/5 p-8 shadow-xl">
            <h2 class="font-heading text-xl uppercase tracking-tight mb-8">Riwayat Backup</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-taskita-earth/10 font-heading text-[10px] uppercase tracking-widest text-taskita-earth/40">
                            <th class="p-3">Waktu</th>
                            <th class="p-3">Jenis</th>
                            <th class="p-3">File</th>
                            <th class="p-3">Ukuran</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Checksum (SHA-256)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                        <tr class="border-b border-taskita-earth/5">
                            <td class="p-3 font-serif italic"><?= e($h['created_at']) ?></td>
                            <td class="p-3 uppercase font-bold text-xs"><?= e($h['type']) ?></td>
                            <td class="p-3 text-xs"><?= e($h['filename']) ?></td>
                            <td class="p-3 text-xs"><?= e(number_format($h['size_bytes'] / 1024, 1)) ?> KB</td>
                            <td class="p-3">
                                <span class="px-2 py-1 text-[10px] uppercase font-bold tracking-widest <?= $h['status'] === 'success' ? 'bg-taskita-neon/20 text-taskita-earth' : 'bg-red-100 text-red-500' ?>">
                                    <?= e($h['status']) ?>
                                </span>
                            </td>
                            <td class="p-3 text-[10px] text-taskita-earth/40 font-mono truncate max-w-[160px]" title="<?= e($h['checksum']) ?>">
                                <?= e(substr($h['checksum'], 0, 16)) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($history)): ?>
                        <tr><td colspan="6" class="p-6 text-center text-taskita-earth/30 font-serif italic">Belum ada riwayat backup.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-16 text-center">
            <a href="dashboard.php" class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 hover:text-taskita-earth">
                ← Kembali ke Management Deck
            </a>
        </div>

    </div>
</body>
</html>

