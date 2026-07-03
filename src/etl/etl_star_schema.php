<?php
/**
 * TASKITA ANALYTICS ENGINE - STAR SCHEMA ALIGNMENT
 * Lokasi: /src/etl/etl_star_schema.php
 * Deskripsi: Sinkronisasi dimensional dan tabel fakta untuk pelaporan 
 * ekosistem Taskita yang mendetail.
 */

// 1. Protokol Keamanan: Akses terbatas hanya untuk Identitas Architect
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    die('Registry Error: Anda mencoba mengakses area terlarang Management Deck!');
}

// 2. Konfigurasi Repositori Target (Archival Warehouse)
$target_db = [
    'host' => getenv('DWH_HOST') ?: 'localhost',
    'name' => getenv('DWH_NAME') ?: 'taskita_dwh',
    'user' => getenv('DWH_USER') ?: 'root',
    'pass' => getenv('DWH_PASS') ?: '',
];

$lock_file = sys_get_temp_dir() . '/taskita_etl_star.lock';
$lock = fopen($lock_file, 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    die('⚠️ Proses ETL Star Schema lain sedang berjalan, coba lagi beberapa saat.');
}


try {
    // Membuka jalur komunikasi ke Database Warehouse (DWH)
    // Variabel $pdo (database operasional) diasumsikan telah tersedia dari file induk
    $pdo_dwh = new PDO("mysql:host={$target_db['host']};dbname={$target_db['name']}", $target_db['user'], $target_db['pass']);
    $pdo_dwh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // --- PROTOKOL INTEGRITAS: Nonaktifkan Foreign Key untuk kelancaran sinkronisasi ---
    $pdo_dwh->exec("SET FOREIGN_KEY_CHECKS = 0");

    // Inisialisasi Counter untuk Dokumentasi Laporan
    $count = ['user' => 0, 'product' => 0, 'time' => 0, 'sales' => 0];

    // ---------------------------------------------------------
    // STEP 1: DIM_USER (Migrasi Identitas Member/Staff)
    // ---------------------------------------------------------
    // Daftar provinsi + bobot populasi (dipakai juga untuk marker peta)
    $provincePool = [
        'DKI Jakarta' => 18, 'Jawa Barat' => 16, 'Jawa Timur' => 14, 'Jawa Tengah' => 12,
        'Banten' => 8, 'Sumatera Utara' => 7, 'Sulawesi Selatan' => 6, 'Sumatera Selatan' => 5,
        'Bali' => 5, 'Kalimantan Timur' => 4, 'Sulawesi Tengah' => 5,
    ];
    $provinceExpanded = [];
    foreach ($provincePool as $prov => $weight) {
        for ($w = 0; $w < $weight; $w++) $provinceExpanded[] = $prov;
    }
    // Assign provinsi deterministik per user_id (stabil, tidak berubah tiap ETL dijalankan ulang)
    function assignProvince($userId, $pool) {
        return $pool[$userId % count($pool)];
    }

    $users = $pdo->query("SELECT id, fullname, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
    $stmt_u = $pdo_dwh->prepare("INSERT INTO dim_user (user_key, user_id_original, fullname, role, province) 
                                VALUES (?, ?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE fullname=VALUES(fullname), role=VALUES(role), province=VALUES(province)");
    foreach ($users as $u) {
        $stmt_u->execute([
            $u['id'],
            $u['id'],
            mask_name($u['fullname']),
            $u['role'],
            assignProvince($u['id'], $provinceExpanded)
        ]);
        $count['user']++;
    }

    // ---------------------------------------------------------
    // STEP 2: DIM_PRODUCT (Migrasi Spesifikasi Objek/Tas)
    // ---------------------------------------------------------
    $products = $pdo->query("SELECT id, title, price FROM products")->fetchAll(PDO::FETCH_ASSOC);
    $stmt_p = $pdo_dwh->prepare("INSERT INTO dim_product (product_key, product_id_original, title, price_at_sale) 
                                 VALUES (?, ?, ?, ?) 
                                 ON DUPLICATE KEY UPDATE title=VALUES(title), price_at_sale=VALUES(price_at_sale)");
    foreach ($products as $p) {
        $stmt_p->execute([$p['id'], $p['id'], $p['title'], $p['price']]);
        $count['product']++;
    }

    // ---------------------------------------------------------
    // STEP 3: DIM_TIME (Transformasi Temporal)
    // ---------------------------------------------------------
    $dates = $pdo->query("SELECT DISTINCT DATE(created_at) as tgl FROM orders")->fetchAll(PDO::FETCH_COLUMN);
    $stmt_t = $pdo_dwh->prepare("INSERT IGNORE INTO dim_time (time_key, date, day, month, month_name, quarter, year) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($dates as $d) {
        $ts = strtotime($d);
        $time_key = date('Ymd', $ts);
        $stmt_t->execute([
            $time_key, $d, date('d', $ts), date('m', $ts), 
            date('F', $ts), ceil(date('m', $ts) / 3), date('Y', $ts)
        ]);
        $count['time']++;
    }

    // ---------------------------------------------------------
    // STEP 4: FACT_SALES (Sinkronisasi Tabel Fakta Investasi)
    // ---------------------------------------------------------
    $orders = $pdo->query("SELECT id, order_id, user_id, total_amount, status, created_at 
                           FROM orders WHERE status IN ('paid', 'cancelled')")->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt_f = $pdo_dwh->prepare("REPLACE INTO fact_sales 
                                 (time_key, product_key, user_key, order_id_original, total_amount, status) 
                                 VALUES (?, ?, ?, ?, ?, ?)");

    foreach ($orders as $o) {
        $time_key = date('Ymd', strtotime($o['created_at']));
        // Penyelarasan kunci produk (dummy/null jika detail belum tersedia)
        $product_key_dummy = null; 

        $stmt_f->execute([
            $time_key, $product_key_dummy, $o['user_id'], $o['order_id'], $o['total_amount'], $o['status']
        ]);
        $count['sales']++;
    }

    // --- PROTOKOL INTEGRITAS: Aktifkan kembali Foreign Key Check ---
    $pdo_dwh->exec("SET FOREIGN_KEY_CHECKS = 1");

    // 3. MENYIMPAN HASIL UNTUK VISUALISASI MANAGEMENT DECK
    $_SESSION['etl_success_data'] = $count;
    $_SESSION['etl_log'] = "SINKRONISASI STAR SCHEMA BERHASIL DISELESAIKAN.";

    flock($lock, LOCK_UN);
    fclose($lock);

} catch (Exception $e) {
    // Protokol Penanganan Kegagalan: Pastikan integritas tetap terjaga
    if (isset($pdo_dwh)) $pdo_dwh->exec("SET FOREIGN_KEY_CHECKS = 1");
    log_audit('RUN_ETL', 'ETL star schema gagal: ' . $e->getMessage(), 'failed');

    if (isset($lock)) { flock($lock, LOCK_UN); fclose($lock); }

    die("❌ Archival Failure: " . $e->getMessage());
}