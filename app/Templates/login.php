<?php /** @var string $email @var ?string $error */
$sessionFlash = \TrackCar\Core\Session::takeFlashes(); ?>
<section class="card login-card" aria-labelledby="login-title">
  <h1 id="login-title">Entrar como vendedor</h1>
  <p class="muted">Área restrita a vendedores da TrackCar. Para só ver os veículos, não é preciso entrar.</p>
  <?php foreach ($sessionFlash as $f): ?>
    <div class="alert alert-success" role="status"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
  <?php if ($error): ?>
    <div class="alert alert-error" role="alert" id="login-error"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post" action="<?= e(url('/vendedor/entrar')) ?>" data-busy-text="Entrando…" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required maxlength="190"<?= $error ? ' aria-describedby="login-error"' : '' ?>>
    </div>
    <div class="field">
      <label for="password">Senha</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required maxlength="1024">
    </div>
    <button type="submit" class="btn btn-primary btn-block">Entrar</button>
  </form>
  <p class="back-link"><a href="<?= e(url('/')) ?>">Voltar à vitrine</a></p>
</section>
