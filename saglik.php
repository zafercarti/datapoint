<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$is_admin = ($_SESSION['role'] === 'admin');
$filtre_sube_id = $is_admin ? ($_GET['sube_id'] ?? '') : $_SESSION['sube_id'];

// Kullanıcının atandığı şubeleri çek
$stmt_atandi = $db->prepare("SELECT sube_id FROM kullanici_subeler WHERE kullanici_id = ?");
$stmt_atandi->execute([$_SESSION['user_id']]);
$atandigi_subeler = $stmt_atandi->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT s.*, sb.sube_adi FROM saglik_raporlari s LEFT JOIN subeler sb ON s.sube_id = sb.id WHERE 1=1";
$params = [];

if (!$is_admin) {
    if (count($atandigi_subeler) > 0) {
        $inQuery = implode(',', array_fill(0, count($atandigi_subeler), '?'));
        $sql .= " AND s.sube_id IN ($inQuery)";
        $params = array_merge($params, $atandigi_subeler);
    } else {
        $sql .= " AND s.sube_id = 0";
    }
} else if (!empty($filtre_sube_id)) {
    $sql .= " AND s.sube_id = ?";
    $params[] = $filtre_sube_id;
}

$sql .= " ORDER BY s.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$tum_raporlar = $stmt->fetchAll();

$randevu_alinacaklar = [];
$suresi_gelenler = [];
$normal_liste = [];

$simdi = date('Y-m-d H:i:s'); // Tarih ve saat kontrolü için

