<?php
require_once '../config/database.php';
require_once '../vendor/autoload.php'; // Untuk Google Auth
require_once '../src/helpers.php';  

use Google\Authenticator\GoogleAuthenticator;

function login($email, $password, $input_code = null) {
    global $pdo;
    
    // 1. Ambil User
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) return "User tidak ditemukan.";

// 2. Cek apakah akun sedang terkunci?
    if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
        $seconds = strtotime($user['locked_until']) - time();
        log_audit('LOGIN_BLOCKED', "Akun terkunci, sisa $seconds detik", 'failed', $user['id']); // <-- TAMBAHKAN
        return "Akun terkunci karena terlalu banyak percobaan. Tunggu $seconds detik.";
    }

    // 3. Verifikasi Password
    if (password_verify($password, $user['password_hash'])) {
        // Password Benar
        
        // 3.1 Cek 2FA jika aktif
        if ($user['twofa_secret']) {
            if ($input_code == null) return "BUTUH_2FA"; // Trigger UI input OTP
            
            $g = new GoogleAuthenticator();
            if (!$g->checkCode($user['twofa_secret'], $input_code)) {
                log_audit('LOGIN_2FA_FAILED', 'Kode OTP salah', 'failed', $user['id']);
                return "Kode 2FA Salah.";
            }
        }

        // Login Sukses: Reset counter
        $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?")->execute([$user['id']]);
        
        session_regenerate_id(true); // Security: Session Fixation
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        log_audit('LOGIN_SUCCESS', 'Login berhasil', 'success', $user['id']);
        return "SUCCESS";

    } else {
        // Password Salah: Handle Throttling
        $attempts = $user['failed_attempts'] + 1;
        $lock_sql = "";
        
        if ($attempts >= 5) {
            // Kunci 30 detik
            $lock_time = date('Y-m-d H:i:s', time() + 30);
            $lock_sql = ", locked_until = '$lock_time'";
        }

        $stmt = $pdo->prepare("UPDATE users SET failed_attempts = ?, last_failed_at = NOW() $lock_sql WHERE id = ?");
        $stmt->execute([$attempts, $user['id']]);

        log_audit('LOGIN_FAILED', "Password salah, percobaan ke-$attempts", 'failed', $user['id']);
        return "Password salah. Percobaan ke-$attempts.";
    }
}
?>