<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/pano.php';

oturum_baslat();
if (empty($_SESSION['admin'])) {
    header('Location: giris.php');
    exit;
}

$ayarlar = ayarları_yukle();
$pdo = pdo_baglan($ayarlar);
if (($ayarlar['driver'] ?? 'mysql') === 'sqlite') {
    sqlite_hazirla($pdo);
}

$mesaj = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_gecerli($_POST['csrf_token'] ?? null)) {
    $islem = (string) ($_POST['islem'] ?? '');
    if ($islem === 'ekle') {
        $r = duyuru_ekle(
            $pdo,
            (string) ($_POST['baslik'] ?? ''),
            (string) ($_POST['kategori'] ?? 'Genel'),
            (int) ($_POST['onem'] ?? 2),
            (string) ($_POST['icerik'] ?? ''),
            (int) $_SESSION['admin']['id']
        );
        $mesaj = $r['mesaj'];
    } elseif ($islem === 'sil') {
        $r = duyuru_sil($pdo, (int) ($_POST['id'] ?? 0));
        $mesaj = $r['mesaj'];
    } elseif ($islem === 'cikis') {
        session_destroy();
        header('Location: index.php');
        exit;
    }
}

$liste = duyurulari_getir($pdo, [], 1, 20)['duyurular'];
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Yönetim · Duyuru Panosu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">📢 Duyuru Panosu · Yönetim</a>
    <form method="post" class="d-inline">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="islem" value="cikis">
      <button type="submit" class="btn btn-outline-light btn-sm">Çıkış</button>
    </form>
  </div>
</nav>

<main class="container pb-5">
  <?php if ($mesaj): ?>
    <div class="alert alert-info"><?= e($mesaj) ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm p-4">
        <h1 class="h5 fw-bold mb-3">Yeni Duyuru Ekle</h1>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="islem" value="ekle">
          <div class="mb-2">
            <label for="baslik" class="form-label small fw-semibold">Başlık</label>
            <input type="text" id="baslik" name="baslik" class="form-control" required>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label for="kategori" class="form-label small fw-semibold">Kategori</label>
              <select id="kategori" name="kategori" class="form-select">
                <?php foreach (KATEGORILER as $kat): ?>
                  <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label for="onem" class="form-label small fw-semibold">Önem</label>
              <select id="onem" name="onem" class="form-select">
                <option value="1">Normal</option>
                <option value="2" selected>Önemli</option>
                <option value="3">Acil</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label for="icerik" class="form-label small fw-semibold">İçerik</label>
            <textarea id="icerik" name="icerik" rows="3" class="form-control" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary w-100">Yayımla</button>
        </form>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card border-0 shadow-sm p-4">
        <h2 class="h5 fw-bold mb-3">Mevcut Duyurular (<?= count($liste) ?>)</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Başlık</th><th>Kategori</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
              <?php foreach ($liste as $d): ?>
                <tr>
                  <td><?= e($d['baslik']) ?></td>
                  <td><span class="badge text-bg-light border text-dark"><?= e($d['kategori']) ?></span></td>
                  <td class="text-end">
                    <form method="post" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="islem" value="sil">
                      <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                      <button type="submit" class="btn btn-outline-danger btn-sm">Sil</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
</body>
</html>
