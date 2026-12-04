<?php
/** @var ?array $vehicle @var array $data @var array $errors @var array $brands @var array $photos */
use TrackCar\Validation\VehicleValidator;
$editing = $vehicle !== null;
$action  = $editing ? url('/veiculos/' . $vehicle['id']) : url('/veiculos');
$max     = (int)\TrackCar\Core\Config::get('uploads.max_photos', 5);
$maxMb   = round((int)\TrackCar\Core\Config::get('uploads.max_bytes', 5242880) / 1048576, 1);
$remaining = max(0, $max - count($photos));
?>
<div class="page-head">
  <h1><?= $editing ? 'Editar ' . e($vehicle['brand'] . ' ' . $vehicle['model']) : 'Novo veículo' ?></h1>
  <a class="btn btn-secondary" href="<?= e(url($editing ? '/veiculos/' . $vehicle['id'] : '/veiculos')) ?>">Cancelar</a>
</div>

<?php if ($errors): ?>
  <div class="alert alert-error" role="alert" id="error-summary" tabindex="-1">
    <p><strong>Corrija <?= count($errors) === 1 ? 'o campo abaixo' : 'os campos abaixo' ?> para salvar:</strong></p>
    <ul><?php foreach ($errors as $k => $m): ?><li><a href="#<?= e($k) ?>"><?= e($m) ?></a></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<p class="seller-line" id="seller-line">Carro cadastrado por <strong><?= e($sellerName) ?></strong></p>
