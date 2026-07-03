<?php
// Pastikan path vendor autoload ini benar
require_once dirname(__DIR__) . '/vendor/autoload.php';

// --- KONFIGURASI MIDTRANS (PRODUCTION) ---

// 1. Server Key Production
\Midtrans\Config::$serverKey = 'Mid-server-hCTbbFkeEf699IJKAVWp83C0'; 
\Midtrans\Config::$clientKey = 'Mid-client-TsFCpus-WiDuyJEk';
// 2. Wajib TRUE untuk Production
\Midtrans\Config::$isProduction = false; 

// 3. Settingan Keamanan Lainnya
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;
?>