<?php
// Hata raporlamayı açalım (Canlıda kapatabiliriz ama şimdilik hataları görmek iyi)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Veritabanı Bilgileri (BURAYI KENDİ BİLGİLERİNLE GÜNCELLE)
$db_host = 'localhost';
$db_name = 'pointgu1_data'; // Veritabanı adın
$db_user = 'pointgu1_data'; // cPanel'deki MySQL kullanıcı adın
$db_pass = 'Zfr19847360*'; // Veritabanı şifren

try {
    $db = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    // Hata modunu istisna (Exception) olarak ayarla
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Verileri nesne olarak değil, dizi olarak çekelim
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}
?>