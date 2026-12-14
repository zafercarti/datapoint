<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: panel.php"); exit;
}

$mesaj = '';
$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $ad_soyad = trim($_POST['ad_soyad']);
    $eposta = trim($_POST['eposta']);
    $password = $_POST['password'];
    $secili_subeler = $_POST['subeler'] ?? []; // Dizi olarak gelir
    
    if (empty($username) || empty($ad_soyad) || empty($eposta) || empty($password)) {
        $hata = "Lütfen tüm alanları doldurun.";
    } else {
        $stmt = $db->prepare("SELECT id FROM crm_users WHERE username = ? OR eposta = ?");
        $stmt->execute([$username, $eposta]);
        if ($stmt->fetch()) {
            $hata = "Bu kullanıcı adı veya e-posta zaten kullanılıyor.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Kullanıcıyı kaydet
            $stmt = $db->prepare("INSERT INTO crm_users (username, ad_soyad, eposta, password_hash, role, onay_durumu, active) VALUES (?, ?, ?, ?, 'user', 'onaylandi', 1)");
            $stmt->execute([$username, $ad_soyad, $eposta, $hash]);
            
            $yeni_kullanici_id = $db->lastInsertId();

            // Seçilen şubeleri ara tabloya kaydet
            if (!empty($secili_subeler)) {
                $stmt_sube = $db->prepare("INSERT INTO kullanici_subeler (kullanici_id, sube_id) VALUES (?, ?)");
                foreach ($secili_subeler as $sube_id) {
                    $stmt_sube->execute([$yeni_kullanici_id, $sube_id]);
                }
            }

            $mesaj = "<b>Harika!</b> Kullanıcı başarıyla oluşturuldu ve <b>aktif edildi</b>. <br><br>
                      Personel artık sisteme şu bilgilerle giriş yapabilir:<br>
                      <b>Kullanıcı Adı:</b> $username<br>
                      <b>Şifre:</b> $password";
        }
    }
}

// Şubeleri çek
$subeler = $db->query("SELECT * FROM subeler")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yeni Kullanıcı Ekle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="panel.php"><i class="fas fa-shield-alt me-2"></i>Point Güvenlik Kursu</a>
            <div class="d-flex text-white align-items-center">
                <a href="kullanicilar.php" class="btn btn-outline-light btn-sm me-2">Kullanıcılara Dön</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Çıkış</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold text-dark mb-0">Yeni Kullanıcı (Personel) Ekle</h4>
                </div>

                <?php if ($hata): ?>
                    <div class="alert alert-danger shadow-sm"><i class="fas fa-exclamation-circle me-2"></i><?= $hata ?></div>
                <?php endif; ?>
                <?php if ($mesaj): ?>
                    <div class="alert alert-success shadow-sm fs-5"><i class="fas fa-check-circle me-2"></i><?= $mesaj ?></div>
                <?php endif; ?>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Adı Soyadı (Eğitim Danışmanı) <span class="text-danger">*</span></label>
                                <input type="text" name="ad_soyad" class="form-control" required placeholder="Örn: Ahmet Yılmaz">
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Kullanıcı Adı <span class="text-danger">*</span></label>
                                    <input type="text" name="username" class="form-control" required placeholder="Örn: ahmet.yilmaz">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">E-posta Adresi <span class="text-danger">*</span></label>
                                    <input type="email" name="eposta" class="form-control" required placeholder="ahmet@ornek.com">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Sisteme Giriş Şifresi <span class="text-danger">*</span></label>
                                <input type="text" name="password" class="form-control" required placeholder="Güvenli bir şifre belirleyin">
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Görev Yapacağı Şubeler <span class="text-danger">*</span></label>
                                <select name="subeler[]" class="form-select" multiple size="5" required>
                                    <?php foreach($subeler as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['sube_adi']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-primary fw-bold mt-1 d-block"><i class="fas fa-info-circle"></i> Birden fazla şube seçmek için <b>Ctrl</b> (Mac için <b>Command</b>) tuşuna basılı tutarak tıklayın.</small>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                                <i class="fas fa-user-plus me-2"></i> Kullanıcıyı Oluştur ve Aktif Et
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>