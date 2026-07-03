<?php
session_start();
require_once '../config/database.php';
require_once '../config/midtrans.php';
require_once '../vendor/autoload.php'; 
require_once '../src/midtrans_pay.php';

// --- 1. KONFIGURASI MIDTRANS (MODE SANDBOX) - LOGIC TETAP UTUH ---
\Midtrans\Config::$serverKey = 'Mid-server-hCTbbFkeEf699IJKAVWp83C0'; 
\Midtrans\Config::$isProduction = false; 
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;
 
// --- 2. CEK AKSES & ISI CART - LOGIC TETAP UTUH ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
if (empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// --- 3. PROSES DATA PRODUK - LOGIC TETAP UTUH ---
$ids = implode(',', array_keys($_SESSION['cart']));
$stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
$products = $stmt->fetchAll();

$total_amount = 0;
$item_details = [];

foreach ($products as $p) {
    $qty = $_SESSION['cart'][$p['id']];
    $price = $p['price'];
    $total_amount += ($price * $qty);

    $item_details[] = [
        'id' => $p['id'],
        'price' => (int)$price,
        'quantity' => (int)$qty,
        'name' => substr($p['title'], 0, 50)
    ];
}

$order_id = 'TRX-' . time() . '-' . mt_rand(100, 999);

// Simpan Order ke Database
$stmt = $pdo->prepare("INSERT INTO orders (order_id, user_id, total_amount, status) VALUES (?, ?, ?, 'pending')");
$stmt->execute([$order_id, $user_id, $total_amount]);
$db_order_id = $pdo->lastInsertId();

// --- 4. MINTA SNAP TOKEN - LOGIC TETAP UTUH ---
$params = [
    'transaction_details' => [
        'order_id' => $order_id,
        'gross_amount' => (int)$total_amount,
    ],
    'item_details' => $item_details,
    'customer_details' => [
        'first_name' => $fullname,
        'email' => $_SESSION['email'] ?? 'customer@example.com',
    ]
];

try {
    $snapToken = \Midtrans\Snap::getSnapToken($params);
    $pdo->prepare("UPDATE orders SET snap_token = ? WHERE id = ?")->execute([$snapToken, $db_order_id]);
    unset($_SESSION['cart']); 
} catch (Exception $e) {
    die("Gagal menghubungi Midtrans: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settlement — <?= htmlspecialchars($order_id) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    
    <script type="text/javascript" 
        src="https://app.sandbox.midtrans.com/snap/snap.js" 
        data-client-key="SB-Mid-client-TsFCpus-WiDuyJEk">
    </script>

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
            animation: morph 12s ease-in-out infinite;
        }
        @keyframes morph {
            0% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
            50% { border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%; }
            100% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
        }
        .btn-glow:hover {
            box-shadow: 0 0 30px rgba(204, 255, 0, 0.4);
        }
    </style>
</head>
<body class="font-sans text-taskita-earth min-h-screen flex items-center justify-center p-6 selection:bg-taskita-neon">

    <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl"></div>

    <div class="w-full max-w-lg bg-white/70 backdrop-blur-xl border border-white p-10 md:p-16 shadow-2xl relative overflow-hidden">
        <div class="absolute -top-10 -right-10 bg-taskita-earth text-white px-14 py-8 font-heading text-[8px] uppercase tracking-[0.4em] transform rotate-45 z-20">
            Sandbox Environment
        </div>

        <header class="text-center mb-16">
            <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-4">
                <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">Awaiting Settlement</span>
            </div>
            <h2 class="font-heading text-4xl md:text-5xl uppercase tracking-tighter leading-none mb-4">Secure your <span class="font-serif italic lowercase tracking-normal text-taskita-clay">selection.</span></h2>
            <p class="text-taskita-earth/40 text-[10px] font-heading font-bold uppercase tracking-[0.2em]">Archival ID: <?= $order_id ?></p>
        </header>

        <div class="bg-taskita-earth text-white p-10 mb-12 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-taskita-neon opacity-5 kinetic-blob group-hover:scale-150 transition-transform duration-700"></div>
            
            <p class="text-[9px] uppercase font-bold tracking-[0.4em] text-white/40 mb-3">Total Investment</p>
            <p class="font-heading text-5xl tracking-tighter">Rp <?= number_format($total_amount, 0, ',', '.') ?></p>
            
            <div class="mt-8 pt-6 border-t border-white/5">
                <p class="font-serif italic text-sm opacity-60 italic text-balance">Langkah terakhir untuk menjadikan kurasi ini milik Anda sepenuhnya.</p>
            </div>
        </div>

        <button id="pay-button" class="w-full bg-taskita-neon text-black font-heading text-xs uppercase font-bold py-6 tracking-[0.4em] transition-all duration-500 btn-glow hover:bg-black hover:text-white flex items-center justify-center gap-4">
            Proceed to Payment
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        </button>

        <div class="text-center mt-10">
            <a href="index.php" class="font-heading text-[9px] uppercase font-extrabold tracking-[0.3em] text-taskita-earth/30 hover:text-taskita-earth transition-colors inline-flex items-center gap-2 group">
                <span class="w-0 group-hover:w-4 h-[1px] bg-taskita-earth/30 transition-all"></span>
                Cancel & Return to Gallery
            </a>
        </div>

        <div class="mt-16 text-center opacity-20">
            <p class="font-heading text-[8px] uppercase tracking-[0.4em]">Integrated Secure Gateway — Taskita 2026</p>
        </div>
    </div>

    <script type="text/javascript">
        var payButton = document.getElementById('pay-button');
        payButton.addEventListener('click', function () {
            window.snap.pay('<?= $snapToken ?>', {
                onSuccess: function(result){
                    window.location.href = "history.php?status=success";
                },
                onPending: function(result){
                    window.location.href = "history.php?status=pending";
                },
                onError: function(result){
                    // Refined alert for Taskita brand
                    console.error("Payment transmission interrupted.");
                    alert("Maaf, proses pembayaran terganggu. Silakan coba kembali dalam beberapa saat.");
                },
                onClose: function(){
                    // Empathetic brand message
                    console.log("Vault closure detected.");
                    alert('Proses dihentikan. Pilihan Anda tetap aman dalam arsip kami untuk sementara waktu.');
                }
            });
        });
    </script>
</body>
</html>