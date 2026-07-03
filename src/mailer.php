<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once dirname(__DIR__) . '/vendor/autoload.php';

function send_verification_email($to_email, $otp_code) {
    $mail = new PHPMailer(true);

    try {
        // --- KONFIGURASI SMTP GMAIL (LOGIC TETAP UTUH) ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'wahyufirmansyahwf77959@gmail.com'; 
        $mail->Password   = 'fokm lhfz bytr hvcn'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // --- PENGIRIM & PENERIMA (BRANDING TASKITA) ---
        $mail->setFrom('wahyufirmansyahwf77959@gmail.com', 'Taskita Collective');
        $mail->addAddress($to_email);

        // --- KONTEN EMAIL (EDITORIAL STYLE) ---
        $mail->isHTML(true);
        $mail->Subject = 'Identity Verification Sequence - Taskita';
        
        // Template Email HTML Editorial
        $bodyContent = "
            <div style='background-color: #F5F5F0; padding: 50px 20px; font-family: Helvetica, Arial, sans-serif; color: #2C2C2A;'>
                <div style='max-width: 500px; margin: 0 auto; background-color: #ffffff; padding: 40px; border: 1px solid #E5E5E0;'>
                    <div style='text-align: center; margin-bottom: 40px;'>
                        <h2 style='text-transform: uppercase; letter-spacing: 5px; font-size: 24px; margin: 0;'>TASKITA</h2>
                        <p style='font-style: italic; color: #D4A373; font-size: 12px; margin-top: 5px;'>The Bag Collective</p>
                    </div>
                    
                    <div style='border-top: 1px solid #F0F0EE; padding-top: 30px;'>
                        <p style='font-size: 14px; line-height: 1.6; margin-bottom: 25px;'>
                            Selamat datang di ekosistem Taskita. Untuk mengamankan identitas Anda dalam arsip kami, silakan gunakan kode verifikasi di bawah ini:
                        </p>
                        
                        <div style='background-color: #F9F9F7; padding: 30px; text-align: center; margin-bottom: 25px;'>
                            <h1 style='letter-spacing: 15px; font-size: 36px; margin: 0; color: #2C2C2A;'>$otp_code</h1>
                        </div>
                        
                        <p style='font-size: 12px; color: #999; text-align: center;'>
                            Kode ini bersifat rahasia. Jangan berikan akses ini kepada pihak manapun.
                        </p>
                    </div>
                    
                    <div style='margin-top: 40px; border-top: 1px solid #F0F0EE; padding-top: 20px; text-align: center;'>
                        <p style='font-size: 10px; text-transform: uppercase; letter-spacing: 2px; color: #D4A373;'>Curated by Wahyu Firmansyah</p>
                    </div>
                </div>
            </div>
        ";
        
        $mail->Body = $bodyContent;
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function send_reset_link($to_email, $token) {
    // Kita inisialisasi ulang PHPMailer agar aman (copy dari fungsi sebelumnya)
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // --- KONFIGURASI SMTP (LOGIC TETAP UTUH) ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'wahyufirmansyahwf77959@gmail.com'; 
        $mail->Password   = 'fokm lhfz bytr hvcn';  
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // --- PENGIRIM (BRANDING TASKITA) ---
        $mail->setFrom('wahyufirmansyahwf77959@gmail.com', 'Taskita Curator');
        $mail->addAddress($to_email);

        // --- LINK RESET ---
        $link = "http://taskita.com/reset_password.php?token=" . $token;
        
        // --- KONTEN (MINIMALIST ARCHIVE STYLE) ---
        $mail->isHTML(true);
        $mail->Subject = 'Access Recovery Protocol - Taskita';
        $mail->Body    = "
            <div style='background-color: #F5F5F0; padding: 50px 20px; font-family: Helvetica, Arial, sans-serif; color: #2C2C2A;'>
                <div style='max-width: 500px; margin: 0 auto; background-color: #ffffff; padding: 40px; border: 1px solid #E5E5E0;'>
                    <div style='text-align: center; margin-bottom: 40px;'>
                        <h2 style='text-transform: uppercase; letter-spacing: 5px; font-size: 24px; margin: 0;'>TASKITA</h2>
                    </div>
                    
                    <h3 style='font-weight: normal; text-align: center; color: #D4A373;'>Recovery Protocol</h3>
                    
                    <p style='font-size: 14px; line-height: 1.6; text-align: center; margin: 30px 0;'>
                        Kami menerima permintaan untuk mengatur ulang akses keamanan Anda. Klik tombol di bawah ini untuk memulai proses re-kalibrasi:
                    </p>
                    
                    <div style='text-align: center; margin: 40px 0;'>
                        <a href='$link' style='background-color: #2C2C2A; color: #CCFF00; padding: 15px 30px; text-decoration: none; font-weight: bold; font-size: 12px; letter-spacing: 3px; display: inline-block; border: 1px solid #2C2C2A;'>
                            RESTORE ACCESS
                        </a>
                    </div>
                    
                    <p style='font-size: 11px; color: #999; line-height: 1.5;'>
                        Tautan ini hanya berlaku selama 60 menit. Jika Anda tidak melakukan permintaan ini, abaikan email ini untuk menjaga integritas data Anda.
                    </p>
                    
                    <div style='margin-top: 40px; padding-top: 20px; text-align: center; border-top: 1px solid #F0F0EE;'>
                        <p style='font-size: 9px; text-transform: uppercase; letter-spacing: 1px; color: #BBB;'>Taskita Registry System — Archive 2026</p>
                    </div>
                </div>
            </div>
        ";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>