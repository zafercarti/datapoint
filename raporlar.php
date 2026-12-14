<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: panel.php");
    exit;
}

// Tarih filtreleri
$baslangic = $_GET['baslangic'] ?? date('Y-m-01');
$bitis = $_GET['bitis'] ?? date('Y-m-t');

$bugun = date('Y-m-d');
$son_hafta = date('Y-m-d', strtotime('-7 days'));
$bu_ay = date('Y-m-01');

// 1. GENEL ÖZET
$sql_ozet = "SELECT 
        COUNT(id) as toplam_gorusme,
        SUM(CASE WHEN sonuc = 'KAYIT OLDU' THEN 1 ELSE 0 END) as toplam_kayit
        FROM adaylar WHERE kayit_tarihi BETWEEN ? AND ?";
$stmt = $db->prepare($sql_ozet);
$stmt->execute([$baslangic, $bitis]);
$ozet = $stmt->fetch();
$donusum_orani = ($ozet['toplam_gorusme'] > 0) ? round(($ozet['toplam_kayit'] / $ozet['toplam_gorusme']) * 100, 1) : 0;

// 2. KANAL VE KAYNAK BAZLI RAPOR (Telefon / WhatsApp)
$sql_kanal_kaynak = "SELECT iletisim_kanali, kaynak, COUNT(id) as sayi 
        FROM adaylar WHERE kayit_tarihi BETWEEN ? AND ? 
        GROUP BY iletisim_kanali, kaynak 
        ORDER BY iletisim_kanali, sayi DESC";
$stmt = $db->prepare($sql_kanal_kaynak);
$stmt->execute([$baslangic, $bitis]);
$rapor_kanal_kaynak = $stmt->fetchAll();

// 3. PERSONEL PERFORMANS VE DÖNÜŞÜM RAPORU
$sql_personel = "SELECT u.username, u.ad_soyad, s.sube_adi, 
        COUNT(a.id) as toplam_gorusme,
        SUM(CASE WHEN a.sonuc = 'KAYIT OLDU' THEN 1 ELSE 0 END) as kayit_olan,
        SUM(CASE WHEN a.iletisim_kanali = 'Telefon' THEN 1 ELSE 0 END) as telefon_sayi,
        SUM(CASE WHEN a.iletisim_kanali = 'WhatsApp' THEN 1 ELSE 0 END) as whatsapp_sayi
        FROM crm_users u
        LEFT JOIN subeler s ON u.sube_id = s.id
        LEFT JOIN adaylar a ON s.id = a.sube_id AND a.kayit_tarihi BETWEEN ? AND ?
        WHERE u.role = 'user' AND u.active = 1
        GROUP BY u.id, u.username, u.ad_soyad, s.sube_adi
        ORDER BY kayit_olan DESC, toplam_gorusme DESC";
$stmt = $db->prepare($sql_personel);
$stmt->execute([$baslangic, $bitis]);
$rapor_personel = $stmt->fetchAll();

// 4. GRAFİKLER İÇİN VERİLER
$sql_kaynak = "SELECT kaynak, COUNT(id) as sayi FROM adaylar WHERE kayit_tarihi BETWEEN ? AND ? GROUP BY kaynak ORDER BY sayi DESC";
$stmt = $db->prepare($sql_kaynak);
$stmt->execute([$baslangic, $bitis]);
$rapor_kaynak = $stmt->fetchAll();

$sql_sonuc = "SELECT sonuc, COUNT(id) as sayi FROM adaylar WHERE kayit_tarihi BETWEEN ? AND ? GROUP BY sonuc";
$stmt = $db->prepare($sql_sonuc);
$stmt->execute([$baslangic, $bitis]);
$rapor_sonuc = $stmt->fetchAll();

// 5. PERSONEL SON GİRİŞ TARİHLERİ VE KANAL TAKİBİ (HATASIZ SÜRÜM)
$personel_takip = [];
$stmt_p = $db->query("SELECT id, username, ad_soyad, sube_id FROM crm_users WHERE role = 'user' AND active = 1");
$aktif_personeller = $stmt_p->fetchAll();

