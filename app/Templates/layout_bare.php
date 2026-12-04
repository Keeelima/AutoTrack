<?php /** @var string $title @var string $content @var array $flashes */ ?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · TrackCar</title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" href="data:,">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="bare">
  <main id="conteudo" class="narrow" tabindex="-1">
    <p class="brand brand-big"><span class="brand-mark" aria-hidden="true"></span>TrackCar</p>
    <?= $content ?>
  </main>
</body>
</html>
