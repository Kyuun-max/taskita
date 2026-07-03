<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';

// --- KONFIGURASI GOOGLE ---
$clientID = '220073290077-a07j62fn0q1ir0nka2s0dfankoi27kdp.apps.googleusercontent.com';
$clientSecret = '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';

// Sesuaikan dengan URL yang didaftarkan di Console tadi
// Gunakan helper base_url() kalau mau dinamis, atau hardcode saja biar aman
$redirectUri = 'http://localhost/komikkios/public/google_callback.php'; 

// Inisialisasi Client
$google_client = new \Google_Client();
$google_client->setClientId($clientID);
$google_client->setClientSecret($clientSecret);
$google_client->setRedirectUri($redirectUri);
$google_client->addScope("email");
$google_client->addScope("profile");

?>