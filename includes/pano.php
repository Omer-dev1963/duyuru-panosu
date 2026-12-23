<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

const KATEGORILER = ['Akademik', 'Etkinlik', 'Sınav', 'Genel', 'Acil'];

function e(?string $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function oturum_baslat(): void
{
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
        session_start();
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrf_gecerli(?string $gelen): bool
{
    $beklenen = (string) ($_SESSION['csrf_token'] ?? '');
    return $beklenen !== '' && $gelen !== null && hash_equals($beklenen, $gelen);
}

function ayarları_yukle(): array
{
    $yol = dirname(__DIR__) . '/ayarlar.php';
    if (!is_file($yol)) {
        http_response_code(503);
        exit('<h1>Kurulum Gerekli</h1><p>ayarlar.ornek.php dosyasını ayarlar.php olarak kopyalayıp MySQL bilgilerinizi girin.</p>');
    }
    return require $yol;
}

function pdo_baglan(array $ayarlar): PDO
{
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (($ayarlar['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . ($ayarlar['sqlite_path'] ?? ':memory:'), null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $ayarlar['host'] ?? 'localhost',
        $ayarlar['port'] ?? '3306',
        $ayarlar['dbname'] ?? 'duyuru_panosu',
        $ayarlar['charset'] ?? 'utf8mb4'
    );
    return new PDO($dsn, (string) ($ayarlar['username'] ?? ''), (string) ($ayarlar['password'] ?? ''), $opts);
}

function sqlite_hazirla(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS kullanicilar (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ad_soyad TEXT NOT NULL,
            eposta TEXT NOT NULL UNIQUE,
            sifre_hash TEXT NOT NULL,
            rol TEXT NOT NULL DEFAULT 'editor',
            olusturma_tarihi TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS duyurular (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            baslik TEXT NOT NULL,
            kategori TEXT NOT NULL DEFAULT 'Genel',
            onem INTEGER NOT NULL DEFAULT 2,
            icerik TEXT NOT NULL,
            yazar_id INTEGER NOT NULL,
            yayin_tarihi TEXT NOT NULL,
            FOREIGN KEY (yazar_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
        );
    ");
    if ((int) $pdo->query('SELECT COUNT(*) FROM duyurular')->fetchColumn() > 0) {
        return;
    }
    $pdo->exec("
        INSERT INTO kullanicilar (id, ad_soyad, eposta, sifre_hash, rol) VALUES
        (1, 'Bölüm Sekreterliği (Admin)', 'admin@pano.edu.tr', '\$2y\$10\$tVr2oPzRhGjle/1GWQ.YjONT.y4PNuEU5KelrrL1xIPAhRwom0dpC', 'admin');
    ");
    $simdi = new DateTimeImmutable('now');
    $ornekler = [
        ['Final Sınav Takvimi Yayımlandı', 'Sınav', 3, '2026-2027 Güz dönemi final sınav tarihleri ve derslik listeleri ilan edilmiştir.', 1],
        ['İnternet Programcılığı I Proje Sunumları', 'Akademik', 3, '14. hafta dönem projesi sunumları canlı hosting adresi üzerinden yapılacaktır.', 2],
        ['Kariyer Günleri: Bursa Yazılım Buluşması', 'Etkinlik', 2, 'Bursa Teknoloji Geliştirme Bölgesi firmalarıyla söyleşi ve staj standları açılacaktır.', 3],
        ['Kütüphane Gece Çalışma Saatleri Uzatıldı', 'Genel', 1, 'Final haftası boyunca okuma salonları saat 22.00\'ye kadar açık olacaktır.', 4],
        ['Laboratuvar Bakım Bildirimi', 'Acil', 3, 'B-Blok 2. laboratuvarda Cuma 17.00 sonrası bakım yapılacaktır.', 5],
        ['Staj Defteri Teslim Rehberi Güncellendi', 'Akademik', 2, 'Zorunlu staj başvuru ve teslim formları güncel şablonla yenilenmiştir.', 6],
        ['Açık Kaynak ve Git Atölyesi', 'Etkinlik', 2, 'GitHub iş akışı ve branch yönetimi için ücretsiz atölye düzenlenecektir.', 7],
        ['Mazeret Sınavı Başvuru Son Günü', 'Sınav', 3, 'Raporlu öğrencilerin dilekçelerini Çarşamba 17.00\'ye kadar teslim etmeleri gerekir.', 8],
        ['Öğrenci Kulüpleri Yeni Dönem Kayıtları', 'Genel', 1, 'Yazılım ve Yapay Zekâ toplulukları yeni üye kayıtlarını almaya başladı.', 9],
    ];
    $stmt = $pdo->prepare('INSERT INTO duyurular (baslik, kategori, onem, icerik, yazar_id, yayin_tarihi) VALUES (:b, :k, :o, :i, 1, :t)');
    foreach ($ornekler as $row) {
        $stmt->execute([
            ':b' => $row[0],
            ':k' => $row[1],
            ':o' => $row[2],
            ':i' => $row[3],
            ':t' => $simdi->modify("-{$row[4]} days")->format('Y-m-d H:i:s'),
        ]);
    }
}

function duyurulari_getir(PDO $pdo, array $filtre = [], int $sayfa = 1, int $sayfaBasi = 6): array
{
    $q = trim((string) ($filtre['q'] ?? ''));
    $kategori = trim((string) ($filtre['kategori'] ?? ''));
    $sirala = (string) ($filtre['sirala'] ?? 'yeni');

    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(d.baslik LIKE :q1 OR d.icerik LIKE :q2)';
        $params[':q1'] = '%' . $q . '%';
        $params[':q2'] = '%' . $q . '%';
    }
    if ($kategori !== '' && in_array($kategori, KATEGORILER, true)) {
        $where[] = 'd.kategori = :kat';
        $params[':kat'] = $kategori;
    }

    $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
    $orderMap = [
        'yeni' => 'd.yayin_tarihi DESC, d.id DESC',
        'eski' => 'd.yayin_tarihi ASC, d.id ASC',
        'onem' => 'd.onem DESC, d.yayin_tarihi DESC',
        'baslik' => 'd.baslik ASC',
    ];
    $orderSql = $orderMap[$sirala] ?? $orderMap['yeni'];

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM duyurular d {$whereSql}");
    $cntStmt->execute($params);
    $toplam = (int) $cntStmt->fetchColumn();

    $sayfaBasi = max(1, min(20, $sayfaBasi));
    $toplamSayfa = max(1, (int) ceil($toplam / $sayfaBasi));
    $sayfa = max(1, min($sayfa, $toplamSayfa));
    $offset = ($sayfa - 1) * $sayfaBasi;

    $stmt = $pdo->prepare(
        "SELECT d.*, k.ad_soyad AS yazar_adi
         FROM duyurular d
         INNER JOIN kullanicilar k ON k.id = d.yazar_id
         {$whereSql}
         ORDER BY {$orderSql}
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $sayfaBasi, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'duyurular' => $stmt->fetchAll(),
        'toplam' => $toplam,
        'sayfa' => $sayfa,
        'toplam_sayfa' => $toplamSayfa,
    ];
}

function duyuru_ekle(PDO $pdo, string $baslik, string $kategori, int $onem, string $icerik, int $yazarId): array
{
    $baslik = trim($baslik);
    $icerik = trim($icerik);
    if ($baslik === '' || $icerik === '') {
        return ['basarili' => false, 'mesaj' => 'Başlık ve içerik boş bırakılamaz.'];
    }
    if (!in_array($kategori, KATEGORILER, true)) {
        return ['basarili' => false, 'mesaj' => 'Geçersiz kategori seçildi.'];
    }
    $onem = max(1, min(3, $onem));

    $stmt = $pdo->prepare(
        'INSERT INTO duyurular (baslik, kategori, onem, icerik, yazar_id, yayin_tarihi)
         VALUES (:b, :k, :o, :i, :y, :t)'
    );
    $stmt->execute([
        ':b' => $baslik,
        ':k' => $kategori,
        ':o' => $onem,
        ':i' => $icerik,
        ':y' => $yazarId,
        ':t' => date('Y-m-d H:i:s'),
    ]);
    return ['basarili' => true, 'mesaj' => 'Duyuru başarıyla yayımlandı.', 'id' => (int) $pdo->lastInsertId()];
}

function duyuru_sil(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare('DELETE FROM duyurular WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() === 0) {
        return ['basarili' => false, 'mesaj' => 'Duyuru bulunamadı.'];
    }
    return ['basarili' => true, 'mesaj' => 'Duyuru silindi.'];
}
