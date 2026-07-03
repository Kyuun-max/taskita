<?php
session_start();
require_once '../../config/database.php';
require_once '../../src/helpers.php';

// --- 1. SECURITY CHECK (LOGIC TETAP UTUH) ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    set_flash("Area Terlarang!", "error");
    redirect('admin/dashboard.php');
}

// --- 2. HANDLE SAVE (LOGIC TETAP UTUH) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $stmt_del = $pdo->prepare("DELETE FROM role_permissions WHERE role NOT IN ('super_admin')");
        $stmt_del->execute();

        if (isset($_POST['perms'])) {
            $stmt_ins = $pdo->prepare("INSERT INTO role_permissions (role, perm_key) VALUES (?, ?)");
            
            foreach ($_POST['perms'] as $role => $permissions) {
                if ($role === 'super_admin') continue;

                foreach ($permissions as $perm_key => $val) {
                    $stmt_ins->execute([$role, $perm_key]);
                }
            }
        }
        
        $all_perms = $pdo->query("SELECT perm_key FROM permissions")->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt_super = $pdo->prepare("INSERT IGNORE INTO role_permissions (role, perm_key) VALUES ('super_admin', ?)");
        foreach($all_perms as $pk) {
            $stmt_super->execute([$pk]);
        }

        log_audit('UPDATE_PERMISSIONS', 'Memperbarui matrix akses kontrol role');
        $pdo->commit();
        set_flash("Matrix Akses Kontrol berhasil diperbarui!", "success");

    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash("Gagal menyimpan: " . $e->getMessage(), "error");
    }
    
    redirect('admin/access_control.php');
}

// --- 3. GET DATA (LOGIC TETAP UTUH) ---
$features = $pdo->query("SELECT * FROM permissions")->fetchAll();
$current_perms = $pdo->query("SELECT * FROM role_permissions")->fetchAll();

$matrix = [];
foreach ($current_perms as $p) {
    $matrix[$p['role']][$p['perm_key']] = true;
}

function is_active($role, $key) {
    global $matrix;
    return isset($matrix[$role][$key]) ? 'checked' : '';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permission Matrix — Management Deck</title>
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

        .matrix-row {
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            border-bottom: 1px solid rgba(44, 44, 42, 0.05);
        }

        .matrix-row:hover {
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

        .custom-checkbox {
            appearance: none;
            width: 1.5rem;
            height: 1.5rem;
            border: 1px solid rgba(44, 44, 42, 0.2);
            position: relative;
            cursor: pointer;
            transition: all 0.3s;
        }

        .custom-checkbox:checked {
            background-color: #2C2C2A;
            border-color: #2C2C2A;
        }

        .custom-checkbox:checked::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 45%;
            width: 6px;
            height: 10px;
            border: solid #CCFF00;
            border-width: 0 2px 2px 0;
            transform: translate(-50%, -50%) rotate(45deg);
        }

        .custom-checkbox.neon:checked {
            background-color: #CCFF00;
            border-color: #CCFF00;
        }

        .custom-checkbox.neon:checked::after {
            border-color: #000;
        }

        .glass-header {
            background: rgba(245, 245, 240, 0.8);
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="font-sans text-taskita-earth selection:bg-taskita-neon min-h-screen">

    <nav class="glass-header border-b border-taskita-earth/5 p-6 sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-end">
            <div class="flex flex-col gap-2">
                <a href="dashboard.php" class="text-[10px] font-heading font-bold uppercase tracking-[0.3em] text-taskita-earth/40 hover:text-taskita-earth transition-all">
                    ← Return to Deck
                </a>
                <h1 class="font-heading text-4xl uppercase tracking-tighter leading-none mt-2">
                    Security <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Matrix.</span>
                </h1>
            </div>
            <div class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] opacity-20">System Integrity Control</div>
        </div>
    </nav>

    <div class="container mx-auto p-6 max-w-6xl py-20 relative">
        <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl"></div>

        <div class="bg-white/40 backdrop-blur-sm border border-white p-8 md:p-12 shadow-2xl relative overflow-hidden">
            
            <div class="mb-12 border-l-2 border-taskita-neon pl-6">
                <h3 class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth mb-2">Protocol Warning</h3>
                <p class="font-serif italic text-sm text-taskita-earth/60 leading-relaxed">
                    Pengaturan ini mendefinisikan hak akses setiap peran dalam ekosistem Taskita. <br>
                    <span class="text-taskita-earth font-bold">Super Admin diisolasi dengan akses penuh permanen demi keamanan sistem.</span>
                </p>
            </div>

            <form method="POST">
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="font-heading text-[10px] uppercase font-extrabold tracking-[0.4em] text-taskita-earth/40 border-b border-taskita-earth/10">
                                <th class="py-6 pr-8">Feature Specification</th>
                                <th class="py-6 text-center px-4">Super Admin</th>
                                <th class="py-6 text-center px-4">Management</th>
                                <th class="py-6 text-center px-4">General User</th>
                            </tr>
                        </thead>
                        <tbody class="font-sans">
                            <?php foreach($features as $f): ?>
                            <tr class="matrix-row group">
                                <td class="py-8 pr-8">
                                    <div class="flex flex-col gap-1">
                                        <span class="font-heading text-sm uppercase font-bold group-hover:text-taskita-clay transition-colors"><?= e($f['label']) ?></span>
                                        <span class="text-[9px] font-serif italic text-taskita-earth/30 uppercase tracking-widest"><?= e($f['perm_key']) ?></span>
                                    </div>
                                </td>
                                
                                <td class="py-8 text-center bg-taskita-earth/[0.02]">
                                    <div class="flex justify-center">
                                        <input type="checkbox" checked disabled class="custom-checkbox neon opacity-40 cursor-not-allowed">
                                        <input type="hidden" name="perms[super_admin][<?= $f['perm_key'] ?>]" value="1">
                                    </div>
                                </td>

                                <td class="py-8 text-center">
                                    <div class="flex justify-center">
                                        <input type="checkbox" name="perms[admin][<?= $f['perm_key'] ?>]" value="1" 
                                            class="custom-checkbox hover:scale-110 transition-transform"
                                            <?= is_active('admin', $f['perm_key']) ?>>
                                    </div>
                                </td>

                                <td class="py-8 text-center">
                                    <div class="flex justify-center">
                                        <input type="checkbox" name="perms[user][<?= $f['perm_key'] ?>]" value="1" 
                                            class="custom-checkbox hover:scale-110 transition-transform"
                                            <?= is_active('user', $f['perm_key']) ?>>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-20 flex justify-end">
                    <button type="submit" class="group relative bg-taskita-earth text-white font-heading text-[10px] uppercase font-bold px-12 py-6 tracking-[0.5em] overflow-hidden hover:bg-black transition-all">
                        <span class="relative z-10">Commit Matrix Changes</span>
                        <div class="absolute inset-0 bg-taskita-neon translate-y-full group-hover:translate-y-0 transition-transform duration-500 opacity-10"></div>
                    </button>
                </div>
            </form>
        </div>

        <footer class="mt-20 pt-10 border-t border-taskita-earth/5 flex justify-between items-center opacity-30">
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">&copy; Taskita Access Protocol — 2026</p>
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">Wahyu Firmansyah / Architect</p>
        </footer>
    </div>

    <?php if (function_exists('show_flash')) show_flash(); ?>

</body>
</html>```