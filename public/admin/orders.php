<?php
session_start();
require_once '../../config/database.php';
require_once '../../src/helpers.php'; 

// --- 1. SECURITY CHECK (LOGIC TETAP UTUH) ---
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'admin')) {
    set_flash("Halaman khusus staff gudang!", "error");
    redirect('login.php');
}

// --- 2. HANDLE POST ACTIONS (UPDATE STATUS - LOGIC TETAP UTUH) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!has_permission('order_manage')) {
        set_flash("Anda tidak berwenang mengubah status pesanan.", "error");
        redirect('admin/orders.php');
    }
    if (isset($_POST['update_status'])) {
        $order_id = $_POST['order_id'];
        $new_status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $order_id])) {
            log_audit('UPDATE_ORDER_STATUS', "Order ID $order_id diubah ke status '$new_status'");
            set_flash("Status pesanan berhasil diperbarui jadi: " . strtoupper($new_status), "success");
        } else {
            log_audit('UPDATE_ORDER_STATUS', "Gagal update order ID $order_id", 'failed');
            set_flash("Gagal update status.", "error");
        }
    }
    redirect('admin/orders.php');
}

// --- 3. FILTER LOGIC (LOGIC TETAP UTUH) ---
$filter = $_GET['status'] ?? 'all';
$sql = "SELECT o.*, u.fullname, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id ";

