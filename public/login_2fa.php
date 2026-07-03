<?php
session_start();
require_once '../config/database.php';

// --- 1. LOGIC PHP (TETAP UTUH) ---
// Cek apakah ada user yang sedang mencoba login (Session Sementara)
if (!isset($_SESSION['temp_2fa_user_id'])) {
    header("Location: login.php");
    exit;
}

$error_msg = "";
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['otp_code'];
    $user_id = $_SESSION['temp_2fa_user_id'];
    $now = date('Y-m-d H:i:s');

    // Cek Kode di DB
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND two_fa_code = ? AND two_fa_expires_at > ?");
    $stmt->execute([$user_id, $code, $now]);
    $user = $stmt->fetch();

    if ($user) {
        // KODE BENAR! -> LOGIN FINAL
        
        // 1. Bersihkan kode 2FA agar tidak bisa dipakai ulang
        $pdo->prepare("UPDATE users SET two_fa_code = NULL, two_fa_expires_at = NULL WHERE id = ?")->execute([$user_id]);

        // 2. Buat Session Asli
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];

        // 3. Hapus Session Sementara
        unset($_SESSION['temp_2fa_user_id']);
        unset($_SESSION['temp_email']);

        // 4. Redirect
        header("Location: index.php");
        exit;
    } else {
        $error_msg = "Kode keamanan tidak valid atau telah kedaluwarsa.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Clearance — <?= htmlspecialchars($user['fullname'] ?? 'Taskita') ?></title>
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
            animation: morph 15s ease-in-out infinite;
        }

        @keyframes morph {
            0% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
            50% { border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%; }
            100% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
        }

        .otp-input {
            background: transparent;
            border: none;
            border-bottom: 2px solid rgba(44, 44, 42, 0.1);
            transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
        }

        .otp-input:focus {
            border-bottom: 2px solid #CCFF00;
            letter-spacing: 1em;
            outline: none;
        }
    </style>
</head>
<body class="font-sans text-taskita-earth min-h-screen flex items-center justify-center p-6 selection:bg-taskita-neon">

    <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl"></div>

    <div class="w-full max-w-md bg-white/80 backdrop-blur-xl border border-white p-10 md:p-16 shadow-2xl relative overflow-hidden text-center">
        
        <header class="mb-12">
            <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-6">
                <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">Two-Factor Vault Protection</span>
            </div>
            <h1 class="font-heading text-4xl md:text-5xl uppercase tracking-tighter leading-none mb-4">Security <br> <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Clearance.</span></h1>
            <p class="font-sans text-[10px] uppercase font-bold tracking-[0.2em] text-taskita-earth/40 leading-relaxed">
                Kami mendeteksi lapisan perlindungan aktif. <br>
                Silakan verifikasi kode yang dikirim ke:
            </p>
            <p class="mt-2 font-serif italic text-sm text-taskita-earth italic">
                <?= $_SESSION['temp_email'] ?? 'Arsip Email Anda' ?>
            </p>
        </header>

        <?php if($error_msg): ?>
            <div class="mb-8 p-4 bg-red-50 border-l-2 border-red-500 text-red-700 text-[10px] font-heading uppercase tracking-widest leading-relaxed">
                <?= $error_msg ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-10">
            <div class="relative group">
                <input type="text" name="otp_code" maxlength="6" autofocus required
                    class="otp-input w-full text-center text-4xl font-heading font-bold tracking-[0.5em] py-4 placeholder:text-gray-100"
                    placeholder="000000">
                <label class="block mt-4 font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/30">Enter 6-Digit Sequence</label>
            </div>
            
            <button type="submit" class="w-full bg-taskita-earth text-white font-heading text-xs uppercase font-bold py-6 tracking-[0.5em] hover:bg-taskita-neon hover:text-black transition-all duration-500 shadow-xl hover:shadow-taskita-neon/20">
                Authorize Access
            </button>
        </form>

        <footer class="mt-16 pt-8 border-t border-taskita-earth/5">
            <a href="login.php" class="font-heading text-[9px] uppercase font-extrabold tracking-[0.3em] text-red-400 hover:text-red-600 transition-colors">
                Abuse Protocol: Revoke Session
            </a>
        </footer>

    </div>

</body>
</html>