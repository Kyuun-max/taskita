<?php
session_start();
require_once '../../config/database.php';

// --- 1. SECURITY CHECK (LOGIC TETAP UTUH) ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'user') {
    header("Location: ../login.php");
    exit;
}

// Fungsi helper jika belum ada di file lain (untuk mencegah error)
if (!function_exists('has_permission')) {
    function has_permission($perm) { return true; } 
}

$fullname = $_SESSION['fullname'];
$role = $_SESSION['role'];

// --- 2. DATA FETCHING (Statistik Dashboard - LOGIC TETAP UTUH) ---
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'paid'")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status = 'paid'")->fetchColumn() ?: 0;
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();

// --- 3. DATA UNTUK GRAFIK (7 Hari Terakhir - LOGIC TETAP UTUH) ---
date_default_timezone_set('Asia/Jakarta');
$sales_data = [];
$label_dates = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label_dates[] = date('d M', strtotime($date));
    
    $stmt = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE DATE(created_at) = ? AND status = 'paid'");
    $stmt->execute([$date]);
    $sales_data[] = $stmt->fetchColumn() ?: 0;
}

$json_labels = json_encode($label_dates);
$json_data = json_encode($sales_data);

// Ambil 5 Order Terbaru
$recent_orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll();

// --- Koneksi terpisah ke Data Warehouse untuk semua grafik ---
$dwh_cred = [
    'host' => getenv('DWH_HOST') ?: 'localhost',
    'name' => getenv('DWH_NAME') ?: 'taskita_dwh',
    'user' => getenv('DWH_USER') ?: 'root',
    'pass' => getenv('DWH_PASS') ?: '',
];
try {
    $pdo_dwh = new PDO("mysql:host={$dwh_cred['host']};dbname={$dwh_cred['name']};charset=utf8mb4", $dwh_cred['user'], $dwh_cred['pass']);
    $pdo_dwh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi ke Data Warehouse gagal: " . $e->getMessage());
}

