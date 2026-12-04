<?php /** @var array $vehicle */ ?>
<section class="card narrow-card" aria-labelledby="t">
  <h1 id="t">Arquivar este veículo?</h1>
  <p><strong><?= e($vehicle['brand'] . ' ' . $vehicle['model']) ?></strong>, <?= (int)$vehicle['year'] ?>, placa <?= e(plate_fmt($vehicle['plate'])) ?>.</p>
  <p>Ele sai da listagem e dos indicadores do estoque, mas <strong>nada é apagado</strong>: você pode restaurá-lo a qualquer momento em “Arquivados”.</p>
  <form method="post" action="<?= e(url('/veiculos/' . $vehicle['id'] . '/arquivar')) ?>" class="actions" data-busy-text="Arquivando…">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-danger">Arquivar veículo</button>
    <a class="btn btn-secondary" href="<?= e(url('/veiculos/' . $vehicle['id'])) ?>">Cancelar</a>
  </form>
</section>
