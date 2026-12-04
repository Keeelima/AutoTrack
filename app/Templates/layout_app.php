<?php /** @var string $title @var string $content @var ?array $user @var array $flashes */
$path = $_SERVER['REQUEST_URI'] ?? '';
$onArchived = str_contains($path, '/veiculos/arquivados');
?>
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
<body>
  <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="<?= e(url('/veiculos')) ?>"><span class="brand-mark" aria-hidden="true"></span>TrackCar<span class="area-tag">Área do vendedor</span></a>
      <nav aria-label="Painel do vendedor">
        <ul class="nav">
          <li><a href="<?= e(url('/veiculos')) ?>"<?= (!$onArchived && str_contains($path, '/veiculos') && !str_contains($path, '/novo')) ? ' aria-current="page"' : '' ?>>Estoque</a></li>
          <li><a href="<?= e(url('/veiculos/novo')) ?>"<?= str_contains($path, '/veiculos/novo') ? ' aria-current="page"' : '' ?>>Novo veículo</a></li>
          <li><a href="<?= e(url('/veiculos/arquivados')) ?>"<?= $onArchived ? ' aria-current="page"' : '' ?>>Arquivados</a></li>
          <li><a href="<?= e(url('/vendedor/perfil')) ?>"<?= str_contains($path, '/vendedor/perfil') ? ' aria-current="page"' : '' ?>>Meu perfil</a></li>
          <li><a href="<?= e(url('/')) ?>">Ver vitrine</a></li>
        </ul>
      </nav>
      <?php if ($user): ?>
      <form class="logout" method="post" action="<?= e(url('/vendedor/sair')) ?>">
        <?= csrf_field() ?>
        <span class="who"><?= e($user['name']) ?></span>
        <button type="submit" class="btn btn-ghost">Sair</button>
      </form>
      <?php endif; ?>
    </div>
  </header>

  <div class="flashes" aria-live="polite">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= $f['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
  </div>

  <main id="conteudo" class="main" tabindex="-1">
    <?= $content ?>
  </main>
  <p class="sr-only" id="live-status" role="status" aria-live="polite"></p>
</body>
</html>
