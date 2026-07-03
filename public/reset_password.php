<?php
session_start();
require_once '../config/database.php';

// 1. SET TIMEZONE (LOGIC TETAP UTUH)
date_default_timezone_set('Asia/Jakarta'); 

$token = $_GET['token'] ?? '';
$msg = "";
$valid_token = false;

// 2. VALIDASI TOKEN (LOGIC TETAP UTUH)
if ($token) {
    $now = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_expires_at > ?");
    $stmt->execute([$token, $now]);
    $user = $stmt->fetch();

    if ($user) {
        $valid_token = true;
    } else {
        $msg = "Tautan keamanan tidak valid atau telah kedaluwarsa.";
    }
} else {
    $msg = "Parameter identitas tidak ditemukan.";
}

// 3. PROSES SIMPAN PASSWORD BARU (LOGIC TETAP UTUH)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $pass = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if ($pass !== $confirm) {
        $msg = "Konfirmasi kode keamanan tidak sesuai.";
    } elseif (strlen($pass) < 6) {
        $msg = "Kode keamanan terlalu singkat (minimal 6 karakter).";
    } else {
        $new_hash = password_hash($pass, PASSWORD_DEFAULT);
        
        $update = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ?");
        $update->execute([$new_hash, $user['id']]);

        $_SESSION['flash'] = ['message' => 'Akses berhasil dipulihkan. Silakan masuk ke Vault Anda.'];
        header("Location: login.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recalibrate Access — <?= htmlspecialchars($user['fullname'] ?? 'Taskita') ?></title>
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

        .kinetic-blob {
            border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
            animation: morph 18s ease-in-out infinite;
        }

        @keyframes morph {
            0% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
            50% { border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%; }
            100% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
        }

        .input-taskita {
            background: transparent;
            border: none;
            border-bottom: 1px solid rgba(44, 44, 42, 0.1);
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
        }

        .input-taskita:focus {
            border-bottom: 1px solid #2C2C2A;
            padding-left: 0.5rem;
        }

        .btn-kinetic {
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
        }

        .btn-kinetic:hover {
            letter-spacing: 2px;
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center font-sans text-taskita-earth p-6 selection:bg-taskita-neon">

    <div class="fixed top-0 left-0 w-[600px] h-[600px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl -translate-x-1/4 -translate-y-1/4"></div>

    <div class="w-full max-w-lg bg-white/80 backdrop-blur-xl border border-white p-10 md:p-16 shadow-2xl relative overflow-hidden">
        
        <header class="text-center mb-12">
            <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-6">
                <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">Account Recovery</span>
            </div>
            <h1 class="font-heading text-4xl md:text-5xl uppercase tracking-tighter leading-none mb-4">Recalibrate <br> <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Access.</span></h1>
            <p class="font-sans text-[10px] uppercase font-bold tracking-[0.2em] text-taskita-earth/40">Secure your digital sequence</p>
        </header>

        <?php if(!$valid_token): ?>
            <div class="text-center py-8">
                <p class="font-serif italic text-xl text-red-400 mb-8 text-balance"><?= $msg ?></p>
                <a href="forgot_password.php" class="inline-block bg-taskita-earth text-white px-8 py-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] hover:bg-taskita-neon hover:text-black transition-all duration-500">
                    Minta Akses Baru
                </a>
            </div>
        <?php else: ?>

            <?php if($msg): ?>
                <div class="mb-8 p-4 bg-red-50 border-l-2 border-red-500 text-red-700 text-[10px] font-heading uppercase tracking-widest leading-relaxed">
                    <?= $msg ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-12">
                <div class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">New Security Sequence</label>
                    <input type="password" name="password" required 
                        class="w-full input-taskita py-2 font-medium text-lg focus:outline-none placeholder:text-gray-200" 
                        placeholder="••••••••">
                    <p class="mt-2 text-[9px] font-serif italic text-taskita-earth/30">Minimal 6 karakter untuk ketahanan sistem.</p>
                </div>

                <div class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Confirm Sequence</label>
                    <input type="password" name="confirm_password" required 
                        class="w-full input-taskita py-2 font-medium text-lg focus:outline-none placeholder:text-gray-200" 
                        placeholder="••••••••">
                </div>
                
                <div class="pt-4">
                    <button type="submit" class="w-full bg-taskita-earth text-white font-heading text-xs uppercase font-bold py-6 tracking-[0.5em] btn-kinetic hover:bg-taskita-neon hover:text-black shadow-xl hover:shadow-taskita-neon/20 flex items-center justify-center gap-4 group">
                        Update Identity Access
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="group-hover:translate-x-2 transition-transform"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </div>
            </form>

        <?php endif; ?>

        <footer class="mt-16 text-center opacity-20">
            <p class="font-heading text-[8px] uppercase tracking-[0.4em]">Taskita Security Protocol — 2026</p>
        </footer>
    </div>

</body>
</html>