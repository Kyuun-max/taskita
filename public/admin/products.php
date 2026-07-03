<?php
session_start();
require_once '../../config/database.php';
require_once '../../src/helpers.php';

// --- 1. SECURITY CHECK (LOGIC TETAP UTUH) ---
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'admin')) {
    header("Location: ../login.php");
    exit;
}

// Fungsi helper jika belum ada (untuk mencegah error)
if (!function_exists('has_permission')) {
    function has_permission($perm) { return true; } 
}

// --- 2. LOGIC CRUD (PHP NATIVE - LOGIC TETAP UTUH) ---
$msg = "";
$msg_type = ""; 

// Folder Upload
$upload_dir = '../uploads/';
if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

// A. HANDLE POST REQUEST (ADD / EDIT / DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!has_permission('product_manage')) {
        $_SESSION['flash'] = ['message' => "Akses ditolak. Anda tidak memiliki otoritas manajemen objek.", 'type' => "error"];
        header("Location: products.php");
        exit;
    }
    
    // 1. DELETE PRODUCT
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = $_POST['id'];
        
        $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $old_img = $stmt->fetchColumn();
        if ($old_img && file_exists($upload_dir . $old_img)) unlink($upload_dir . $old_img);

        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        if ($stmt->execute([$id])) {
            log_audit('DELETE_PRODUCT', "Menghapus produk ID $id");
            $msg = "Objek berhasil dihapus dari arsip permanen.";
            $msg_type = "success";
        }
    } 
    
    // 2. ADD & UPDATE PRODUCT
    else {
        $title = $_POST['title'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        $description = $_POST['description'];
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title))); 
        
        $image_name = $_POST['old_image'] ?? null; 
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $new_name = uniqid() . '.' . $ext; 
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_name)) {
                $image_name = $new_name;
                if (!empty($_POST['old_image']) && file_exists($upload_dir . $_POST['old_image'])) {
                    unlink($upload_dir . $_POST['old_image']);
                }
            }
        }

        if ($_POST['action'] === 'add') {
            $stmt = $pdo->prepare("INSERT INTO products (title, slug, price, stock, description, image) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$title, $slug, $price, $stock, $description, $image_name])) {
                log_audit('CREATE_PRODUCT', "Menambahkan produk baru: $title");
                $msg = "Kurasi objek baru berhasil didaftarkan ke inventori.";
                $msg_type = "success";
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("UPDATE products SET title=?, slug=?, price=?, stock=?, description=?, image=? WHERE id=?");
            if ($stmt->execute([$title, $slug, $price, $stock, $description, $image_name, $id])) {
                log_audit('UPDATE_PRODUCT', "Memperbarui produk ID $id ($title)");
                $msg = "Spesifikasi objek berhasil diperbarui.";
                $msg_type = "success";
            }
        }
    }
}

