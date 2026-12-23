<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/pano.php';

$pdo = pdo_baglan(['driver' => 'sqlite', 'sqlite_path' => ':memory:']);
sqlite_hazirla($pdo);

$passed = 0;
function ok(bool $cond, string $msg): void {
    global $passed;
    if (!$cond) {
        fwrite(STDERR, "[FAIL] {$msg}\n");
        exit(1);
    }
    echo "[OK] {$msg}\n";
    $passed++;
}

$p1 = duyurulari_getir($pdo, [], 1, 6);
ok($p1['toplam'] === 9 && count($p1['duyurular']) === 6 && $p1['toplam_sayfa'] === 2, 'Sayfalama (9 kayit, 2 sayfa)');

$kat = duyurulari_getir($pdo, ['kategori' => 'Sınav'], 1, 6);
ok($kat['toplam'] === 2, 'Kategori filtresi (Sinav = 2)');

$ara = duyurulari_getir($pdo, ['q' => 'Final'], 1, 6);
ok($ara['toplam'] >= 1, 'Arama filtresi (Final)');

$sqli = duyurulari_getir($pdo, ['q' => "' OR '1'='1; DROP TABLE duyurular; --"], 1, 6);
ok($sqli['toplam'] === 0 && (int) $pdo->query('SELECT COUNT(*) FROM duyurular')->fetchColumn() === 9, 'SQL Injection korumasi');

$ekle = duyuru_ekle($pdo, 'Test Duyurusu', 'Akademik', 3, 'Detay metni', 1);
ok($ekle['basarili'] === true, 'Duyuru ekleme');

$sil = duyuru_sil($pdo, (int) $ekle['id']);
ok($sil['basarili'] === true, 'Duyuru silme');

echo "Sonuc: {$passed} test gecti.\n";
