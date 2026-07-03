<?php
// --- 1. LOGIC PHP DI DALAM HEADER (TIDAK BERUBAH) ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('base_url')) {
    require_once __DIR__ . '/../../src/helpers.php';
}

// Ambil Settings Logo & Nama dari DB
$logo_name = $settings['site_logo'] ?? 'default-logo.png';
$logo_url  = base_url('uploads/' . $logo_name); 
$site_name = $settings['site_name'] ?? 'TASKITA';

// Hitung Jumlah Keranjang
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += $qty;
    }
}

// Ambil Foto Profil & Nama (Jika Login)
$nav_avatar = null;
$nav_name = 'Tamu';

if (isset($_SESSION['user_id']) && isset($pdo)) {
    try {
        $stmtNav = $pdo->prepare("SELECT fullname, image FROM users WHERE id = ?");
        $stmtNav->execute([$_SESSION['user_id']]);
        $userNav = $stmtNav->fetch();

        if ($userNav) {
            $nav_name = explode(' ', $userNav['fullname'])[0];
            if (!empty($userNav['image']) && file_exists(__DIR__ . '/../../public/uploads/' . $userNav['image'])) {
                $nav_avatar = base_url('uploads/' . $userNav['image']);
            }
        }
    } catch (Exception $e) { }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($site_name) ?> — Crafted for Your Journey</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'taskita-earth': '#2C2C2A', // Deep Charcoal
                        'taskita-clay': '#D4A373',  // Earthy Terracotta
                        'taskita-neon': '#CCFF00',  // Cyber Lime
                        'taskita-soft': '#F5F5F0',  // Off-white fabric base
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
            /* Subtle Fabric Texture */
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
            background-blend-mode: overlay;
            opacity: 0.98;
        }

        .nav-glass {
            background: rgba(245, 245, 240, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .btn-taskita {
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-taskita:hover {
            transform: translateY(-2px);
            letter-spacing: 1px;
        }

        .kinetic-border {
            border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
            animation: morph 8s ease-in-out infinite;
        }

        @keyframes morph {
            0% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
            50% { border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%; }
            100% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
        }

        .custom-cursor-follower {
            mix-blend-mode: difference;
        }
    </style>
</head>
<body class="font-sans text-taskita-earth flex flex-col min-h-screen selection:bg-taskita-neon selection:text-black">
    
    <nav class="nav-glass border-b border-taskita-earth/10 p-5 sticky top-0 z-50 transition-all duration-500">
        <div class="container mx-auto flex flex-col md:flex-row justify-between items-center gap-6">
            
            <a href="<?= base_url('index.php') ?>" class="flex items-center gap-4 group">
                <div class="relative inline-block">
                    <img src="<?= $logo_url ?>" 
                        alt="Logo" 
                        class="h-12 w-12 rounded-full border border-taskita-earth/10 object-cover bg-white shadow-sm">
                </div>
                <div class="flex flex-col">
                    <span class="font-heading font-extrabold text-2xl tracking-tighter leading-none uppercase">
                        <?= htmlspecialchars($site_name) ?>
                    </span>
                    <span class="font-serif italic text-xs text-taskita-clay tracking-widest">The Bag Collective</span>
                </div>
            </a>

            <form action="<?= base_url('index.php') ?>" method="GET" class="flex w-full md:w-1/3 relative group">
                <input type="text" name="s" placeholder="Find your companion..." value="<?= htmlspecialchars($_GET['s'] ?? '') ?>"
                    class="w-full bg-transparent border-b-2 border-taskita-earth/20 py-2 px-1 font-medium focus:outline-none focus:border-taskita-earth transition-all placeholder:italic placeholder:text-gray-400">
                <button type="submit" class="absolute right-0 top-1/2 -translate-y-1/2 text-xs font-heading font-bold uppercase tracking-tighter hover:text-taskita-clay transition-colors">
                    Search
                </button>
            </form>

            <div class="flex items-center gap-6">
                <a href="<?= base_url('cart.php') ?>" class="relative group flex items-center gap-2">
                    <div class="p-2 border border-taskita-earth/10 rounded-full group-hover:bg-taskita-earth group-hover:text-white transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    </div>
                    <span class="hidden sm:inline font-heading text-[10px] uppercase font-bold tracking-widest">Vault</span>
                    <?php if($cart_count > 0): ?>
                        <span class="absolute -top-1 -right-1 bg-taskita-neon text-[10px] font-bold px-1.5 py-0.5 rounded-full text-black shadow-sm ring-2 ring-white">
                            <?= $cart_count ?>
                        </span>
                    <?php endif; ?>
                </a>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="flex items-center gap-3 group focus:outline-none">
                            <div class="w-10 h-10 overflow-hidden border border-taskita-earth/10 p-0.5 group-hover:border-taskita-neon transition-colors" style="border-radius: 45% 55% 70% 30% / 30% 60% 40% 70%;">
                                <?php if($nav_avatar): ?>
                                    <img src="<?= $nav_avatar ?>" class="w-full h-full object-cover" style="border-radius: inherit;">
                                <?php else: ?>
                                    <div class="w-full h-full bg-taskita-earth flex items-center justify-center text-white text-xs font-bold uppercase" style="border-radius: inherit;"><?= substr($nav_name, 0, 1) ?></div>
                                <?php endif; ?>
                            </div>
                            <span class="hidden sm:inline font-heading text-[10px] uppercase font-bold tracking-widest text-taskita-earth/60 group-hover:text-taskita-earth">
                                Hello, <?= htmlspecialchars($nav_name) ?>
                            </span>
                        </button>
                        
                        <div x-show="open" @click.away="open = false" 
                             x-transition:enter="transition ease-out duration-300"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             class="absolute right-0 mt-4 w-56 bg-white shadow-2xl z-50 py-4 border border-taskita-earth/5" style="display: none;">
                            
                            <?php if($_SESSION['role'] !== 'user'): ?>
                                <a href="<?= base_url('admin/dashboard.php') ?>" class="flex items-center px-6 py-3 hover:bg-taskita-neon/10 font-heading text-[11px] uppercase font-extrabold text-taskita-earth tracking-tighter">
                                    <span class="mr-2">●</span> Management Deck
                                </a>
                                <div class="mx-6 border-b border-gray-100 my-2"></div>
                            <?php endif; ?>
                            
                            <a href="<?= base_url('profile.php') ?>" class="block px-6 py-3 hover:bg-gray-50 font-medium text-sm transition-colors tracking-tight">Personal Identity</a>
                            <a href="<?= base_url('history.php') ?>" class="block px-6 py-3 hover:bg-gray-50 font-medium text-sm transition-colors tracking-tight">Order Archives</a>
                            <div class="mx-6 border-b border-gray-100 my-2"></div>
                            <a href="<?= base_url('logout.php') ?>" class="block px-6 py-3 text-red-400 hover:text-red-600 font-heading text-[11px] uppercase font-bold tracking-widest transition-colors">Sign Out</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="flex items-center gap-4">
                        <a href="<?= base_url('login.php') ?>" class="font-heading text-[10px] uppercase font-bold tracking-widest hover:text-taskita-clay transition-colors">Sign In</a>
                        <a href="<?= base_url('register.php') ?>" class="btn-taskita bg-taskita-earth text-white px-5 py-2.5 font-heading text-[10px] uppercase font-bold tracking-widest hover:bg-black">Join Us</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-6 py-12 flex-grow">