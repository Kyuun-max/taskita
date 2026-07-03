<?php
session_start();
require_once '../config/database.php';

// --- 1. SETTINGS GLOBAL (Logic tetap utuh) ---
if (!isset($settings)) {
    $stmt = $pdo->query("SELECT * FROM settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
$site_name = $settings['site_name'] ?? 'TASKITA';
$logo_url = "uploads/" . ($settings['site_logo'] ?? 'default-logo.png');

// --- 2. LOGIC KERANJANG BELANJA (Logic tetap utuh) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }

    $_SESSION['flash_msg'] = "The piece has been added to your vault.";
    header("Location: index.php");
    exit;
}

// --- 3. LOGIC PAGINATION & FILTER (Logic tetap utuh) ---
$limit = 12;
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $limit;
$search = $_GET['s'] ?? '';
$category = $_GET['c'] ?? '';

$countSql = "SELECT COUNT(*) FROM products WHERE 1=1";
$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($search) {
    $condition = " AND (title LIKE ? OR description LIKE ?)";
    $countSql .= $condition; $sql .= $condition;
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($category) {
    $condition = " AND category = ?";
    $countSql .= $condition; $sql .= $condition;
    $params[] = $category;
}

$total_stmt = $pdo->prepare($countSql);
$total_stmt->execute($params);
$total_products = $total_stmt->fetchColumn();
$total_pages = ceil($total_products / $limit);

$sql .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// --- 4. INCLUDE HEADER ---
include '../views/layouts/header.php'; 
?>

<style>
    .editorial-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 3rem;
    }
    
    .x-ray-mode::after {
        content: "INSIDE VIEW";
        position: absolute;
        inset: 0;
        background: rgba(204, 255, 0, 0.85); 
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 0.75rem;
        letter-spacing: 0.3em;
        opacity: 0;
        transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
        mix-blend-mode: multiply;
    }
    
    .gallery-item:hover .x-ray-mode::after {
        opacity: 1;
    }

    .organic-shape {
        border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
    }
</style>

<?php if(!$search && $page == 1): ?>
<section class="relative min-h-[70vh] flex items-center overflow-hidden py-20">
    <div class="container mx-auto px-6 grid grid-cols-1 md:grid-cols-2 gap-12 items-center relative z-10">
        
        <div class="order-2 md:order-1">
            <div class="inline-block px-4 py-1 border border-taskita-clay/30 rounded-full mb-6">
                <span class="font-heading text-[10px] uppercase tracking-[0.4em] text-taskita-clay">Season Archive 2026</span>
            </div>
            <h1 class="font-heading text-7xl md:text-9xl uppercase tracking-tighter leading-[0.85] mb-8">
                Carry <br> <span class="text-taskita-clay italic font-serif lowercase tracking-normal">your</span> Story.
            </h1>
            <p class="font-serif italic text-xl text-taskita-earth/60 max-w-md mb-10 leading-relaxed">
                Taskita menghadirkan koleksi yang melampaui fungsi. Perpaduan antara ketahanan material dan keanggunan bentuk.
            </p>
            <div class="flex items-center gap-8">
                <a href="#collection" class="group flex items-center gap-4">
                    <span class="w-12 h-12 flex items-center justify-center bg-taskita-earth text-white rounded-full group-hover:bg-taskita-neon group-hover:text-black transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7 10 5 5 5-5"/></svg>
                    </span>
                    <span class="font-heading text-xs uppercase font-bold tracking-widest">Explore Gallery</span>
                </a>
            </div>
        </div>

        <div class="order-1 md:order-2 relative flex justify-center">
            <div class="absolute inset-0 bg-taskita-earth opacity-10 blur-3xl organic-shape animate-pulse"></div>
            
            <div class="relative w-full max-w-[320px] aspect-square flex items-center justify-center">
                <div class="w-full h-full p-2 border border-taskita-earth/5 rounded-full relative overflow-hidden group">
                    <div class="absolute inset-0 bg-white rounded-full transition-transform duration-1000 group-hover:scale-110"></div>
                    
                    <img src="<?= $logo_url ?>" 
                         alt="Taskita Logo" 
                         class="relative z-10 w-full h-full object-cover rounded-full grayscale group-hover:grayscale-0 transition-all duration-700 shadow-inner">
                </div>
                
                <div class="absolute -bottom-4 bg-taskita-neon text-black font-heading text-[8px] uppercase font-bold px-4 py-2 tracking-[0.3em] shadow-xl z-20">
                    Authentic Registry
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<div id="collection" class="container mx-auto px-6 mt-20">
    <div class="flex flex-col md:flex-row md:items-end justify-between border-b border-taskita-earth/10 pb-8 gap-8">
        <div>
            <h2 class="font-heading text-[11px] uppercase tracking-[0.5em] font-extrabold text-taskita-earth/30 mb-4">Select Your Mood</h2>
            <div class="flex flex-wrap gap-x-10 gap-y-4">
                <?php 
                    // PERUBAHAN DISINI: Nama Label => Nilai di Database
                    $cats = [
                        'All Objects' => '', 
                        'Backpack' => 'Backpack', 
                        'Sling Bag' => 'Sling Bag', 
                        'Tote Bag' => 'Tote Bag'
                    ];
                    foreach($cats as $label => $val): 
                ?>
                    <a href="index.php?c=<?= urlencode($val) ?>" 
                       class="font-heading text-xs uppercase font-bold tracking-widest transition-all relative group <?= $category == $val ? 'text-taskita-earth' : 'text-taskita-earth/40 hover:text-taskita-earth' ?>">
                       <?= $label ?>
                       <span class="absolute -bottom-2 left-0 w-full h-0.5 bg-taskita-neon transition-transform duration-500 <?= $category == $val ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-50' ?>"></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="w-full md:w-auto">
             <form action="index.php" method="GET" class="relative group">
                <input type="text" name="s" value="<?= htmlspecialchars($search) ?>" placeholder="Search archives..." 
                    class="bg-transparent border-b border-taskita-earth/20 px-0 py-2 font-medium focus:outline-none focus:border-taskita-earth w-full md:w-64 transition-all placeholder:italic text-sm">
                <button class="absolute right-0 top-1/2 -translate-y-1/2 text-[10px] font-heading font-bold uppercase tracking-tighter hover:text-taskita-clay">Find</button>
             </form>
        </div>
    </div>
</div>

<div class="container mx-auto px-6 py-24">
    <?php if($search): ?>
        <div class="mb-16">
            <span class="font-serif italic text-gray-400">Search results for</span>
            <h2 class="font-heading text-4xl uppercase tracking-tighter mt-2">"<?= htmlspecialchars($search) ?>"</h2>
        </div>
    <?php endif; ?>

    <?php if(count($products) > 0): ?>
        <div class="editorial-grid">
            <?php foreach($products as $p): ?>
            <div class="gallery-item flex flex-col group">
                <div class="relative mb-6 overflow-hidden bg-taskita-soft">
                    <?php if($p['stock'] < 5 && $p['stock'] > 0): ?>
                        <div class="absolute top-4 left-4 z-30 flex items-center gap-2">
                            <span class="w-2 h-2 bg-red-500 rounded-full animate-ping"></span>
                            <span class="text-[9px] font-heading font-bold uppercase tracking-widest">Limited Stock (<?= $p['stock'] ?>)</span>
                        </div>
                    <?php elseif($p['stock'] == 0): ?>
                        <div class="absolute inset-0 bg-white/80 backdrop-blur-[2px] z-40 flex items-center justify-center p-6 text-center">
                            <span class="font-heading text-xs uppercase font-bold tracking-[0.3em] border-b-2 border-taskita-earth pb-1">Archive Empty</span>
                        </div>
                    <?php endif; ?>

                    <a href="product_detail.php?id=<?= $p['id'] ?>" class="relative block aspect-[4/5] x-ray-mode">
                        <?php if($p['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($p['image']) ?>" 
                                 class="w-full h-full object-cover transition-transform duration-[1.5s] cubic-bezier(0.23, 1, 0.32, 1) group-hover:scale-105">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-gray-200 font-heading text-[10px] text-gray-400 tracking-widest">IMAGE NOT FOUND</div>
                        <?php endif; ?>
                    </a>
                    
                    <form method="POST" class="absolute bottom-0 left-0 w-full translate-y-full group-hover:translate-y-0 transition-transform duration-500 z-30">
                        <input type="hidden" name="add_to_cart" value="1">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <button type="submit" <?= $p['stock'] == 0 ? 'disabled' : '' ?> 
                                class="w-full py-4 bg-taskita-earth text-white font-heading text-[10px] uppercase font-bold tracking-[0.3em] hover:bg-taskita-neon hover:text-black transition-colors">
                            <?= $p['stock'] > 0 ? 'Add to Vault' : 'Out of Stock' ?>
                        </button>
                    </form>
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex justify-between items-start">
                        <span class="text-[9px] font-heading font-bold uppercase tracking-[0.2em] text-taskita-clay"><?= $p['category'] ?></span>
                        <span class="font-sans text-sm font-light">Rp <?= number_format($p['price'], 0, ',', '.') ?></span>
                    </div>
                    <h3 class="font-heading text-lg uppercase tracking-tight leading-tight group-hover:text-taskita-clay transition-colors">
                        <a href="product_detail.php?id=<?= $p['id'] ?>"><?= htmlspecialchars($p['title']) ?></a>
                    </h3>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-40 border border-taskita-earth/10">
            <h2 class="font-serif italic text-3xl text-gray-300">The collection is currently quiet.</h2>
            <a href="index.php" class="inline-block mt-8 font-heading text-[10px] uppercase font-bold tracking-[0.4em] border-b-2 border-taskita-earth pb-1 hover:text-taskita-clay hover:border-taskita-clay transition-all">
                Reset Filters
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include '../views/layouts/footer.php'; ?>