<?php
session_start();
require_once 'db.php';

if (isset($_POST['mesaj_id']) && isset($_SESSION['user_id'])) {
    $stmt = $db->prepare("UPDATE mesajlar SET okundu = 1 WHERE id = ? AND alici_id = ?");
    $stmt->execute([$_POST['mesaj_id'], $_SESSION['user_id']]);
}

header("Location: panel.php");
exit;
?>