<?php
session_start();
require_once '../config/database.php';

// --- LOGIC UPDATE CART (LOGIC TETAP UTUH) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_qty'])) {
        $id = $_POST['product_id'];
        $qty = (int)$_POST['qty'];
        
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]); 
        } else {
            $_SESSION['cart'][$id] = $qty;
        }
    }
    if (isset($_POST['remove_item'])) {
        $id = $_POST['product_id'];
        unset($_SESSION['cart'][$id]);
    }
    header("Location: cart.php");
    exit;
}

// --- AMBIL DATA PRODUK (LOGIC TETAP UTUH) ---
$cart_items = [];
$grand_total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_keys($_SESSION['cart']));
    
    if ($ids) {
        $stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
        $products = $stmt->fetchAll();

        foreach ($products as $p) {
            $qty = $_SESSION['cart'][$p['id']];
            $subtotal = $p['price'] * $qty;
            $grand_total += $subtotal;
            
            $p['qty'] = $qty;
            $p['subtotal'] = $subtotal;
            $cart_items[] = $p;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Vault — Your Selection</title>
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
        .qty-input::-webkit-inner-spin-button, 
        .qty-input::-webkit-outer-spin-button { 
            -webkit-appearance: none; margin: 0; 
        }
        .item-row {
            border-bottom: 1px solid rgba(44, 44, 42, 0.05);
            transition: all 0.4s ease;
        }
        .item-row:hover {
            background: rgba(212, 163, 115, 0.02);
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

    <nav class="p-8 md:p-12 flex justify-between items-end border-b border-taskita-earth/5 bg-white/50 backdrop-blur-md sticky top-0 z-50">
        <div>
            <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-3">
                <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">Shopping Vault</span>
            </div>
            <h1 class="font-heading text-4xl md:text-6xl uppercase tracking-tighter leading-none">Your <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Selection.</span></h1>
        </div>
        <a href="index.php" class="font-heading text-[10px] uppercase font-bold tracking-[0.3em] border-b-2 border-taskita-earth pb-1 hover:text-taskita-clay hover:border-taskita-clay transition-all">
            Return to Gallery
        </a>
    </nav>

    <div class="container mx-auto px-6 py-16 max-w-6xl min-h-[60vh]">
        
        <?php if (empty($cart_items)): ?>
            <div class="py-32 text-center relative overflow-hidden">
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl"></div>
                <p class="font-serif italic text-4xl text-taskita-earth/30 mb-10 text-balance">The vault is currently empty. Your next companion awaits in the gallery.</p>
                <a href="index.php" class="inline-block bg-taskita-earth text-white px-10 py-5 font-heading text-xs uppercase font-bold tracking-[0.4em] hover:bg-taskita-neon hover:text-black transition-all">
                    Begin Discovery
                </a>
            </div>
        <?php else: ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-16">
                <div class="lg:col-span-2 space-y-0">
                    <div class="hidden md:grid grid-cols-6 pb-6 border-b border-taskita-earth/10 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-taskita-earth/40">
                        <div class="col-span-3">Object Details</div>
                        <div class="text-center">Rate</div>
                        <div class="text-center">Quantity</div>
                        <div class="text-right">Total</div>
                    </div>

                    <?php foreach ($cart_items as $item): ?>
                    <div class="item-row py-10 grid grid-cols-1 md:grid-cols-6 items-center gap-8">
                        <div class="col-span-1 md:col-span-3 flex items-center gap-6">
                            <div class="w-24 h-32 bg-taskita-soft overflow-hidden">
                                <?php if($item['image']): ?>
                                    <img src="uploads/<?= $item['image'] ?>" class="w-full h-full object-cover grayscale hover:grayscale-0 transition-all duration-700">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-[10px] uppercase font-bold text-gray-300 tracking-widest">No Visual</div>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-[9px] font-heading font-bold uppercase tracking-widest text-taskita-clay"><?= $item['category'] ?></span>
                                <h3 class="font-heading text-xl uppercase tracking-tight leading-tight"><?= htmlspecialchars($item['title']) ?></h3>
                                <form method="POST" class="mt-2">
                                    <input type="hidden" name="remove_item" value="1">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="text-[9px] font-heading font-extrabold uppercase tracking-widest text-red-400 hover:text-red-600 transition-colors">
                                        Discard
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="text-center font-sans text-sm font-light text-taskita-earth/60">
                            Rp <?= number_format($item['price'], 0, ',', '.') ?>
                        </div>

                        <div class="flex justify-center">
                            <form method="POST" class="flex items-center border border-taskita-earth/10 p-1">
                                <input type="hidden" name="update_qty" value="1">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <input type="number" name="qty" value="<?= $item['qty'] ?>" min="1" max="<?= $item['stock'] ?>" 
                                    onchange="this.form.submit()"
                                    class="qty-input w-12 bg-transparent text-center font-heading font-bold text-sm focus:outline-none">
                            </form>
                        </div>

                        <div class="text-right font-heading text-lg tracking-tighter">
                            Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="lg:col-span-1">
                    <div class="bg-taskita-earth text-white p-10 sticky top-40">
                        <h2 class="font-heading text-[10px] uppercase tracking-[0.4em] font-extrabold text-white/40 mb-10">Vault Summary</h2>
                        
                        <div class="space-y-6 mb-12">
                            <div class="flex justify-between items-end border-b border-white/10 pb-4">
                                <span class="font-serif italic text-lg opacity-60">Subtotal</span>
                                <span class="font-heading text-xl">Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
                            </div>
                            <div class="flex justify-between items-end border-b border-white/10 pb-4">
                                <span class="font-serif italic text-lg opacity-60">Logistic</span>
                                <span class="font-heading text-[10px] uppercase font-bold tracking-widest text-taskita-neon">Calculated next</span>
                            </div>
                        </div>

                        <div class="mb-12">
                            <p class="text-[9px] uppercase font-bold tracking-[0.3em] opacity-40 mb-2">Grand Total</p>
                            <h3 class="font-heading text-4xl tracking-tighter">Rp <?= number_format($grand_total, 0, ',', '.') ?></h3>
                        </div>

                        <?php if(isset($_SESSION['user_id'])): ?>
                            <form action="checkout.php" method="POST">
                                <button type="submit" class="w-full py-5 bg-taskita-neon text-black font-heading text-xs uppercase font-bold tracking-[0.4em] hover:bg-white transition-all shadow-[0_10px_30px_rgba(204,255,0,0.2)]">
                                    Finalize Selection →
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="login.php" class="block w-full py-5 border border-white/20 text-center font-heading text-xs uppercase font-bold tracking-[0.3em] hover:bg-white hover:text-black transition-all">
                                Identification Required
                            </a>
                        <?php endif; ?>

                        <div class="mt-8 text-[9px] uppercase tracking-widest font-bold opacity-30 text-center leading-relaxed">
                            Integrity in every stitch. <br> Taskita Archive 2026.
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </div>

</body>
</html>