<?php
// 1. Load konfigurasi (untuk akses fungsi helper & session)
require_once '../config/database.php';

// 2. Bersihkan Data Session
// Mengosongkan semua variabel session ($_SESSION['user_id'], $_SESSION['cart'], dll)
$_SESSION = [];

// 3. Hapus Cookie Session (PENTING untuk Keamanan)
// Ini menghapus ID session yang tersimpan di browser pengguna
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Hancurkan Session di Server
session_destroy();

// --- LOGIC FLASH MESSAGE SETELAH LOGOUT ---
// Karena session sudah dihancurkan di atas, kita harus
// memulai session BARU yang bersih hanya untuk menyimpan pesan "Sampai Jumpa".

session_start(); // Mulai session baru yang kosong

// Panggil fungsi set_flash dari helpers.php (jika ada)
if (function_exists('set_flash')) {
    set_flash("Sampai jumpa lagi! Jangan lupa baca komik hari ini.", "success");
}

// 5. Redirect ke Halaman Login
if (function_exists('redirect')) {
    redirect('login.php');
} else {
    header("Location: login.php");
    exit;
}
?>