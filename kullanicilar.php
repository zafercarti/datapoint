<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: panel.php"); exit;
}

$mesaj = '';

// 1. ŞİFRE SIFIRLAMA İŞLEMİ
if (isset($_POST['sifirla_id'])) {
    $yeni_sifre = trim($_POST['yeni_sifre']);
    if (!empty($yeni_sifre)) {
        $hash = password_hash($yeni_sifre, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE crm_users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$hash, $_POST['sifirla_id']]);
        $mesaj = "Kullanıcının şifresi başarıyla güncellendi. Yeni Şifre: <b>$yeni_sifre</b>";
    }
}

// 2. KULLANICI BİLGİLERİNİ VE ŞUBELERİNİ GÜNCELLEME
if (isset($_POST['kullanici_guncelle'])) {
    $kid = $_POST['kullanici_id'];
    $yeni_ad_soyad = trim($_POST['ad_soyad']);
    $yeni_username = trim($_POST['username']);
    $yeni_eposta = trim($_POST['eposta']);
    $secili_subeler = $_POST['subeler'] ?? []; // Dizi olarak gelir

    // Kullanıcı adı veya mail başkası tarafından alınmış mı?
    $stmt = $db->prepare("SELECT id FROM crm_users WHERE (username = ? OR eposta = ?) AND id != ?");
    $stmt->execute([$yeni_username, $yeni_eposta, $kid]);
    
    if ($stmt->fetch()) {
        $mesaj = "<span class='text-danger'>Hata: Bu kullanıcı adı veya e-posta başka bir personel tarafından kullanılıyor.</span>";
    } else {
        try {
            $db->beginTransaction();

            // Temel bilgileri güncelle
            $stmt = $db->prepare("UPDATE crm_users SET ad_soyad=?, username=?, eposta=? WHERE id=?");
            $stmt->execute([$yeni_ad_soyad, $yeni_username, $yeni_eposta, $kid]);

            // Eski şube atamalarını sil
            $stmt = $db->prepare("DELETE FROM kullanici_subeler WHERE kullanici_id = ?");
            $stmt->execute([$kid]);

            // Yeni şubeleri ekle
            if (!empty($secili_subeler)) {
                $stmt_sube = $db->prepare("INSERT INTO kullanici_subeler (kullanici_id, sube_id) VALUES (?, ?)");
                foreach ($secili_subeler as $sube_id) {
                    $stmt_sube->execute([$kid, $sube_id]);
                }
            }

            $db->commit();
            $mesaj = "Kullanıcı bilgileri ve şubeleri başarıyla güncellendi.";
        } catch (Exception $e) {
            $db->rollBack();
            $mesaj = "<span class='text-danger'>Hata: " . $e->getMessage() . "</span>";
        }
    }
}

// 3. AKTİF / PASİF YAPMA İŞLEMİ
if (isset($_GET['durum_degistir'])) {
    $kid = $_GET['durum_degistir'];
    if ($kid != $_SESSION['user_id']) { 
        $stmt = $db->prepare("SELECT active FROM crm_users WHERE id = ?");
        $stmt->execute([$kid]);
        $u = $stmt->fetch();
        if ($u) {
            $yeni_durum = ($u['active'] == 1) ? 0 : 1;
            $stmt = $db->prepare("UPDATE crm_users SET active = ? WHERE id = ?");
            $stmt->execute([$yeni_durum, $kid]);
            $mesaj = "Kullanıcının durumu güncellendi.";
        }
    }
}

// 4. GÜVENLİ KULLANICI SİLME İŞLEMİ (Verileri Admin'e Devreder)
if (isset($_GET['sil_id'])) {
    $kid = $_GET['sil_id'];
    $admin_id = $_SESSION['user_id'];

    if ($kid != $admin_id) { 
        try {
            $db->beginTransaction();

            // 1. Müşteri kayıtlarını Admin'e devret
            $stmt = $db->prepare("UPDATE adaylar SET olusturan_kullanici_id = ? WHERE olusturan_kullanici_id = ?");
            $stmt->execute([$admin_id, $kid]);

            // 2. Görüşme notlarını Admin'e devret
            $stmt = $db->prepare("UPDATE gorusmeler SET kullanici_id = ? WHERE kullanici_id = ?");
            $stmt->execute([$admin_id, $kid]);

            // 3. Şube atamalarını sil (Cascade zaten var ama garantiye alalım)
            $stmt = $db->prepare("DELETE FROM kullanici_subeler WHERE kullanici_id = ?");
            $stmt->execute([$kid]);

            // 4. Kullanıcıyı sil
            $stmt = $db->prepare("DELETE FROM crm_users WHERE id = ?");
            $stmt->execute([$kid]);

            $db->commit();
            $mesaj = "Kullanıcı silindi. Geçmiş tüm kayıtları ve görüşmeleri yönetici hesabına devredildi.";
        } catch (Exception $e) {
            $db->rollBack();
            $mesaj = "<span class='text-danger'>Silme Hatası: " . $e->getMessage() . "</span>";
        }
    }
}

