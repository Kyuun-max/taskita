<?php
require_once '../config/database.php';
require_once '../config/midtrans.php'; // Panggil config yang baru dibuat

// --- KONFIGURASI ---
// SAMA PERSIS dengan checkout.php
\Midtrans\Config::$serverKey = 'SB-Mid-server-hCTbbFkeEf699IJKAVWp83C0'; // Ganti Key Kamu
\Midtrans\Config::$isProduction = false;
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;

try {
    $notif = new \Midtrans\Notification();

    $transaction = $notif->transaction_status;
    $type = $notif->payment_type;
    $order_id = $notif->order_id;
    $fraud = $notif->fraud_status;

    // Mapping status Midtrans ke Status Database kita
    // ENUM DB: 'pending', 'paid', 'shipped', 'cancelled'
    
    $new_status = 'pending'; // Default

    if ($transaction == 'capture') {
        // Untuk pembayaran kartu kredit
        if ($type == 'credit_card') {
            if ($fraud == 'challenge') {
                $new_status = 'pending';
            } else {
                $new_status = 'paid';
            }
        }
    } else if ($transaction == 'settlement') {
        // Untuk transfer bank, gopay, dll (uang masuk)
        $new_status = 'paid';
    } else if ($transaction == 'pending') {
        $new_status = 'pending';
    } else if ($transaction == 'deny') {
        $new_status = 'cancelled';
    } else if ($transaction == 'expire') {
        $new_status = 'cancelled';
    } else if ($transaction == 'cancel') {
        $new_status = 'cancelled';
    }

    // --- UPDATE DATABASE ---
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->execute([$new_status, $order_id]);

    // --- LOGGING (Opsional: Untuk debug di text file) ---
    // Cek file 'midtrans.log' di folder public untuk melihat riwayat masuk
    $log_msg = date("Y-m-d H:i:s") . " | Order: $order_id | Status Midtrans: $transaction | New DB Status: $new_status \n";
    file_put_contents('midtrans.log', $log_msg, FILE_APPEND);

    echo "OK"; // Respon wajib ke Midtrans

} catch (Exception $e) {
    // Log error
    file_put_contents('midtrans_error.log', $e->getMessage(), FILE_APPEND);
    http_response_code(500);
    echo "Error";
}
?>