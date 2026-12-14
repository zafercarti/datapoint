<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$id = $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad_soyad = trim($_POST['ad_soyad']);
    $tc_kimlik = trim($_POST['tc_kimlik']);
    $e_devlet_sifre = trim($_POST['e_devlet_sifre']);
    $egitim_turu = $_POST['egitim_turu'];
    $hastane_adi = trim($_POST['hastane_adi']);
    $son_durum = $_POST['son_durum'];
    $danisman_adi = trim($_POST['danisman_adi']);

    // Eğer durum "Randevu Alınacak" ise tarihleri NULL yap
    $randevu_tarihi = NULL;
    $tahmini_rapor_cikis = NULL;

    if ($son_durum !== 'Randevu Alınacak') {
        $randevu_tarihi = !empty($_POST['randevu_tarihi']) ? $_POST['randevu_tarihi'] : NULL;
        $tahmini_rapor_cikis = !empty($_POST['tahmini_rapor_cikis']) ? $_POST['tahmini_rapor_cikis'] : NULL;
    }

    $stmt = $db->prepare("UPDATE saglik_raporlari SET ad_soyad=?, tc_kimlik=?, e_devlet_sifre=?, egitim_turu=?, hastane_adi=?, randevu_tarihi=?, tahmini_rapor_cikis=?, son_durum=?, danisman_adi=? WHERE id=?");
    $stmt->execute([$ad_soyad, $tc_kimlik, $e_devlet_sifre, $egitim_turu, $hastane_adi, $randevu_tarihi, $tahmini_rapor_cikis, $son_durum, $danisman_adi, $id]);
    
    header("Location: saglik.php?durum=guncellendi");
    exit;
}

$stmt = $db->prepare("SELECT * FROM saglik_raporlari WHERE id = ?");
$stmt->execute([$id]);
$k = $stmt->fetch();
if (!$k) { die("Kayıt bulunamadı."); }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sağlık Raporu Düzenle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <div class="container mt-4 mb-5" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-dark mb-0">Sağlık Raporu Düzenle</h4>
            <a href="saglik.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Geri Dön</a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Ad Soyad</label>
                            <input type="text" name="ad_soyad" class="form-control" value="<?= htmlspecialchars($k['ad_soyad']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">T.C. Kimlik No</label>
                            <input type="text" name="tc_kimlik" class="form-control" value="<?= htmlspecialchars($k['tc_kimlik']) ?>" required maxlength="11">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">E-Devlet / E-Nabız Şifresi</label>
                            <input type="text" name="e_devlet_sifre" class="form-control" value="<?= htmlspecialchars($k['e_devlet_sifre']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Eğitim Türü</label>
                            <select name="egitim_turu" class="form-select">
                                <option value="Silahsız" <?= ($k['egitim_turu'] == 'Silahsız') ? 'selected' : '' ?>>Silahsız</option>
                                <option value="Silahlı" <?= ($k['egitim_turu'] == 'Silahlı') ? 'selected' : '' ?>>Silahlı</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Hastane Adı</label>
                            <input type="text" name="hastane_adi" class="form-control" value="<?= htmlspecialchars($k['hastane_adi'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Son Durum</label>
                            <select name="son_durum" class="form-select" id="son_durum">
                                <option value="Randevu Alınacak" <?= ($k['son_durum'] == 'Randevu Alınacak') ? 'selected' : '' ?>>Randevu Alınacak</option>
                                <option value="Randevu Alındı" <?= ($k['son_durum'] == 'Randevu Alındı') ? 'selected' : '' ?>>Randevu Alındı</option>
                                <option value="Çıktı" <?= ($k['son_durum'] == 'Çıktı') ? 'selected' : '' ?>>Çıktı</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3" id="tarih_alani">
                        <div class="col-md-6">
                            <label class="form-label text-primary fw-bold">Randevu Tarihi *</label>
                            <input type="date" name="randevu_tarihi" class="form-control" id="randevu_tarihi" value="<?= $k['randevu_tarihi'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-primary fw-bold">Tahmini Rapor Çıkış Tarihi *</label>
                            <input type="datetime-local" name="tahmini_rapor_cikis" class="form-control" id="tahmini_rapor_cikis" value="<?= $k['tahmini_rapor_cikis'] ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Kaydı Giren Danışman</label>
                        <input type="text" name="danisman_adi" class="form-control" value="<?= htmlspecialchars($k['danisman_adi'] ?? '') ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold"><i class="fas fa-save me-2"></i> Değişiklikleri Kaydet</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const sonDurum = document.getElementById('son_durum');
        const tarihAlani = document.getElementById('tarih_alani');
        const randevuTarihi = document.getElementById('randevu_tarihi');
        const tahminiCikis = document.getElementById('tahmini_rapor_cikis');

        function durumKontrol() {
            if (sonDurum.value === 'Randevu Alınacak') {
                tarihAlani.style.display = 'none';
                randevuTarihi.required = false;
                tahminiCikis.required = false;
            } else {
                tarihAlani.style.display = 'flex';
                randevuTarihi.required = true;
                tahminiCikis.required = true;
            }
        }

        sonDurum.addEventListener('change', durumKontrol);
        durumKontrol(); // Sayfa yüklendiğinde çalıştır
    </script>
</body>
</html>