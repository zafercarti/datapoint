<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$id = $_GET['id'] ?? 0;
$mesaj = '';
$hata = '';

// 1. ADIM: MEVCUT KAYDI GÜNCELLEME VE ŞUBE TRANSFERİ
if (isset($_POST['kaydi_guncelle'])) {
    $ad_soyad = trim($_POST['ad_soyad']);
    $telefon = trim($_POST['telefon']);
    $kaynak = trim($_POST['kaynak']);
    $guncel_durum = trim($_POST['guncel_durum']);
    $sonuc = trim($_POST['sonuc']);
    
    // YENİ EKLENEN: ŞUBE TRANSFERİ
    $yeni_sube_id = $_POST['sube_id'] ?? $_SESSION['sube_id'];

    $sonraki_arama_tarihi = NULL;
    if ($sonuc === 'TEKRAR ARA') {
        $arama_tarihi = $_POST['sonraki_arama_tarihi'] ?? '';
        $arama_saati = $_POST['sonraki_arama_saati'] ?? '';
        if (!empty($arama_tarihi) && !empty($arama_saati)) {
            $sonraki_arama_tarihi = $arama_tarihi . ' ' . $arama_saati . ':00';
        }
    }

    // Kaydı güncelle (sube_id değişikliği buradadır)
    $stmt = $db->prepare("UPDATE adaylar SET ad_soyad=?, telefon=?, kaynak=?, guncel_durum=?, sonuc=?, sonraki_arama_tarihi=?, sube_id=? WHERE id=?");
    $stmt->execute([$ad_soyad, $telefon, $kaynak, $guncel_durum, $sonuc, $sonraki_arama_tarihi, $yeni_sube_id, $id]);
    
    $mesaj = "Müşteri bilgileri ve şube bilgisi başarıyla güncellendi.";
}

// 2. ADIM: YENİ GÖRÜŞME NOTU EKLEME (VE ŞUBEYİ KORUMA)
if (isset($_POST['not_ekle'])) {
    $yeni_not = trim($_POST['yeni_not']);
    
    // Eğer not eklenirken formdan bir şube seçildiyse, o şubeyi de güncelle
    if (isset($_POST['sube_id'])) {
        $stmt_sube = $db->prepare("UPDATE adaylar SET sube_id = ? WHERE id = ?");
        $stmt_sube->execute([$_POST['sube_id'], $id]);
    }

    if (!empty($yeni_not)) {
        $stmt = $db->prepare("INSERT INTO gorusmeler (aday_id, gorusme_notu, kullanici_id) VALUES (?, ?, ?)");
        $stmt->execute([$id, $yeni_not, $_SESSION['user_id']]);
        $mesaj = "Yeni görüşme notu başarıyla eklendi ve şube bilgisi güncellendi.";
    } else {
        $hata = "Not içeriği boş olamaz.";
    }
}

// Verileri Çek
$stmt = $db->prepare("SELECT * FROM adaylar WHERE id = ?");
$stmt->execute([$id]);
$aday = $stmt->fetch();
if (!$aday) { die("Kayıt bulunamadı."); }

// Tüm Şubeleri Çek (Transfer menüsü için)
$subeler = $db->query("SELECT * FROM subeler")->fetchAll();

// Görüşme Geçmişini Çek
$stmt_gecmis = $db->prepare("SELECT g.*, u.username FROM gorusmeler g JOIN crm_users u ON g.kullanici_id = u.id WHERE g.aday_id = ? ORDER BY g.id DESC");
$stmt_gecmis->execute([$id]);
$gecmis = $stmt_gecmis->fetchAll();
$toplam_gorusme = count($gecmis);

