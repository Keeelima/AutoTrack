<?php /** @var array $vehicle @var array $photos */
$name = $vehicle['brand'] . ' ' . $vehicle['model'];
$archived = $vehicle['deleted_at'] !== null; ?>
<div class="page-head">
  <h1><?= e($name) ?> <?= status_badge($vehicle['status']) ?></h1>
  <div class="actions">
    <a class="btn btn-secondary" href="<?= e(url($archived ? '/veiculos/arquivados' : '/veiculos')) ?>">Voltar</a>
    <?php if (!can_manage($vehicle)): ?>
      <span class="muted small">Somente o vendedor responsável ou um administrador pode alterar.</span>
    <?php elseif ($archived): ?>
      <form method="post" action="<?= e(url('/veiculos/' . $vehicle['id'] . '/restaurar')) ?>" data-busy-text="Restaurando…">
        <?= csrf_field() ?><button type="submit" class="btn btn-primary">Restaurar veículo</button>
      </form>
    <?php else: ?>
      <a class="btn btn-primary" href="<?= e(url('/veiculos/' . $vehicle['id'] . '/editar')) ?>">Editar</a>
      <a class="btn btn-ghost" href="<?= e(url('/veiculos/' . $vehicle['id'] . '/arquivar')) ?>">Arquivar</a>
    <?php endif; ?>
  </div>
</div>
<?php if ($archived): ?>
  <div class="alert alert-info" role="note">Este veículo está arquivado desde <?= e(date('d/m/Y H:i', strtotime($vehicle['deleted_at']))) ?>. Restaure-o para editar.</div>
<?php endif; ?>

<div class="detail-grid">
  <section class="card" aria-labelledby="dados-title">
    <h2 id="dados-title">Dados do veículo</h2>
    <dl class="facts">
      <div><dt>Marca</dt><dd><?= e($vehicle['brand']) ?></dd></div>
      <div><dt>Modelo</dt><dd><?= e($vehicle['model']) ?></dd></div>
      <div><dt>Ano</dt><dd><?= (int)$vehicle['year'] ?></dd></div>
      <div><dt>Cor</dt><dd><?= e($vehicle['color']) ?></dd></div>
      <div><dt>Placa</dt><dd class="plate"><?= e(plate_fmt($vehicle['plate'])) ?></dd></div>
      <div><dt>Preço</dt><dd><?= e(money($vehicle['price'])) ?></dd></div>
      <div><dt>Status</dt><dd><?= e(status_label($vehicle['status'])) ?></dd></div>
      <div><dt>Cadastrado por</dt><dd><?= e($vehicle['seller_name'] ?? 'Sem vendedor') ?></dd></div>
      <div><dt>Cadastrado em</dt><dd><?= e(date('d/m/Y H:i', strtotime($vehicle['created_at']))) ?></dd></div>
      <div><dt>Atualizado em</dt><dd><?= e(date('d/m/Y H:i', strtotime($vehicle['updated_at']))) ?></dd></div>
    </dl>
    <?php if (!$archived && can_manage($vehicle)): ?>
    <form method="post" action="<?= e(url('/veiculos/' . $vehicle['id'] . '/status')) ?>" class="status-form" data-busy-text="Salvando…">
      <?= csrf_field() ?>
      <label for="status-quick">Atualizar status</label>
      <select id="status-quick" name="status">
        <?php foreach (\TrackCar\Validation\VehicleValidator::STATUSES as $k => $label): ?>
          <option value="<?= e($k) ?>"<?= $vehicle['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary">Salvar status</button>
    </form>
    <?php endif; ?>
  </section>
  <section class="card" aria-labelledby="fotos-title">
    <h2 id="fotos-title">Fotos (<?= count($photos) ?>)</h2>
    <?php if (!$photos): ?>
      <p class="muted">Nenhuma foto cadastrada.<?= $archived ? '' : ' Adicione fotos na tela de edição.' ?></p>
    <?php else: ?>
      <ul class="gallery">
        <?php foreach ($photos as $ph): ?>
          <li>
            <a href="<?= e(url('/fotos/' . $ph['id'])) ?>" target="_blank" rel="noopener"><img src="<?= e(url('/fotos/' . $ph['id'], ['t' => 1])) ?>" alt="<?= e($ph['alt_text']) ?>" loading="lazy"><span class="sr-only">(abre em nova aba)</span></a>
            <?php if ((int)$ph['is_cover']): ?><span class="badge badge-capa">Capa</span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
