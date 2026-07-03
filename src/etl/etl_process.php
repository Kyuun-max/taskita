<?php
/**
 * TASKITA ANALYTICS ENGINE - DAILY REPOSITORY SYNC
 * Lokasi: /src/etl/etl_process.php
 * * Pipeline Level 01: Ekstraksi performa harian untuk penyelarasan 
 * data warehouse utama Taskita.
 */

// 1. Protokol Keamanan: Akses terbatas hanya untuk Identitas Architect
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    die('Registry Error: Otoritas tidak ditemukan untuk menjalankan transmisi ini.');
}

// 2. Konfigurasi Repositori Target (Archival Warehouse)
// Variabel $pdo diasumsikan telah terinisialisasi dari registry database utama Taskita
$target_db = [
    'host' => 'localhost',
    'name' => 'taskita_dwh', // Selaras dengan identitas data warehouse Taskita
    'user' => 'root',
    'pass' => ''
];

try {
    // Membuka jalur komunikasi ke Database Warehouse (DWH)
    $pdo_dw = new PDO("mysql:host={$target_db['host']};dbname={$target_db['name']}", $target_db['user'], $target_db['pass']);
    $pdo_dw->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Menentukan Periode Analisis (Arsip 24 Jam Terakhir)
    $target_date = date('Y-m-d', strtotime("-1 days"));

    // ---------------------------------------------------------
    // STEP 1: EXTRACT (Identifikasi data dari ekosistem Taskita)
    // ---------------------------------------------------------
    // Mengagregasi jumlah transaksi dan total investasi dari entitas berstatus 'paid'
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_orders, SUM(total_amount) as revenue 
                            FROM orders 
                            WHERE DATE(created_at) = ? AND status = 'paid'");
    $stmt->execute([$target_date]);
    $rawData = $stmt->fetch(PDO::FETCH_ASSOC);

    // ---------------------------------------------------------
    // STEP 2: TRANSFORM (Penyelarasan & Pemurnian Data)
    // ---------------------------------------------------------
    $finalOrders = $rawData['total_orders'] ?: 0;
    $finalRevenue = $rawData['revenue'] ?: 0;
    $processedAt = date('Y-m-d H:i:s');

    // ---------------------------------------------------------
    // STEP 3: LOAD (Sinkronisasi ke fact_daily_performance)
    // ---------------------------------------------------------
    // Memastikan struktur tabel archival tersedia dalam gudang data
    $pdo_dw->exec("CREATE TABLE IF NOT EXISTS fact_daily_performance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_date DATE UNIQUE,
        total_orders INT,
        total_revenue DECIMAL(15,2),
        processed_at DATETIME
    )");

    // Komit data ke dalam repositori permanen (Insert atau Update jika duplikat)
    $load = $pdo_dw->prepare("INSERT INTO fact_daily_performance 
                              (report_date, total_orders, total_revenue, processed_at) 
                              VALUES (?, ?, ?, ?)
                              ON DUPLICATE KEY UPDATE 
                              total_orders = VALUES(total_orders), 
                              total_revenue = VALUES(total_revenue), 
                              processed_at = VALUES(processed_at)");
    
    $load->execute([$target_date, $finalOrders, $finalRevenue, $processedAt]);

    // Mendokumentasikan log keberhasilan transmisi untuk Deck Manajemen
    $_SESSION['etl_log'] = "Transmisi Tanggal $target_date Berhasil: $finalOrders Registry Entry, Net Investment Rp " . number_format($finalRevenue, 0, ',', '.');

} catch (Exception $e) {
    // Protokol Penanganan Kegagalan Transmisi
    log_audit('RUN_ETL', 'ETL harian gagal: ' . $e->getMessage(), 'failed');
    die("❌ Archival Sync Failed: " . $e->getMessage());
}