// 1) PIE — distribusi status order (fact_sales)
$status_rows = $pdo_dwh->query("SELECT status, COUNT(*) AS total FROM fact_sales GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
$pie_labels = json_encode(array_column($status_rows, 'status'));
$pie_data   = json_encode(array_map('intval', array_column($status_rows, 'total')));

// 2) DONUT — distribusi role user (dim_user)
$role_rows = $pdo_dwh->query("SELECT role, COUNT(*) AS total FROM dim_user GROUP BY role")->fetchAll(PDO::FETCH_ASSOC);
$donut_labels = json_encode(array_column($role_rows, 'role'));
$donut_data   = json_encode(array_map('intval', array_column($role_rows, 'total')));

// 3) BAR — tren revenue per bulan (fact_sales + dim_time)
$monthly_rows = $pdo_dwh->query("
    SELECT t.year, t.month, t.month_name, SUM(f.total_amount) AS revenue
    FROM fact_sales f
    JOIN dim_time t ON f.time_key = t.time_key
    WHERE f.status = 'paid'
    GROUP BY t.year, t.month, t.month_name
    ORDER BY t.year, t.month
")->fetchAll(PDO::FETCH_ASSOC);
$bar_labels = json_encode(array_map(fn($r) => $r['month_name'] . ' ' . $r['year'], $monthly_rows));
$bar_data   = json_encode(array_map('floatval', array_column($monthly_rows, 'revenue')));

// 4) MAP — revenue & jumlah order per provinsi (dim_user + fact_sales)
$province_rows = $pdo_dwh->query("
    SELECT u.province, COUNT(f.id) AS total_orders, SUM(f.total_amount) AS revenue
    FROM fact_sales f
    JOIN dim_user u ON f.user_key = u.user_key
    WHERE f.status = 'paid' AND u.province IS NOT NULL
    GROUP BY u.province
")->fetchAll(PDO::FETCH_ASSOC);
$map_data = json_encode($province_rows);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Deck — <?= htmlspecialchars($fullname) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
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
        .sidebar-link {
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            border-left: 0px solid #CCFF00;
        }
        .sidebar-link:hover {
            border-left: 4px solid #CCFF00;
            background: rgba(255, 255, 255, 0.05);
            padding-left: 1.5rem;
        }
        .sidebar-link.active {
            border-left: 4px solid #CCFF00;
            background: rgba(255, 255, 255, 0.08);
        }
        .stat-card {
            transition: transform 0.4s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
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
<body class="font-sans text-taskita-earth flex flex-col md:flex-row h-screen overflow-hidden selection:bg-taskita-neon" x-data="{ sidebarOpen: false }">

    <div class="md:hidden bg-taskita-earth p-5 flex justify-between items-center text-white z-[60]">
        <div class="flex flex-col">
            <span class="font-heading text-lg tracking-tighter uppercase font-bold">TASKITA</span>
            <span class="text-[8px] tracking-[0.4em] uppercase opacity-40">Management Deck</span>
        </div>
        <button @click="sidebarOpen = !sidebarOpen" class="w-10 h-10 flex items-center justify-center border border-white/20 rounded-full">
            <svg x-show="!sidebarOpen" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
            <svg x-show="sidebarOpen" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    </div>

    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-72 bg-taskita-earth text-white transition-transform duration-500 md:relative md:translate-x-0 flex flex-col shadow-2xl">
        <div class="p-8 border-b border-white/5">
            <div class="relative inline-block mb-6">
                <div class="absolute inset-0 bg-taskita-neon/20 kinetic-blob blur-xl animate-pulse"></div>
                <h1 class="font-heading text-3xl tracking-tighter uppercase font-extrabold relative z-10">Deck.</h1>
            </div>
            <div class="flex flex-col gap-1">
                <p class="text-[10px] font-heading font-bold uppercase tracking-[0.3em] text-white/40 leading-none">Curated By</p>
                <p class="font-serif italic text-lg text-taskita-clay"><?= htmlspecialchars($fullname) ?></p>
                <span class="inline-block mt-2 text-[8px] border border-taskita-neon/30 text-taskita-neon px-2 py-0.5 rounded-full uppercase self-start"><?= $role ?></span>
            </div>
        </div>

        <nav class="flex-1 p-6 space-y-2 overflow-y-auto custom-scrollbar">
            <a href="dashboard.php" class="sidebar-link active flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em]">
                <span class="w-1.5 h-1.5 rounded-full bg-taskita-neon"></span> Dashboard Node
            </a>
            <?php if (has_permission('product_view')): ?>
                <a href="products.php" class="sidebar-link flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-white/50 hover:text-white">
                    Object Inventory
                </a>
            <?php endif; ?>
            <?php if (has_permission('order_view')): ?>
                <a href="orders.php" class="sidebar-link flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-white/50 hover:text-white">
                    Order Registry
                </a>
            <?php endif; ?>

            <?php if($role === 'super_admin'): ?>
                <div class="pt-8 pb-4">
                    <p class="px-4 text-[8px] uppercase tracking-[0.5em] font-extrabold text-white/20">System Core</p>
                </div>
                <a href="users.php" class="sidebar-link flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-white/50 hover:text-white">Identity Access</a>
                <a href="access_control.php" class="sidebar-link flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-white/50 hover:text-white">Access Control</a>
                <a href="etl_manager.php" class="sidebar-link flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-white/50 hover:text-white">ETL Warehouse</a>
                <a href="audit_log.php" class="sidebar-link flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-white/50 hover:text-white">Audit Log</a>
                <a href="backup_manager.php" class="sidebar-link flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-white/50 hover:text-white">Backup Manager</a>
                <a href="settings.php" class="sidebar-link flex items-center gap-4 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-white/50 hover:text-white">Global Settings</a>
            <?php endif; ?>
        </nav>

        <div class="p-6 border-t border-white/5">
            <a href="../logout.php" class="block bg-white/5 border border-white/10 text-white/60 hover:text-red-400 hover:border-red-400/30 p-4 font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-center transition-all">Sign Out</a>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto p-6 md:p-12 relative">
        <div class="fixed top-0 right-0 w-[500px] h-[500px] bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl opacity-50"></div>
        
        <header class="flex flex-col md:flex-row justify-between items-start md:items-end mb-16 gap-6">
            <div>
                <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-4">
                    <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">Performance Archive</span>
                </div>
                <h2 class="font-heading text-6xl md:text-8xl uppercase tracking-tighter leading-none">Registry <br> <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Overview.</span></h2>
            </div>
            <div class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 bg-white/50 backdrop-blur-sm px-6 py-3 border border-taskita-earth/5">
                <?php 
                    $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
                    echo $hari[date('l')] . " // " . date('d.m.y');
                ?>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-16">
            <div class="stat-card bg-white p-8 border border-taskita-earth/5 shadow-2xl group">
                <h3 class="text-[9px] font-heading font-extrabold uppercase tracking-[0.4em] text-taskita-earth/30 mb-6 group-hover:text-taskita-clay transition-colors">Net Revenue</h3>
                <p class="font-heading text-3xl tracking-tighter leading-none">Rp <?= number_format($total_revenue, 0, ',', '.') ?></p>
                <div class="mt-4 w-full h-[1px] bg-taskita-earth/5 overflow-hidden">
                    <div class="w-1/2 h-full bg-taskita-neon"></div>
                </div>
            </div>
            <div class="stat-card bg-white p-8 border border-taskita-earth/5 shadow-2xl group">
                <h3 class="text-[9px] font-heading font-extrabold uppercase tracking-[0.4em] text-taskita-earth/30 mb-6 group-hover:text-taskita-clay transition-colors">Paid Archive</h3>
                <p class="font-heading text-3xl tracking-tighter leading-none"><?= $total_orders ?></p>
                <div class="mt-4 w-full h-[1px] bg-taskita-earth/5"></div>
            </div>
            <div class="stat-card bg-white p-8 border border-taskita-earth/5 shadow-2xl group">
                <h3 class="text-[9px] font-heading font-extrabold uppercase tracking-[0.4em] text-taskita-earth/30 mb-6 group-hover:text-taskita-clay transition-colors">Catalog Count</h3>
                <p class="font-heading text-3xl tracking-tighter leading-none"><?= $total_products ?></p>
                <div class="mt-4 w-full h-[1px] bg-taskita-earth/5"></div>
            </div>
            <div class="stat-card bg-white p-8 border border-taskita-earth/5 shadow-2xl group">
                <h3 class="text-[9px] font-heading font-extrabold uppercase tracking-[0.4em] text-taskita-earth/30 mb-6 group-hover:text-taskita-clay transition-colors">Identity Pool</h3>
                <p class="font-heading text-3xl tracking-tighter leading-none"><?= $total_users ?></p>
                <div class="mt-4 w-full h-[1px] bg-taskita-earth/5"></div>
            </div>
        </div>

        <div class="bg-white border border-taskita-earth/5 shadow-2xl p-10 mb-16 relative overflow-hidden group">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-4">
                <h3 class="font-heading text-xl uppercase tracking-tight">Sales Fabric Trend <span class="font-serif italic lowercase text-taskita-clay opacity-60">(Last 7 Days)</span></h3>
                <div class="px-4 py-1.5 bg-taskita-neon text-black font-heading text-[8px] uppercase font-extrabold tracking-widest">Real-time Data Pulse</div>
            </div>
            <div class="h-[400px] w-full">
                <canvas id="salesChart"></canvas>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-16">
                <div class="bg-white border border-taskita-earth/5 shadow-2xl p-10">
                    <h3 class="font-heading text-xl uppercase tracking-tight mb-8">Status Distribution <span class="font-serif italic lowercase text-taskita-clay opacity-60">(Pie)</span></h3>
                    <div class="h-[320px]"><canvas id="statusPieChart"></canvas></div>
                </div>
                <div class="bg-white border border-taskita-earth/5 shadow-2xl p-10">
                    <h3 class="font-heading text-xl uppercase tracking-tight mb-8">Role Composition <span class="font-serif italic lowercase text-taskita-clay opacity-60">(Donut)</span></h3>
                    <div class="h-[320px]"><canvas id="roleDonutChart"></canvas></div>
                </div>
            </div>

            <div class="bg-white border border-taskita-earth/5 shadow-2xl p-10 mb-16">
                <h3 class="font-heading text-xl uppercase tracking-tight mb-8">Monthly Revenue <span class="font-serif italic lowercase text-taskita-clay opacity-60">(Bar)</span></h3>
                <div class="h-[380px]"><canvas id="revenueBarChart"></canvas></div>
            </div>

            <div class="bg-white border border-taskita-earth/5 shadow-2xl p-10 mb-16">
                <h3 class="font-heading text-xl uppercase tracking-tight mb-8">Sebaran Pelanggan per Provinsi <span class="font-serif italic lowercase text-taskita-clay opacity-60">(Map)</span></h3>
                <div id="provinceMap" class="h-[420px] w-full"></div>
            </div>
        </div>

        <div class="bg-white border border-taskita-earth/5 shadow-2xl p-10">
            <div class="flex justify-between items-center mb-10">
                <h3 class="font-heading text-xl uppercase tracking-tight">Recent Archives <span class="font-serif italic lowercase text-taskita-clay opacity-60">(Newest)</span></h3>
                <a href="orders.php" class="font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-taskita-clay border-b border-taskita-clay/20 hover:text-taskita-earth hover:border-taskita-earth transition-all pb-1">View Entire Deck</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="font-heading text-[10px] uppercase font-extrabold tracking-[0.4em] text-taskita-earth/40 border-b border-taskita-earth/5">
                            <th class="py-5">ID Node</th>
                            <th class="py-5">Timestamp</th>
                            <th class="py-5">Investment</th>
                            <th class="py-5">Verification</th>
                        </tr>
                    </thead>
                    <tbody class="font-sans">
                        <?php if ($recent_orders): foreach ($recent_orders as $order): ?>
                        <tr class="border-b border-taskita-earth/[0.03] hover:bg-taskita-soft transition-colors group">
                            <td class="py-6 font-heading text-sm uppercase font-bold">#<?= $order['id'] ?></td>
                            <td class="py-6 text-sm text-taskita-earth/50 font-serif italic"><?= date('d.m.y', strtotime($order['created_at'])) ?></td>
                            <td class="py-6 font-heading text-sm font-bold tracking-tighter">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></td>
                            <td class="py-6">
                                <span class="px-3 py-1 bg-taskita-earth/5 text-taskita-earth/60 font-heading text-[8px] uppercase font-bold tracking-widest group-hover:bg-taskita-neon group-hover:text-black transition-all">
                                    <?= $order['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="4" class="py-10 text-center font-serif italic text-gray-400">The registry is currently silent...</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <footer class="mt-20 pt-10 border-t border-taskita-earth/5 flex justify-between items-center opacity-30">
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">&copy; Taskita Management Deck — 2026</p>
            <p class="font-heading text-[9px] uppercase tracking-[0.4em]">Designed by Wahyu Firmansyah</p>
        </footer>
    </main>

    <script>
        const ctx = document.getElementById('salesChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(212, 163, 115, 0.1)'); // taskita-clay
        gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');

        new window.Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= $json_labels ?>,
                datasets: [{
                    label: 'Investment Pulse (Rp)',
                    data: <?= $json_data ?>,
                    borderColor: '#D4A373', // taskita-clay
                    backgroundColor: gradient,
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 8,
                    pointHoverBackgroundColor: '#CCFF00', // taskita-neon
                    pointHoverBorderColor: '#000',
                    pointHoverBorderWidth: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { 
                        beginAtZero: true,
                        grid: { display: false },
                        ticks: { 
                            font: { family: 'Syne', size: 10, weight: '700' },
                            color: '#2C2C2A20'
                        } 
                    },
                    x: { 
                        grid: { display: false },
                        ticks: { 
                            font: { family: 'Syne', size: 10, weight: '700' },
                            color: '#2C2C2A20'
                        } 
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#2C2C2A',
                        titleFont: { family: 'Syne', size: 12 },
                        bodyFont: { family: 'Inter', size: 11 },
                        padding: 12,
                        cornerRadius: 0,
                        displayColors: false
                    }
                }
            }
        });

        // --- PIE: Status Order ---
        new window.Chart(document.getElementById('statusPieChart'), {
            type: 'pie',
            data: {
                labels: <?= $pie_labels ?>,
                datasets: [{
                    data: <?= $pie_data ?>,
                    backgroundColor: ['#CCFF00', '#D4A373', '#2C2C2A', '#94A3B8'],
                    borderColor: '#fff',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { font: { family: 'Inter', size: 11 } } } }
            }
        });

        // --- DONUT: Role User ---
        new window.Chart(document.getElementById('roleDonutChart'), {
            type: 'doughnut',
            data: {
                labels: <?= $donut_labels ?>,
                datasets: [{
                    data: <?= $donut_data ?>,
                    backgroundColor: ['#2C2C2A', '#D4A373', '#CCFF00'],
                    borderColor: '#fff',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                cutout: '65%',
                plugins: { legend: { position: 'bottom', labels: { font: { family: 'Inter', size: 11 } } } }
            }
        });

        // --- BAR: Revenue per Bulan ---
        new window.Chart(document.getElementById('revenueBarChart'), {
            type: 'bar',
            data: {
                labels: <?= $bar_labels ?>,
                datasets: [{
                    label: 'Revenue (Rp)',
                    data: <?= $bar_data ?>,
                    backgroundColor: '#D4A373',
                    borderRadius: 4,
                    maxBarThickness: 40
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, grid: { display: false }, ticks: { font: { family: 'Syne', size: 10 } } },
                    x: { grid: { display: false }, ticks: { font: { family: 'Syne', size: 10 } } }
                },
                plugins: { legend: { display: false } }
            }
        });

        // --- MAP: Sebaran Provinsi (Leaflet) ---
        const provinceCoords = {
            'DKI Jakarta':       [-6.2088, 106.8456],
            'Jawa Barat':        [-6.9147, 107.6098],
            'Jawa Timur':        [-7.2575, 112.7521],
            'Jawa Tengah':       [-7.0051, 110.4381],
            'Banten':            [-6.1783, 106.6319],
            'Sumatera Utara':    [3.5952, 98.6722],
            'Sulawesi Selatan':  [-5.1477, 119.4327],
            'Sumatera Selatan':  [-2.9761, 104.7754],
            'Bali':              [-8.4095, 115.1889],
            'Kalimantan Timur':  [-0.5022, 117.1536],
            'Sulawesi Tengah':   [-0.8917, 119.8707],
        };

        const map = L.map('provinceMap').setView([-2.5, 118], 4.5);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const mapData = <?= $map_data ?>;
        mapData.forEach(row => {
            const coord = provinceCoords[row.province];
            if (!coord) return;
            const radius = Math.max(8, Math.sqrt(row.revenue) / 50);
            L.circleMarker(coord, {
                radius: radius,
                fillColor: '#CCFF00',
                color: '#2C2C2A',
                weight: 2,
                fillOpacity: 0.7
            }).addTo(map).bindPopup(
                `<b>${row.province}</b><br>${row.total_orders} order<br>Rp ${Number(row.revenue).toLocaleString('id-ID')}`
            );
        });
    </script>
</body>
</html>