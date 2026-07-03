<?php
// --- 1. LOGIC PHP: AMBIL SETTINGS (TIDAK BERUBAH) ---
if (isset($pdo)) {
    if (!isset($settings)) {
        try {
            $stmt = $pdo->query("SELECT * FROM settings");
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $settings = [];
        }
    }
    $raw_wa = $settings['contact_wa'] ?? '';
    $wa_clean = '';
    if ($raw_wa) {
        $wa_clean = preg_replace('/[^0-9]/', '', $raw_wa);
        if (substr($wa_clean, 0, 1) == '0') { $wa_clean = '62' . substr($wa_clean, 1); }
    }
    $site_name = $settings['site_name'] ?? 'TASKITA';
    $logo_name = $settings['site_logo'] ?? 'default-logo.png';
} else {
    $wa_clean = ''; $site_name = 'TASKITA'; $logo_name = 'default-logo.png';
}

if (!function_exists('base_url')) {
    function base_url($path = '') { return 'http://localhost/taskita/public/' . $path; }
}
$logo_url = base_url('uploads/' . $logo_name);
?>

<div class="h-32"></div>

<?php if (isset($total_pages, $page, $category, $search) && $total_pages > 1): ?>
    <div class="container mx-auto px-6 py-12 flex justify-center items-center gap-4">
        <?php if ($page > 1): ?>
            <a href="index.php?p=<?= $page - 1 ?>&c=<?= urlencode($category) ?>&s=<?= urlencode($search) ?>" 
               class="font-heading text-[10px] uppercase tracking-[0.3em] font-bold py-3 px-6 border border-taskita-earth/10 hover:bg-taskita-neon hover:text-black transition-all duration-500">
               Prev
            </a>
        <?php endif; ?>

        <div class="flex gap-3">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="index.php?p=<?= $i ?>&c=<?= urlencode($category) ?>&s=<?= urlencode($search) ?>" 
                   class="<?= $i == $page ? 'bg-taskita-earth text-white' : 'bg-transparent text-taskita-earth border border-taskita-earth/10' ?> w-10 h-10 flex items-center justify-center font-heading text-xs font-bold transition-all duration-300 hover:bg-taskita-neon hover:text-black">
                   <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>

        <?php if ($page < $total_pages): ?>
            <a href="index.php?p=<?= $page + 1 ?>&c=<?= urlencode($category) ?>&s=<?= urlencode($search) ?>" 
               class="font-heading text-[10px] uppercase tracking-[0.3em] font-bold py-3 px-6 border border-taskita-earth/10 hover:bg-taskita-neon hover:text-black transition-all duration-500">
               Next
            </a>
        <?php endif; ?>
    </div> 
<?php endif; ?>

<footer class="bg-taskita-soft text-taskita-earth border-t border-taskita-earth/5 relative overflow-hidden mt-auto">
    <div class="absolute inset-0 opacity-[0.03] pointer-events-none bg-[url('https://www.transparenttextures.com/patterns/natural-paper.png')]"></div>

    <div class="container mx-auto px-8 py-24 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-20">
            
            <div class="lg:col-span-2 flex flex-col items-start">
                <div class="mb-8 relative">
                    <div class="absolute -inset-2 bg-taskita-neon opacity-20 blur-xl kinetic-border"></div>
                    <img src="<?= $logo_url ?>" alt="Taskita Logo" class="h-24 w-24 relative z-10 rounded-full border-2 border-white object-cover shadow-2xl grayscale hover:grayscale-0 transition-all duration-700">
                </div>
                <h2 class="font-heading text-6xl tracking-tighter leading-none uppercase mb-6">
                    <?= htmlspecialchars($site_name) ?>
                </h2>
                <p class="font-serif italic text-lg text-taskita-clay max-w-sm leading-relaxed">
                    Setiap jahitan menceritakan perjalanan. Temukan koleksi tas yang melengkapi identitas dan langkahmu.
                </p>
            </div>

            <div class="flex flex-col">
                <h3 class="font-heading text-[11px] uppercase tracking-[0.4em] font-extrabold text-taskita-earth/40 mb-10">
                    Curated Navigation
                </h3>
                <ul class="space-y-4 font-heading text-xs uppercase font-bold tracking-widest">
                    <li><a href="<?= base_url('index.php') ?>" class="hover:text-taskita-clay transition-colors duration-300 block">Home Archives</a></li>
                    <li><a href="<?= base_url('cart.php') ?>" class="hover:text-taskita-clay transition-colors duration-300 block">The Vault</a></li>
                    <li><a href="<?= base_url('history.php') ?>" class="hover:text-taskita-clay transition-colors duration-300 block">Order History</a></li>
                    <?php if($wa_clean): ?>
                        <li class="pt-4">
                            <a href="https://wa.me/<?= $wa_clean ?>" target="_blank" class="inline-block py-2 px-4 bg-taskita-neon text-black text-[10px]">
                                CONNECT WITH CURATOR
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="flex flex-col items-start lg:items-end lg:text-right">
                <h3 class="font-heading text-[11px] uppercase tracking-[0.4em] font-extrabold text-taskita-earth/40 mb-10">
                    Social Archives
                </h3>
                <div class="flex gap-6 mb-12">
                    <a href="#" class="font-serif italic text-2xl hover:text-taskita-clay transition-all duration-500">Fb.</a>
                    <a href="#" class="font-serif italic text-2xl hover:text-taskita-clay transition-all duration-500">Ig.</a>
                    <a href="#" class="font-serif italic text-2xl hover:text-taskita-clay transition-all duration-500">Tw.</a>
                </div>
                
                <div class="border-t border-taskita-earth/10 pt-8 w-full lg:w-auto">
                    <p class="uppercase text-[9px] font-bold tracking-[0.3em] mb-3 text-taskita-earth/50">Designer & Architect:</p>
                    <p class="font-heading text-2xl uppercase tracking-tighter leading-none">Aulia Rahma</p>
                </div>
            </div>

        </div>
    </div>

    <div class="bg-taskita-earth text-white py-8 border-t border-white/5">
        <div class="container mx-auto px-8 flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="font-sans text-[10px] uppercase tracking-[0.5em] opacity-40">
                &copy; <?= date('Y') ?> <?= htmlspecialchars($site_name) ?> — Integrity in Every Thread.
            </p>
            <div class="flex gap-8 text-[9px] uppercase tracking-widest font-bold opacity-60">
                <a href="#" class="hover:text-taskita-neon transition-colors">Privacy</a>
                <a href="#" class="hover:text-taskita-neon transition-colors">Terms</a>
            </div>
        </div>
    </div>
</footer>

<?php if (function_exists('show_flash')) show_flash(); ?>

</body>
</html>