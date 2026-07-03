<?php
session_start();
require_once '../../config/database.php';
require_once '../../src/helpers.php';

// --- 1. SECURITY CHECK (LOGIC TETAP UTUH) ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: ../login.php");
    exit;
}

$msg = "";
$log_detail = $_SESSION['etl_log'] ?? "";
unset($_SESSION['etl_log']); // Bersihkan log setelah diambil

if (isset($_POST['run_etl'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        log_audit('RUN_ETL', 'CSRF token tidak valid saat memicu ETL', 'failed');
        die('Registry Error: Sesi tidak valid, silakan muat ulang halaman.');
    }

    $allowed_types = ['daily', 'star'];
    $type = $_POST['etl_type'] ?? '';
    if (!in_array($type, $allowed_types, true)) {
        die('Registry Error: Jenis ETL tidak dikenali.');
    }
    
    $type = $_POST['etl_type'];
    
    if ($type == 'daily') {
        include '../../src/etl/etl_process.php';

        log_audit('RUN_ETL', 'Menjalankan ETL harian (daily load)');
        $msg = "DATA HARIAN BERHASIL DIEXTRACT!";
    } else {
        include '../../src/etl/etl_star_schema.php';

        log_audit('RUN_ETL', 'Menjalankan ETL star schema (full reload DWH)');
        $msg = "ETL BERHASIL DILAKUKAN!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ETL Control Node — <?= htmlspecialchars($_SESSION['fullname']) ?></title>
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

        .kinetic-blob {
            border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
            animation: morph 12s ease-in-out infinite;
        }

        @keyframes morph {
            0% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
            50% { border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%; }
            100% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
        }

        .process-loader {
            width: 48px;
            height: 48px;
            border: 2px solid #2C2C2A;
            border-bottom-color: #CCFF00;
            border-radius: 50%;
            display: inline-block;
            box-sizing: border-box;
            animation: rotation 1s linear infinite;
        }

        @keyframes rotation {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .btn-taskita {
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
        }

        .btn-taskita:hover {
            letter-spacing: 2px;
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="font-sans text-taskita-earth min-h-screen selection:bg-taskita-neon" x-data="{ loading: false, type: '' }">

    <div x-show="loading" class="fixed inset-0 z-[100] flex items-center justify-center bg-taskita-earth/95 backdrop-blur-md" x-transition x-cloak>
        <div class="text-center">
            <div class="relative inline-block mb-8">
                <div class="absolute inset-0 bg-taskita-neon/20 kinetic-blob blur-2xl"></div>
                <span class="process-loader relative z-10"></span>
            </div>
            <h2 class="font-heading text-xl uppercase tracking-[0.4em] text-white mb-4">Refining Data Fabric</h2>
            <p class="font-serif italic text-taskita-clay text-sm">Transmisi data sedang diselaraskan dengan gudang utama...</p>
        </div>
    </div>

    <div class="max-w-6xl mx-auto px-6 py-20 relative">
        <div class="fixed top-0 right-0 w-[600px] h-[600px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl opacity-50"></div>

        <header class="flex flex-col md:flex-row justify-between items-start md:items-end mb-24 gap-8">
            <div>
                <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-4">
                    <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">Core System Sync</span>
                </div>
                <h1 class="font-heading text-6xl md:text-8xl uppercase tracking-tighter leading-none">ETL <br> <span class="font-serif italic lowercase tracking-normal text-taskita-clay text-5xl md:text-7xl">Command Center.</span></h1>
            </div>
            <div class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 bg-white/50 backdrop-blur-sm px-6 py-3 border border-taskita-earth/5">
                Data Warehouse Node // 2026
            </div>
        </header>

        <?php if($msg): ?>
            <div class="mb-16 p-8 bg-taskita-neon/10 border-l-2 border-taskita-neon relative overflow-hidden group">
                <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-taskita-neon/5 kinetic-blob -z-10"></div>
                <h2 class="font-heading text-xs uppercase font-extrabold tracking-[0.4em] mb-3">Sync Completed.</h2>
                <p class="font-serif italic text-lg mb-4"><?= $msg ?></p>
                <?php if($log_detail): ?>
                    <div class="bg-white/50 p-4 border border-taskita-earth/5 font-sans text-[11px] text-taskita-earth/60 leading-relaxed">
                        <span class="block uppercase tracking-widest font-bold mb-1 opacity-40">System Log:</span>
                        <?= $log_detail ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
            
            <div class="bg-white border border-taskita-earth/5 p-10 shadow-2xl relative group overflow-hidden">
                <div class="absolute -right-20 -top-20 w-40 h-40 bg-taskita-earth/[0.02] kinetic-blob group-hover:scale-150 transition-transform duration-700"></div>
                
                <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-clay mb-10 block">Pipeline Level 01</span>
                <h3 class="font-heading text-3xl uppercase tracking-tight mb-4">Daily Narrative <span class="font-serif italic lowercase opacity-40">Sync</span></h3>
                <p class="font-sans text-sm text-taskita-earth/60 mb-12 leading-relaxed max-w-xs">Mengekstraksi ringkasan transaksi dan pendapatan harian ke dalam repositori utama.</p>
                
                <form method="POST" @submit="loading = true; type = 'daily'">
                    <input type="hidden" name="etl_type" value="daily">
                    <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                    <button name="run_etl" class="btn-taskita w-full bg-taskita-earth text-white font-heading text-[11px] uppercase font-bold py-6 tracking-[0.4em] hover:bg-black hover:text-taskita-neon shadow-xl">
                        Initiate Daily Sync
                    </button>
                </form>
            </div>

            <div class="bg-white border border-taskita-earth/5 p-10 shadow-2xl relative group overflow-hidden">
                <div class="absolute -right-20 -top-20 w-40 h-40 bg-taskita-neon/5 kinetic-blob group-hover:scale-150 transition-transform duration-700"></div>
                
                <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-clay mb-10 block">Pipeline Level 02</span>
                <h3 class="font-heading text-3xl uppercase tracking-tight mb-4">ETL Process <span class="font-serif italic lowercase opacity-40">Alignment</span></h3>
                <p class="font-sans text-sm text-taskita-earth/60 mb-12 leading-relaxed max-w-xs">Sinkronisasi total dimensi Identitas, Produk, dan Dimensi Waktu ke dalam skema bintang.</p>
                
                <form method="POST" @submit="loading = true; type = 'star'">
                    <input type="hidden" name="etl_type" value="star">
                    <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                    <button name="run_etl" class="btn-taskita w-full bg-taskita-neon text-black font-heading text-[11px] uppercase font-bold py-6 tracking-[0.4em] hover:bg-black hover:text-white shadow-xl shadow-taskita-neon/10">
                        ETL Star Schema Sync
                    </button>
                </form>
            </div>

        </div>

        <div class="mt-24 text-center">
            <a href="dashboard.php" class="inline-flex items-center gap-4 group">
                <div class="w-12 h-12 flex items-center justify-center border border-taskita-earth/10 rounded-full group-hover:bg-taskita-earth group-hover:text-white transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </div>
                <span class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 group-hover:text-taskita-earth transition-colors">Return to Management Deck</span>
            </a>
        </div>

        <footer class="mt-32 pt-10 border-t border-taskita-earth/5 flex flex-col md:flex-row justify-between items-center gap-4 opacity-30">
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">&copy; Taskita Data Warehouse Architecture — 2026</p>
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">Designed by Wahyu Firmansyah</p>
        </footer>
    </div>

</body>
</html>