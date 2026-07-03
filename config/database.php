<?php
/**
 * TAS KITA V2 - Configuration & PDO Connection
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} 
// 2. KONEKSI DATABASE (PDO)
$host = 'localhost';
$db   = 'taskita';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    // Ubah mode error menjadi Exception agar gampang dilacak
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Ambil data dalam bentuk Array Associative
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