foreach ($aktif_personeller as $p) {
    $sube_adi = 'Atanmamış';
    if ($p['sube_id']) {
        $stmt_s = $db->prepare("SELECT sube_adi FROM subeler WHERE id = ?");
        $stmt_s->execute([$p['sube_id']]);
        $sube_adi = $stmt_s->fetchColumn() ?: 'Atanmamış';
    }

    $stmt_tel = $db->prepare("SELECT MAX(kayit_tarihi) FROM adaylar WHERE olusturan_kullanici_id = ? AND iletisim_kanali = 'Telefon'");
    $stmt_tel->execute([$p['id']]);
    $son_telefon = $stmt_tel->fetchColumn();

    $stmt_wa = $db->prepare("SELECT MAX(kayit_tarihi) FROM adaylar WHERE olusturan_kullanici_id = ? AND iletisim_kanali = 'WhatsApp'");
    $stmt_wa->execute([$p['id']]);
    $son_whatsapp = $stmt_wa->fetchColumn();

    $stmt_sag = $db->prepare("SELECT MAX(created_at) FROM saglik_raporlari WHERE olusturan_kullanici_id = ?");
    $stmt_sag->execute([$p['id']]);
    $son_saglik = $stmt_sag->fetchColumn();

    $personel_takip[] = [
        'username' => $p['username'],
        'ad_soyad' => $p['ad_soyad'],
        'sube_adi' => $sube_adi,
        'son_telefon' => $son_telefon,
        'son_whatsapp' => $son_whatsapp,
        'son_saglik' => $son_saglik
    ];
}
    // Gün farkı hesaplama fonksiyonu (Döngü dışında olmalı)
function gunFarki($tarih, $bugun) {
    if (empty($tarih)) return null;
    $t = new DateTime($tarih);
    $diff = $bugun->diff($t);
    return $diff->days;
}

