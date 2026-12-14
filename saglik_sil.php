<?php
session_start();
require_once 'db.php';

// Güvenlik: Sadece Admin silebilir
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Bu işlemi yapmaya yetkiniz yok.");
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];
    
    // Kaydı sil
    $stmt = $db->prepare("DELETE FROM saglik_raporlari WHERE id = ?");
    $stmt->execute([$id]);
    
    // Silme işleminden sonra sayfaya geri dön
    header("Location: saglik.php?durum=silindi");
    exit;
} else {
    header("Location: saglik.php");
    exit;
}
?>