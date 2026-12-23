<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/pano.php';

oturum_baslat();
$ayarlar = ayarları_yukle();
$pdo = pdo_baglan($ayarlar);
if (($ayarlar['driver'] ?? 'mysql') === 'sqlite') {
    sqlite_hazirla($pdo);
}

$hata = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_gecerli($_POST['csrf_token'] ?? null)) {
        $hata = 'Güvenlik doğrulaması (CSRF) başarısız.';
    } else {
        $eposta = mb_strtolower(trim((string) ($_POST['eposta'] ?? '')));
        $sifre = (string) ($_POST['sifre'] ?? '');
        $stmt = $pdo->prepare('SELECT * FROM kullanicilar WHERE eposta = :e');
        $stmt->execute([':e' => $eposta]);
        $k = $stmt->fetch();
        if ($k && password_verify($sifre, (string) $k['sifre_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = ['id' => (int) $k['id'], 'ad_soyad' => (string) $k['ad_soyad']];
            header('Location: yonetim.php');
            exit;
        }
        $hata = 'E-posta veya parola hatalı.';
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Yönetici Girişi · Duyuru Panosu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width:440px;">
  <div class="card border-0 shadow-sm p-4">
    <h1 class="h4 fw-bold mb-3">Duyuru Panosu Yönetici Girişi</h1>
    <?php if ($hata): ?>
      <div class="alert alert-danger"><?= e($hata) ?></div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="mb-3">
        <label for="eposta" class="form-label">E-posta</label>
        <input type="email" id="eposta" name="eposta" class="form-control" required>
      </div>
      <div class="mb-3">
        <label for="sifre" class="form-label">Parola</label>
        <input type="password" id="sifre" name="sifre" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary w-100">Giriş Yap</button>
    </form>
    <div class="bg-light rounded p-2 mt-3 small text-muted">
      Demo: <code>admin@pano.edu.tr</code> / <code>Kent2026!</code>
    </div>
    <a href="index.php" class="btn btn-link btn-sm mt-2">Panoya Dön</a>
  </div>
</main>
</body>
</html>
