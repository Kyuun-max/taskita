<?php
session_start();
require_once '../../config/database.php';
require_once '../../src/helpers.php'; 

// --- 1. SECURITY CHECK (LOGIC TETAP UTUH) ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    set_flash("Eits! Area terlarang. Hanya Super Admin yang boleh masuk.", "error");
    redirect('admin/dashboard.php');
}

// --- 2. HANDLE ACTIONS (Edit Role / Delete - LOGIC TETAP UTUH) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // UPDATE ROLE
    if (isset($_POST['update_role'])) {
        $user_id = $_POST['user_id'];
        $new_role = $_POST['role'];
        
        if ($user_id == $_SESSION['user_id']) {
            set_flash("Waduh! Jangan turunkan pangkat sendiri dong, Bos.", "error");
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$new_role, $user_id]);
            log_audit('UPDATE_ROLE', "Mengubah role user ID $user_id menjadi '$new_role'");
            set_flash("Role pengguna berhasil diubah!", "success");
        }
    }

    // DELETE USER
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        if ($user_id == $_SESSION['user_id']) {
            set_flash("Anda tidak bisa menghapus akun sendiri!", "error");
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            log_audit('DELETE_USER', "Menghapus user ID $user_id");
            set_flash("Pengguna berhasil dihapus selamanya.", "success");
        }
    }
    
    redirect('admin/users.php');
}

// --- 3. GET DATA (LOGIC TETAP UTUH) ---
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Identity Pool — Management Deck</title>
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
        .user-row {
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            border-bottom: 1px solid rgba(44, 44, 42, 0.05);
        }
        .user-row:hover {
            background: rgba(204, 255, 0, 0.02);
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
        select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m3 4.5 3 3 3-3'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.5rem center;
        }
    </style>
</head>
<body class="font-sans text-taskita-earth selection:bg-taskita-neon min-h-screen">

    <nav class="p-8 md:p-12 border-b border-taskita-earth/5 bg-white/50 backdrop-blur-md sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-end">
            <div class="flex flex-col gap-2">
                <a href="dashboard.php" class="text-[10px] font-heading font-bold uppercase tracking-[0.3em] text-taskita-earth/40 hover:text-taskita-earth transition-all">
                    ← Return to Deck
                </a>
                <h1 class="font-heading text-4xl md:text-5xl uppercase tracking-tighter leading-none mt-2">
                    Personnel <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Archives.</span>
                </h1>
            </div>
            <div class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] opacity-20">Identity Control Node</div>
        </div>
    </nav>

    <div class="container mx-auto p-6 max-w-7xl py-16 relative">
        <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl"></div>

        <div class="bg-white/40 backdrop-blur-sm border border-white shadow-2xl overflow-hidden p-8 md:p-12">
            <header class="mb-12 flex justify-between items-center">
                <h2 class="font-heading text-[11px] uppercase tracking-[0.5em] font-extrabold text-taskita-earth/30">Registry Identity List</h2>
                <div class="px-4 py-1 border border-taskita-earth/10 text-[9px] font-heading font-bold uppercase tracking-widest text-taskita-earth/40">
                    Total Population: <?= count($users) ?>
                </div>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="font-heading text-[10px] uppercase font-extrabold tracking-[0.4em] text-taskita-earth/40 border-b border-taskita-earth/10">
                            <th class="py-6 pr-4">Node ID</th>
                            <th class="py-6 pr-4">Credential Details</th>
                            <th class="py-6 pr-4">Authorization</th>
                            <th class="py-6 pr-4">Registry Status</th>
                            <th class="py-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="font-sans">
                        <?php foreach($users as $u): ?>
                        <tr class="user-row group">
                            <td class="py-8 pr-4">
                                <span class="font-heading text-xs font-bold text-taskita-earth/20 group-hover:text-taskita-neon transition-colors">#00<?= $u['id'] ?></span>
                            </td>
                            <td class="py-8 pr-4">
                                <div class="flex flex-col gap-1">
                                    <span class="font-heading text-lg uppercase tracking-tight leading-none group-hover:text-taskita-clay transition-colors"><?= e(can_view_unmasked() ? $u['fullname'] : mask_name($u['fullname'])) ?></span>
                                    <span class="font-serif italic text-xs text-taskita-earth/40">
                                        <?= e(can_view_unmasked() ? $u['email'] : mask_email($u['email'])) ?>
                                    </span>
                                </div>
                            </td>
                            <td class="py-8 pr-4">
                                <?php if($u['role'] === 'super_admin'): ?>
                                    <span class="inline-block px-3 py-1 bg-taskita-neon text-black text-[9px] font-heading font-extrabold uppercase tracking-widest shadow-[0_5px_15px_rgba(204,255,0,0.3)]">
                                        Architect
                                    </span>
                                <?php elseif($u['role'] === 'admin'): ?>
                                    <span class="inline-block px-3 py-1 border border-taskita-earth text-taskita-earth text-[9px] font-heading font-extrabold uppercase tracking-widest">
                                        Curator
                                    </span>
                                <?php else: ?>
                                    <span class="inline-block px-3 py-1 bg-taskita-soft text-taskita-earth/40 text-[9px] font-heading font-extrabold uppercase tracking-widest">
                                        Member
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-8 pr-4">
                                <?php if($u['locked_until']): ?>
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 bg-red-500 rounded-full animate-pulse"></span>
                                        <span class="text-[9px] font-heading font-bold uppercase tracking-widest text-red-500">Registry Frozen</span>
                                    </div>
                                <?php else: ?>
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 bg-taskita-neon rounded-full"></span>
                                        <span class="text-[9px] font-heading font-bold uppercase tracking-widest text-taskita-earth/30">Registry Secured</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="py-8 text-right">
                                <?php if($u['role'] !== 'super_admin'): ?>
                                    <form method="POST" class="inline-flex items-center justify-end gap-6">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        
                                        <div class="relative">
                                            <select name="role" class="bg-transparent border-b border-taskita-earth/10 py-1 pr-6 text-[10px] font-heading font-bold uppercase tracking-widest focus:outline-none focus:border-taskita-neon transition-colors cursor-pointer">
                                                <option value="user" <?= $u['role'] == 'user' ? 'selected' : '' ?>>Member</option>
                                                <option value="admin" <?= $u['role'] == 'admin' ? 'selected' : '' ?>>Curator</option>
                                            </select>
                                        </div>

                                        <button type="submit" name="update_role" class="text-[9px] font-heading font-extrabold uppercase tracking-widest text-taskita-clay hover:text-taskita-earth transition-colors border-b border-taskita-clay/20">
                                            Commit
                                        </button>

                                        <button type="submit" name="delete_user" onclick="return confirm('Apakah Anda yakin ingin menghapus identitas ini selamanya dari arsip?')" class="w-8 h-8 flex items-center justify-center border border-red-100 text-red-300 hover:bg-red-500 hover:text-white hover:border-red-500 rounded-full transition-all">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="font-serif italic text-[10px] text-taskita-earth/20 tracking-widest">Immune Registry</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <footer class="mt-20 pt-10 border-t border-taskita-earth/5 flex flex-col md:flex-row justify-between items-center gap-4 opacity-30">
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">&copy; Taskita Identity Protocol — 2026</p>
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">Wahyu Firmansyah / Architect</p>
        </footer>
    </div>

    <?php if (function_exists('show_flash')) show_flash(); ?>

</body>
</html>