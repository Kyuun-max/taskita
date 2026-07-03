<?php
session_start();
require_once '../../config/database.php';
require_once '../../src/helpers.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    set_flash("Eits! Area terlarang. Hanya Super Admin yang boleh masuk.", "error");
    redirect('admin/dashboard.php');
}

// --- FILTER ---
$action_filter = $_GET['action'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_filter   = $_GET['date'] ?? '';

$where = [];
$params = [];
if ($action_filter !== '') { $where[] = "a.action = ?"; $params[] = $action_filter; }
if ($status_filter !== '') { $where[] = "a.status = ?"; $params[] = $status_filter; }
if ($date_filter !== '')   { $where[] = "DATE(a.created_at) = ?"; $params[] = $date_filter; }
$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

$stmt = $pdo->prepare("
    SELECT a.*, u.fullname AS user_name, u.email AS user_email
    FROM audit_logs a
    LEFT JOIN users u ON u.id = a.user_id
    $whereSql
    ORDER BY a.created_at DESC
    LIMIT 200
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// --- STATS RINGKAS (mini monitoring) ---
$stat_today   = $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$stat_failed  = $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE status = 'failed' AND DATE(created_at) = CURDATE()")->fetchColumn();
$stat_logins  = $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action = 'LOGIN_SUCCESS' AND DATE(created_at) = CURDATE()")->fetchColumn();

// --- DATA UNTUK CHART (7 hari terakhir) ---
$chart = $pdo->query("
    SELECT DATE(created_at) AS tgl, COUNT(*) AS total,
           SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) AS gagal
    FROM audit_logs
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY tgl ASC
")->fetchAll();
$chart_labels = json_encode(array_column($chart, 'tgl'));
$chart_total  = json_encode(array_column($chart, 'total'));
$chart_gagal  = json_encode(array_column($chart, 'gagal'));

$distinct_actions = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log — Monitoring Deck</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    </style>
</head>
<body class="font-sans text-taskita-earth min-h-screen selection:bg-taskita-neon">

    <div class="max-w-7xl mx-auto px-6 py-20">

        <header class="mb-16">
            <div class="inline-block px-3 py-1 border border-taskita-clay/30 rounded-full mb-4">
                <span class="font-heading text-[9px] uppercase tracking-[0.4em] text-taskita-clay">System Monitoring</span>
            </div>
            <h1 class="font-heading text-5xl md:text-7xl uppercase tracking-tighter leading-none">Audit <span class="font-serif italic lowercase tracking-normal text-taskita-clay text-4xl md:text-6xl">Log.</span></h1>
        </header>

        <!-- STAT CARDS -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <div class="bg-white border border-taskita-earth/5 p-6 shadow-xl">
                <p class="font-heading text-[10px] uppercase tracking-[0.3em] text-taskita-earth/40 mb-2">Total Aktivitas Hari Ini</p>
                <p class="font-heading text-4xl"><?= (int)$stat_today ?></p>
            </div>
            <div class="bg-white border border-taskita-earth/5 p-6 shadow-xl">
                <p class="font-heading text-[10px] uppercase tracking-[0.3em] text-taskita-earth/40 mb-2">Login Sukses Hari Ini</p>
                <p class="font-heading text-4xl text-taskita-clay"><?= (int)$stat_logins ?></p>
            </div>
            <div class="bg-white border border-taskita-earth/5 p-6 shadow-xl">
                <p class="font-heading text-[10px] uppercase tracking-[0.3em] text-taskita-earth/40 mb-2">Aktivitas Gagal Hari Ini</p>
                <p class="font-heading text-4xl text-red-500"><?= (int)$stat_failed ?></p>
            </div>
        </div>

        <!-- CHART -->
        <div class="bg-white border border-taskita-earth/5 p-8 shadow-xl mb-12">
            <h2 class="font-heading text-sm uppercase tracking-[0.3em] text-taskita-earth/40 mb-6">Aktivitas 7 Hari Terakhir</h2>
            <canvas id="auditChart" height="80"></canvas>
        </div>
        <script>
            new Chart(document.getElementById('auditChart'), {
                type: 'line',
                data: {
                    labels: <?= $chart_labels ?>,
                    datasets: [
                        { label: 'Total Aktivitas', data: <?= $chart_total ?>, borderColor: '#2C2C2A', backgroundColor: 'rgba(44,44,42,0.05)', tension: 0.3 },
                        { label: 'Gagal', data: <?= $chart_gagal ?>, borderColor: '#ef4444', backgroundColor: 'rgba(239,68,68,0.05)', tension: 0.3 }
                    ]
                },
                options: {
                    plugins: { legend: { labels: { font: { family: 'Inter' } } } },
                    scales: { x: { grid: { display: false } }, y: { grid: { color: '#2C2C2A0D' } } }
                }
            });
        </script>

        <!-- FILTER -->
        <form method="GET" class="flex flex-wrap gap-3 mb-8 bg-white border border-taskita-earth/5 p-6 shadow-xl">
            <select name="action" class="bg-taskita-soft border border-taskita-earth/10 px-4 py-2 font-sans text-sm">
                <option value="">Semua Action</option>
                <?php foreach ($distinct_actions as $act): ?>
                    <option value="<?= e($act) ?>" <?= $action_filter === $act ? 'selected' : '' ?>><?= e($act) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="bg-taskita-soft border border-taskita-earth/10 px-4 py-2 font-sans text-sm">
                <option value="">Semua Status</option>
                <option value="success" <?= $status_filter === 'success' ? 'selected' : '' ?>>Success</option>
                <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Failed</option>
            </select>
            <input type="date" name="date" value="<?= e($date_filter) ?>" class="bg-taskita-soft border border-taskita-earth/10 px-4 py-2 font-sans text-sm">
            <button class="btn-taskita bg-taskita-earth text-white font-heading text-[11px] uppercase font-bold px-6 py-2 tracking-[0.3em] hover:bg-black hover:text-taskita-neon">
                Filter
            </button>
        </form>

        <!-- TABLE -->
        <div class="overflow-x-auto bg-white border border-taskita-earth/5 shadow-xl">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-taskita-earth/10 font-heading text-[10px] uppercase tracking-widest text-taskita-earth/40">
                        <th class="p-4">Waktu</th>
                        <th class="p-4">User</th>
                        <th class="p-4">Action</th>
                        <th class="p-4">Deskripsi</th>
                        <th class="p-4">IP</th>
                        <th class="p-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr class="border-b border-taskita-earth/5">
                        <td class="p-4 font-serif italic text-xs"><?= e($log['created_at']) ?></td>
                        <td class="p-4 text-xs">
                            <?= e(can_view_unmasked() ? ($log['user_name'] ?? 'Guest/Unknown') : mask_name($log['user_name'] ?? 'Guest/Unknown')) ?>
                        </td>
                        <td class="p-4 uppercase font-bold text-xs"><?= e($log['action']) ?></td>
                        <td class="p-4 text-xs text-taskita-earth/60"><?= e($log['description']) ?></td>
                        <td class="p-4 text-xs font-mono">
                            <?= e(can_view_unmasked() ? $log['ip_address'] : mask_ip($log['ip_address'])) ?>
                        </td>
                        <td class="p-4">
                            <span class="px-2 py-1 text-[10px] uppercase font-bold tracking-widest <?= $log['status']==='success' ? 'bg-taskita-neon/20 text-taskita-earth' : 'bg-red-100 text-red-500' ?>">
                                <?= e($log['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($logs)): ?>
                    <tr><td colspan="6" class="p-8 text-center text-taskita-earth/30 font-serif italic">Tidak ada log yang cocok dengan filter.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-16 text-center">
            <a href="dashboard.php" class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 hover:text-taskita-earth">
                ← Kembali ke Management Deck
            </a>
        </div>

    </div>
</body>
</html>