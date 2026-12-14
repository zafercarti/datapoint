<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { die("Yetkisiz erişim"); }

$is_admin = ($_SESSION['role'] === 'admin');
$kullanici_sube_id = $_SESSION['sube_id'];

// Filtre Parametreleri
$kanal = $_GET['kanal'] ?? 'Telefon';
$filtre_sube_id = $is_admin ? ($_GET['sube_id'] ?? '') : $kullanici_sube_id;
$baslangic_tarihi = $_GET['baslangic'] ?? '';
$bitis_tarihi = $_GET['bitis'] ?? '';

// SQL Sorgusu
$sql = "SELECT a.*, s.sube_adi FROM adaylar a LEFT JOIN subeler s ON a.sube_id = s.id WHERE a.iletisim_kanali = ?";
$params = [$kanal];

if (!empty($filtre_sube_id)) {
    $sql .= " AND a.sube_id = ?";
    $params[] = $filtre_sube_id;
}
if (!empty($baslangic_tarihi)) {
    $sql .= " AND a.kayit_tarihi >= ?";
    $params[] = $baslangic_tarihi;
}
if (!empty($bitis_tarihi)) {
    $sql .= " AND a.kayit_tarihi <= ?";
    $params[] = $bitis_tarihi;
}

$sql .= " ORDER BY a.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$adaylar = $stmt->fetchAll();

// Dosya Başlıkları
$dosya_adi = "Point_Guvenlik_Kayitlari_" . date('d-m-Y_H-i') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$dosya_adi\"");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Cache-Control: private", false);

// UTF-8 Türkçe karakter desteği
echo "\xEF\xBB\xBF";
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }
        th, td { border: 1px solid #000000; padding: 8px; text-align: left; vertical-align: top; }
        th { background-color: #1e293b; color: #ffffff; font-weight: bold; }
        .not-hucresi { font-size: 12px; }
    </style>
</head>
<body>
    <table>
        <thead>
            <tr>
                <th>Tarih</th>
                <th>Şube</th>
                <th>Ad Soyad</th>
                <th>Telefon</th>
                <th>İletişim Kanalı</th>
                <th>Kaynak</th>
                <th>Güncel Durum</th>
                <th>Sonuç</th>
                <th>Kaydı Giren Danışman</th>
                <th>Görüşme Notları (Geçmiş)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($adaylar as $a): ?>
            <tr>
                <td><?= date('d.m.Y', strtotime($a['kayit_tarihi'])) ?></td>
                <td><?= htmlspecialchars($a['sube_adi'] ?? '-') ?></td>
                <td><?= htmlspecialchars($a['ad_soyad']) ?></td>
                <td><?= htmlspecialchars($a['telefon']) ?></td>
                <td><?= htmlspecialchars($a['iletisim_kanali']) ?></td>
                <td><?= htmlspecialchars($a['kaynak']) ?></td>
                <td><?= htmlspecialchars($a['guncel_durum']) ?></td>
                <td><?= htmlspecialchars($a['sonuc']) ?></td>
                <td><?= htmlspecialchars($a['danisman_adi'] ?? '-') ?></td>
                
                <!-- GÖRÜŞME NOTLARINI ÇEK VE BİRLEŞTİR -->
                <td class="not-hucresi">
                    <?php 
                    $stmt_not = $db->prepare("SELECT gorusme_notu, created_at FROM gorusmeler WHERE aday_id = ? ORDER BY id ASC");
                    $stmt_not->execute([$a['id']]);
                    $notlar = $stmt_not->fetchAll();
                    
                    if (count($notlar) > 0) {
                        foreach ($notlar as $index => $n) {
                            // Tarih formatı: 11.12.2026 10:30
                            $tarih = date('d.m.Y H:i', strtotime($n['created_at']));
                            echo "<b>[" . $tarih . "]</b> " . htmlspecialchars($n['gorusme_notu']);
                            // Eğer son not değilse araya boşluk ve alt satıra geçiş koy
                            if ($index < count($notlar) - 1) {
                                echo "<br><br>";
                            }
                        }
                    } else {
                        echo "-";
                    }
                    ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>