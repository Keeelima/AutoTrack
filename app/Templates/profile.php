<?php /** @var array $me @var array $data @var array $errors */ ?>
<div class="page-head"><h1>Meu perfil</h1></div>
<?php if ($errors): ?>
  <div class="alert alert-error" role="alert" id="error-summary" tabindex="-1">
    <p><strong>Corrija os campos abaixo:</strong></p>
    <ul><?php foreach ($errors as $k => $m): ?><li><a href="#<?= e($k) ?>"><?= e($m) ?></a></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>
<form method="post" action="<?= e(url('/vendedor/perfil')) ?>" class="card form-grid" data-busy-text="Salvando…" novalidate>
  <?= csrf_field() ?>
  <h2 class="field-wide">Dados que aparecem nos seus anúncios</h2>
  <div class="field">
    <label for="name">Nome</label>
    <input type="text" id="name" name="name" value="<?= e($data['name']) ?>" maxlength="100" required autocomplete="name"<?= field_aria($errors, 'name') ?>>
    <?= field_error($errors, 'name') ?>
  </div>
  <div class="field">
    <label for="phone">Telefone / WhatsApp</label>
    <input type="tel" id="phone" name="phone" value="<?= e($data['phone']) ?>" maxlength="25" required autocomplete="tel"<?= field_aria($errors, 'phone', true) ?>>
    <p class="hint" id="phone-hint">DDD + número, ex.: (12) 98888-7777. Outro país: comece com +. É para onde o botão “Quero Comprar!” envia o comprador.</p>
    <?= field_error($errors, 'phone') ?>
  </div>
  <div class="field">
    <label for="email">E-mail (login)</label>
    <input type="email" id="email" value="<?= e($me['email']) ?>" disabled aria-describedby="email-hint">
    <p class="hint" id="email-hint">Alterado só pelo administrador do sistema (linha de comando).</p>
  </div>
  <div class="field">
    <span class="label-like">Perfil</span>
    <p class="plain"><?= $me['role'] === 'admin' ? 'Administrador (gerencia todos os anúncios)' : 'Vendedor (gerencia os próprios anúncios)' ?></p>
  </div>

  <h2 class="field-wide">Trocar senha <span class="muted small">(deixe em branco para manter a atual)</span></h2>
  <div class="field">
    <label for="current_password">Senha atual</label>
    <input type="password" id="current_password" name="current_password" autocomplete="current-password" maxlength="1024"<?= field_aria($errors, 'current_password') ?>>
    <?= field_error($errors, 'current_password') ?>
  </div>
  <div class="field">
    <label for="new_password">Nova senha</label>
    <input type="password" id="new_password" name="new_password" autocomplete="new-password" maxlength="72"<?= field_aria($errors, 'new_password', true) ?>>
    <p class="hint" id="new_password-hint">Mínimo de 12 caracteres.</p>
    <?= field_error($errors, 'new_password') ?>
  </div>
  <div class="field">
    <label for="confirm_password">Repita a nova senha</label>
    <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" maxlength="72"<?= field_aria($errors, 'confirm_password') ?>>
    <?= field_error($errors, 'confirm_password') ?>
  </div>
  <div class="actions field-wide"><button type="submit" class="btn btn-primary">Salvar perfil</button></div>
</form>
