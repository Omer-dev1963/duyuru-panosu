# Duyuru Panosu — Arama, Filtre, Sıralama ve Sayfalama (12. Hafta)

**Ders:** İnternet Programcılığı I (2026–2027 Güz) · **Öğrenci:** Ömer Karatay (`222503025`)

## Özellikler
- Başlık ve içerikte **arama**, kategoriye göre **filtreleme**, 4 farklı **sıralama** (en yeni, en eski, önem, başlık A–Z) ve **sayfalama** (sayfa başı 6 duyuru).
- Yönetici girişi (`password_verify`, `session_regenerate_id`), CSRF korumalı duyuru ekleme/silme, PDO prepared statements ve XSS kaçışı (`e()`).
- `ayarlar.php` dosyası `.gitignore` ile depodan hariç tutulmuştur.

## Kurulum
1. `veritabani.sql` dosyasını phpMyAdmin'e içe aktarın.
2. `ayarlar.ornek.php` dosyasını `ayarlar.php` olarak kopyalayıp MySQL bilgilerinizi girin.
3. Demo giriş: `admin@pano.edu.tr` / `Kent2026!`

## Depoda Şifre Yok Kontrolü
![Depoda Şifre Yok](./docs/depoda-sifre-yok.png)
