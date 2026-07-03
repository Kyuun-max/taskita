<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login (LOGIC TETAP UTUH)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$msg = "";
$msg_type = "";

// 2. Handle Update Profil (LOGIC TETAP UTUH)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullname = htmlspecialchars($_POST['fullname']);
    $update_image = false;
    $filename = "";

    if (!empty($_FILES['avatar']['name'])) {
        $target_dir = "uploads/";
        $file_ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

        $filename = "avatar_" . $user_id . "_" . time() . "." . $file_ext;
        $target_file = $target_dir . $filename;

        if (in_array($file_ext, $allowed_ext)) {
            if ($_FILES['avatar']['size'] <= 2000000) {
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
                    $update_image = true;
                } else {
                    $msg = "Gagal mengupload gambar ke server.";
                    $msg_type = "error";
                }
            } else {
                $msg = "Ukuran file terlalu besar! Maksimal 2MB.";
                $msg_type = "error";
            }
        } else {
            $msg = "Format file tidak didukung! Gunakan JPG/PNG.";
            $msg_type = "error";
        }
    }

    if (!$msg) {
        if ($update_image) {
            $sql = "UPDATE users SET fullname = ?, image = ? WHERE id = ?";
            $params = [$fullname, $filename, $user_id];
        } else {
            $sql = "UPDATE users SET fullname = ? WHERE id = ?";
            $params = [$fullname, $user_id];
        }

        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            $_SESSION['fullname'] = $fullname;
            $msg = "Arsip identitas berhasil diperbarui.";
            $msg_type = "success";
        } else {
            $msg = "Kesalahan transmisi data.";
            $msg_type = "error";
        }
    }
}

// 3. Handle Ganti Password (LOGIC TETAP UTUH)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_pass = $_POST['old_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $current_user = $stmt->fetch();

    if (password_verify($old_pass, $current_user['password_hash'])) {
        if ($new_pass === $confirm_pass) {
            if (strlen($new_pass) >= 6) {
                $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$new_hash, $user_id]);
                $msg = "Kode keamanan berhasil diatur ulang.";
                $msg_type = "success";
            } else {
                $msg = "Kode baru terlalu singkat (Min 6 karakter)."; $msg_type = "error";
            }
        } else {
            $msg = "Konfirmasi kode keamanan tidak sesuai."; $msg_type = "error";
        }
    } else {
        $msg = "Kode keamanan lama tidak valid."; $msg_type = "error";
    }
}

// 4. Handle Toggle 2FA (LOGIC TETAP UTUH)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_2fa'])) {
    $status = isset($_POST['enable_2fa']) ? 1 : 0;
    $pdo->prepare("UPDATE users SET is_2fa_enabled = ? WHERE id = ?")->execute([$status, $user_id]);
    $msg = "Protokol 2FA telah diperbarui.";
    $msg_type = "success";
}

// 5. Ambil Data User Terbaru
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$avatar_url = !empty($user['image']) ? "uploads/" . $user['image'] : null;
$initial = strtoupper(substr($user['fullname'], 0, 1));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Identity Archive — <?= htmlspecialchars($user['fullname']) ?></title>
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
    </style>
