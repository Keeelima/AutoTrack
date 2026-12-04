<?php /** @var string $title @var string $content @var ?array $user @var array $flashes */ ?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · TrackCar</title>
  <link rel="icon" href="data:,">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
  <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="<?= e(url('/')) ?>"><span class="brand-mark" aria-hidden="true"></span>TrackCar</a>
      <nav aria-label="Principal"><ul class="nav"><li><a href="<?= e(url('/')) ?>" aria-current="page">Veículos</a></li></ul></nav>
      <div class="logout">
        <?php if ($user): ?>
          <a class="btn btn-ghost seller-switch" href="<?= e(url('/veiculos')) ?>">Ir para o painel</a>
        <?php else: ?>
          <a class="btn btn-ghost seller-switch" href="<?= e(url('/vendedor/entrar')) ?>">Trocar para vendedor</a>
        <?php endif; ?>
      </div>
    </div>
  </header>
  <div class="flashes" aria-live="polite">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= $f['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
  </div>
  <main id="conteudo" class="main" tabindex="-1"><?= $content ?></main>
  <footer class="site-footer"><p>TrackCar · Os anúncios são de responsabilidade do vendedor indicado em cada veículo.</p></footer>
  <p class="sr-only" id="live-status" role="status" aria-live="polite"></p>
</body>
</html>
