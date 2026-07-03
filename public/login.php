<?php
session_start();
require_once '../config/database.php'; 
require_once '../config/google.php';

// --- 1. SETTINGS GLOBAL (Logic tetap utuh) ---
if (!isset($settings)) {
    $stmt = $pdo->query("SELECT * FROM settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
$site_name = $settings['site_name'] ?? 'TASKITA';
$logo_url = "uploads/" . ($settings['site_logo'] ?? 'default-logo.png');

$login_url = $google_client->createAuthUrl();
$error_msg = '';
$lock_msg = '';
$success_msg = '';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if (isset($_SESSION['flash'])) {
    $success_msg = $_SESSION['flash']['message'];
    unset($_SESSION['flash']);
}

// --- 2. LOGIC LOGIN (Logic tetap utuh) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $seconds_left = strtotime($user['locked_until']) - time();
            $lock_msg = "SECURITY HOLD";
            $error_msg = "Terlalu banyak percobaan. Silakan tunggu $seconds_left detik untuk keamanan data Anda.";
        } else {
            if (password_verify($password, $user['password_hash'])) {
                if ($user['is_verified'] == 0) {
                    $error_msg = "Akses tertunda. Akun Anda belum terverifikasi. Silakan periksa kotak masuk email.";
                } else {
                    if ($user['is_2fa_enabled'] == 1) {
                        $otp = rand(100000, 999999);
                        $expiry = date('Y-m-d H:i:s', time() + 600);
                        $stmt = $pdo->prepare("UPDATE users SET two_fa_code = ?, two_fa_expires_at = ? WHERE id = ?");
                        $stmt->execute([$otp, $expiry, $user['id']]);

                        require_once '../src/mailer.php';
                        send_verification_email($user['email'], $otp); 

                        $_SESSION['temp_2fa_user_id'] = $user['id'];
                        header("Location: login_2fa.php");
                        exit;
                    } else {
                        $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?")->execute([$user['id']]);
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['fullname'] = $user['fullname'];
                        $_SESSION['role'] = $user['role'];

                        header("Location: " . (($user['role'] !== 'user') ? "admin/dashboard.php" : "index.php"));
                        exit;
                    }
                }
            } else {
                $attempts = $user['failed_attempts'] + 1;
                $lock_sql = ($attempts >= 5) ? ", locked_until = '" . date('Y-m-d H:i:s', time() + 30) . "'" : "";
                $error_msg = ($attempts >= 5) ? "Batas percobaan tercapai. Akses dibekukan selama 30 detik." : "Kredensial tidak sesuai. Tersisa " . (5 - $attempts) . " kali percobaan.";
                
                $pdo->prepare("UPDATE users SET failed_attempts = ?, last_failed_at = NOW() $lock_sql WHERE id = ?")->execute([$attempts, $user['id']]);
            }
        }
    } else {
        $error_msg = "Identitas email tidak ditemukan dalam arsip kami.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Identification — <?= htmlspecialchars($site_name) ?></title>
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

        .kinetic-shape {
            border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
            animation: morph 12s ease-in-out infinite;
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
<body class="min-h-screen flex items-center justify-center font-sans text-taskita-earth p-6 selection:bg-taskita-neon relative">

    <nav class="absolute top-8 left-8 z-50">
        <a href="index.php" class="group flex items-center gap-4">
            <div class="w-10 h-10 flex items-center justify-center border border-taskita-earth/10 rounded-full group-hover:bg-taskita-earth group-hover:text-white transition-all duration-500">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </div>
            <div class="flex flex-col">
                <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 group-hover:text-taskita-earth transition-colors">Return to</span>
                <span class="font-serif italic text-sm text-taskita-clay leading-none">The Gallery.</span>
            </div>
        </a>
    </nav>

    <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-taskita-clay/5 kinetic-shape blur-3xl -z-10"></div>

    <div class="w-full max-w-lg">
        <div class="bg-white/80 backdrop-blur-xl border border-white p-10 md:p-16 shadow-2xl relative overflow-hidden">
            
            <div class="text-center mb-16">
                <div class="relative inline-block">
                    <div class="absolute inset-0 bg-taskita-clay/20 rounded-full blur-xl"></div>
                    
                    <img src="<?= $logo_url ?>" 
                        alt="Logo" 
                        class="h-24 w-24 relative z-10 rounded-full border-2 border-white object-cover shadow-2xl grayscale hover:grayscale-0 transition-all duration-700">
                </div>
                <h1 class="font-heading text-4xl mt-6 uppercase tracking-[0.2em] font-extrabold">
                    <?= htmlspecialchars($site_name) ?>
                </h1>
            </div>

            <?php if($error_msg): ?>
                <div class="mb-8 p-4 bg-red-50 border-l-2 border-red-500 text-red-700 text-xs font-heading uppercase tracking-widest leading-relaxed">
                    <?php if($lock_msg) echo "<strong class='block mb-1'>$lock_msg</strong>"; ?>
                    <?= $error_msg ?>
                </div>
            <?php endif; ?>

            <?php if($success_msg): ?>
                <div class="mb-8 p-4 bg-taskita-neon/10 border-l-2 border-taskita-neon text-taskita-earth text-xs font-heading uppercase tracking-widest leading-relaxed">
                    <?= $success_msg ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-10">
                <div class="group">
                    <label class="block font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Registry Email</label>
                    <input type="email" name="email" required placeholder="name@archive.com"
                        class="w-full input-taskita py-3 font-medium text-lg focus:outline-none placeholder:text-gray-300 placeholder:italic">
                </div>

                <div x-data="{ show: false }" class="group">
                    <label class="block font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Security Code</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" name="password" required placeholder="••••••••"
                            class="w-full input-taskita py-3 pr-14 font-medium text-lg focus:outline-none placeholder:text-gray-200">
                        <button type="button" @click="show = !show" class="absolute right-0 top-1/2 -translate-y-1/2 text-taskita-earth/30 hover:text-taskita-earth transition-colors">
                            <span x-show="!show" class="text-[10px] uppercase font-bold tracking-widest">Show</span>
                            <span x-show="show" style="display:none" class="text-[10px] uppercase font-bold tracking-widest">Hide</span>
                        </button>
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-taskita-earth text-white font-heading text-xs uppercase font-bold py-5 tracking-[0.5em] btn-kinetic hover:bg-black flex items-center justify-center gap-3">
                        Enter Vault
                    </button>
                </div>

                <div class="flex items-center gap-4 py-2 opacity-10">
                    <div class="flex-1 h-[1px] bg-taskita-earth"></div>
                    <span class="font-heading text-[10px] uppercase font-bold tracking-widest">External</span>
                    <div class="flex-1 h-[1px] bg-taskita-earth"></div>
                </div>

                <a href="<?= $login_url ?>" class="flex items-center justify-center w-full border border-taskita-earth/10 py-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] hover:bg-taskita-soft transition-all gap-4">
                    <img src="https://www.gstatic.com/images/branding/product/1x/gsa_512dp.png" class="w-4 h-4 grayscale opacity-60">
                    Sync via Google
                </a>

                <div class="flex justify-between mt-12 pt-10 border-t border-taskita-earth/5">
                    <a href="forgot_password.php" class="font-heading text-[9px] uppercase font-extrabold tracking-[0.2em] text-taskita-clay hover:text-taskita-earth transition-colors">Forgotten Access?</a>
                    <a href="register.php" class="font-heading text-[9px] uppercase font-extrabold tracking-[0.2em] text-taskita-earth hover:text-taskita-clay transition-colors border-b border-taskita-earth/10">Become Member</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>