$params = [];
if ($filter !== 'all') {
    $sql .= " WHERE o.status = ? ";
    $params[] = $filter;
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Helper untuk Badge Warna (Disesuaikan ke Palet Taskita)
function get_status_badge($status) {
    switch($status) {
        case 'pending': return 'bg-taskita-neon text-black shadow-[0_0_15px_rgba(204,255,0,0.3)]';
        case 'paid': return 'bg-taskita-earth text-white';
        case 'shipped': return 'bg-taskita-clay text-white';
        case 'cancelled': return 'bg-taskita-soft text-taskita-earth/40 border border-taskita-earth/5';
        default: return 'bg-gray-200';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Registry — Management Deck</title>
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
        .order-row {
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            border-bottom: 1px solid rgba(44, 44, 42, 0.05);
        }
        .order-row:hover {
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
                    Order <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Registry.</span>
                </h1>
            </div>
            <div class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] opacity-20">Logistics Fulfillment Node</div>
        </div>
    </nav>

    <div class="container mx-auto p-6 max-w-7xl py-16 relative">
        <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl"></div>

        <div class="flex flex-wrap gap-8 mb-16 border-b border-taskita-earth/5 pb-8 items-center">
            <span class="font-heading text-[10px] uppercase font-extrabold tracking-[0.4em] text-taskita-earth/20">Sort Archives:</span>
            <div class="flex flex-wrap gap-6">
                <a href="?status=all" class="font-heading text-[10px] uppercase font-bold tracking-[0.2em] relative group <?= $filter == 'all' ? 'text-taskita-earth' : 'text-taskita-earth/40' ?>">
                    All Entries
                    <span class="absolute -bottom-2 left-0 w-full h-0.5 bg-taskita-neon transition-transform <?= $filter == 'all' ? 'scale-x-100' : 'scale-x-0' ?>"></span>
                </a>
                <a href="?status=pending" class="font-heading text-[10px] uppercase font-bold tracking-[0.2em] relative group <?= $filter == 'pending' ? 'text-taskita-earth' : 'text-taskita-earth/40' ?>">
                    Pending
                    <span class="absolute -bottom-2 left-0 w-full h-0.5 bg-taskita-neon transition-transform <?= $filter == 'pending' ? 'scale-x-100' : 'scale-x-0' ?>"></span>
                </a>
                <a href="?status=paid" class="font-heading text-[10px] uppercase font-bold tracking-[0.2em] relative group <?= $filter == 'paid' ? 'text-taskita-earth' : 'text-taskita-earth/40' ?>">
                    Paid Archive
                    <span class="absolute -bottom-2 left-0 w-full h-0.5 bg-taskita-neon transition-transform <?= $filter == 'paid' ? 'scale-x-100' : 'scale-x-0' ?>"></span>
                </a>
                <a href="?status=shipped" class="font-heading text-[10px] uppercase font-bold tracking-[0.2em] relative group <?= $filter == 'shipped' ? 'text-taskita-earth' : 'text-taskita-earth/40' ?>">
                    In Transit
                    <span class="absolute -bottom-2 left-0 w-full h-0.5 bg-taskita-neon transition-transform <?= $filter == 'shipped' ? 'scale-x-100' : 'scale-x-0' ?>"></span>
                </a>
                <a href="?status=cancelled" class="font-heading text-[10px] uppercase font-bold tracking-[0.2em] relative group <?= $filter == 'cancelled' ? 'text-taskita-earth' : 'text-taskita-earth/40' ?>">
                    Revoked
                    <span class="absolute -bottom-2 left-0 w-full h-0.5 bg-taskita-neon transition-transform <?= $filter == 'cancelled' ? 'scale-x-100' : 'scale-x-0' ?>"></span>
                </a>
            </div>
        </div>

        <div class="bg-white/40 backdrop-blur-sm border border-white shadow-2xl overflow-hidden p-8 md:p-12">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="font-heading text-[10px] uppercase font-extrabold tracking-[0.4em] text-taskita-earth/40 border-b border-taskita-earth/10">
                            <th class="py-6 pr-6">Transaction Node</th>
                            <th class="py-6 pr-6">Client Identity</th>
                            <th class="py-6 pr-6">Net Investment</th>
                            <th class="py-6 pr-6 text-center">Protocol Status</th>
                            <th class="py-6 text-right">Management</th>
                        </tr>
                    </thead>
                    <tbody class="font-sans">
                        <?php if(count($orders) > 0): ?>
                            <?php foreach($orders as $o): ?>
                            <tr class="order-row group">
                                <td class="py-10 pr-6 align-top">
                                    <div class="flex flex-col gap-1">
                                        <span class="font-heading text-lg uppercase font-bold tracking-tight text-blue-600">#<?= e($o['order_id']) ?></span>
                                        <span class="font-serif italic text-xs text-taskita-earth/40">
                                            <?= date('d M Y', strtotime($o['created_at'])) ?> // <?= date('H:i', strtotime($o['created_at'])) ?> WIB
                                        </span>
                                    </div>
                                </td>

                                <td class="py-10 pr-6 align-top">
                                    <div class="flex flex-col gap-1">
                                        <span class="font-heading text-sm uppercase font-bold"><?= e(can_view_unmasked() ? $o['fullname'] : mask_name($o['fullname'])) ?></span>
                                        <span class="font-serif italic text-xs text-taskita-earth/40"><?= e(can_view_unmasked() ? $o['email'] : mask_email($o['email'])) ?></span>
                                    </div>
                                </td>

                                <td class="py-10 pr-6 align-top">
                                    <span class="font-heading font-bold text-base tracking-tighter">
                                        <?= format_rupiah($o['total_amount']) ?>
                                    </span>
                                </td>

                                <td class="py-10 pr-6 text-center align-top">
                                    <span class="<?= get_status_badge($o['status']) ?> px-4 py-1.5 text-[9px] font-heading font-extrabold uppercase tracking-widest inline-block">
                                        <?= $o['status'] ?>
                                    </span>
                                    <?php if($o['status'] == 'pending'): ?>
                                        <div class="text-[8px] font-heading font-bold uppercase tracking-widest text-red-400 mt-2">Waiting Gateway</div>
                                    <?php endif; ?>
                                </td>

                                <td class="py-10 text-right align-middle">
                                    <div class="flex flex-col gap-4 items-end">
                                        <div x-data="{ open: false }" class="relative inline-block">
                                            <?php if (has_permission('order_manage')): ?>
                                            <button @click="open = !open" class="group flex items-center gap-3 font-heading text-[10px] uppercase font-bold tracking-[0.2em] text-taskita-earth/60 hover:text-taskita-earth transition-colors">
                                                Update Flow
                                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="transition-transform" :class="open ? 'rotate-180' : ''"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>

                                            <div x-show="open" @click.away="open = false" 
                                                 x-transition:enter="transition ease-out duration-300"
                                                 x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                 class="absolute right-0 mt-4 w-52 bg-white border border-taskita-earth/5 shadow-2xl z-50 p-4 text-left" style="display: none;">
                                                
                                                <form method="POST" class="space-y-2">
                                                    <input type="hidden" name="update_status" value="1">
                                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                    
                                                    <p class="text-[8px] font-heading font-extrabold text-taskita-earth/20 mb-4 uppercase tracking-[0.3em]">Protocol Adjustment:</p>

                                                    <?php if($o['status'] == 'paid'): ?>
                                                        <button type="submit" name="status" value="shipped" class="w-full text-left p-3 hover:bg-taskita-neon/10 font-heading text-[9px] uppercase font-bold tracking-widest text-taskita-clay">
                                                            Initiate Transit (Shipped)
                                                        </button>
                                                    <?php endif; ?>

                                                    <?php if($o['status'] == 'shipped'): ?>
                                                        <div class="text-[9px] font-heading font-bold text-taskita-neon px-3 py-1">Delivery Successful</div>
                                                    <?php endif; ?>

                                                    <?php if($o['status'] == 'pending'): ?>
                                                        <button type="submit" name="status" value="paid" class="w-full text-left p-3 hover:bg-taskita-soft font-heading text-[9px] uppercase font-bold tracking-widest">
                                                            Manual Validation (Paid)
                                                        </button>
                                                        <button type="submit" name="status" value="cancelled" class="w-full text-left p-3 hover:bg-red-50 font-heading text-[9px] uppercase font-bold tracking-widest text-red-400">
                                                            Revoke Registry
                                                        </button>
                                                    <?php endif; ?>

                                                    <?php if($o['status'] != 'pending' && $o['status'] != 'cancelled'): ?>
                                                        <div class="border-t border-taskita-earth/5 my-2"></div>
                                                        <button type="submit" name="status" value="cancelled" class="w-full text-left p-3 text-red-300 hover:text-red-500 font-heading text-[9px] uppercase font-bold tracking-widest">
                                                            Abuse Protocol: Revoke
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            </div>
                                            <?php endif; ?>
                                        </div>

                                        <button onclick="window.print()" class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] opacity-20 hover:opacity-100 transition-opacity border-b border-taskita-earth/10">
                                            Print Invoice
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="py-24 text-center font-serif italic text-2xl text-taskita-earth/20">
                                    The registry is currently empty. No activity detected.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <footer class="mt-20 pt-10 border-t border-taskita-earth/5 flex flex-col md:flex-row justify-between items-center gap-4 opacity-30">
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">&copy; Taskita Registry Protocol — 2026</p>
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">Wahyu Firmansyah / Personnel Deck</p>
        </footer>
    </div>

    <?php if (function_exists('show_flash')) show_flash(); ?>

</body>
</html>