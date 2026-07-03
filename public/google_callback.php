<?php
session_start();
require_once '../config/database.php';
require_once '../config/google.php';

// Jika ada kode dari Google
if (isset($_GET["code"])) {
    
    // Tukar Kode dengan Token
    $token = $google_client->fetchAccessTokenWithAuthCode($_GET["code"]);

    if (!isset($token['error'])) {
        $google_client->setAccessToken($token['access_token']);

        // Ambil Data Profil User
        $google_service = new Google_Service_Oauth2($google_client);
        $data = $google_service->userinfo->get();

        $google_id = $data['id'];
        $email = $data['email'];
        $name = $data['name'];
        // $picture = $data['picture']; // Opsional jika mau simpan foto

        // --- LOGIKA DATABASE ---
        
        // 1. Cek apakah Google ID sudah ada?
        $stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ?");
        $stmt->execute([$google_id]);
        $user = $stmt->fetch();

        if ($user) {
            // A. USER SUDAH PERNAH LOGIN GOOGLE -> LANGSUNG MASUK
            login_user($user);
        } else {
            // 2. Cek apakah Email sudah ada (tapi login manual)?
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user_email = $stmt->fetch();

            if ($user_email) {
                // B. SAMBUNGKAN AKUN (Link Account)
                // Update Google ID ke user yang sudah ada dan pastikan is_verified = 1
                $upd = $pdo->prepare("UPDATE users SET google_id = ?, is_verified = 1 WHERE id = ?");
                $upd->execute([$google_id, $user_email['id']]);
                
                // Ambil data terbaru
                $stmt->execute([$email]); 
                $user = $stmt->fetch();
                login_user($user);
            } else {
                // C. USER BARU (REGISTRASI OTOMATIS)
                // Password diisi random string karena login via Google tidak butuh password
                $dummy_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
                
                $ins = $pdo->prepare("INSERT INTO users (fullname, email, password_hash, role, is_verified, google_id, created_at) VALUES (?, ?, ?, 'user', 1, ?, NOW())");
                if ($ins->execute([$name, $email, $dummy_password, $google_id])) {
                    $user_id = $pdo->lastInsertId();
                    
                    // Buat array user manual untuk login
                    $new_user = [
                        'id' => $user_id,
                        'fullname' => $name,
                        'role' => 'user'
                    ];
                    login_user($new_user);
                } else {
                    die("Gagal registrasi via Google.");
                }
            }
        }
    }
}

// Fungsi Helper Login (Biar kodenya tidak duplikat)
function login_user($user) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['fullname'] = $user['fullname'];
    $_SESSION['role'] = $user['role'];
    
    // Redirect ke Home
    header("Location: index.php");
    exit;
}
?>