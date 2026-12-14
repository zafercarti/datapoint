<?php
session_start();
require_once 'db.php';

// 1. GÜVENLİK KONTROLÜ: Sadece Admin silebilir
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Bu işlemi yapmaya yetkiniz yok.");
}

// 2. GÜVENLİK KONTROLÜ: ID gönderilmiş mi?
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];

    // Kaydı veritabanından sil
    // (Not: Veritabanı ayarlarında 'CASCADE' kullandığımız için, bu kişiye ait görüşme notları da otomatik silinir)
    $stmt = $db->prepare("DELETE FROM adaylar WHERE id = ?");
    $stmt->execute([$id]);

    // Silme işleminden sonra panele geri dön
    header("Location: panel.php?durum=silindi");
    exit;
} else {
    header("Location: panel.php");
    exit;
}
?>