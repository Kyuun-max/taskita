<?php
session_start();
require_once '../../config/database.php';
require_once '../../src/helpers.php';

// --- 1. SECURITY CHECK (LOGIC TETAP UTUH) ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    set_flash("Hanya Super Admin yang boleh masuk ruang kontrol!", "error");
    redirect('admin/dashboard.php');
}

// --- 2. LOGIC UPDATE (LOGIC TETAP UTUH) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // A. UPDATE PENGATURAN UMUM
    if (isset($_POST['update_settings'])) {
        $settings = [
            'site_name' => $_POST['site_name'],
            'site_tagline' => $_POST['site_tagline'],
            'contact_wa' => $_POST['contact_wa'],
            'announcement' => $_POST['announcement']
        ];

        try {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            foreach ($settings as $key => $val) {
                $stmt->execute([$key, $val]);
            }
            set_flash("Pengaturan ekosistem berhasil diperbarui!", "success");
        } catch (Exception $e) {
            set_flash("Gagal menyelaraskan data: " . $e->getMessage(), "error");
        }
    }

    // B. GANTI PASSWORD ADMIN
    if (isset($_POST['change_password'])) {
        $old_pass = $_POST['old_password'];
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];
        $user_id = $_SESSION['user_id'];

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $current_hash = $stmt->fetchColumn();

        if (!password_verify($old_pass, $current_hash)) {
            set_flash("Kredensial lama tidak valid!", "error");
        } elseif ($new_pass !== $confirm_pass) {
            set_flash("Konfirmasi sequence baru tidak sesuai!", "error");
        } elseif (strlen($new_pass) < 6) {
            set_flash("Sequence baru terlalu singkat (Min 6 karakter).", "error");
        } else {
            $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$new_hash, $user_id]);
            set_flash("Sequence keamanan berhasil diatur ulang.", "success");
        }
    }
    
    redirect('admin/settings.php');
}

// --- 3. GET CURRENT SETTINGS (LOGIC TETAP UTUH) ---
$stmt = $pdo->query("SELECT * FROM settings");
$raw_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