// Tüm kullanıcıları çek (Şube isimlerini de GROUP_CONCAT ile yan yana getiriyoruz)
$sql = "SELECT u.*, 
        GROUP_CONCAT(s.sube_adi SEPARATOR ', ') as sube_isimleri,
        GROUP_CONCAT(s.id SEPARATOR ',') as sube_id_listesi
        FROM crm_users u 
        LEFT JOIN kullanici_subeler ks ON u.id = ks.kullanici_id
        LEFT JOIN subeler s ON ks.sube_id = s.id 
        GROUP BY u.id 
        ORDER BY u.id DESC";
$kullanicilar = $db->query($sql)->fetchAll();

// Tüm şubeleri çek (Güncelleme modalı için)
$subeler = $db->query("SELECT * FROM subeler")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kullanıcı Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="panel.php"><i class="fas fa-shield-alt me-2"></i>Point Güvenlik Kursu</a>
            <div class="d-flex text-white align-items-center">
                <a href="panel.php" class="btn btn-outline-light btn-sm me-2">Panele Dön</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Çıkış</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-dark mb-0">Kullanıcı Yönetimi</h4>
            <a href="kullanici_ekle.php" class="btn btn-success"><i class="fas fa-user-plus me-1"></i> Yeni Kullanıcı Ekle</a>
        </div>

        <?php if ($mesaj): ?><div class="alert alert-info shadow-sm"><i class="fas fa-info-circle me-2"></i><?= $mesaj ?></div><?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Kullanıcı Adı</th>
                            <th>Adı Soyadı</th>
                            <th>Görev Şubeleri</th>
                            <th>Rol</th>
                            <th>Durum</th>
                            <th>Onay</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($kullanicilar as $k): ?>
                        <tr>
                            <td><?= $k['id'] ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($k['username']) ?></td>
                            <td><?= htmlspecialchars($k['ad_soyad'] ?? '-') ?></td>
                            <td>
                                <?php if($k['sube_isimleri']): ?>
                                    <span class="badge bg-secondary text-wrap text-start" style="max-width: 200px;">
                                        <i class="fas fa-building me-1"></i> <?= htmlspecialchars($k['sube_isimleri']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-dark">Genel Yetkili (Tüm Şubeler)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($k['role'] == 'admin'): ?>
                                    <span class="badge bg-danger">Admin</span>
                                <?php else: ?>
                                    <span class="badge bg-primary">Personel</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($k['active'] == 1): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($k['onay_durumu'] == 'onaylandi'): ?>
                                    <span class="badge bg-info text-dark">Onaylandı</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Bekliyor</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <!-- Şifre Sıfırlama Formu -->
                                    <form method="POST" class="d-flex gap-1">
                                        <input type="hidden" name="sifirla_id" value="<?= $k['id'] ?>">
                                        <input type="text" name="yeni_sifre" class="form-control form-control-sm" placeholder="Yeni Şifre" required style="width: 100px;">
                                        <button type="submit" class="btn btn-sm btn-warning" title="Şifre Sıfırla"><i class="fas fa-key"></i></button>
                                    </form>
                                    
                                    <?php if($k['id'] != $_SESSION['user_id']): ?>
                                    <!-- Düzenle Butonu -->
                                    <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#duzenleModal_<?= $k['id'] ?>" title="Bilgileri Düzenle">
                                        <i class="fas fa-edit"></i>
                                    </button>

                                    <!-- Mesaj Gönder Butonu -->
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#mesajModal_<?= $k['id'] ?>" title="Mesaj Gönder">
                                        <i class="fas fa-envelope"></i>
                                    </button>

                                    <!-- Aktif / Pasif Yap Butonu -->
                                    <?php if($k['active'] == 1): ?>
                                        <a href="?durum_degistir=<?= $k['id'] ?>" class="btn btn-sm btn-secondary" title="Pasife Al" onclick="return confirm('Bu kullanıcıyı pasife almak istediğinize emin misiniz?');">
                                            <i class="fas fa-user-slash"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="?durum_degistir=<?= $k['id'] ?>" class="btn btn-sm btn-success" title="Aktif Et" onclick="return confirm('Bu kullanıcıyı aktif etmek istediğinize emin misiniz?');">
                                            <i class="fas fa-user-check"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- Sil Butonu (Verileri Admin'e Devreder) -->
                                    <a href="?sil_id=<?= $k['id'] ?>" class="btn btn-sm btn-danger" title="Kullanıcıyı Sil" onclick="return confirm('DİKKAT! Kullanıcıyı silmek üzeresiniz. Geçmiş kayıtları ve görüşmeleri size (Admin) devredilecektir. Onaylıyor musunuz?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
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

    <!-- BÜTÜN MODALLAR TABLO DIŞINDA -->
    <?php foreach($kullanicilar as $k): ?>
        <?php if($k['id'] != $_SESSION['user_id']): ?>
        
        <!-- DÜZENLEME MODALI -->
        <div class="modal fade" id="duzenleModal_<?= $k['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Kullanıcı Bilgilerini Düzenle</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="kullanici_id" value="<?= $k['id'] ?>">
                            <input type="hidden" name="kullanici_guncelle" value="1">
                            
                            <div class="mb-3">
                                <label class="form-label">Adı Soyadı</label>
                                <input type="text" name="ad_soyad" class="form-control" value="<?= htmlspecialchars($k['ad_soyad'] ?? '') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Kullanıcı Adı</label>
                                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($k['username']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">E-Posta</label>
                                <input type="email" name="eposta" class="form-control" value="<?= htmlspecialchars($k['eposta'] ?? '') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Görev Yapacağı Şubeler</label>
                                <select name="subeler[]" class="form-select" multiple size="4" required>
                                    <?php 
                                    // Kullanıcının mevcut şubelerini bul
                                    $stmt_mevcut = $db->prepare("SELECT sube_id FROM kullanici_subeler WHERE kullanici_id = ?");
                                    $stmt_mevcut->execute([$k['id']]);
                                    $mevcut_subeler = $stmt_mevcut->fetchAll(PDO::FETCH_COLUMN);

                                    foreach($subeler as $s): 
                                        $secili = in_array($s['id'], $mevcut_subeler) ? 'selected' : '';
                                    ?>
                                        <option value="<?= $s['id'] ?>" <?= $secili ?>><?= htmlspecialchars($s['sube_adi']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-primary fw-bold mt-1 d-block"><i class="fas fa-info-circle"></i> Birden fazla şube seçmek için <b>Ctrl</b> (Mac için <b>Command</b>) tuşuna basılı tutarak tıklayın.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                            <button type="submit" class="btn btn-info text-white">Değişiklikleri Kaydet</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MESAJ GÖNDERME MODALI -->
        <div class="modal fade" id="mesajModal_<?= $k['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title"><?= htmlspecialchars($k['username']) ?> Adlı Personele Mesaj</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form class="mesaj-form" action="mesaj_gonder.php" method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="alici_id" value="<?= $k['id'] ?>">
                            <div class="mb-3">
                                <label class="form-label">Mesajınız</label>
                                <textarea name="mesaj" class="form-control" rows="4" required placeholder="Mesajınızı buraya yazın..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                            <button type="submit" class="btn btn-primary">Mesajı Gönder</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <?php endif; ?>
    <?php endforeach; ?>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    $(document).ready(function() {
        $('.mesaj-form').on('submit', function(e) {
            e.preventDefault(); 
            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            var originalText = submitBtn.html();
            submitBtn.html('Gönderiliyor...').prop('disabled', true);
            
            $.ajax({
                type: 'POST',
                url: 'mesaj_gonder.php',
                data: form.serialize(),
                dataType: 'json',
                success: function(response) {
                    if(response.status === 'success') {
                        var modalElement = form.closest('.modal');
                        var modalInstance = bootstrap.Modal.getInstance(modalElement[0]);
                        if(modalInstance) { modalInstance.hide(); }
                        setTimeout(function() {
                            $('.modal-backdrop').remove();
                            $('body').removeClass('modal-open').css('overflow', '');
                        }, 300);
                        
                        submitBtn.html(originalText).prop('disabled', false);
                        form.find('textarea').val('');
                        
                        var toast = `
                            <div class="position-fixed top-0 end-0 p-3" style="z-index: 9999" id="mesajToast">
                                <div class="toast show align-items-center text-white bg-success border-0 shadow-lg" role="alert">
                                    <div class="d-flex">
                                        <div class="toast-body fs-6 fw-bold">
                                            <i class="fas fa-check-circle me-2"></i>Mesaj başarıyla iletildi!
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        $('body').append(toast);
                        setTimeout(function() {
                            $('#mesajToast').fadeOut('slow', function() { $(this).remove(); });
                        }, 3000);
                    } else {
                        alert('Hata: ' + response.message);
                        submitBtn.html(originalText).prop('disabled', false);
                    }
                }
            });
        });
    });
    </script>
</body>
</html>