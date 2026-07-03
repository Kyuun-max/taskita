<?php
session_start();
require_once '../config/database.php';
require_once '../src/mailer.php';

// --- 1. AMBIL SETTINGS UNTUK LOGO & NAMA ---
if (!isset($settings)) {
    try {
        $stmtSettings = $pdo->query("SELECT * FROM settings");
        $settings = $stmtSettings->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (Exception $e) { $settings = []; }
}
$site_name = $settings['site_name'] ?? 'KOMIKKIOS';
$logo_url = "uploads/" . ($settings['site_logo'] ?? 'default-logo.png');

date_default_timezone_set('Asia/Jakarta');

$msg = "";
$msg_type = "";

// --- 2. LOGIKA RESET PASSWORD (SAMA SEPERTI MILIKMU) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', time() + 3600);
        $update = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE email = ?");
        if ($update->execute([$token, $expiry, $email])) {
            if (send_reset_link($email, $token)) {
                $msg = "Link reset sudah dikirim ke email kamu! Buruan cek!";
                $msg_type = "success";
            } else {
                $msg = "Gagal mengirim email. Coba lagi nanti.";
                $msg_type = "error";
            }
        }
    } else {
        $msg = "Email tersebut tidak terdaftar di markas kami.";
        $msg_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - <?= htmlspecialchars($site_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Bangers&family=Comic+Neue:wght@400;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { 'comic': ['"Comic Neue"', 'cursive'], 'bangers': ['"Bangers"', 'cursive'] },
                    boxShadow: { 'comic': '8px 8px 0px 0px rgba(0,0,0,1)', 'input': '4px 4px 0px 0px rgba(0,0,0,1)' }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #dbeafe; /* Biru muda konsisten */
            background-image: url('https://www.transparenttextures.com/patterns/halftone.png');
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center font-comic p-4">

    <div class="relative w-full max-w-md">
        <div class="absolute inset-0 bg-black border-4 border-black transform translate-x-2 translate-y-2"></div>
        
        <div class="relative bg-white border-4 border-black p-8 md:p-10 transform -rotate-1 hover:rotate-0 transition-transform">
            
            <div class="text-center mb-8">
                <div class="inline-block bg-yellow-400 border-4 border-black p-2 shadow-comic transform rotate-3 mb-4">
                    <img src="<?= $logo_url ?>" alt="Logo" class="h-20 w-auto mx-auto">
                </div>
                <h1 class="font-bangers text-5xl text-blue-600 tracking-tighter uppercase" style="-webkit-text-stroke: 1px black;">
                    LUPA PASSWORD?
                </h1>
                <p class="font-bold text-gray-500 mt-2 italic uppercase text-xs">Tenang, pahlawan pun pernah lupa!</p>
            </div>

            <?php if($msg): ?>
                <div class="<?= $msg_type == 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?> border-4 border-black p-4 mb-6 shadow-input animate-pulse">
                    <p class="font-bold uppercase tracking-tighter"><?= $msg ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block font-bangers text-2xl mb-1 uppercase tracking-wider">EMAIL TERDAFTAR</label>
                    <input type="email" name="email" required 
                        class="w-full bg-blue-50 border-4 border-black p-4 font-bold text-lg focus:outline-none focus:bg-yellow-100 focus:shadow-input transition-all" 
                        placeholder="pahlawan@komik.com">
                </div>
                
                <button type="submit" class="w-full bg-yellow-400 text-black font-bangers text-3xl py-4 border-4 border-black shadow-comic hover:bg-yellow-500 hover:translate-x-1 hover:translate-y-1 hover:shadow-none transition-all uppercase">
                    KIRIM LINK RESET! ⚡
                </button>
            </form>

            <div class="text-center mt-8 pt-6 border-t-4 border-black border-dashed">
                <a href="login.php" class="text-blue-600 font-bangers text-2xl hover:text-red-600 transition-colors uppercase italic tracking-widest">
                    << Kembali ke Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>