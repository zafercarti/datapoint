<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$is_admin = ($_SESSION['role'] === 'admin');
$sube_adi = "Tüm Şubeler (Admin)";

// Kullanıcının atandığı şubeleri bul
$stmt_atandi = $db->prepare("SELECT sube_id FROM kullanici_subeler WHERE kullanici_id = ?");
$stmt_atandi->execute([$_SESSION['user_id']]);
$atandigi_subeler = $stmt_atandi->fetchAll(PDO::FETCH_COLUMN);

if (!$is_admin && !empty($atandigi_subeler)) {
    $inQuery = implode(',', array_fill(0, count($atandigi_subeler), '?'));
    $stmt_sube = $db->prepare("SELECT GROUP_CONCAT(sube_adi SEPARATOR ', ') as isimler FROM subeler WHERE id IN ($inQuery)");
    $stmt_sube->execute($atandigi_subeler);
    $sube_adi = $stmt_sube->fetchColumn();
}

// Filtre Parametreleri
$kanal = $_GET['kanal'] ?? 'Telefon';
$filtre_sube_id = $is_admin ? ($_GET['sube_id'] ?? '') : '';
$baslangic_tarihi = $_GET['baslangic'] ?? '';
$bitis_tarihi = $_GET['bitis'] ?? '';

// --- TELEFON / WHATSAPP VERİLERİNİ ÇEKME ---
$sql = "SELECT a.*, s.sube_adi FROM adaylar a LEFT JOIN subeler s ON a.sube_id = s.id WHERE a.iletisim_kanali = ?";
$params = [$kanal];
if (!$is_admin) {
    if (count($atandigi_subeler) > 0) {
        $inQuery = implode(',', array_fill(0, count($atandigi_subeler), '?'));
        $sql .= " AND a.sube_id IN ($inQuery)";
        $params = array_merge($params, $atandigi_subeler);
    } else { $sql .= " AND a.sube_id = 0"; }
} else if (!empty($filtre_sube_id)) {
    $sql .= " AND a.sube_id = ?"; $params[] = $filtre_sube_id;
}
if (!empty($baslangic_tarihi)) { $sql .= " AND a.kayit_tarihi >= ?"; $params[] = $baslangic_tarihi; }
if (!empty($bitis_tarihi)) { $sql .= " AND a.kayit_tarihi <= ?"; $params[] = $bitis_tarihi; }
$sql .= " ORDER BY a.id DESC";
$stmt = $db->prepare($sql); $stmt->execute($params); $tum_adaylar = $stmt->fetchAll();

$simdi = date('Y-m-d H:i:s');
$alarmdakiler = []; $normal_adaylar = [];
foreach($tum_adaylar as $aday) {
    if ($aday['sonuc'] == 'TEKRAR ARA' && !empty($aday['sonraki_arama_tarihi']) && $aday['sonraki_arama_tarihi'] <= $simdi) {
        $alarmdakiler[] = $aday;
    } else { $normal_adaylar[] = $aday; }
}

// --- SAĞLIK RAPORU VERİLERİNİ ÇEKME ---
$saglik_sql = "SELECT s.*, sb.sube_adi FROM saglik_raporlari s LEFT JOIN subeler sb ON s.sube_id = sb.id WHERE 1=1";
$saglik_params = [];
if (!$is_admin) {
    if (count($atandigi_subeler) > 0) {
        $inQuery = implode(',', array_fill(0, count($atandigi_subeler), '?'));
        $saglik_sql .= " AND s.sube_id IN ($inQuery)";
        $saglik_params = array_merge($saglik_params, $atandigi_subeler);
    } else { $saglik_sql .= " AND s.sube_id = 0"; }
} else if (!empty($filtre_sube_id)) {
    $saglik_sql .= " AND s.sube_id = ?"; $saglik_params[] = $filtre_sube_id;
}
$saglik_sql .= " ORDER BY s.id DESC";
$stmt_saglik = $db->prepare($saglik_sql); $stmt_saglik->execute($saglik_params); $tum_saglik = $stmt_saglik->fetchAll();

