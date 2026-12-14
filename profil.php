<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$mesaj = '';
$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mevcut_sifre = $_POST['mevcut_sifre'] ?? '';
    $yeni_sifre = $_POST['yeni_sifre'] ?? '';
    $yeni_sifre_tekrar = $_POST['yeni_sifre_tekrar'] ?? '';

    if (empty($mevcut_sifre) || empty($yeni_sifre) || empty($yeni_sifre_tekrar)) {
        $hata = "Lütfen tüm alanları doldurun.";
    } elseif ($yeni_sifre !== $yeni_sifre_tekrar) {
        $hata = "Yeni şifreler birbiriyle uyuşmuyor.";
    } else {
        // Mevcut şifreyi kontrol et
        $stmt = $db->prepare("SELECT password_hash FROM crm_users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if ($user && password_verify($mevcut_sifre, $user['password_hash'])) {
            // Yeni şifreyi hashle ve güncelle
            $yeni_hash = password_hash($yeni_sifre, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE crm_users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$yeni_hash, $_SESSION['user_id']]);
            $mesaj = "Şifreniz başarıyla güncellendi.";
        } else {
            $hata = "Mevcut şifreniz hatalı.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Profil - Şifre Değiştir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container-fluid">
            <a class="navbar-brand" href="panel.php">Point Güvenlik CRM</a>
            <div class="d-flex text-white align-items-center">
                <a href="panel.php" class="btn btn-secondary btn-sm me-2">Panele Dön</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Çıkış</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">🔒 Şifre Değiştir</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($mesaj): ?><div class="alert alert-success"><?= $mesaj ?></div><?php endif; ?>
                        <?php if ($hata): ?><div class="alert alert-danger"><?= $hata ?></div><?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Mevcut Şifreniz</label>
                                <input type="password" name="mevcut_sifre" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Yeni Şifre</label>
                                <input type="password" name="yeni_sifre" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Yeni Şifre (Tekrar)</label>
                                <input type="password" name="yeni_sifre_tekrar" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Şifremi Güncelle</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>