</head>
<body class="font-sans text-taskita-earth selection:bg-taskita-neon">

    <nav class="p-8 md:p-12 border-b border-taskita-earth/5 bg-white/50 backdrop-blur-md sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-end">
            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-4">
                    <a href="index.php" class="text-[10px] font-heading font-bold uppercase tracking-[0.3em] border-b border-taskita-earth/20 hover:text-taskita-clay transition-all">
                        ← Exit Archive
                    </a>
                </div>
                <h1 class="font-heading text-4xl md:text-5xl uppercase tracking-tighter leading-none mt-2">Personal <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Identity.</span></h1>
            </div>
            <div class="hidden md:block font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40">
                Registry ID: 00<?= $user['id'] ?>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-6 py-16 max-w-6xl mb-20">

        <?php if($msg): ?>
            <div class="mb-12 p-6 <?= $msg_type == 'success' ? 'bg-taskita-neon/10 border-l-2 border-taskita-neon' : 'bg-red-50 border-l-2 border-red-500 text-red-700' ?> font-heading text-[10px] uppercase font-bold tracking-[0.2em] animate-pulse">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-16">
            
            <div class="lg:col-span-4">
                <div class="bg-white border border-taskita-earth/5 p-10 shadow-2xl relative lg:sticky lg:top-40 overflow-hidden">
                    <div class="absolute -top-1 -right-1 bg-taskita-earth text-white px-6 py-4 font-heading text-[8px] uppercase tracking-[0.4em] transform rotate-12 z-20 shadow-xl">
                        <?= strtoupper($user['role']) ?>
                    </div>

                    <div class="relative w-40 h-40 mx-auto mb-10 group">
                        <div class="absolute inset-0 bg-taskita-clay/10 kinetic-blob blur-xl group-hover:bg-taskita-neon/20 transition-all duration-700"></div>
                        <div class="relative w-full h-full overflow-hidden border border-taskita-earth/10 p-1 bg-white" style="border-radius: 40% 60% 70% 30% / 40% 50% 60% 70%;">
                            <?php if($avatar_url): ?>
                                <img src="<?= $avatar_url ?>" class="w-full h-full object-cover grayscale hover:grayscale-0 transition-all duration-700" style="border-radius: inherit;">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center bg-taskita-soft text-taskita-earth/20 font-heading text-6xl" style="border-radius: inherit;"><?= $initial ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="text-center">
                        <h2 class="font-heading text-2xl uppercase tracking-tight mb-2"><?= htmlspecialchars($user['fullname']) ?></h2>
                        <p class="font-serif italic text-sm text-taskita-clay mb-8"><?= htmlspecialchars($user['email']) ?></p>

                        <?php if($user['is_verified']): ?>
                            <div class="inline-flex items-center gap-2 px-4 py-1.5 border border-taskita-neon/30 bg-taskita-neon/5 text-[9px] font-heading font-extrabold uppercase tracking-widest text-taskita-earth">
                                <span class="w-1.5 h-1.5 bg-taskita-neon rounded-full"></span> Verified Status
                            </div>
                        <?php else: ?>
                            <div class="inline-flex items-center gap-2 px-4 py-1.5 border border-red-100 bg-red-50 text-[9px] font-heading font-extrabold uppercase tracking-widest text-red-400">
                                <span class="w-1.5 h-1.5 bg-red-400 rounded-full"></span> Pending Validation
                            </div>
                        <?php endif; ?>

                        <div class="mt-12 space-y-4">
                            <a href="history.php" class="block w-full py-4 border border-taskita-earth/10 font-heading text-[10px] uppercase font-bold tracking-[0.3em] hover:bg-taskita-earth hover:text-white transition-all">
                                Order Archives
                            </a>
                            <a href="logout.php" class="block w-full py-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-red-400 hover:text-red-600 transition-colors">
                                Sign Out
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-8 space-y-20">
                
                <section class="relative">
                    <h3 class="font-heading text-[11px] uppercase tracking-[0.5em] font-extrabold text-taskita-earth/20 mb-10">Registry Credentials</h3>

                    <form method="POST" enctype="multipart/form-data" class="space-y-12">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                            <div class="group">
                                <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Legal Name</label>
                                <input type="text" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required 
                                    class="w-full input-taskita py-3 font-medium text-lg focus:outline-none">
                            </div>

                            <div>
                                <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2">Registered Email</label>
                                <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled 
                                    class="w-full py-3 font-serif italic text-lg text-taskita-earth/30 border-b border-taskita-earth/5 cursor-not-allowed">
                            </div>
                        </div>

                        <div class="relative group" x-data="{ fileName: null, previewUrl: null }">
                            <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-6 transition-colors">Visual Identification</label>
                            
                            <div class="flex items-center gap-8">
                                <div x-show="previewUrl" class="w-20 h-20 overflow-hidden border border-taskita-earth/10 p-1">
                                    <img :src="previewUrl" class="w-full h-full object-cover">
                                </div>
                                
                                <input type="file" name="avatar" accept="image/*" id="avatarInput" class="hidden"
                                    @change="
                                        fileName = $event.target.files[0].name;
                                        previewUrl = URL.createObjectURL($event.target.files[0]);
                                    ">
                                
                                <label for="avatarInput" class="cursor-pointer font-serif italic text-sm text-taskita-clay border-b border-taskita-clay/20 hover:text-taskita-earth hover:border-taskita-earth transition-all pb-1">
                                    <span x-text="fileName ? 'Object Selected: ' + fileName : 'Upload New Portrait (Max 2MB)'"></span>
                                </label>
                            </div>
                        </div>

                        <div class="pt-6">
                            <button type="submit" class="bg-taskita-earth text-white font-heading text-[10px] uppercase font-bold px-10 py-5 tracking-[0.4em] hover:bg-black transition-all">
                                Update Credentials
                            </button>
                        </div>
                    </form>
                </section>

                <section class="relative pt-20 border-t border-taskita-earth/5" x-data="{ show: false }">
                    <h3 class="font-heading text-[11px] uppercase tracking-[0.5em] font-extrabold text-taskita-earth/20 mb-10">Security Sequence</h3>

                    <form method="POST" class="space-y-12">
                        <input type="hidden" name="change_password" value="1">

                        <div class="group">
                            <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Current Sequence</label>
                            <input type="password" name="old_password" required 
                                class="w-full input-taskita py-3 font-medium text-lg focus:outline-none placeholder:text-gray-200" placeholder="••••••••">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                            <div class="group">
                                <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">New Sequence</label>
                                <input :type="show ? 'text' : 'password'" name="new_password" required minlength="6"
                                    class="w-full input-taskita py-3 font-medium text-lg focus:outline-none placeholder:text-gray-200" placeholder="••••••••">
                            </div>
                            <div class="group">
                                <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Confirm New Sequence</label>
                                <input :type="show ? 'text' : 'password'" name="confirm_password" required minlength="6"
                                    class="w-full input-taskita py-3 font-medium text-lg focus:outline-none placeholder:text-gray-200" placeholder="••••••••">
                            </div>
                        </div>

                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-8">
                            <div class="flex items-center gap-3 cursor-pointer group" @click="show = !show">
                                <div class="w-4 h-4 border border-taskita-earth/20 flex items-center justify-center transition-all group-hover:border-taskita-earth">
                                    <div x-show="show" class="w-2 h-2 bg-taskita-neon"></div>
                                </div>
                                <span class="text-[10px] font-heading font-bold uppercase tracking-widest text-taskita-earth/40 group-hover:text-taskita-earth">Reveal Codes</span>
                            </div>
                            <button type="submit" class="bg-taskita-earth text-white font-heading text-[10px] uppercase font-bold px-10 py-5 tracking-[0.4em] hover:bg-black transition-all">
                                Recalibrate Access
                            </button>
                        </div>
                    </form>
                </section>

                <section class="relative pt-20 border-t border-taskita-earth/5">
                    <h3 class="font-heading text-[11px] uppercase tracking-[0.5em] font-extrabold text-taskita-earth/20 mb-10">Advanced Protection</h3>

                    <form method="POST">
                        <input type="hidden" name="toggle_2fa" value="1">
                        
                        <div class="flex items-center justify-between p-10 border border-taskita-earth/5 bg-white/30 backdrop-blur-sm">
                            <div class="max-w-md">
                                <h4 class="font-heading text-lg uppercase tracking-tight mb-2">Two-Factor Authentication</h4>
                                <p class="font-serif italic text-sm text-taskita-clay">Gunakan lapisan keamanan tambahan dengan mengirimkan kode enkripsi ke email Anda setiap kali melakukan identifikasi.</p>
                            </div>
                            
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="enable_2fa" value="1" class="sr-only peer" <?= $user['is_2fa_enabled'] ? 'checked' : '' ?> onchange="this.form.submit()">
                                <div class="w-14 h-7 bg-taskita-earth/10 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[4px] after:left-[4px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-taskita-neon transition-colors"></div>
                            </label>
                        </div>
                    </form>
                </section>

            </div>
        </div>
    </div>

</body>
</html>