$saglik_randevu_alinacaklar = []; $saglik_suresi_gelenler = []; $saglik_normal_liste = [];
foreach($tum_saglik as $r) {
    if ($r['son_durum'] == 'Randevu Alınacak') { $saglik_randevu_alinacaklar[] = $r; }
    elseif ($r['son_durum'] == 'Randevu Alındı') {
        if (!empty($r['tahmini_rapor_cikis']) && $r['tahmini_rapor_cikis'] <= $simdi) { $saglik_suresi_gelenler[] = $r; }
        else { $saglik_normal_liste[] = $r; }
    } else { $saglik_normal_liste[] = $r; }
}

$subeler = [];
if ($is_admin) { $subeler = $db->query("SELECT * FROM subeler")->fetchAll(); }

function sekmelink($yeni_kanal, $is_admin, $filtre_sube_id, $baslangic, $bitis) {
    $url = "?kanal=" . $yeni_kanal;
    if ($is_admin && !empty($filtre_sube_id)) $url .= "&sube_id=" . $filtre_sube_id;
    if (!empty($baslangic)) $url .= "&baslangic=" . $baslangic;
    if (!empty($bitis)) $url .= "&bitis=" . $bitis;
    return $url;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Point Güvenlik Kursu - Müşteri Kontrol Paneli</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        @keyframes blinkRed { 0% { background-color: #fee2e2; } 50% { background-color: #fca5a5; } 100% { background-color: #fee2e2; } }
        .alarm-randevu { animation: blinkRed 1.5s infinite; font-weight: bold; }
        @keyframes blinkBlue { 0% { background-color: #e0f2fe; } 50% { background-color: #7dd3fc; } 100% { background-color: #e0f2fe; } }
        .alarm-suresi-gelen { animation: blinkBlue 1.5s infinite; font-weight: bold; }
        
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { margin: 15px; font-size: 0.85rem; color: #64748b; }
        .page-link { color: #0f172a; }
        .page-item.active .page-link { background-color: #1e293b; border-color: #1e293b; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="panel.php"><i class="fas fa-shield-alt me-2"></i>Point Güvenlik Kursu</a>
            <div class="d-flex text-white align-items-center">
                <?php if($is_admin): ?>
                    <a href="kullanicilar.php" class="btn btn-outline-light btn-sm me-2"><i class="fas fa-users me-1"></i>Kullanıcılar</a>
                    <a href="raporlar.php" class="btn btn-outline-light btn-sm me-3"><i class="fas fa-chart-pie me-1"></i>Raporlar</a>
                <?php endif; ?>
                <span class="me-3 fs-6"><b><?= htmlspecialchars($_SESSION['username']) ?></b> <span class="badge bg-secondary ms-1"><?= htmlspecialchars($sube_adi) ?></span></span>
                <a href="profil.php" class="btn btn-outline-light btn-sm me-2" title="Profilim"><i class="fas fa-user-cog"></i></a>
                <a href="logout.php" class="btn btn-danger btn-sm">Çıkış</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4">
        
        <!-- SEKMELER -->
        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link <?= ($kanal == 'Telefon') ? 'active' : '' ?>" href="<?= sekmelink('Telefon', $is_admin, $filtre_sube_id, $baslangic_tarihi, $bitis_tarihi) ?>">
                    <i class="fas fa-phone-alt me-1"></i> Telefon Görüşmeleri
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($kanal == 'WhatsApp') ? 'active' : '' ?>" href="<?= sekmelink('WhatsApp', $is_admin, $filtre_sube_id, $baslangic_tarihi, $bitis_tarihi) ?>">
                    <i class="fab fa-whatsapp me-1"></i> WhatsApp Görüşmeleri
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($kanal == 'Saglik') ? 'active' : '' ?>" href="<?= sekmelink('Saglik', $is_admin, $filtre_sube_id, $baslangic_tarihi, $bitis_tarihi) ?>">
                    🩺 Sağlık Raporu Takibi
                </a>
            </li>
        </ul>

        <!-- FİLTRELEME ALANI -->
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-body py-3">
                <form method="GET" class="row g-3 align-items-end">
                    <input type="hidden" name="kanal" value="<?= $kanal ?>">
                    
                    <div class="col-md-2">
                        <label class="form-label">Başlangıç Tarihi</label>
                        <input type="date" name="baslangic" class="form-control" value="<?= $baslangic_tarihi ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Bitiş Tarihi</label>
                        <input type="date" name="bitis" class="form-control" value="<?= $bitis_tarihi ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Tarihe Göre Süz</button>
                    </div>
                    
                    <div class="col-md-6 d-flex gap-2 justify-content-end">
                        <a href="?kanal=<?= $kanal ?><?= ($is_admin && !empty($filtre_sube_id)) ? '&sube_id='.$filtre_sube_id : '' ?>" class="btn btn-outline-secondary">Tümünü Göster</a>
                        <a href="?kanal=<?= $kanal ?>&baslangic=<?= date('Y-m-d') ?>&bitis=<?= date('Y-m-d') ?><?= ($is_admin && !empty($filtre_sube_id)) ? '&sube_id='.$filtre_sube_id : '' ?>" class="btn btn-outline-secondary">Bugün</a>
                        <a href="?kanal=<?= $kanal ?>&baslangic=<?= date('Y-m-d', strtotime('-7 days')) ?>&bitis=<?= date('Y-m-d') ?><?= ($is_admin && !empty($filtre_sube_id)) ? '&sube_id='.$filtre_sube_id : '' ?>" class="btn btn-outline-secondary">Son 1 Hafta</a>
                    </div>

                    <?php if($is_admin): ?>
                        <div class="col-md-4 mt-2">
                            <label class="form-label text-primary fw-bold">Admin Yetkisi: Şube Görüntüle</label>
                            <select name="sube_id" class="form-select border-primary" onchange="this.form.submit()">
                                <option value="">Tüm Şubeler</option>
                                <?php foreach($subeler as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= ($filtre_sube_id == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['sube_adi']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <?php if (isset($_GET['durum']) && $_GET['durum'] == 'eklendi'): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i> Yeni kayıt başarıyla eklendi.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        
        <?php if (isset($_GET['durum']) && $_GET['durum'] == 'silindi'): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-trash-alt me-2"></i> Kayıt başarıyla silindi.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- İÇERİK: TELEFON VEYA WHATSAPP SEÇİLİYSE    -->
        <!-- ========================================== -->
        <?php if ($kanal == 'Telefon' || $kanal == 'WhatsApp'): ?>
            
            <?php if (count($alarmdakiler) > 0): ?>
                <div class="card mb-4 border-danger shadow-sm">
                    <div class="card-header bg-danger text-white fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> ACİL ARANMASI GEREKENLER (Tekrar Ara)</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0 align-middle">
                                <thead class="table-light"><tr><th>Şube</th><th>Ad Soyad</th><th>Telefon</th><th>Kaydı Giren Danışman</th><th>Son Not</th><th>İşlem</th></tr></thead>
                                <tbody>
                                    <?php foreach($alarmdakiler as $a): ?>
                                    <tr class="alarm-randevu">
                                        <td class="text-dark fw-bold"><?= htmlspecialchars($a['sube_adi'] ?? '-') ?></td>
                                        <td class="text-dark fw-bold"><?= htmlspecialchars($a['ad_soyad']) ?></td>
                                        <td class="text-dark"><?= htmlspecialchars($a['telefon']) ?></td>
                                        <td class="text-dark"><span class="badge bg-dark"><?= htmlspecialchars($a['danisman_adi'] ?? 'Bilinmiyor') ?></span></td>
                                        <td class="text-dark" style="max-width: 250px; white-space: normal; font-size: 13px;">
                                            <?php 
                                            $stmt_not = $db->prepare("SELECT gorusme_notu FROM gorusmeler WHERE aday_id = ? ORDER BY id DESC LIMIT 1");
                                            $stmt_not->execute([$a['id']]);
                                            $son_not = $stmt_not->fetch();
                                            echo htmlspecialchars($son_not['gorusme_notu'] ?? '');
                                            ?>
                                        </td>
                                        <td><a href="duzenle.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-dark">İşlem Yap</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0"><?= ($kanal == 'Telefon') ? 'Telefon Görüşme Listesi' : 'WhatsApp Görüşme Listesi' ?></h5>
                <div class="d-flex gap-2">
                    <a href="excel_indir.php?kanal=<?= $kanal ?>&sube_id=<?= $filtre_sube_id ?>&baslangic=<?= $baslangic_tarihi ?>&bitis=<?= $bitis_tarihi ?>" class="btn btn-outline-success fw-bold shadow-sm"><i class="fas fa-file-excel me-1"></i> Excel İndir</a>
                    <a href="yeni_kayit.php" class="btn btn-success fw-bold shadow-sm"><i class="fas fa-plus me-1"></i> Yeni Kayıt Ekle</a>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-5">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle" id="adayTablosu">
                            <thead class="table-dark">
                                <tr>
                                    <th>Tarih</th>
                                    <?php if($is_admin && empty($filtre_sube_id)): ?><th>Şube</th><?php endif; ?>
                                    <th>Ad Soyad</th>
                                    <th>Kaydı Giren Danışman</th>
                                    <th>Telefon</th>
                                    <th>Kaynak</th>
                                    <th>Güncel Durum</th>
                                    <th>Görüşme Notu</th>
                                    <th>Sonuç</th>
                                    <th>İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($normal_adaylar as $aday): ?>
                                    <?php 
                                        $sonucClass = '';
                                                                                if ($aday['sonuc'] == 'KAYIT OLDU') $sonucClass = 'bg-kayit-oldu';
                                        elseif ($aday['sonuc'] == 'KAYIT KAPANDI') $sonucClass = 'bg-kayit-kapandi';
                                        elseif ($aday['sonuc'] == 'TEKRAR ARA') $sonucClass = 'bg-tekrar-ara';
                                        else $sonucClass = 'bg-secondary'; // Eski potansiyel kayıtlar için gri renk

                                        $durumClass = '';
                                        if ($aday['guncel_durum'] == 'GÖNDERİLDİ') $durumClass = 'bg-gonderildi';
                                        elseif ($aday['guncel_durum'] == 'GÖNDERİLMEDİ') $durumClass = 'bg-gonderilmedi';
                                        elseif ($aday['guncel_durum'] == 'KONUMU BİLİYOR') $durumClass = 'bg-konumu';
                                    ?>
                                    <tr>
                                        <td><?= date('d.m.Y', strtotime($aday['kayit_tarihi'])) ?></td>
                                        <?php if($is_admin && empty($filtre_sube_id)): ?><td><span class="badge bg-secondary"><?= htmlspecialchars($aday['sube_adi'] ?? '-') ?></span></td><?php endif; ?>
                                        <td class="fw-bold text-dark"><?= htmlspecialchars($aday['ad_soyad']) ?></td>
                                        <td><span class="badge bg-dark"><i class="fas fa-user-tie me-1"></i><?= htmlspecialchars($aday['danisman_adi'] ?? 'Bilinmiyor') ?></span></td>
                                        <td><?= htmlspecialchars($aday['telefon']) ?></td>
                                        <td><?= htmlspecialchars($aday['kaynak']) ?></td>
                                        <td class="<?= $durumClass ?>"><?= htmlspecialchars($aday['guncel_durum']) ?></td>
                                        <td style="max-width: 250px; white-space: normal; font-size: 13px;">
                                            <?php 
                                            $stmt_not = $db->prepare("SELECT gorusme_notu FROM gorusmeler WHERE aday_id = ? ORDER BY id DESC");
                                            $stmt_not->execute([$aday['id']]);
                                            $notlar = $stmt_not->fetchAll();
                                            $not_sayisi = count($notlar);
                                            if ($not_sayisi > 0) {
                                                echo '<div class="yildizlar mb-1" title="Toplam '.$not_sayisi.' görüşme yapıldı">';
                                                for ($i = 0; $i < $not_sayisi; $i++) { if($i < 5) echo '★'; }
                                                if($not_sayisi > 5) echo ' <span class="badge bg-secondary text-white">+'.($not_sayisi-5).'</span>';
                                                echo '</div>';
                                                echo '<div class="text-truncate text-dark fw-bold" title="'.htmlspecialchars($notlar[0]['gorusme_notu']).'">Son Not: ' . htmlspecialchars($notlar[0]['gorusme_notu']) . '</div>';
                                            } else { echo '<span class="text-muted fst-italic">Görüşme yok</span>'; }
                                            ?>
                                        </td>
                                        <td><span class="badge-kurumsal <?= $sonucClass ?>"><?= htmlspecialchars($aday['sonuc']) ?></span></td>
                                        <td>
                                            <div class="d-flex gap-1 justify-content-center">
                                                <a href="duzenle.php?id=<?= $aday['id'] ?>" class="btn btn-sm btn-outline-primary" title="Düzenle"><i class="fas fa-edit"></i></a>
                                                <?php if($is_admin): ?>
                                                <a href="sil.php?id=<?= $aday['id'] ?>" class="btn btn-sm btn-outline-danger" title="Kaydı Sil" onclick="return confirm('Silmek istediğinize emin misiniz?');"><i class="fas fa-trash-alt"></i></a>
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

        <!-- ========================================== -->
        <!-- İÇERİK: SAĞLIK RAPORU SEÇİLİYSE           -->
        <!-- ========================================== -->
        <?php elseif ($kanal == 'Saglik'): ?>
            
            <?php if (count($saglik_randevu_alinacaklar) > 0): ?>
                <div class="card mb-4 border-danger shadow-sm">
                    <div class="card-header bg-danger text-white fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> ÖNEMLİ HATIRLATMA: RANDEVU ALINMASI GEREKİYOR!</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0 align-middle">
                                <thead><tr><th>Şube</th><th>Ad Soyad</th><th>T.C.</th><th>Eğitim Türü</th><th>İşlem</th></tr></thead>
                                <tbody>
                                    <?php foreach($saglik_randevu_alinacaklar as $a): ?>
                                    <tr class="alarm-randevu">
                                        <td><?= htmlspecialchars($a['sube_adi'] ?? '-') ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($a['ad_soyad']) ?></td>
                                        <td><?= htmlspecialchars($a['tc_kimlik']) ?></td>
                                        <td><?= htmlspecialchars($a['egitim_turu']) ?></td>
                                        <td><a href="saglik_duzenle.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-dark">Randevu Al</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (count($saglik_suresi_gelenler) > 0): ?>
                <div class="card mb-4 border-info shadow-sm">
                    <div class="card-header bg-info text-dark fw-bold"><i class="fas fa-bell me-2"></i> KURSİYERİ ARAYIN: RAPOR ÇIKIŞ SÜRESİ GELDİ!</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0 align-middle">
                                <thead><tr><th>Şube</th><th>Ad Soyad</th><th>T.C.</th><th>Hastane</th><th>Tahmini Çıkış Zamanı</th><th>İşlem</th></tr></thead>
                                <tbody>
                                    <?php foreach($saglik_suresi_gelenler as $a): ?>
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

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0">Sağlık Raporu Kayıtları</h5>
                <div class="d-flex gap-2">
                    <a href="saglik_kayit.php" class="btn btn-success fw-bold shadow-sm"><i class="fas fa-plus me-1"></i> Yeni Sağlık Kaydı</a>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-5">
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr><th>Şube</th><th>Ad Soyad</th><th>T.C.</th><th>Eğitim Türü</th><th>Hastane</th><th>Randevu Tarihi</th><th>Tahmini Çıkış</th><th>Durum</th><th>Danışman</th><th>İşlem</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($saglik_normal_liste as $r): ?>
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
                                    if($r['son_durum'] == 'Çıktı') $badge = 'success';
                                    ?>
                                    <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($r['son_durum']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($r['danisman_adi'] ?? '-') ?></td>
                                <td>
                                    <div class="d-flex gap-1 justify-content-center">
                                        <a href="saglik_duzenle.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                        <?php if($is_admin): ?>
                                        <a href="saglik_sil.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Silmek istediğinize emin misiniz?');"><i class="fas fa-trash-alt"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($saglik_normal_liste)): ?>
                                <tr><td colspan="10" class="text-center py-4 text-muted">Listelenecek kayıt bulunmuyor.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <!-- SADECE TELEFON/WHATSAPP TABLOLARI İÇİN DATATABLES -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            if ($('#adayTablosu').length > 0) {
                $('#adayTablosu').DataTable({
                    "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/tr.json" },
                    "pageLength": 25,
                    "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Tümü"]],
                    "order": [[0, "desc"]]
                });
            }
        });
    </script>
</body>
</html>