foreach($tum_raporlar as $r) {
    if ($r['son_durum'] == 'Randevu Alınacak') {
        $randevu_alinacaklar[] = $r;
    } elseif ($r['son_durum'] == 'Randevu Alındı') {
        // Tahmini çıkış tarihi ve saati gelmiş mi kontrol et
        if (!empty($r['tahmini_rapor_cikis']) && $r['tahmini_rapor_cikis'] <= $simdi) {
            $suresi_gelenler[] = $r;
        } else {
            $normal_liste[] = $r;
        }
    } else {
        // Çıktı olanlar normal listeye gider
        $normal_liste[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sağlık Raporu Takip</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Kırmızı Yanıp Sönme (Randevu Alınacak) */
        @keyframes blinkRed { 0% { background-color: #fee2e2; } 50% { background-color: #fca5a5; } 100% { background-color: #fee2e2; } }
        .alarm-randevu { animation: blinkRed 1.5s infinite; font-weight: bold; }
        
        /* Mavi Yanıp Sönme (Süresi Gelenler) */
        @keyframes blinkBlue { 0% { background-color: #e0f2fe; } 50% { background-color: #7dd3fc; } 100% { background-color: #e0f2fe; } }
        .alarm-suresi-gelen { animation: blinkBlue 1.5s infinite; font-weight: bold; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="panel.php"><i class="fas fa-shield-alt me-2"></i>Point Güvenlik Kursu</a>
            <div class="d-flex text-white align-items-center">
                <?php if($is_admin): ?>
                    <a href="raporlar.php" class="btn btn-warning btn-sm me-3 fw-bold">📊 Raporlar</a>
                <?php endif; ?>
                <span class="me-3 fs-6"><b><?= htmlspecialchars($_SESSION['username']) ?></b></span>
                <a href="logout.php" class="btn btn-danger btn-sm">Çıkış</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-dark mb-0">🩺 Sağlık Raporu Takip Sistemi</h4>
            <a href="saglik_kayit.php" class="btn btn-success fw-bold"><i class="fas fa-plus me-1"></i> Yeni Kayıt Ekle</a>
        </div>

        <?php if (isset($_GET['durum']) && $_GET['durum'] == 'eklendi'): ?>
                <?php if (isset($_GET['durum']) && $_GET['durum'] == 'silindi'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-trash-alt me-2"></i> Sağlık raporu kaydı başarıyla silindi.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
            <div class="alert alert-success alert-dismissible fade show">Kayıt başarıyla eklendi.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- 1. ÖNEMLİ HATIRLATMA: RANDEVU ALINACAKLAR (KIRMIZI) -->
        <?php if (count($randevu_alinacaklar) > 0): ?>
            <div class="card mb-4 border-danger shadow-sm">
                <div class="card-header bg-danger text-white fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> ÖNEMLİ HATIRLATMA: RANDEVU ALINMASI GEREKİYOR!</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0 align-middle">
                            <thead><tr><th>Şube</th><th>Ad Soyad</th><th>T.C.</th><th>Eğitim Türü</th><th>İşlem</th></tr></thead>
                            <tbody>
                                <?php foreach($randevu_alinacaklar as $a): ?>
                                <tr class="alarm-randevu">
                                    <td><?= htmlspecialchars($a['sube_adi'] ?? '-') ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($a['ad_soyad']) ?></td>
                                    <td><?= htmlspecialchars($a['tc_kimlik']) ?></td>
                                    <td><?= htmlspecialchars($a['egitim_turu']) ?></td>
<td>
    <div class="d-flex gap-1">
        <a href="saglik_duzenle.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-dark">Randevu Al</a>
        <?php if($is_admin): ?>
        <a href="saglik_sil.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Silmek istediğinize emin misiniz?');"><i class="fas fa-trash"></i></a>
        <?php endif; ?>
    </div>
</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- 2. SÜRESİ GELENLER (MAVİ) -->
        <?php if (count($suresi_gelenler) > 0): ?>
            <div class="card mb-4 border-info shadow-sm">
                <div class="card-header bg-info text-dark fw-bold"><i class="fas fa-bell me-2"></i> KURSİYERİ ARAYIN: RAPOR ÇIKIŞ SÜRESİ GELDİ!</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0 align-middle">
                            <thead><tr><th>Şube</th><th>Ad Soyad</th><th>T.C.</th><th>Hastane</th><th>Tahmini Çıkış Zamanı</th><th>İşlem</th></tr></thead>
                            <tbody>
                                <?php foreach($suresi_gelenler as $a): ?>
                                <tr class="alarm-suresi-gelen">
                                    <td><?= htmlspecialchars($a['sube_adi'] ?? '-') ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($a['ad_soyad']) ?></td>
                                    <td><?= htmlspecialchars($a['tc_kimlik']) ?></td>
                                    <td><?= htmlspecialchars($a['hastane_adi'] ?? '-') ?></td>
                                    <td class="text-primary fw-bold"><?= date('d.m.Y H:i', strtotime($a['tahmini_rapor_cikis'])) ?></td>
                                    <td><a href="saglik_duzenle.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-primary">Çıktı Ver / Ara</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- 3. GENEL LİSTE -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Tüm Kayıtlar</div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Şube</th>
                            <th>Ad Soyad</th>
                            <th>T.C. Kimlik</th>
                            <th>Eğitim Türü</th>
                            <th>Hastane</th>
                            <th>Randevu Tarihi</th>
                            <th>Tahmini Çıkış</th>
                            <th>Durum</th>
                            <th>Danışman</th>
                            <th>İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($normal_liste as $r): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($r['sube_adi'] ?? '-') ?></span></td>
                            <td class="fw-bold"><?= htmlspecialchars($r['ad_soyad']) ?></td>
                            <td><?= htmlspecialchars($r['tc_kimlik']) ?></td>
                            <td><?= htmlspecialchars($r['egitim_turu']) ?></td>
                            <td><?= htmlspecialchars($r['hastane_adi'] ?? '-') ?></td>
                            <td><?= $r['randevu_tarihi'] ? date('d.m.Y', strtotime($r['randevu_tarihi'])) : '-' ?></td>
                            <td><?= $r['tahmini_rapor_cikis'] ? date('d.m.Y H:i', strtotime($r['tahmini_rapor_cikis'])) : '-' ?></td>
                            <td>
                                <?php 
                                $badge = 'danger';
                                if($r['son_durum'] == 'Randevu Alındı') $badge = 'info';
                                // ÇIKTI İSE YEŞİL YAPIYORUZ
                                if($r['son_durum'] == 'Çıktı') $badge = 'success'; 
                                ?>
                                <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($r['son_durum']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($r['danisman_adi'] ?? '-') ?></td>
<td>
    <div class="d-flex gap-1 justify-content-center">
        <a href="saglik_duzenle.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Düzenle">
            <i class="fas fa-edit"></i>
        </a>
        <?php if($is_admin): ?>
        <a href="saglik_sil.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger" title="Kaydı Sil" onclick="return confirm('Bu sağlık raporu kaydını kalıcı olarak silmek istediğinize emin misiniz?');">
            <i class="fas fa-trash-alt"></i>
        </a>
        <?php endif; ?>
    </div>
</td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($normal_liste)): ?>
                            <tr><td colspan="10" class="text-center py-4 text-muted">Listelenecek kayıt bulunmuyor.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>