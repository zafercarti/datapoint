<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$hata = '';
$is_admin = ($_SESSION['role'] === 'admin');

// Admin ise şubeleri çek
$subeler = [];
if ($is_admin) {
    $subeler = $db->query("SELECT * FROM subeler")->fetchAll();
} else {
    // Personel ise atandığı şubeyi bul
    $stmt_atandi = $db->prepare("SELECT sube_id FROM kullanici_subeler WHERE kullanici_id = ? LIMIT 1");
    $stmt_atandi->execute([$_SESSION['user_id']]);
    $personel_sube_id = $stmt_atandi->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad_soyad = trim($_POST['ad_soyad'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $iletisim_kanali = trim($_POST['iletisim_kanali'] ?? 'Telefon');
    $kaynak = trim($_POST['kaynak'] ?? '');
    $guncel_durum = trim($_POST['guncel_durum'] ?? '');
    $sonuc = trim($_POST['sonuc'] ?? '');
    $gorusme_notu = trim($_POST['gorusme_notu'] ?? '');
    $danisman_adi = trim($_POST['danisman_adi'] ?? ''); 
    $kayit_tarihi = date('Y-m-d');
    
    // ŞUBE ID BELİRLEME MANTIĞI
    if ($is_admin) {
        $sube_id = $_POST['sube_id'] ?? NULL;
    } else {
        $sube_id = $_SESSION['sube_id'] ?? $personel_sube_id;
    }

    // Tekrar Ara ise tarih ve saat zorunlu
    $sonraki_arama_tarihi = NULL;
    if ($sonuc === 'TEKRAR ARA') {
        $arama_tarihi = $_POST['sonraki_arama_tarihi'] ?? '';
        $arama_saati = $_POST['sonraki_arama_saati'] ?? '';
        
        if (empty($arama_tarihi) || empty($arama_saati)) {
            $hata = "Lütfen 'Tekrar Ara' için bir tarih ve saat belirtin.";
        } else {
            $sonraki_arama_tarihi = $arama_tarihi . ' ' . $arama_saati . ':00';
        }
    }

    if (empty($ad_soyad) || empty($telefon)) {
        $hata = "Ad Soyad ve Telefon alanları zorunludur.";
    } elseif (empty($danisman_adi)) {
        $hata = "Lütfen kaydı giren eğitim danışmanının adını yazın.";
    } elseif (empty($sube_id)) {
        $hata = "Şube bilgisi bulunamadı. Lütfen yöneticinize başvurun.";
    } elseif (empty($hata)) {
        try {
            $db->beginTransaction();

            // 1. Adayı kaydet
            $stmt = $db->prepare("INSERT INTO adaylar (sube_id, kayit_tarihi, ad_soyad, telefon, iletisim_kanali, kaynak, guncel_durum, sonuc, sonraki_arama_tarihi, olusturan_kullanici_id, danisman_adi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$sube_id, $kayit_tarihi, $ad_soyad, $telefon, $iletisim_kanali, $kaynak, $guncel_durum, $sonuc, $sonraki_arama_tarihi, $_SESSION['user_id'], $danisman_adi]);
            
            $aday_id = $db->lastInsertId();

            // 2. Görüşme notu ekle
            if (!empty($gorusme_notu)) {
                $stmt2 = $db->prepare("INSERT INTO gorusmeler (aday_id, gorusme_notu, durum_guncellemesi, kullanici_id) VALUES (?, ?, ?, ?)");
                $stmt2->execute([$aday_id, $gorusme_notu, $sonuc, $_SESSION['user_id']]);
            }

            $db->commit();
            header("Location: panel.php?durum=eklendi");
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $hata = "Hata: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yeni Kayıt Ekle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <div class="container mt-4 mb-5" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-dark mb-0">Yeni Müşteri/Aday Ekle</h4>
            <a href="panel.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Geri Dön</a>
        </div>

        <?php if ($hata): ?>
            <div class="alert alert-danger shadow-sm">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($hata) ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form method="POST" id="kayitForm">
                    
                    <!-- ADMIN İÇİN ŞUBE SEÇİMİ -->
                    <?php if($is_admin): ?>
                    <div class="mb-4 p-3 bg-light rounded border border-primary border-opacity-25">
                        <label class="form-label text-primary fw-bold">İşlem Yapılan Şube <span class="text-danger">*</span></label>
                        <select name="sube_id" class="form-select border-primary" required>
                            <option value="">Şube Seçiniz...</option>
                            <?php foreach($subeler as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['sube_adi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <!-- KAYDI GİREN DANIŞMAN -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="p-3 bg-light rounded border border-primary border-opacity-25">
                                <label class="form-label text-primary fw-bold small mb-1"><i class="fas fa-user-tie me-1"></i> KAYDI GİREN EĞİTİM DANIŞMANI <span class="text-danger">*</span></label>
                                <input type="text" name="danisman_adi" class="form-control border-primary fw-bold text-dark fs-5" required placeholder="Kaydı giren danışman adını yazın...">
                            </div>
                        </div>
                    </div>

                    <!-- 1. SATIR: Temel Bilgiler ve Kanal -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Müşteri Ad Soyad <span class="text-danger">*</span></label>
                            <input type="text" name="ad_soyad" class="form-control" required placeholder="Örn: Ahmet Yılmaz">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Telefon <span class="text-danger">*</span></label>
                            <input type="text" name="telefon" class="form-control" required placeholder="05XX XXX XX XX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">İletişim Kanalı <span class="text-danger">*</span></label>
                            <select name="iletisim_kanali" class="form-select">
                                <option value="Telefon">Telefon Araması</option>
                                <option value="WhatsApp">WhatsApp Yazışması</option>
                            </select>
                        </div>
                    </div>

                    <!-- 2. SATIR: Kaynak ve Durum -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Kaynak</label>
                            <select name="kaynak" class="form-select">
                                <option value="">Seçiniz...</option>
                                <option value="Tavsiye">Tavsiye</option>
                                <option value="Broşür">Broşür</option>
                                <option value="Eski Öğrenci">Eski Öğrenci</option>
                                <option value="Facebook">Facebook</option>
                                <option value="Google Araması">Google Araması</option>
                                <option value="Instagram">Instagram</option>
                                <option value="Web Sitemizden">Web Sitemizden</option>
                                <option value="Diğer">Diğer</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Güncel Durum</label>
                            <select name="guncel_durum" class="form-select">
                                <option value="KONUMU BİLİYOR">KONUMU BİLİYOR</option>
                                <option value="GÖNDERİLDİ">GÖNDERİLDİ</option>
                                <option value="GÖNDERİLMEDİ">GÖNDERİLMEDİ</option>
                            </select>
                        </div>
                    </div>

                    <!-- 3. SATIR: Sonuç ve Tarih/Saat -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Sonuç</label>
                            <select name="sonuc" class="form-select" id="sonucSelect">
                                <option value="KAYIT OLDU">KAYIT OLDU</option>
                                <option value="KAYIT KAPANDI">KAYIT KAPANDI</option>
                                <option value="TEKRAR ARA">TEKRAR ARA</option>
                            </select>
                        </div>
                        
                        <!-- Tekrar Ara seçilince görünecek alan -->
                        <div class="col-md-6" id="aramaZamaniAlani" style="display: none;">
                            <label class="form-label text-danger fw-bold">Sonraki Arama Zamanı <span class="text-danger">*</span></label>
                            <div class="d-flex gap-2">
                                <input type="date" name="sonraki_arama_tarihi" class="form-control" id="aramaTarihi">
                                <input type="time" name="sonraki_arama_saati" class="form-control" id="aramaSaati">
                            </div>
                        </div>
                    </div>

                    <!-- 4. SATIR: Görüşme Notu -->
                    <div class="mb-4">
                        <label class="form-label">Açıklama / İlk Görüşme Notu</label>
                        <textarea name="gorusme_notu" class="form-control" rows="4" placeholder="Müşteri ile ne konuştunuz? Detaylı yazabilirsiniz..."></textarea>
                    </div>

                    <!-- KAYDET BUTONU -->
                    <button type="submit" class="btn btn-success px-5 py-2 fw-bold w-100 shadow-sm" style="font-size: 1.1rem;">
                        <i class="fas fa-save me-2"></i> Müşteriyi Kaydet
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Tekrar Ara seçildiğinde tarih/saat alanını göster ve zorunlu yap
        const sonucSelect = document.getElementById('sonucSelect');
        const aramaZamaniAlani = document.getElementById('aramaZamaniAlani');
        const aramaTarihi = document.getElementById('aramaTarihi');
        const aramaSaati = document.getElementById('aramaSaati');

        sonucSelect.addEventListener('change', function() {
            if (this.value === 'TEKRAR ARA') {
                aramaZamaniAlani.style.display = 'block';
                aramaTarihi.required = true;
                aramaSaati.required = true;
            } else {
                aramaZamaniAlani.style.display = 'none';
                aramaTarihi.required = false;
                aramaSaati.required = false;
            }
        });
    </script>
</body>
</html>