<form method="post" action="<?= e($action) ?>" class="card form-grid" enctype="multipart/form-data" data-busy-text="Salvando…" novalidate>
  <?= csrf_field() ?>
  <h2 class="sr-only">Dados do veículo</h2>

  <div class="field">
    <label for="brand">Marca</label>
    <input type="text" id="brand" name="brand" value="<?= e($data['brand']) ?>" list="brand-list" maxlength="60" required autocomplete="off"<?= field_aria($errors, 'brand', true) ?>>
    <datalist id="brand-list"><?php foreach ($brands as $b): ?><option value="<?= e($b) ?>"><?php endforeach; ?></datalist>
    <p class="hint" id="brand-hint">Escolha da lista ou digite outra; é salva em maiúsculas.</p>
    <?= field_error($errors, 'brand') ?>
  </div>
  <div class="field">
    <label for="model">Modelo</label>
    <input type="text" id="model" name="model" value="<?= e($data['model']) ?>" maxlength="80" required<?= field_aria($errors, 'model') ?>>
    <?= field_error($errors, 'model') ?>
  </div>
  <div class="field">
    <label for="year">Ano</label>
    <input type="text" inputmode="numeric" id="year" name="year" value="<?= e($data['year']) ?>" maxlength="4" required<?= field_aria($errors, 'year', true) ?>>
    <p class="hint" id="year-hint">4 dígitos, de 1900 a <?= (int)date('Y') + 1 ?>.</p>
    <?= field_error($errors, 'year') ?>
  </div>
  <div class="field">
    <label for="color">Cor</label>
    <input type="text" id="color" name="color" value="<?= e($data['color']) ?>" maxlength="40" required<?= field_aria($errors, 'color') ?>>
    <?= field_error($errors, 'color') ?>
  </div>
  <div class="field">
    <label for="plate">Placa</label>
    <input type="text" id="plate" name="plate" value="<?= e($data['plate']) ?>" maxlength="8" required autocapitalize="characters" autocomplete="off"<?= field_aria($errors, 'plate', true) ?>>
    <p class="hint" id="plate-hint">ABC-1234 ou ABC1D23 (Mercosul). Não pode repetir.</p>
    <?= field_error($errors, 'plate') ?>
  </div>
  <div class="field">
    <label for="price">Preço (R$)</label>
    <input type="text" inputmode="decimal" id="price" name="price" value="<?= e($data['price']) ?>" maxlength="14" required<?= field_aria($errors, 'price', true) ?>>
    <p class="hint" id="price-hint">Ex.: 45.900,00</p>
    <?= field_error($errors, 'price') ?>
  </div>
  <div class="field">
    <label for="status">Status</label>
    <select id="status" name="status" required<?= field_aria($errors, 'status') ?>>
      <?php foreach (VehicleValidator::STATUSES as $k => $label): ?>
        <option value="<?= e($k) ?>"<?= $data['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'status') ?>
  </div>

  <?php if (!$editing): ?>
  <fieldset class="field-wide photo-fieldset" data-photo-picker data-max="<?= $max ?>" data-max-bytes="<?= (int)\TrackCar\Core\Config::get('uploads.max_bytes', 5242880) ?>">
    <legend>Fotos (opcional)</legend>
    <p class="hint" id="photos-hint">Até <?= $max ?> fotos JPEG, PNG ou WebP de até <?= e($maxMb) ?> MB. A primeira vira a capa; você pode trocar depois.</p>
    <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="file-input" aria-describedby="photos-hint">
    <label for="photos" class="btn btn-secondary file-btn">Escolher fotos</label>
    <p class="field-error" id="photos-error" hidden></p>
    <ul class="previews" aria-label="Prévia das fotos escolhidas"></ul>
  </fieldset>
  <?php endif; ?>

  <div class="actions field-wide">
    <button type="submit" class="btn btn-primary"><?= $editing ? 'Salvar alterações' : 'Cadastrar veículo' ?></button>
  </div>
</form>

<?php if ($editing): ?>
<section class="card" aria-labelledby="fotos-title">
  <h2 id="fotos-title">Fotos (<?= count($photos) ?> de <?= $max ?>)</h2>
  <?php if ($photos): ?>
  <ul class="photo-manager">
    <?php foreach ($photos as $ph): ?>
      <li>
        <img src="<?= e(url('/fotos/' . $ph['id'], ['t' => 1])) ?>" alt="<?= e($ph['alt_text']) ?>" width="160" height="120" loading="lazy">
        <p class="small"><?= e($ph['alt_text']) ?></p>
        <?php if ((int)$ph['is_cover']): ?>
          <span class="badge badge-capa">Foto de capa</span>
        <?php else: ?>
          <form method="post" action="<?= e(url('/fotos/' . $ph['id'] . '/capa')) ?>" data-busy-text="Salvando…">
            <?= csrf_field() ?><button type="submit" class="btn btn-secondary btn-sm">Definir como capa<span class="sr-only"> (foto <?= (int)$ph['position'] ?>)</span></button>
          </form>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/fotos/' . $ph['id'] . '/excluir')) ?>" data-confirm="Remover esta foto definitivamente?" data-busy-text="Removendo…">
          <?= csrf_field() ?><button type="submit" class="btn btn-ghost btn-sm">Remover<span class="sr-only"> foto <?= (int)$ph['position'] ?></span></button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
    <p class="muted">Este veículo ainda não tem fotos.</p>
  <?php endif; ?>

  <?php if ($remaining > 0): ?>
  <form method="post" action="<?= e(url('/veiculos/' . $vehicle['id'] . '/fotos')) ?>" enctype="multipart/form-data" data-busy-text="Enviando…" class="upload-form">
    <?= csrf_field() ?>
    <fieldset class="photo-fieldset" data-photo-picker data-max="<?= $remaining ?>" data-max-bytes="<?= (int)\TrackCar\Core\Config::get('uploads.max_bytes', 5242880) ?>">
      <legend>Adicionar fotos</legend>
      <p class="hint" id="photos-hint">Você ainda pode enviar <?= $remaining ?> foto<?= $remaining === 1 ? '' : 's' ?> (JPEG, PNG ou WebP, até <?= e($maxMb) ?> MB cada).</p>
      <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="file-input" aria-describedby="photos-hint">
      <label for="photos" class="btn btn-secondary file-btn">Escolher fotos</label>
      <p class="field-error" id="photos-error" hidden></p>
      <ul class="previews" aria-label="Prévia das fotos escolhidas"></ul>
    </fieldset>
    <button type="submit" class="btn btn-primary">Enviar fotos</button>
  </form>
  <?php else: ?>
    <p class="muted">Limite de <?= $max ?> fotos atingido. Remova uma foto para enviar outra.</p>
  <?php endif; ?>
</section>
<?php endif; ?>
