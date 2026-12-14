-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Anamakine: localhost:3306
-- Üretim Zamanı: 14 Ara 2026, 10:33:50
-- Sunucu sürümü: 8.0.46-cll-lve
-- PHP Sürümü: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `pointgu1_data`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `adaylar`
--

CREATE TABLE `adaylar` (
  `id` int UNSIGNED NOT NULL,
  `sube_id` int UNSIGNED NOT NULL,
  `kayit_tarihi` date NOT NULL,
  `ad_soyad` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefon` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `iletisim_kanali` enum('Telefon','WhatsApp') COLLATE utf8mb4_unicode_ci DEFAULT 'Telefon',
  `kaynak` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guncel_durum` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sonuc` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sonraki_arama_tarihi` datetime DEFAULT NULL,
  `olusturan_kullanici_id` int UNSIGNED NOT NULL,
  `danisman_adi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `adaylar`
--

INSERT INTO `adaylar` (`id`, `sube_id`, `kayit_tarihi`, `ad_soyad`, `telefon`, `iletisim_kanali`, `kaynak`, `guncel_durum`, `sonuc`, `sonraki_arama_tarihi`, `olusturan_kullanici_id`, `danisman_adi`, `created_at`, `updated_at`) VALUES
(9, 1, '2026-12-11', 'Ahmet Sevim', '0535 565 25 11', 'Telefon', 'Google Araması', 'GÖNDERİLDİ', 'TEKRAR ARA', '2026-12-15 12:00:00', 11, 'Yağmur Koşar', '2026-12-11 12:07:35', NULL),
(10, 1, '2026-12-11', 'Sevda Metin', '0555 965 55 55', 'WhatsApp', 'Facebook', 'KONUMU BİLİYOR', 'TEKRAR ARA', '2026-12-14 12:10:00', 11, 'Yağmur Koşar', '2026-12-11 12:08:30', NULL),
(11, 1, '2026-12-11', 'Samet Yıldırım', '0533 334 52 11', 'Telefon', 'Google Araması', 'GÖNDERİLDİ', 'KAYIT OLDU', NULL, 11, 'Yağmur Koşar', '2026-12-11 12:15:10', '2026-12-11 12:17:43'),
(12, 1, '2026-12-11', 'Yasemin Tatar', '0533 122 22 14', 'WhatsApp', 'Facebook', 'GÖNDERİLDİ', 'KAYIT OLDU', NULL, 11, 'Yağmur Koşar', '2026-12-11 12:16:58', '2026-12-11 12:17:33'),
(13, 3, '2026-12-11', 'AYŞE CİGAOĞLU', '5345623657', 'Telefon', 'Google Araması', 'KONUMU BİLİYOR', 'TEKRAR ARA', '2026-12-11 16:00:00', 12, 'AYŞE CİGAOĞLU', '2026-12-11 12:43:48', NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `crm_users`
--

CREATE TABLE `crm_users` (
  `id` int UNSIGNED NOT NULL,
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ad_soyad` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eposta` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','user') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `sube_id` int UNSIGNED DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `onay_durumu` enum('beklemede','onaylandi','reddedildi') COLLATE utf8mb4_unicode_ci DEFAULT 'onaylandi',
  `onay_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `crm_users`
--

INSERT INTO `crm_users` (`id`, `username`, `ad_soyad`, `eposta`, `password_hash`, `role`, `sube_id`, `active`, `onay_durumu`, `onay_token`, `created_at`) VALUES
(1, 'admin', NULL, NULL, '$2y$12$iyd1vVdaNP43zME9uk156.Vukywq7JrgsznpfN2DpSIzRl63B8guG', 'admin', 1, 1, 'onaylandi', NULL, '2026-12-09 12:07:49'),
(11, 'yagmurkosar', 'Yağmur Koşar', 'info@pointguvenlik.com', '$2y$10$zv5Q/qdtDTpod7F1O77U3.IPcXy.2i4LAzjUXAevXIYCzi7nKZ.3O', 'user', NULL, 1, 'onaylandi', NULL, '2026-12-11 07:10:51'),
(12, 'aysecigaoglu', 'Ayşe Cigaoğlu', 'info3@pointguvenlik.com', '$2y$10$G9bKddBaISTNF2bSlXl4WONYASMBqt2p/pWfKt2j/HobKpU6IjQDO', 'user', NULL, 1, 'onaylandi', NULL, '2026-12-11 07:13:28'),
(13, 'fatmasoyhan', 'Fatma Soyhan', 'fatmasoyhan@gmail.com', '$2y$10$/4yEfzJrZLDx4LpgnDel0.1diBESVW5HJZhVmp1GBd0daoSb.4yXu', 'user', NULL, 1, 'onaylandi', NULL, '2026-12-11 07:14:04'),
(14, 'zumreteacar', 'Zümrete Acar', 'zumreteacar@hotmail.com', '$2y$10$S//Vhs9HcOhlZqcISSV6rO1QHRj.zSgZy0251dyASKHF3jpnRRbna', 'user', NULL, 1, 'onaylandi', NULL, '2026-12-11 07:14:29'),
(15, 'hudanurserbest', 'Hüdanur Serbest', 'hudanurserbest@pointguvenlik.com', '$2y$10$E0gqkYxOkB0EH6X9ejPx6eyiInvaFCp1UltLTr5EAPLTb3f9OGlqC', 'user', NULL, 1, 'onaylandi', NULL, '2026-12-11 07:14:58'),
(16, 'yaseminsalvarcioglu', 'Yasemin Şalvarcıoğlu', 'yaseminsalvarcioglu@gmail.com', '$2y$10$rDxAfLCzmtbrS3.eF3qACOteX8FfkNf3ZJqPIhUHhvnvcnzzW.lxK', 'user', NULL, 1, 'onaylandi', NULL, '2026-12-11 07:16:17');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `gorusmeler`
--

CREATE TABLE `gorusmeler` (
  `id` int UNSIGNED NOT NULL,
  `aday_id` int UNSIGNED NOT NULL,
  `gorusme_notu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `durum_guncellemesi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kullanici_id` int UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `gorusmeler`
--

INSERT INTO `gorusmeler` (`id`, `aday_id`, `gorusme_notu`, `durum_guncellemesi`, `kullanici_id`, `created_at`) VALUES
(13, 9, 'T1 Hakkında bilgi verildi. Düşünüp tekrar geri dönüş yapılacak.', 'TEKRAR ARA', 11, '2026-12-11 12:07:35'),
(14, 10, 'Yenileme kaydı için fiyat sordu.', 'TEKRAR ARA', 11, '2026-12-11 12:08:30'),
(15, 11, 'T1 hakkında bilgi aldı ve bize geri dönüş yapacak.', 'TEKRAR ARA', 11, '2026-12-11 12:15:10'),
(16, 11, 'Kişiyle 2. kez görüştük. sağlık Raporu randevusunu aldık.', NULL, 11, '2026-12-11 12:15:51'),
(17, 12, 'Yenileme eğitimleri hakkında bilgi aldı.', 'TEKRAR ARA', 11, '2026-12-11 12:16:58'),
(18, 13, 'DENEME PLANLAMASI', 'TEKRAR ARA', 12, '2026-12-11 12:43:48'),
(19, 13, 'WPDEN BİLGİ GÖNDERİLDİ. DÜŞÜNÜYOR.', NULL, 12, '2026-12-11 12:44:39');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kullanici_subeler`
--

CREATE TABLE `kullanici_subeler` (
  `id` int UNSIGNED NOT NULL,
  `kullanici_id` int UNSIGNED NOT NULL,
  `sube_id` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `kullanici_subeler`
--

INSERT INTO `kullanici_subeler` (`id`, `kullanici_id`, `sube_id`) VALUES
(1, 11, 1),
(2, 11, 2),
(3, 11, 3),
(4, 11, 4),
(5, 12, 3),
(6, 12, 4),
(7, 13, 3),
(8, 13, 4),
(9, 14, 1),
(10, 14, 2),
(11, 15, 1),
(12, 15, 2),
(13, 16, 3),
(14, 16, 4);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `mesajlar`
--

CREATE TABLE `mesajlar` (
  `id` int UNSIGNED NOT NULL,
  `gonderen_id` int UNSIGNED NOT NULL,
  `alici_id` int UNSIGNED NOT NULL,
  `mesaj` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `okundu` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `mesajlar`
--

INSERT INTO `mesajlar` (`id`, `gonderen_id`, `alici_id`, `mesaj`, `okundu`, `created_at`) VALUES
(1, 1, 5, 'Deneme mesajı', 1, '2026-12-10 10:59:20'),
(2, 1, 5, 'Bugün aranması gerekenler var. Unutmayalım.', 1, '2026-12-10 12:06:13');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `saglik_raporlari`
--

CREATE TABLE `saglik_raporlari` (
  `id` int UNSIGNED NOT NULL,
  `sube_id` int UNSIGNED NOT NULL,
  `ad_soyad` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tc_kimlik` varchar(11) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `e_devlet_sifre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `egitim_turu` enum('Silahlı','Silahsız') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `hastane_adi` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `randevu_tarihi` date DEFAULT NULL,
  `tahmini_rapor_cikis` datetime DEFAULT NULL,
  `son_durum` enum('Randevu Alınacak','Randevu Alındı','Çıktı') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Randevu Alınacak',
  `olusturan_kullanici_id` int UNSIGNED NOT NULL,
  `danisman_adi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `saglik_raporlari`
--

INSERT INTO `saglik_raporlari` (`id`, `sube_id`, `ad_soyad`, `tc_kimlik`, `e_devlet_sifre`, `egitim_turu`, `hastane_adi`, `randevu_tarihi`, `tahmini_rapor_cikis`, `son_durum`, `olusturan_kullanici_id`, `danisman_adi`, `created_at`, `updated_at`) VALUES
(2, 1, 'Metin Sever', '15653032308', 'Meto123*', 'Silahlı', 'Eyüp Sultan Devlet Hastanesi', NULL, NULL, 'Randevu Alınacak', 11, 'Yağmur Koşar', '2026-12-11 12:09:14', NULL),
(3, 1, 'Zafer Çarti', '15653032308', 'Bilal4444*', 'Silahlı', 'Eyüp Sultan Devlet Hastanesi', '2026-12-18', '2026-12-25 12:00:00', 'Randevu Alındı', 11, 'Yağmur Koşar', '2026-12-11 12:18:45', '2026-12-11 12:19:23');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `subeler`
--

CREATE TABLE `subeler` (
  `id` int UNSIGNED NOT NULL,
  `sube_adi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `subeler`
--

INSERT INTO `subeler` (`id`, `sube_adi`, `aktif`) VALUES
(1, 'Esenyurt Okul', 1),
(2, 'Esenyurt Ofis', 1),
(3, 'Bağcılar Okul', 1),
(4, 'Bağcılar Ofis', 1);

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `adaylar`
--
ALTER TABLE `adaylar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_adaylar_subeler` (`sube_id`),
  ADD KEY `fk_adaylar_kullanicilar` (`olusturan_kullanici_id`);

--
-- Tablo için indeksler `crm_users`
--
ALTER TABLE `crm_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_crm_users_username` (`username`),
  ADD KEY `fk_users_subeler` (`sube_id`);

--
-- Tablo için indeksler `gorusmeler`
--
ALTER TABLE `gorusmeler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_gorusmeler_adaylar` (`aday_id`),
  ADD KEY `fk_gorusmeler_kullanicilar` (`kullanici_id`);

--
-- Tablo için indeksler `kullanici_subeler`
--
ALTER TABLE `kullanici_subeler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kullanici_id` (`kullanici_id`),
  ADD KEY `sube_id` (`sube_id`);

--
-- Tablo için indeksler `mesajlar`
--
ALTER TABLE `mesajlar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gonderen_id` (`gonderen_id`),
  ADD KEY `alici_id` (`alici_id`);

--
-- Tablo için indeksler `saglik_raporlari`
--
ALTER TABLE `saglik_raporlari`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_saglik_subeler` (`sube_id`),
  ADD KEY `fk_saglik_kullanicilar` (`olusturan_kullanici_id`);

--
-- Tablo için indeksler `subeler`
--
ALTER TABLE `subeler`
  ADD PRIMARY KEY (`id`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `adaylar`
--
ALTER TABLE `adaylar`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Tablo için AUTO_INCREMENT değeri `crm_users`
--
ALTER TABLE `crm_users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Tablo için AUTO_INCREMENT değeri `gorusmeler`
--
ALTER TABLE `gorusmeler`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Tablo için AUTO_INCREMENT değeri `kullanici_subeler`
--
ALTER TABLE `kullanici_subeler`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Tablo için AUTO_INCREMENT değeri `mesajlar`
--
ALTER TABLE `mesajlar`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `saglik_raporlari`
--
ALTER TABLE `saglik_raporlari`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Tablo için AUTO_INCREMENT değeri `subeler`
--
ALTER TABLE `subeler`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `adaylar`
--
ALTER TABLE `adaylar`
  ADD CONSTRAINT `fk_adaylar_kullanicilar` FOREIGN KEY (`olusturan_kullanici_id`) REFERENCES `crm_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_adaylar_subeler` FOREIGN KEY (`sube_id`) REFERENCES `subeler` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Tablo kısıtlamaları `crm_users`
--
ALTER TABLE `crm_users`
  ADD CONSTRAINT `fk_users_subeler` FOREIGN KEY (`sube_id`) REFERENCES `subeler` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Tablo kısıtlamaları `gorusmeler`
--
ALTER TABLE `gorusmeler`
  ADD CONSTRAINT `fk_gorusmeler_adaylar` FOREIGN KEY (`aday_id`) REFERENCES `adaylar` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gorusmeler_kullanicilar` FOREIGN KEY (`kullanici_id`) REFERENCES `crm_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Tablo kısıtlamaları `kullanici_subeler`
--
ALTER TABLE `kullanici_subeler`
  ADD CONSTRAINT `fk_ks_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `crm_users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ks_sube` FOREIGN KEY (`sube_id`) REFERENCES `subeler` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `saglik_raporlari`
--
ALTER TABLE `saglik_raporlari`
  ADD CONSTRAINT `fk_saglik_kullanicilar` FOREIGN KEY (`olusturan_kullanici_id`) REFERENCES `crm_users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_saglik_subeler` FOREIGN KEY (`sube_id`) REFERENCES `subeler` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
