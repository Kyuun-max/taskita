<?php
session_start();
require_once '../config/database.php';

// --- 1. SETTINGS GLOBAL (Logic tetap utuh) ---
try {
    $stmtSettings = $pdo->query("SELECT * FROM settings");
    $settings = $stmtSettings->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {
    $settings = [];
}

// --- 2. LOGIC AMBIL ID DARI URL (Logic tetap utuh) ---
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: index.php");
    exit;
}

// 3. AMBIL DATA PRODUK DARI DATABASE (Logic tetap utuh) ---
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    echo "<script>alert('Objek tidak ditemukan dalam arsip!'); window.location='index.php';</script>";
    exit;
}

// 4. LOGIC TAMBAH KE KERANJANG (Logic tetap utuh) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }
    $_SESSION['flash_msg'] = "The piece has been added to your selection.";
    header("Location: product_detail.php?id=" . $product_id);
    exit;
}

// 5. LOAD HEADER
include '../views/layouts/header.php';
?>

<style>
    .kinetic-blob {
        border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
        animation: morph 15s ease-in-out infinite;
    }
    
    @keyframes morph {
        0% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
        50% { border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%; }
        100% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
    }

    .x-ray-container {
        position: relative;
        overflow: hidden;
    }

    .x-ray-overlay {
        position: absolute;
        inset: 0;
        background: rgba(204, 255, 0, 0.9); /* Taskita Neon */
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: all 0.7s cubic-bezier(0.23, 1, 0.32, 1);
        mix-blend-mode: multiply;
        cursor: help;
    }

    .x-ray-container:hover .x-ray-overlay {
        opacity: 1;
    }

    .editorial-tag {
        writing-mode: vertical-rl;
        text-orientation: mixed;
    }
</style>

<div class="container mx-auto px-6 py-12 mb-32">

    <div class="mb-12">
        <a href="index.php" class="group flex items-center gap-3">
            <div class="w-8 h-8 flex items-center justify-center border border-taskita-earth/10 rounded-full group-hover:bg-taskita-earth group-hover:text-white transition-all">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </div>
            <span class="font-heading text-[10px] uppercase font-bold tracking-[0.3em] text-taskita-earth/40 group-hover:text-taskita-earth transition-colors">Return to collection</span>
        </a>
    </div>

    <?php if(isset($_SESSION['flash_msg'])): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({
            title: 'ARCHIVED',
            text: '<?= $_SESSION['flash_msg'] ?>',
            background: '#F5F5F0',
            color: '#2C2C2A',
            confirmButtonText: 'CONTINUE',
            confirmButtonColor: '#2C2C2A',
            customClass: {
                title: 'font-heading text-xs uppercase tracking-widest',
                popup: 'rounded-none border border-taskita-earth/10'
            }
        });
    </script>
    <?php unset($_SESSION['flash_msg']); endif; ?>

    <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-16 items-start">
        
        <div class="hidden lg:block lg:col-span-1">
            <div class="editorial-tag font-heading text-[10px] uppercase font-extrabold tracking-[0.8em] text-taskita-earth/10 pt-20">
                TASKITA OBJECT ARCHIVE // <?= date('Y', strtotime($product['created_at'])) ?>
            </div>
        </div>

        <div class="lg:col-span-6 relative">
            <div class="absolute -top-10 -left-10 w-64 h-64 bg-taskita-clay/5 kinetic-blob -z-10 blur-3xl"></div>
            
            <div class="x-ray-container bg-white p-4 shadow-2xl">
                <div class="x-ray-overlay">
                    <div class="text-center p-8">
                        <span class="font-heading text-[10px] uppercase font-bold tracking-[0.4em] text-black border-b-2 border-black pb-2">X-Ray Analysis</span>
                        <p class="mt-4 font-serif italic text-sm text-black">Memperlihatkan struktur internal dan kapasitas material tas.</p>
                    </div>
                </div>

                <?php if($product['image']): ?>
                    <img src="uploads/<?= htmlspecialchars($product['image']) ?>" class="w-full h-auto object-cover grayscale group-hover:grayscale-0 transition-all duration-1000">
                <?php else: ?>
                    <div class="w-full aspect-[4/5] flex items-center justify-center bg-taskita-soft font-heading text-[10px] text-taskita-earth/20 tracking-widest">VISUAL NOT FOUND</div>
                <?php endif; ?>
            </div>

            <div class="absolute -bottom-6 -right-6 bg-taskita-earth text-white font-heading text-[9px] uppercase font-bold px-8 py-4 tracking-[0.4em] transform rotate-3 shadow-xl">
                Authentic Series
            </div>
        </div>

        <div class="lg:col-span-5 flex flex-col pt-10 lg:pt-20">
            
            <div class="mb-10">
                <span class="font-heading text-[10px] uppercase font-extrabold tracking-[0.4em] text-taskita-clay mb-4 block">Product Reference</span>
                <h1 class="font-heading text-5xl md:text-7xl uppercase tracking-tighter leading-none mb-6">
                    <?= htmlspecialchars($product['title']) ?>
                </h1>
                
                <div class="flex items-center gap-6 text-[10px] font-heading font-bold uppercase tracking-widest text-taskita-earth/40">
                    <span class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full <?= $product['stock'] > 0 ? 'bg-taskita-neon' : 'bg-red-500' ?>"></span>
                        Stock: <?= $product['stock'] ?> Units
                    </span>
                    <span>/</span>
                    <span>Registered: <?= date('M d, Y', strtotime($product['created_at'])) ?></span>
                </div>
            </div>

            <div class="mb-12 relative">
                <h3 class="font-serif italic text-xl text-taskita-clay mb-4">The Narrative</h3>
                <p class="font-sans text-base leading-relaxed text-taskita-earth/70 max-w-lg">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </p>
                <div class="absolute -right-4 top-0 font-serif text-8xl text-taskita-earth/5 select-none italic">“</div>
            </div>

            <div class="mt-auto pt-10 border-t border-taskita-earth/5">
                <div class="mb-10">
                    <p class="text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/30 mb-2">Investment Value</p>
                    <div class="font-heading text-5xl tracking-tighter">
                        Rp <?= number_format($product['price'], 0, ',', '.') ?>
                    </div>
                </div>

                <form method="POST" class="flex flex-col gap-4">
                    <input type="hidden" name="add_to_cart" value="1">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

                    <?php if($product['stock'] > 0): ?>
                        <button type="submit" class="group relative w-full bg-taskita-earth text-white font-heading text-xs uppercase font-bold py-6 tracking-[0.6em] transition-all duration-500 hover:bg-taskita-neon hover:text-black flex items-center justify-center gap-4">
                            Add to selection
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="group-hover:translate-x-2 transition-transform"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    <?php else: ?>
                        <button type="button" disabled class="w-full bg-taskita-earth/5 text-taskita-earth/20 font-heading text-xs uppercase font-bold py-6 tracking-[0.6em] border border-taskita-earth/5 cursor-not-allowed">
                            Archive Depleted
                        </button>
                    <?php endif; ?>
                </form>
                
                <p class="mt-6 text-[8px] uppercase tracking-[0.3em] text-center font-bold opacity-30">
                    *Global shipping calculated at checkout.
                </p>
            </div>

        </div>
    </div>

</div>

<?php include '../views/layouts/footer.php'; ?>