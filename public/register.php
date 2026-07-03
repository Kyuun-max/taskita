<?php
session_start();
require_once '../config/database.php';
require_once '../src/mailer.php'; 

// --- 1. AMBIL SETTINGS DARI DATABASE (Logic tetap utuh) ---
if (!isset($settings)) {
    $stmt = $pdo->query("SELECT * FROM settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
$site_name = $settings['site_name'] ?? 'TASKITA';
$logo_url = "uploads/" . ($settings['site_logo'] ?? 'default-logo.png');

// Jika sudah login, lempar ke dashboard/home
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error_msg = '';

// --- 2. LOGIC REGISTRASI (Logic tetap utuh) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = filter_input(INPUT_POST, 'fullname', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($fullname) || empty($email) || empty($password)) {
        $error_msg = "Seluruh informasi identitas wajib dilengkapi.";
    } elseif ($password !== $confirm_password) {
        $error_msg = "Konfirmasi kode keamanan tidak sesuai.";
    } elseif (strlen($password) < 6) {
        $error_msg = "Kode keamanan terlalu singkat. Gunakan minimal 6 karakter.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $error_msg = "Email ini telah terdaftar dalam arsip kami. Silakan masuk.";
        } else {
            $otp = rand(100000, 999999);
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (fullname, email, password_hash, role, is_verified, verification_code, created_at) VALUES (?, ?, ?, 'user', 0, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute([$fullname, $email, $password_hash, $otp])) {
                if (send_verification_email($email, $otp)) {
                    $_SESSION['pending_email'] = $email;
                    header("Location: verify.php");
                    exit;
                } else {
                    $error_msg = "Gagal mengirimkan kode verifikasi ke email Anda.";
                    $pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);
                }
            } else {
                $error_msg = "Terjadi anomali pada sistem penyimpanan data.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join the Collective — <?= htmlspecialchars($site_name) ?></title>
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
            animation: morph 15s ease-in-out infinite;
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
<body class="min-h-screen flex items-center justify-center font-sans text-taskita-earth p-6 py-20 selection:bg-taskita-neon">

    <div class="fixed top-0 right-0 w-[500px] h-[500px] bg-taskita-clay/5 kinetic-shape blur-3xl -z-10 translate-x-1/4 -translate-y-1/4"></div>
    <div class="fixed bottom-0 left-0 w-[400px] h-[400px] bg-taskita-neon/5 kinetic-shape blur-3xl -z-10 -translate-x-1/4 translate-y-1/4" style="animation-delay: -5s;"></div>

    <div class="w-full max-w-2xl bg-white/80 backdrop-blur-xl border border-white p-10 md:p-20 shadow-2xl relative">
        
        <header class="text-center mb-16">
            <div class="relative inline-block">
                <div class="absolute inset-0 bg-taskita-clay/20 rounded-full blur-xl"></div>
                <img src="<?= $logo_url ?>" alt="Taskita Logo" class="h-24 w-24 relative z-10 rounded-full border-2 border-white object-cover shadow-2xl grayscale hover:grayscale-0 transition-all duration-700">
            </div>
            <h1 class="font-heading text-4xl mt-6 uppercase tracking-[0.2em] font-extrabold">
                Join the <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Collective.</span>
            </h1>
            <p class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40">Enrollment Phase 2026</p>
        </header>

        <?php if ($error_msg): ?>
            <div class="mb-10 p-5 bg-red-50 border-l-2 border-red-500 text-red-700 text-[10px] font-heading uppercase font-bold tracking-[0.2em] leading-relaxed">
                <span class="mr-2">Attention:</span> <?= $error_msg ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-12">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                <div class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Member Name</label>
                    <input type="text" name="fullname" required value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>"
                        class="w-full input-taskita py-2 font-medium text-lg focus:outline-none placeholder:text-gray-200 placeholder:italic"
                        placeholder="aulia rahma">
                </div>

                <div class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Registry Email</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        class="w-full input-taskita py-2 font-medium text-lg focus:outline-none placeholder:text-gray-200 placeholder:italic"
                        placeholder="aulia@rahma.com">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                <div x-data="{ show: false }" class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Security Code</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" name="password" required 
                            class="w-full input-taskita py-2 pr-10 font-medium text-lg focus:outline-none placeholder:text-gray-200">
                        <button type="button" @click="show = !show" class="absolute right-0 top-1/2 -translate-y-1/2 text-taskita-earth/20 hover:text-taskita-earth transition-colors">
                            <span x-show="!show" class="text-[9px] font-bold uppercase tracking-widest">Show</span>
                            <span x-show="show" style="display:none" class="text-[9px] font-bold uppercase tracking-widest">Hide</span>
                        </button>
                    </div>
                </div>

                <div x-data="{ showConfirm: false }" class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Repeat Code</label>
                    <div class="relative">
                        <input :type="showConfirm ? 'text' : 'password'" name="confirm_password" required 
                            class="w-full input-taskita py-2 pr-10 font-medium text-lg focus:outline-none placeholder:text-gray-200">
                        <button type="button" @click="showConfirm = !showConfirm" class="absolute right-0 top-1/2 -translate-y-1/2 text-taskita-earth/20 hover:text-taskita-earth transition-colors">
                            <span x-show="!showConfirm" class="text-[9px] font-bold uppercase tracking-widest">Show</span>
                            <span x-show="showConfirm" style="display:none" class="text-[9px] font-bold uppercase tracking-widest">Hide</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="pt-8">
                <button type="submit" class="w-full bg-taskita-earth text-white font-heading text-xs uppercase font-bold py-6 tracking-[0.5em] btn-kinetic hover:bg-black hover:text-taskita-neon flex items-center justify-center gap-4 group">
                    Initialize Enrollment
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="group-hover:translate-x-2 transition-transform"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>
            </div>

            <div class="text-center mt-12 pt-10 border-t border-taskita-earth/5">
                <p class="font-heading text-[10px] uppercase font-bold tracking-[0.2em] text-taskita-earth/40">
                    Already an archivist? 
                    <a href="login.php" class="text-taskita-earth border-b border-taskita-earth/20 hover:text-taskita-clay transition-colors ml-2">Access Vault</a>
                </p>
            </div>
        </form>
    </div>

</body>
</html>