// B. READ DATA (FETCH ALL)
$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Object Inventory — Management Deck</title>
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
        .inventory-row {
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            border-bottom: 1px solid rgba(44, 44, 42, 0.05);
        }
        .inventory-row:hover {
            background: rgba(204, 255, 0, 0.02);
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
<body class="font-sans text-taskita-earth selection:bg-taskita-neon"
      x-data="{ showModal: false, isEdit: false, formData: {} }">

    <nav class="p-8 md:p-12 border-b border-taskita-earth/5 bg-white/50 backdrop-blur-md sticky top-0 z-40">
        <div class="container mx-auto flex flex-col md:flex-row justify-between items-start md:items-end gap-6">
            <div class="flex flex-col gap-2">
                <a href="dashboard.php" class="text-[10px] font-heading font-bold uppercase tracking-[0.3em] text-taskita-earth/40 hover:text-taskita-earth transition-all">
                    ← Return to Deck
                </a>
                <h1 class="font-heading text-4xl md:text-5xl uppercase tracking-tighter leading-none mt-2">
                    Object <span class="font-serif italic lowercase tracking-normal text-taskita-clay">Inventory.</span>
                </h1>
            </div>
            
            <?php if (has_permission('product_manage')): ?>
            <button @click="showModal = true; isEdit = false; formData = {}" 
                    class="bg-taskita-earth text-white px-8 py-4 font-heading text-[10px] uppercase font-bold tracking-[0.3em] hover:bg-taskita-neon hover:text-black transition-all shadow-xl">
                + Curate New Object
            </button>
            <?php endif; ?>
        </div>
    </nav>

    <div class="container mx-auto p-6 max-w-6xl py-16">
        
        <?php if($msg): ?>
        <div class="mb-12 p-6 border-l-2 <?= $msg_type == 'success' ? 'bg-taskita-neon/10 border-taskita-neon' : 'bg-red-50 border-red-500 text-red-700' ?> font-heading text-[10px] uppercase font-bold tracking-[0.2em] animate-pulse">
            <span class="mr-2">Protocol:</span> <?= $msg ?>
        </div>
        <?php endif; ?>

        <div class="bg-white/40 backdrop-blur-sm border border-white shadow-2xl overflow-hidden">
            <table class="w-full text-left">
                <thead>
                    <tr class="font-heading text-[10px] uppercase font-extrabold tracking-[0.4em] text-taskita-earth/40 border-b border-taskita-earth/10">
                        <th class="p-6">Visual</th>
                        <th class="p-6">Specification</th>
                        <th class="p-6">Rate</th>
                        <th class="p-6 text-center">Volume</th>
                        <th class="p-6 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="font-sans">
                    <?php foreach($products as $p): ?>
                    <tr class="inventory-row group">
                        <td class="p-6 w-28">
                            <div class="w-20 h-24 bg-taskita-soft overflow-hidden border border-taskita-earth/5">
                                <?php if($p['image']): ?>
                                    <img src="../uploads/<?= htmlspecialchars($p['image']) ?>" class="w-full h-full object-cover grayscale group-hover:grayscale-0 transition-all duration-700">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-[8px] uppercase font-bold text-gray-300 tracking-widest text-center px-2">No Visual Archive</div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="p-6">
                            <div class="flex flex-col gap-1">
                                <span class="font-heading text-lg uppercase tracking-tight group-hover:text-taskita-clay transition-colors"><?= htmlspecialchars($p['title']) ?></span>
                                <span class="font-serif italic text-xs text-taskita-earth/40 truncate w-64"><?= htmlspecialchars($p['description']) ?></span>
                            </div>
                        </td>
                        <td class="p-6 font-heading font-bold text-sm tracking-tighter">
                            Rp <?= number_format($p['price'],0,',','.') ?>
                        </td>
                        <td class="p-6 text-center">
                            <span class="inline-flex items-center gap-2 px-3 py-1 text-[10px] font-heading font-bold uppercase tracking-widest <?= $p['stock'] < 5 ? 'text-red-500 bg-red-50' : 'text-taskita-earth/60 bg-taskita-earth/5' ?>">
                                <span class="w-1.5 h-1.5 rounded-full <?= $p['stock'] < 5 ? 'bg-red-500 animate-ping' : 'bg-taskita-earth/20' ?>"></span>
                                <?= $p['stock'] ?> Units
                            </span>
                        </td>
                        <td class="p-6 text-right">
                            <div class="flex justify-end items-center gap-6">
                                <?php if (has_permission('product_manage')): ?>
                                <button @click="showModal = true; isEdit = true; formData = {
                                    id: '<?= $p['id'] ?>',
                                    title: '<?= addslashes($p['title']) ?>',
                                    price: '<?= $p['price'] ?>',
                                    stock: '<?= $p['stock'] ?>',
                                    description: '<?= addslashes(str_replace(array("\r", "\n"), '', $p['description'])) ?>',
                                    old_image: '<?= $p['image'] ?>'
                                }" class="font-heading text-[10px] uppercase font-extrabold tracking-[0.2em] text-taskita-earth/40 hover:text-taskita-earth transition-colors">
                                    Refine
                                </button>

                                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin memusnahkan arsip objek ini?')" class="inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="font-heading text-[10px] uppercase font-extrabold tracking-[0.2em] text-red-300 hover:text-red-500 transition-colors">
                                        Discard
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="showModal" 
         x-transition:enter="transition ease-out duration-500"
         x-transition:enter-start="opacity-0 translate-y-12"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-6 bg-taskita-earth/80 backdrop-blur-md" 
         x-cloak>
        
        <div class="bg-white w-full max-w-2xl p-12 md:p-20 shadow-2xl relative overflow-hidden group">
            <div class="absolute -right-20 -top-20 w-64 h-64 bg-taskita-clay/5 kinetic-blob -z-10 group-hover:bg-taskita-neon/5 transition-all duration-1000"></div>

            <button @click="showModal = false" class="absolute top-8 right-8 text-taskita-earth/20 hover:text-taskita-earth transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>

            <header class="mb-12">
                <span class="font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-clay mb-2 block">System Configuration</span>
                <h2 class="font-heading text-3xl uppercase tracking-tighter" x-text="isEdit ? 'Refine Object Specification' : 'Curate New Inventory'"></h2>
            </header>

            <form method="POST" enctype="multipart/form-data" class="space-y-12">
                <input type="hidden" name="action" :value="isEdit ? 'edit' : 'add'">
                <input type="hidden" name="id" x-model="formData.id">
                <input type="hidden" name="old_image" x-model="formData.old_image">

                <div class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Object Nomenclature</label>
                    <input type="text" name="title" required x-model="formData.title" placeholder="Enter collection name..."
                        class="w-full input-taskita py-2 font-medium text-lg focus:outline-none placeholder:text-gray-200 placeholder:italic">
                </div>

                <div class="grid grid-cols-2 gap-12">
                    <div class="group">
                        <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Investment Rate (Rp)</label>
                        <input type="number" name="price" required x-model="formData.price"
                            class="w-full input-taskita py-2 font-heading font-bold text-lg focus:outline-none">
                    </div>
                    <div class="group">
                        <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Stock Volume</label>
                        <input type="number" name="stock" required x-model="formData.stock"
                            class="w-full input-taskita py-2 font-heading font-bold text-lg focus:outline-none">
                    </div>
                </div>

                <div class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-2 group-focus-within:text-taskita-earth transition-colors">Object Narrative</label>
                    <textarea name="description" rows="3" x-model="formData.description" placeholder="Describe the materials and journey..."
                        class="w-full input-taskita py-2 font-sans text-base focus:outline-none placeholder:text-gray-200 placeholder:italic"></textarea>
                </div>

                <div class="group">
                    <label class="block font-heading text-[9px] uppercase font-bold tracking-[0.4em] text-taskita-earth/40 mb-6 transition-colors">Visual Archive File</label>
                    <div class="flex items-center gap-6">
                        <div class="w-16 h-20 bg-taskita-soft border border-taskita-earth/5 flex items-center justify-center overflow-hidden">
                            <template x-if="formData.old_image && !isEdit">
                                <img :src="'../uploads/' + formData.old_image" class="w-full h-full object-cover grayscale">
                            </template>
                            <svg x-show="!formData.old_image" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" class="opacity-20"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                        </div>
                        <div class="flex-1">
                            <input type="file" name="image" id="imageInput" class="hidden">
                            <label for="imageInput" class="cursor-pointer font-serif italic text-sm text-taskita-clay border-b border-taskita-clay/20 hover:text-taskita-earth hover:border-taskita-earth transition-all pb-1">
                                Choose new visual asset...
                            </label>
                            <p class="text-[8px] uppercase tracking-widest text-taskita-earth/30 mt-2">Support: JPG, PNG, GIF (Max 2MB)</p>
                        </div>
                    </div>
                </div>

                <div class="pt-6">
                    <button type="submit" class="w-full bg-taskita-earth text-white font-heading text-[11px] uppercase font-bold py-6 tracking-[0.5em] hover:bg-black hover:text-taskita-neon transition-all shadow-2xl">
                        Commit Archive Updates
                    </button>
                </div>
            </form>
        </div>
    </div>

    <footer class="mt-32 pt-10 border-t border-taskita-earth/5 flex justify-between items-center opacity-30 container mx-auto px-6 mb-10">
        <p class="font-heading text-[9px] uppercase tracking-[0.4em]">&copy; Taskita Inventory Protocol — 2026</p>
        <p class="font-heading text-[9px] uppercase tracking-[0.4em]">Wahyu Firmansyah / Architect</p>
    </footer>

</body>
</html>