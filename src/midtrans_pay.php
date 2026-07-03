<?php
// 1. Panggil Config Pusat (Supaya tidak hardcode key lagi)
// Asumsi file ini ada di folder /src/, jadi mundur satu langkah ke /config/
require_once dirname(__DIR__) . '/config/midtrans.php';

// 2. Fungsi Helper untuk mendapatkan Token
function getSnapToken($order_id, $amount, $customer_details) {
    
    // Parameter untuk dikirim ke Midtrans
    $params = array(
        'transaction_details' => array(
            'order_id' => $order_id,
            'gross_amount' => $amount,
        ),
        'customer_details' => $customer_details,
        // Opsional: Tambahkan durasi expiry (misal 1 hari)
        'expiry' => array(
            'start_time' => date("Y-m-d H:i:s o"),
            'unit' => 'day',
            'duration' => 1
        )
    );

    try {
        // Panggil library Midtrans
        $snapToken = \Midtrans\Snap::getSnapToken($params);
        return $snapToken;
    } catch (Exception $e) {
        // Jika error, kembalikan null atau pesan error
        return null;
    }
}
?>