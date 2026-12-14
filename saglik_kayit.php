<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$hata = '';

// Tüm şubeleri çek (Admin seçebilsin diye)
$subeler = $db->query("SELECT * FROM subeler")->fetchAll();
$is_admin = ($_SESSION['role'] === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad_soyad = trim($_POST['ad_soyad']);
    $tc_kimlik = trim($_POST['tc_kimlik']);
    $e_devlet_sifre = trim($_POST['e_devlet_sifre']);
    $egitim_turu = $_POST['egitim_turu'];
    $hastane_adi = trim($_POST['hastane_adi']);
    $son_durum = $_POST['son_durum'];
    $danisman_adi = trim($_POST['danisman_adi']);
    
    // Şube ID Kontrolü
    if ($is_admin) {
        $sube_id = $_POST['sube_id'] ?? NULL;
    } else {
        // Personel için oturumdaki şubeyi al, eğer yoksa ilk atandığı şubeyi al
        $sube_id = $_SESSION['sube_id'];
        if (empty($sube_id)) {
            $stmt_atandi = $db->prepare("SELECT sube_id FROM kullanici_subeler WHERE kullanici_id = ? LIMIT 1");
            $stmt_atandi->execute([$_SESSION['user_id']]);
            $sube_id = $stmt_atandi->fetchColumn();
        }
    }

    // Eğer durum "Randevu Alınacak" ise tarihleri NULL yap
    $randevu_tarihi = NULL;
    $tahmini_rapor_cikis = NULL;

    if ($son_durum !== 'Randevu Alınacak') {
        $randevu_tarihi = !empty($_POST['randevu_tarihi']) ? $_POST['randevu_tarihi'] : NULL;
        $tahmini_rapor_cikis = !empty($_POST['tahmini_rapor_cikis']) ? $_POST['tahmini_rapor_cikis'] : NULL;
    }

    if (empty($ad_soyad) || empty($tc_kimlik) || empty($e_devlet_sifre) || empty($danisman_adi) || empty($sube_id)) {
        $hata = "Lütfen zorunlu alanları ve şube seçimini doldurun.";
    } else {
        $stmt = $db->prepare("INSERT INTO saglik_raporlari (sube_id, ad_soyad, tc_kimlik, e_devlet_sifre, egitim_turu, hastane_adi, randevu_tarihi, tahmini_rapor_cikis, son_durum, olusturan_kullanici_id, danisman_adi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$sube_id, $ad_soyad, $tc_kimlik, $e_devlet_sifre, $egitim_turu, $hastane_adi, $randevu_tarihi, $tahmini_rapor_cikis, $son_durum, $_SESSION['user_id'], $danisman_adi]);
        
        header("Location: saglik.php?durum=eklendi");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sağlık Raporu Ekle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <div class="container mt-4 mb-5" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-dark mb-0">Yeni Sağlık Raporu Kaydı</h4>
            <a href="saglik.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Geri Dön</a>
        </div>

        <?php if ($hata): ?><div class="alert alert-danger shadow-sm"><?= $hata ?></div><?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form method="POST">
                    
                    <!-- EĞER ADMIN GİRİŞ YAPTIYSA ŞUBE SEÇİMİ GÖZÜKSÜN -->
                    <?php if($is_admin): ?>
                    <div class="mb-3 p-3 bg-light rounded border border-primary border-opacity-25">
                        <label class="form-label text-primary fw-bold">İşlem Yapılan Şube <span class="text-danger">*</span></label>
                        <select name="sube_id" class="form-select border-primary" required>
                            <option value="">Şube Seçiniz...</option>
                            <?php foreach($subeler as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['sube_adi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Ad Soyad <span class="text-danger">*</span></label>
                            <input type="text" name="ad_soyad" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">T.C. Kimlik No <span class="text-danger">*</span></label>
                            <input type="text" name="tc_kimlik" class="form-control" required maxlength="11">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">E-Devlet / E-Nabız Şifresi <span class="text-danger">*</span></label>
                            <input type="text" name="e_devlet_sifre" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Eğitim Türü <span class="text-danger">*</span></label>
                            <select name="egitim_turu" class="form-select" required>
                                <option value="Silahsız">Silahsız</option>
                                <option value="Silahlı">Silahlı</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Hastane Adı</label>
                            <input type="text" name="hastane_adi" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Son Durum <span class="text-danger">*</span></label>
                            <select name="son_durum" class="form-select" id="son_durum" required>
                                <option value="Randevu Alınacak">Randevu Alınacak</option>
                                <option value="Randevu Alındı">Randevu Alındı</option>
                                <option value="Çıktı">Çıktı</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3" id="tarih_alani" style="display: none;">
                        <div class="col-md-6">
                            <label class="form-label text-primary fw-bold">Randevu Tarihi *</label>
                            <input type="date" name="randevu_tarihi" class="form-control" id="randevu_tarihi">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-primary fw-bold">Tahmini Rapor Çıkış Tarihi/Saati *</label>
                            <!-- Tarih ve saat girebilmek için datetime-local kullanıyoruz -->
                            <input type="datetime-local" name="tahmini_rapor_cikis" class="form-control" id="tahmini_rapor_cikis">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Kaydı Giren Eğitim Danışmanı <span class="text-danger">*</span></label>
                        <input type="text" name="danisman_adi" class="form-control" required placeholder="Adınızı yazın...">
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-bold"><i class="fas fa-save me-2"></i> Kaydı Oluştur</button>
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
                randevuTarihi.value = ''; 
                tahminiCikis.value = ''; 
            } else {
                tarihAlani.style.display = 'flex';
                randevuTarihi.required = true;
                tahminiCikis.required = true;
            }
        }

        sonDurum.addEventListener('change', durumKontrol);
        durumKontrol();
    </script>
</body>
</html>