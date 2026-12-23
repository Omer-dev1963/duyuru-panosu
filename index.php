<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/pano.php';

oturum_baslat();
$ayarlar = ayarları_yukle();
$pdo = pdo_baglan($ayarlar);
if (($ayarlar['driver'] ?? 'mysql') === 'sqlite') {
    sqlite_hazirla($pdo);
}

$filtre = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'kategori' => trim((string) ($_GET['kategori'] ?? '')),
    'sirala' => (string) ($_GET['sirala'] ?? 'yeni'),
];
$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));
$sonuc = duyurulari_getir($pdo, $filtre, $sayfa, (int) ($ayarlar['sayfa_basi'] ?? 6));

function pano_link(int $s, array $f): string
{
    $p = array_filter([
        'q' => $f['q'],
        'kategori' => $f['kategori'],
        'sirala' => $f['sirala'] !== 'yeni' ? $f['sirala'] : '',
        'sayfa' => $s,
    ], static fn ($v) => $v !== '' && $v !== null);
    return 'index.php?' . http_build_query($p);
}

$onemEtiketi = [1 => ['Normal', 'text-bg-secondary'], 2 => ['Önemli', 'text-bg-primary'], 3 => ['Acil', 'text-bg-danger']];
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Duyuru Panosu · İnternet Programcılığı I</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">📢 Duyuru Panosu</a>
    <div class="d-flex gap-2">
      <?php if (!empty($_SESSION['admin'])): ?>
        <a href="yonetim.php" class="btn btn-warning btn-sm fw-semibold">Yönetim Paneli</a>
      <?php else: ?>
        <a href="giris.php" class="btn btn-outline-light btn-sm">Yönetici Girişi</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="container pb-5">
  <section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="get" action="index.php" class="row g-3 align-items-end">
        <div class="col-md-4">
          <label for="q" class="form-label fw-semibold">Duyuru Ara</label>
          <input type="search" id="q" name="q" class="form-control" placeholder="Başlık veya içerikte ara..." value="<?= e($filtre['q']) ?>">
        </div>
        <div class="col-6 col-md-3">
          <label for="kategori" class="form-label fw-semibold">Kategori</label>
          <select id="kategori" name="kategori" class="form-select">
            <option value="">Tüm Kategoriler</option>
            <?php foreach (KATEGORILER as $kat): ?>
              <option value="<?= e($kat) ?>" <?= $filtre['kategori'] === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label for="sirala" class="form-label fw-semibold">Sıralama</label>
          <select id="sirala" name="sirala" class="form-select">
            <option value="yeni" <?= $filtre['sirala'] === 'yeni' ? 'selected' : '' ?>>En Yeni Önce</option>
            <option value="eski" <?= $filtre['sirala'] === 'eski' ? 'selected' : '' ?>>En Eski Önce</option>
            <option value="onem" <?= $filtre['sirala'] === 'onem' ? 'selected' : '' ?>>Önem Derecesi</option>
            <option value="baslik" <?= $filtre['sirala'] === 'baslik' ? 'selected' : '' ?>>Başlık (A-Z)</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-primary flex-grow-1">Uygula</button>
          <a href="index.php" class="btn btn-outline-secondary">Sıfırla</a>
        </div>
      </form>
    </div>
  </section>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h5 fw-bold mb-0">Yayımlanan Duyurular (<?= (int) $sonuc['toplam'] ?>)</h1>
    <span class="small text-muted">Sayfa <?= (int) $sonuc['sayfa'] ?> / <?= (int) $sonuc['toplam_sayfa'] ?></span>
  </div>

  <?php if ($sonuc['duyurular'] === []): ?>
    <div class="alert alert-warning">Seçtiğiniz filtrelere uygun duyuru bulunamadı.</div>
  <?php else: ?>
    <div class="row g-3 mb-4">
      <?php foreach ($sonuc['duyurular'] as $d): ?>
        <?php $rozet = $onemEtiketi[(int) $d['onem']] ?? $onemEtiketi[1]; ?>
        <div class="col-md-6">
          <article class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                  <span class="badge text-bg-light border text-dark"><?= e($d['kategori']) ?></span>
                  <span class="badge <?= $rozet[1] ?>"><?= e($rozet[0]) ?></span>
                </div>
                <h2 class="h5 fw-bold"><?= e($d['baslik']) ?></h2>
                <p class="text-secondary small mb-3"><?= e($d['icerik']) ?></p>
              </div>
              <div class="border-top pt-2 d-flex justify-content-between small text-muted">
                <span><?= e($d['yazar_adi']) ?></span>
                <span><?= e(substr((string) $d['yayin_tarihi'], 0, 16)) ?></span>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($sonuc['toplam_sayfa'] > 1): ?>
      <nav aria-label="Duyuru sayfalama">
        <ul class="pagination justify-content-center">
          <li class="page-item <?= $sonuc['sayfa'] <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(pano_link(max(1, $sonuc['sayfa'] - 1), $filtre)) ?>">Önceki</a>
          </li>
          <?php for ($p = 1; $p <= $sonuc['toplam_sayfa']; $p++): ?>
            <li class="page-item <?= $p === $sonuc['sayfa'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= e(pano_link($p, $filtre)) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $sonuc['sayfa'] >= $sonuc['toplam_sayfa'] ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(pano_link(min($sonuc['toplam_sayfa'], $sonuc['sayfa'] + 1), $filtre)) ?>">Sonraki</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</main>
</body>
</html>