function get_opt($key) {
    global $raw_settings;
    return isset($raw_settings[$key]) ? e($raw_settings[$key]) : '';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Config — Management Deck</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        .input-taskita {
            background: transparent;
            border-bottom: 1px solid rgba(44, 44, 42, 0.1);
            transition: all 0.4s ease;
        }
        .input-taskita:focus {
            border-bottom: 1px solid #2C2C2A;
            outline: none;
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
        .glass-header {
            background: rgba(245, 245, 240, 0.8);
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="font-sans text-taskita-earth selection:bg-taskita-neon min-h-screen">

    <nav class="glass-header border-b border-taskita-earth/5 p-8 md:p-12 sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-end">
            <div class="flex flex-col gap-2">
                <a href="dashboard.php" class="text-[10px] font-heading font-bold uppercase tracking-[0.3em] text-taskita-earth/40 hover:text-taskita-earth transition-all">
                    ← Return to Deck
                </a>
                <h1 class="font-heading text-4xl md:text-5xl uppercase tracking-tighter leading-none mt-2">
                    System <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Configuration.</span>
                </h1>
            </div>
            <div class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] opacity-20">Global Control Hub</div>
        </div>
    </nav>

    <div class="container mx-auto p-6 max-w-5xl py-16 relative" x-data="{ tab: 'general' }">
        <div class="fixed top-1/2 right-0 w-[500px] h-[500px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl opacity-50 translate-x-1/2"></div>

        <div class="flex mb-16 gap-12 border-b border-taskita-earth/5">
            <button @click="tab = 'general'" 
                :class="tab === 'general' ? 'text-taskita-earth border-b-2 border-taskita-neon' : 'text-taskita-earth/30 hover:text-taskita-earth'"
                class="pb-4 font-heading text-[11px] uppercase font-extrabold tracking-[0.5em] transition-all flex items-center gap-3">
                <span class="w-1.5 h-1.5 rounded-full" :class="tab === 'general' ? 'bg-taskita-neon' : 'bg-transparent'"></span>
                General Parameters
            </button>
            <button @click="tab = 'security'" 
                :class="tab === 'security' ? 'text-taskita-earth border-b-2 border-taskita-neon' : 'text-taskita-earth/30 hover:text-taskita-earth'"
                class="pb-4 font-heading text-[11px] uppercase font-extrabold tracking-[0.5em] transition-all flex items-center gap-3">
                <span class="w-1.5 h-1.5 rounded-full" :class="tab === 'security' ? 'bg-taskita-neon' : 'bg-transparent'"></span>
                Security Protocol
            </button>
        </div>

        <div x-show="tab === 'general'" x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0 translate-y-4" class="relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-16 items-start">
                <div class="lg:col-span-4">
                    <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-clay block mb-4">Module 01</span>
                    <h2 class="font-heading text-3xl uppercase tracking-tighter mb-6 leading-tight">Identity & <br> Communication.</h2>
                    <p class="font-serif italic text-sm text-taskita-earth/50 leading-relaxed">Definisikan bagaimana brand Taskita berinteraksi dengan dunia luar melalui parameter identitas visual dan kontak.</p>
                </div>

                <div class="lg:col-span-8 bg-white/40 backdrop-blur-sm border border-white p-10 md:p-16 shadow-2xl relative overflow-hidden">
                    <form method="POST" class="space-y-12">
                        <input type="hidden" name="update_settings" value="1">

                        <div class="group">
                            <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Platform Nomenclature</label>
                            <input type="text" name="site_name" value="<?= get_opt('site_name') ?>" 
                                class="w-full input-taskita py-3 font-medium text-lg focus:outline-none">
                        </div>

                        <div class="group">
                            <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Editorial Tagline</label>
                            <input type="text" name="site_tagline" value="<?= get_opt('site_tagline') ?>" 
                                class="w-full input-taskita py-3 font-serif italic text-lg focus:outline-none">
                        </div>

                        <div class="group">
                            <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Curator Contact (WhatsApp)</label>
                            <input type="text" name="contact_wa" value="<?= get_opt('contact_wa') ?>" 
                                class="w-full input-taskita py-3 font-medium text-lg focus:outline-none">
                            <p class="text-[9px] font-serif italic text-taskita-earth/30 mt-3">Format: 628xxxxxxxx (Tanpa simbol atau angka nol di awal).</p>
                        </div>

                        <div class="group">
                            <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Global Announcement</label>
                            <textarea name="announcement" rows="3" 
                                class="w-full input-taskita py-3 font-sans text-base focus:outline-none leading-relaxed"><?= get_opt('announcement') ?></textarea>
                        </div>

                        <div class="pt-8">
                            <button type="submit" class="w-full bg-taskita-earth text-white font-heading text-[10px] uppercase font-bold py-6 tracking-[0.5em] hover:bg-black transition-all shadow-xl">
                                Commit Parameter Updates
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div x-show="tab === 'security'" x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0 translate-y-4" style="display: none;" class="relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-16 items-start">
                <div class="lg:col-span-4">
                    <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-red-400 block mb-4">Module 02</span>
                    <h2 class="font-heading text-3xl uppercase tracking-tighter mb-6 leading-tight">Access <br> Recalibration.</h2>
                    <p class="font-serif italic text-sm text-taskita-earth/50 leading-relaxed">Memperbarui kunci enkripsi untuk identitas administratif utama. Pastikan data disimpan dengan aman.</p>
                </div>

                <div class="lg:col-span-8 bg-white/40 backdrop-blur-sm border border-white p-10 md:p-16 shadow-2xl relative overflow-hidden">
                    <div class="mb-12 p-6 bg-red-50 border-l-2 border-red-500 text-red-700 text-[10px] font-heading uppercase font-bold tracking-[0.2em] leading-relaxed">
                        ⚠️ Protocol Warning: Setelah sequence keamanan diperbarui, sistem akan meminta re-otentikasi pada sesi berikutnya.
                    </div>

                    <form method="POST" class="space-y-12">
                        <input type="hidden" name="change_password" value="1">

                        <div class="group">
                            <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Current Sequence</label>
                            <input type="password" name="old_password" required 
                                class="w-full input-taskita py-3 font-medium text-lg focus:outline-none placeholder:text-gray-200" placeholder="••••••••">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                            <div class="group">
                                <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">New Sequence</label>
                                <input type="password" name="new_password" required minlength="6"
                                    class="w-full input-taskita py-3 font-medium text-lg focus:outline-none placeholder:text-gray-200" placeholder="••••••••">
                            </div>
                            <div class="group">
                                <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-3 group-focus-within:text-taskita-earth transition-colors">Confirm New Sequence</label>
                                <input type="password" name="confirm_password" required minlength="6"
                                    class="w-full input-taskita py-3 font-medium text-lg focus:outline-none placeholder:text-gray-200" placeholder="••••••••">
                            </div>
                        </div>

                        <div class="pt-8">
                            <button type="submit" class="w-full bg-red-500 text-white font-heading text-[10px] uppercase font-bold py-6 tracking-[0.5em] hover:bg-black transition-all shadow-xl">
                                Update Security Matrix
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <footer class="mt-32 pt-10 border-t border-taskita-earth/5 flex flex-col md:flex-row justify-between items-center gap-4 opacity-30">
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">&copy; Taskita Global Configuration — 2026</p>
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">Wahyu Firmansyah / System Architect</p>
        </footer>
    </div>

    <?php if (function_exists('show_flash')) show_flash(); ?>

</body>
</html>