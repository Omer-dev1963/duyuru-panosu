-- Duyuru Panosu (12. Hafta) — MySQL / MariaDB Şema ve Örnek Veriler
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS kullanicilar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(120) NOT NULL,
    eposta VARCHAR(160) NOT NULL UNIQUE,
    sifre_hash VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'editor') NOT NULL DEFAULT 'editor',
    olusturma_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS duyurular (
    id INT AUTO_INCREMENT PRIMARY KEY,
    baslik VARCHAR(180) NOT NULL,
    kategori ENUM('Akademik', 'Etkinlik', 'Sınav', 'Genel', 'Acil') NOT NULL DEFAULT 'Genel',
    onem TINYINT UNSIGNED NOT NULL DEFAULT 2,
    icerik TEXT NOT NULL,
    yazar_id INT NOT NULL,
    yayin_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_duyuru_kategori (kategori),
    INDEX idx_duyuru_tarih (yayin_tarihi),
    CONSTRAINT fk_duyuru_yazar FOREIGN KEY (yazar_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo yönetici: admin@pano.edu.tr / Kent2026! (bcrypt hash aşağıda)
INSERT IGNORE INTO kullanicilar (id, ad_soyad, eposta, sifre_hash, rol) VALUES
(1, 'Bölüm Sekreterliği (Admin)', 'admin@pano.edu.tr', '$2y$10$tVr2oPzRhGjle/1GWQ.YjONT.y4PNuEU5KelrrL1xIPAhRwom0dpC', 'admin');

INSERT IGNORE INTO duyurular (id, baslik, kategori, onem, icerik, yazar_id, yayin_tarihi) VALUES
(1, 'Final Sınav Takvimi Yayımlandı', 'Sınav', 3, '2026-2027 Güz dönemi final sınav tarihleri ve derslik listeleri ilan edilmiştir. Öğrencilerin sınavdan 15 dakika önce salonda olmaları gerekir.', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 'İnternet Programcılığı I Proje Sunumları', 'Akademik', 3, '14. hafta dönem projesi sunumları canlı hosting adresi üzerinden yapılacaktır. GitHub depolarının herkese açık olması zorunludur.', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'Kariyer Günleri: Bursa Yazılım Buluşması', 'Etkinlik', 2, 'Bursa Teknoloji Geliştirme Bölgesi firmalarıyla söyleşi ve staj başvurusu standları konferans salonunda açılacaktır.', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(4, 'Kütüphane Gece Çalışma Saatleri Uzatıldı', 'Genel', 1, 'Final haftası boyunca okuma salonları hafta içi saat 22.00''ye kadar açık olacaktır.', 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 'Laboratuvar Bakım ve Güncelleme Bildirimi', 'Acil', 3, 'B-Blok 2. bilgisayar laboratuvarında Cuma 17.00 sonrası bakım yapılacağından kişisel dosyalarınızı yedekleyiniz.', 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(6, 'Staj Defteri Teslim Rehberi Güncellendi', 'Akademik', 2, 'Yaz dönemi zorunlu staj başvuru ve teslim formları güncel şablonla yenilenmiştir.', 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(7, 'Açık Kaynak ve Git Atölyesi', 'Etkinlik', 2, 'GitHub iş akışı, branch yönetimi ve pull request uygulamaları için ücretsiz atölye düzenlenecektir.', 1, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(8, 'Mazeret Sınavı Başvuru Son Günü', 'Sınav', 3, 'Raporlu öğrencilerin mazeret sınavı dilekçelerini en geç Çarşamba 17.00''ye kadar teslim etmeleri gerekmektedir.', 1, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(9, 'Öğrenci Kulüpleri Yeni Dönem Kayıtları', 'Genel', 1, 'Yazılım, Yapay Zekâ ve Siber Güvenlik toplulukları yeni üye kayıtlarını almaya başladı.', 1, DATE_SUB(NOW(), INTERVAL 9 DAY));
