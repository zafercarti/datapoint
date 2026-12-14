<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Yetkisiz işlem']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alici_id = $_POST['alici_id'] ?? 0;
    $mesaj = trim($_POST['mesaj'] ?? '');
    
    if (!empty($mesaj) && $alici_id > 0) {
        $stmt = $db->prepare("INSERT INTO mesajlar (gonderen_id, alici_id, mesaj) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $alici_id, $mesaj]);
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Mesaj boş olamaz']);
    }
}
?>