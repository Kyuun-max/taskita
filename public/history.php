<?php
session_start();
require_once '../config/database.php';

// --- 1. LOGIC PHP (TETAP UTUH) ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Archives — <?= htmlspecialchars($userNav['fullname'] ?? 'User') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    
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
        .archive-row {
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
            border-bottom: 1px solid rgba(44, 44, 42, 0.05);
        }
        .archive-row:hover {
            background: rgba(204, 255, 0, 0.03);
            padding-left: 1rem;
            border-bottom: 1px solid rgba(212, 163, 115, 0.3);
        }
        .status-glow-pending {
            box-shadow: 0 0 15px rgba(204, 255, 0, 0.4);
        }
    </style>
</head>
<body class="font-sans text-taskita-earth p-6 md:p-12 selection:bg-taskita-neon selection:text-black">

    <div class="max-w-5xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-20 gap-8">
            <div>
                <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-4">
                    <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">Member Access Only</span>
                </div>
                <h1 class="font-heading text-6xl md:text-8xl uppercase tracking-tighter leading-none">
                    Order <br> <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Archives.</span>
                </h1>
            </div>
            
            <a href="index.php" class="group flex items-center gap-3">
                <span class="font-heading text-[10px] uppercase font-bold tracking-[0.3em] group-hover:text-taskita-clay transition-colors">Return to Gallery</span>
                <div class="w-10 h-10 flex items-center justify-center border border-taskita-earth/10 rounded-full group-hover:bg-taskita-earth group-hover:text-white transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </div>
            </a>
        </div>

        <div class="space-y-0">
            <?php foreach($orders as $o): ?>
                <div class="archive-row py-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                    <div class="flex flex-col gap-2">
                        <span class="font-heading text-[10px] uppercase font-extrabold tracking-[0.2em] text-taskita-earth/30">Registry Entry</span>
                        <h2 class="font-heading text-2xl uppercase tracking-tight">Vault ID: #<?= $o['order_id'] ?></h2>
                        <p class="font-serif italic text-sm text-taskita-clay">
                            Log entry on <?= date('d M Y', strtotime($o['created_at'])) ?> at <?= date('H:i', strtotime($o['created_at'])) ?>
                        </p>
                    </div>
                    
                    <div class="flex flex-col md:items-end gap-4">
                        <p class="font-heading text-3xl tracking-tighter">Rp <?= number_format($o['total_amount'], 0, ',', '.') ?></p>
                        
                        <div class="flex items-center gap-4">
                            <?php if($o['status'] == 'pending'): ?>
                                <div class="flex items-center gap-3">
                                    <span class="bg-taskita-neon text-black px-4 py-1.5 font-heading text-[9px] uppercase font-bold tracking-[0.2em] status-glow-pending">
                                        Waiting for Settlement
                                    </span>
                                    <?php if($o['snap_token']): ?>
                                        <a href="checkout.php" class="font-heading text-[9px] uppercase font-bold tracking-widest border-b border-taskita-earth hover:text-taskita-clay hover:border-taskita-clay transition-all">
                                            Finalize Now
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php elseif($o['status'] == 'paid'): ?>
                                <span class="bg-taskita-earth text-white px-4 py-1.5 font-heading text-[9px] uppercase font-bold tracking-[0.2em]">
                                    Secured & Prepared
                                </span>
                            <?php elseif($o['status'] == 'shipped'): ?>
                                <span class="bg-taskita-clay text-white px-4 py-1.5 font-heading text-[9px] uppercase font-bold tracking-[0.2em]">
                                    In Transit
                                </span>
                            <?php elseif($o['status'] == 'cancelled'): ?>
                                <span class="border border-taskita-earth/20 text-taskita-earth/40 px-4 py-1.5 font-heading text-[9px] uppercase font-bold tracking-[0.2em]">
                                    Archive Revoked
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if(count($orders) == 0): ?>
            <div class="py-32 text-center border-y border-taskita-earth/5">
                <p class="font-serif italic text-3xl text-taskita-earth/20 mb-8 text-balance">The archives are currently silent. Your journey with us is just beginning.</p>
                <a href="index.php" class="inline-block bg-taskita-earth text-white px-8 py-4 font-heading text-xs uppercase font-bold tracking-[0.3em] hover:bg-taskita-neon hover:text-black transition-all">
                    Start Exploration
                </a>
            </div>
        <?php endif; ?>

        <div class="mt-32 pt-8 border-t border-taskita-earth/5 flex justify-between items-center opacity-40">
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">&copy; <?= date('Y') ?> Taskita Collective</p>
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">Curated by Wahyu Firmansyah</p>
        </div>
    </div>

</body>
</html>