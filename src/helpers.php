<?php

// 1. Format Rupiah Standar
function format_rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// 2. Keamanan Output (Mencegah XSS)
// Singkatan dari htmlspecialchars
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// 3. Base URL
// Mengembalikan URL root website. Ganti sesuai folder XAMPP kamu.
function base_url($path = '') {
    // Ubah dari localhost/komikkios/public menjadi:
    $base = "http://localhost/taskita/public/"; 
    return $base . ltrim($path, '/');
}

// 4. Redirect Cepat
function redirect($path) {
    header("Location: " . base_url($path));
    exit;
}

// 5. Flash Message Sederhana (Untuk Notifikasi)
function set_flash($message, $type = 'success') {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function show_flash() {
    if (isset($_SESSION['flash'])) {
        $msg = $_SESSION['flash']['message'];
        $type = $_SESSION['flash']['type'];
        
        // Output Script SweetAlert otomatis
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'INFO',
                    text: '$msg',
                    icon: '$type',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#000'
                });
            });
        </script>";
        
        unset($_SESSION['flash']);
    }
}

// 6. Data Masking - Menyamarkan data sensitif untuk ditampilkan
function mask_email($email) {
    if (empty($email) || !str_contains($email, '@')) return $email;
    [$name, $domain] = explode('@', $email, 2);
    $visible = min(2, strlen($name));
    $masked  = substr($name, 0, $visible) . str_repeat('*', max(strlen($name) - $visible, 3));
    return $masked . '@' . $domain;
}

function mask_phone($phone) {
    $phone = preg_replace('/\D/', '', $phone ?? '');
    if (strlen($phone) < 6) return $phone;
    $visibleStart = 4;
    $visibleEnd   = 3;
    return substr($phone, 0, $visibleStart)
        . str_repeat('*', strlen($phone) - $visibleStart - $visibleEnd)
        . substr($phone, -$visibleEnd);
}

function mask_name($name) {
    if (empty($name)) return $name;
    $parts = explode(' ', trim($name));
    return implode(' ', array_map(function ($part) {
        $len = strlen($part);
        if ($len <= 2) return $part;
        return substr($part, 0, 1) . str_repeat('*', $len - 2) . substr($part, -1);
    }, $parts));
}

// Helper: hanya role tertentu yang boleh lihat data asli (unmasked)
function can_view_unmasked() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['super_admin', 'admin']);
}

function mask_ip($ip) {
    if (empty($ip)) return $ip;
    $parts = explode('.', $ip);
    if (count($parts) === 4) { // IPv4
        return "{$parts[0]}.{$parts[1]}.*.*";
    }
    return substr($ip, 0, 8) . '****'; // fallback IPv6/lainnya
}

// Cek apakah user yang sedang login punya izin tertentu
function has_permission($perm_key) {
    global $pdo;

    // 1. Jika Super Admin, selalu TRUE
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin') {
        return true;
    }

    // 2. Jika belum login, FALSE
    if (!isset($_SESSION['role'])) {
        return false;
    }

    $role = $_SESSION['role'];

    // 3. Cek Database
    // (Agar performa cepat, idealnya simpan list permission di $_SESSION saat login.
    // Tapi untuk tugas kuliah, query langsung tidak masalah).
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE role = ? AND perm_key = ?");
    $stmt->execute([$role, $perm_key]);
    
    return $stmt->fetchColumn() > 0;
}

// Mencatat aktivitas ke Audit Log
function log_audit($action, $description = '', $status = 'success', $user_id = null) {
    global $pdo;

    $uid = $user_id ?? ($_SESSION['user_id'] ?? null);
    $ip  = $_SERVER['REMOTE_ADDR'] ?? '-';
    $ua  = substr($_SERVER['HTTP_USER_AGENT'] ?? '-', 0, 255);

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO audit_logs (user_id, action, description, ip_address, user_agent, status)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$uid, $action, $description, $ip, $ua, $status]);
    } catch (Exception $e) {
        // Jangan sampai gagal log bikin aplikasi crash
        error_log("Audit log gagal: " . $e->getMessage());
    }
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return !empty($_SESSION['csrf_token']) && !empty($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}
?>