?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Detaylı Yönetim Raporları</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .stat-box { text-align: center; padding: 20px; border-radius: 10px; color: white; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .stat-box h2 { font-size: 2.5rem; font-weight: bold; margin: 0; }
        .stat-box p { margin: 0; font-size: 1.1rem; opacity: 0.9; font-weight: 500; }
        .bg-blue { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .bg-green { background: linear-gradient(135deg, #10b981, #059669); }
        .bg-orange { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .bg-purple { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
        
        .bg-telefon { background-color: #e0f2fe; color: #0369a1; font-weight: bold; }
        .bg-whatsapp { background-color: #dcfce7; color: #15803d; font-weight: bold; }

        @media print {
            body { background-color: white !important; }
            .navbar, .no-print, .btn { display: none !important; }
            .card { border: 1px solid #ddd !important; box-shadow: none !important; break-inside: avoid; }
            .stat-box { border: 1px solid #000; color: #000 !important; background: none !important; box-shadow: none !important; }
            .stat-box h2 { color: #000 !important; }
            .table-dark th { background-color: #f8f9fa !important; color: #000 !important; border: 1px solid #000 !important; }
            .table td, .table th { border: 1px solid #000 !important; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark mb-4 no-print">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="panel.php"><i class="fas fa-shield-alt me-2"></i>Point Güvenlik Kursu</a>
            <div class="d-flex text-white align-items-center">
                <span class="me-3"><b><?= htmlspecialchars($_SESSION['username']) ?></b> (Admin)</span>
                <a href="panel.php" class="btn btn-outline-light btn-sm me-2">Panele Dön</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Çıkış</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 mb-5">
        
        <!-- FİLTRELEME VE PDF BUTONU -->
        <div class="card mb-4 border-0 shadow-sm no-print">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Başlangıç Tarihi</label>
                        <input type="date" name="baslangic" class="form-control" value="<?= $baslangic ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Bitiş Tarihi</label>
                        <input type="date" name="bitis" class="form-control" value="<?= $bitis ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="fas fa-filter me-1"></i> Filtrele</button>
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex gap-1">
                            <button type="button" onclick="window.print()" class="btn btn-danger w-50 fw-bold"><i class="fas fa-file-pdf"></i> PDF</button>
                            <a href="excel_indir.php?kanal=Telefon&baslangic=<?= $baslangic ?>&bitis=<?= $bitis ?>" class="btn btn-success w-50 fw-bold"><i class="fas fa-file-excel"></i> Excel</a>
                        </div>
                    </div>
                    
                    <div class="col-12 mt-2 d-flex gap-2 justify-content-end">
                        <span class="text-muted small align-self-center me-2">Hızlı Seçim:</span>
                        <a href="raporlar.php?baslangic=<?= $bugun ?>&bitis=<?= $bugun ?>" class="btn btn-outline-secondary btn-sm">Bugün</a>
                        <a href="raporlar.php?baslangic=<?= $son_hafta ?>&bitis=<?= $bugun ?>" class="btn btn-outline-secondary btn-sm">Son 1 Hafta</a>
                        <a href="raporlar.php?baslangic=<?= $bu_ay ?>&bitis=<?= $bugun ?>" class="btn btn-outline-secondary btn-sm">Bu Ay</a>
                        <a href="raporlar.php?baslangic=<?= date('Y-m-01', strtotime('-1 month')) ?>&bitis=<?= date('Y-m-t', strtotime('-1 month')) ?>" class="btn btn-outline-secondary btn-sm">Geçen Ay</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- RAPOR BAŞLIĞI (Sadece PDF'te görünür) -->
        <div class="d-none d-print-block text-center mb-4">
            <h3>Point Güvenlik Kursu - Yönetim Raporu</h3>
            <p>Tarih Aralığı: <b><?= date('d.m.Y', strtotime($baslangic)) ?></b> - <b><?= date('d.m.Y', strtotime($bitis)) ?></b></p>
            <hr>
        </div>

        <!-- ÖZET KUTULAR -->
        <div class="row">
            <div class="col-md-4">
                <div class="stat-box bg-blue">
                    <h2><?= $ozet['toplam_gorusme'] ?></h2>
                    <p>Toplam Görüşme (Telefon + WA)</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box bg-green">
                    <h2><?= $ozet['toplam_kayit'] ?></h2>
                    <p>Kayda Dönüşen</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box bg-orange">
                    <h2>%<?= $donusum_orani ?></h2>
                    <p>Genel Dönüşüm Oranı</p>
                </div>
            </div>
        </div>

        <!-- KANAL VE KAYNAK DAĞILIMI -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-dark text-white fw-bold"><i class="fas fa-phone-alt me-1"></i> Telefon Aramaları Kaynak Dağılımı</div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr><th>Kaynak</th><th>Görüşme Sayısı</th></tr>
                            </thead>
                            <tbody>
                                <?php 
                                $telefon_toplam = 0;
                                foreach($rapor_kanal_kaynak as $k): 
                                    if($k['iletisim_kanali'] == 'Telefon'):
                                        $telefon_toplam += $k['sayi'];
                                ?>
                                <tr>
                                    <td class="text-start fw-bold"><?= htmlspecialchars($k['kaynak'] ?: 'Belirtilmemiş') ?></td>
                                    <td class="text-primary fw-bold"><?= $k['sayi'] ?></td>
                                </tr>
                                <?php endif; endforeach; ?>
                            </tbody>
                            <tfoot class="table-secondary fw-bold">
                                <tr><td>TOPLAM TELEFON</td><td class="text-primary"><?= $telefon_toplam ?></td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-dark text-white fw-bold"><i class="fab fa-whatsapp me-1"></i> WhatsApp Kaynak Dağılımı</div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr><th>Kaynak</th><th>Görüşme Sayısı</th></tr>
                            </thead>
                            <tbody>
                                <?php 
                                $wa_toplam = 0;
                                foreach($rapor_kanal_kaynak as $k): 
                                    if($k['iletisim_kanali'] == 'WhatsApp'):
                                        $wa_toplam += $k['sayi'];
                                ?>
                                <tr>
                                    <td class="text-start fw-bold"><?= htmlspecialchars($k['kaynak'] ?: 'Belirtilmemiş') ?></td>
                                    <td class="text-success fw-bold"><?= $k['sayi'] ?></td>
                                </tr>
                                <?php endif; endforeach; ?>
                            </tbody>
                            <tfoot class="table-secondary fw-bold">
                                <tr><td>TOPLAM WHATSAPP</td><td class="text-success"><?= $wa_toplam ?></td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- PERSONEL PERFORMANS VE DÖNÜŞÜM TABLOSU -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-dark text-white fw-bold">
                        <i class="fas fa-users me-1"></i> Personel Performans ve Dönüşüm Raporu
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-bordered table-hover mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Personel</th>
                                    <th>Görev Şubesi</th>
                                    <th>Telefon</th>
                                    <th>WhatsApp</th>
                                    <th>Toplam Görüşme</th>
                                    <th>Kayıt Oldu</th>
                                    <th>Dönüşüm Oranı (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rapor_personel as $p): 
                                    $p_oran = ($p['toplam_gorusme'] > 0) ? round(($p['kayit_olan'] / $p['toplam_gorusme']) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($p['ad_soyad'] ?: $p['username']) ?></td>
                                    <td><?= htmlspecialchars($p['sube_adi'] ?? 'Atanmamış') ?></td>
                                    <td class="bg-telefon"><?= $p['telefon_sayi'] ?></td>
                                    <td class="bg-whatsapp"><?= $p['whatsapp_sayi'] ?></td>
                                    <td class="fw-bold fs-6 text-dark"><?= $p['toplam_gorusme'] ?></td>
                                    <td class="text-success fw-bold"><?= $p['kayit_olan'] ?></td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-success fw-bold" role="progressbar" style="width: <?= $p_oran ?>%;" aria-valuenow="<?= $p_oran ?>" aria-valuemin="0" aria-valuemax="100">%<?= $p_oran ?></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- PERSONEL KANAL TAKİBİ VE UYARILAR (YENİ EKLENEN) -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-clock me-1"></i> Personel Giriş Takibi (Son Veri Giriş Tarihleri)</span>
                        <span class="badge bg-danger">3 Günden Fazla Veri Girmeyenler Kırmızı!</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-bordered table-hover mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Personel Adı</th>
                                    <th>Şube</th>
                                    <th>Son Telefon Kaydı</th>
                                    <th>Son WhatsApp Kaydı</th>
                                    <th>Son Sağlık Raporu</th>
                                    <th>Durum / Uyarı</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $bugun_takip = new DateTime();
                                
                                foreach ($personel_takip as $pt): 

                                    $gun_telefon = gunFarki($pt['son_telefon'], $bugun_takip);
                                    $gun_whatsapp = gunFarki($pt['son_whatsapp'], $bugun_takip);
                                    $gun_saglik = gunFarki($pt['son_saglik'], $bugun_takip);

                                    $uyari = false;
                                    if ($gun_telefon === null || $gun_telefon > 3) $uyari = true;
                                    if ($gun_whatsapp === null || $gun_whatsapp > 3) $uyari = true;
                                    if ($gun_saglik === null || $gun_saglik > 3) $uyari = true;
                                ?>
                                <tr>
                                    <td class="fw-bold text-start"><?= htmlspecialchars($pt['ad_soyad'] ?: $pt['username']) ?></td>
                                    <td><?= htmlspecialchars($pt['sube_adi'] ?? 'Atanmamış') ?></td>
                                    
                                    <!-- TELEFON -->
                                    <td class="<?= ($gun_telefon === null || $gun_telefon > 3) ? 'bg-danger text-white fw-bold' : '' ?>">
                                        <?php if($pt['son_telefon']): ?>
                                            <?= date('d.m.Y', strtotime($pt['son_telefon'])) ?> 
                                            <br><small>(<?= $gun_telefon ?> gün önce)</small>
                                        <?php else: ?>
                                            <span class="text-dark">Hiç Girmemiş</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- WHATSAPP -->
                                    <td class="<?= ($gun_whatsapp === null || $gun_whatsapp > 3) ? 'bg-danger text-white fw-bold' : '' ?>">
                                        <?php if($pt['son_whatsapp']): ?>
                                            <?= date('d.m.Y', strtotime($pt['son_whatsapp'])) ?> 
                                            <br><small>(<?= $gun_whatsapp ?> gün önce)</small>
                                        <?php else: ?>
                                            <span class="text-dark">Hiç Girmemiş</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- SAĞLIK RAPORU -->
                                    <td class="<?= ($gun_saglik === null || $gun_saglik > 3) ? 'bg-danger text-white fw-bold' : '' ?>">
                                        <?php if($pt['son_saglik']): ?>
                                            <?= date('d.m.Y H:i', strtotime($pt['son_saglik'])) ?> 
                                            <br><small>(<?= $gun_saglik ?> gün önce)</small>
                                        <?php else: ?>
                                            <span class="text-dark">Hiç Girmemiş</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if($uyari): ?>
                                            <span class="badge bg-danger w-100 py-2"><i class="fas fa-exclamation-triangle me-1"></i> Takip Edilmeli!</span>
                                        <?php else: ?>
                                            <span class="badge bg-success w-100 py-2"><i class="fas fa-check-circle me-1"></i> Aktif Çalışıyor</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- GRAFİKLER -->
        <div class="row mt-2">
            <div class="col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">📌 Kaynakların Genel Dağılımı</div>
                    <div class="card-body d-flex justify-content-center">
                        <canvas id="kaynakGrafik" style="max-height: 300px;"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">🎯 Sonuçların Dağılımı</div>
                    <div class="card-body d-flex justify-content-center">
                        <canvas id="sonucGrafik" style="max-height: 300px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        Chart.register(ChartDataLabels);
        const kaynakData = <?= json_encode($rapor_kaynak) ?>;
        const sonucData = <?= json_encode($rapor_sonuc) ?>;
        
        const renkler = ['#3b82f6', '#10b981', '#f59e0b', '#6366f1', '#64748b', '#0ea5e9', '#8b5cf6', '#14b8a6'];

        // KAYNAK GRAFİĞİ
        new Chart(document.getElementById('kaynakGrafik'), {
            type: 'doughnut',
            data: {
                labels: kaynakData.map(item => item.kaynak || 'Belirtilmemiş'),
                datasets: [{ data: kaynakData.map(item => item.sayi), backgroundColor: renkler, borderWidth: 2, borderColor: '#fff' }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' }, datalabels: { color: '#fff', font: { weight: 'bold', size: 14 }, formatter: (value) => value } } }
        });

        // SONUÇ GRAFİĞİ (Özel Renkler)
        const sonucRenkleri = sonucData.map(item => {
            if (item.sonuc === 'KAYIT OLDU') return '#10b981'; // Yeşil
            if (item.sonuc === 'KAYIT KAPANDI') return '#ef4444'; // Kırmızı
            if (item.sonuc === 'POTANSİYEL KAYIT') return '#3b82f6'; // Mavi (Eski kayıtlar için)
            if (item.sonuc === 'TEKRAR ARA') return '#f59e0b'; // Sarı
            return '#64748b';
        });

        new Chart(document.getElementById('sonucGrafik'), {
            type: 'doughnut',
            data: {
                labels: sonucData.map(item => item.sonuc || 'Belirtilmemiş'),
                datasets: [{ data: sonucData.map(item => item.sayi), backgroundColor: sonucRenkleri, borderWidth: 2, borderColor: '#fff' }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' }, datalabels: { color: '#fff', font: { weight: 'bold', size: 14 }, formatter: (value) => value } } }
        });
    </script>
</body>
</html>