$mevcut_tarih = $aday['sonraki_arama_tarihi'] ? date('Y-m-d', strtotime($aday['sonraki_arama_tarihi'])) : '';
$mevcut_saat = $aday['sonraki_arama_tarihi'] ? date('H:i', strtotime($aday['sonraki_arama_tarihi'])) : '';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kayıt Detayı ve Transfer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .timeline { border-left: 3px solid #0d6efd; padding-left: 20px; margin-left: 10px; }
        .timeline-item { position: relative; margin-bottom: 20px; }
        .timeline-item::before {
            content: ''; position: absolute; left: -28px; top: 5px;
            width: 14px; height: 14px; border-radius: 50%; background: #0d6efd; border: 2px solid #fff;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-dark mb-0">Kayıt İncele: <?= htmlspecialchars($aday['ad_soyad']) ?></h4>
            <a href="panel.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Geri Dön</a>
        </div>
        
        <?php if ($mesaj): ?><div class="alert alert-success shadow-sm"><i class="fas fa-check-circle me-2"></i><?= $mesaj ?></div><?php endif; ?>
        <?php if ($hata): ?><div class="alert alert-danger shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?= $hata ?></div><?php endif; ?>

        <div class="row">
            <!-- SOL TARAF: MÜŞTERİ BİLGİLERİNİ GÜNCELLE VE TRANSFER ET -->
            <div class="col-md-6">
                <div class="card shadow-sm h-100 border-0">
                    <div class="card-header bg-dark text-white fw-bold">Müşteri Bilgilerini Güncelle</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Ad Soyad</label>
                                    <input type="text" name="ad_soyad" class="form-control" value="<?= htmlspecialchars($aday['ad_soyad']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Telefon</label>
                                    <input type="text" name="telefon" class="form-control" value="<?= htmlspecialchars($aday['telefon']) ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Kaynak</label>
                                    <select name="kaynak" class="form-select">
                                        <?php 
                                        $kaynaklar = ["Tavsiye", "Broşür", "Eski Öğrenci", "Facebook", "Google Araması", "Instagram", "Web Sitemizden", "Diğer"];
                                        foreach($kaynaklar as $k) {
                                            $sel = ($aday['kaynak'] == $k) ? 'selected' : '';
                                            echo "<option value='$k' $sel>$k</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Güncel Durum</label>
                                    <select name="guncel_durum" class="form-select">
                                        <?php 
                                        $durumlar = ["KONUMU BİLİYOR", "GÖNDERİLDİ", "GÖNDERİLMEDİ"];
                                        foreach($durumlar as $d) {
                                            $sel = ($aday['guncel_durum'] == $d) ? 'selected' : '';
                                            echo "<option value='$d' $sel>$d</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Sonuç</label>
                                    <select name="sonuc" class="form-select" id="sonucSelect">
                                        <?php 
                                        $sonuclar = ["KAYIT OLDU", "KAYIT KAPANDI", "TEKRAR ARA"];
                                        foreach($sonuclar as $s) {
                                            $sel = ($aday['sonuc'] == $s) ? 'selected' : '';
                                            echo "<option value='$s' $sel>$s</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-6" id="aramaZamaniAlani" style="<?= ($aday['sonuc'] == 'TEKRAR ARA') ? '' : 'display: none;' ?>">
                                    <label class="form-label text-danger fw-bold">Sonraki Arama Zamanı *</label>
                                    <div class="d-flex gap-2">
                                        <input type="date" name="sonraki_arama_tarihi" class="form-control" value="<?= $mevcut_tarih ?>" id="aramaTarihi">
                                        <input type="time" name="sonraki_arama_saati" class="form-control" value="<?= $mevcut_saat ?>" id="aramaSaati">
                                    </div>
                                </div>
                            </div>

                            <!-- ŞUBE TRANSFER ALANI -->
                            <div class="mb-4 p-3 bg-light rounded border border-warning border-opacity-50">
                                <label class="form-label text-warning fw-bold"><i class="fas fa-exchange-alt me-1"></i> Müşteriyi Şube Değiştir (Transfer Et)</label>
                                <select name="sube_id" class="form-select border-warning fw-bold">
                                    <?php foreach($subeler as $s): ?>
                                        <option value="<?= $s['id'] ?>" <?= ($aday['sube_id'] == $s['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($s['sube_adi']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted mt-1 d-block">Müşteri burada seçtiğiniz şubenin listesine aktarılır.</small>
                            </div>

                            <button type="submit" name="kaydi_guncelle" class="btn btn-primary w-100 fw-bold shadow-sm">Bilgileri ve Şubeyi Güncelle</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- SAĞ TARAF: GÖRÜŞME GEÇMİŞİ VE YENİ NOT EKLE -->
            <div class="col-md-6">
                <div class="card shadow-sm h-100 border-0">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <span class="fw-bold">Görüşme Geçmişi</span>
                        <span class="badge bg-warning text-dark fs-6">
                            <?php 
                            if ($toplam_gorusme == 0) echo "Hiç Görüşülmedi";
                            elseif ($toplam_gorusme == 1) echo "⭐ 1. Görüşme";
                            elseif ($toplam_gorusme == 2) echo "⭐⭐ 2. Görüşme";
                            else echo "⭐⭐⭐ " . $toplam_gorusme . " Görüşme";
                            ?>
                        </span>
                    </div>
                    <div class="card-body">
                        
                        <form method="POST" class="mb-4 bg-light p-3 rounded border">
                            <!-- Gizli input: Not eklerken de şube değişikliğinin kaybolmaması için -->
                            <input type="hidden" name="sube_id" value="<?= $aday['sube_id'] ?>">

                            <label class="form-label fw-bold">Yeni Arama / Görüşme Notu Ekle</label>
                            <textarea name="yeni_not" class="form-control mb-2" rows="3" placeholder="Örn: 3. kez aradım, wp'den bilgileri attım. Sıcak bakıyor..." required></textarea>
                            <button type="submit" name="not_ekle" class="btn btn-success w-100 fw-bold shadow-sm">+ Notu Kaydet</button>
                        </form>

                        <h6 class="fw-bold mb-3 text-secondary">Geçmiş Görüşmeler</h6>
                        <div class="timeline">
                            <?php if(empty($gecmis)): ?>
                                <p class="text-muted fst-italic">Henüz geçmiş görüşme notu yok.</p>
                            <?php endif; ?>
                            
                            <?php foreach($gecmis as $g): ?>
                                <div class="timeline-item">
                                    <small class="text-muted fw-bold"><?= date('d.m.Y H:i', strtotime($g['created_at'])) ?> - <span class="text-primary"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($g['username']) ?></span></small>
                                    <div class="bg-white p-2 border rounded mt-1 shadow-sm">
                                        <?= nl2br(htmlspecialchars($g['gorusme_notu'])) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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