<?php
/** @var string $scope @var array $filters @var array $raw @var array $errors @var array $result @var array $stats @var int $archivedCount @var array $baseQuery */
$archived = $scope === 'archived';
$listPath = $archived ? '/veiculos/arquivados' : '/veiculos';
$csvQuery = $baseQuery + ($archived ? ['visao' => 'arquivados'] : []);
$rows = $result['rows'];
?>
<div class="page-head">
  <h1><?= $archived ? 'Veículos arquivados' : 'Estoque' ?></h1>
  <div class="actions">
    <a class="btn btn-secondary" href="<?= e(url('/relatorios/estoque.csv', $csvQuery)) ?>">Exportar CSV</a>
    <?php if (!$archived): ?><a class="btn btn-primary" href="<?= e(url('/veiculos/novo')) ?>">Novo veículo</a><?php endif; ?>
  </div>
</div>

<?php if (!$archived): ?>
<section aria-labelledby="ind-title" class="indicators-wrap">
  <h2 id="ind-title" class="sr-only">Indicadores do estoque</h2>
  <ul class="indicators">
    <li><a href="<?= e(url('/veiculos')) ?>"><span class="ind-num"><?= (int)$stats['total'] ?></span><span class="ind-label">Estoque total</span></a></li>
    <li><a href="<?= e(url('/veiculos', ['status' => 'disponivel'])) ?>"><span class="ind-num"><?= (int)$stats['disponivel'] ?></span><span class="ind-label">Disponíveis</span></a></li>
    <li><a href="<?= e(url('/veiculos', ['status' => 'reservado'])) ?>"><span class="ind-num"><?= (int)$stats['reservado'] ?></span><span class="ind-label">Reservados</span></a></li>
    <li><a href="<?= e(url('/veiculos', ['status' => 'vendido'])) ?>"><span class="ind-num"><?= (int)$stats['vendido'] ?></span><span class="ind-label">Vendidos</span></a></li>
  </ul>
  <p class="muted small">Contagem de todos os veículos ativos, independente dos filtros abaixo. <?= $archivedCount > 0 ? 'Há ' . (int)$archivedCount . ' arquivado(s) fora desta conta.' : '' ?></p>
</section>
<?php endif; ?>

<section class="card" aria-labelledby="filtros-title">
  <h2 id="filtros-title">Pesquisar e filtrar</h2>
  <?php if ($errors): ?>
    <div class="alert alert-error" role="alert" tabindex="-1">
      <p>Alguns filtros foram ignorados:</p>
      <ul><?php foreach ($errors as $k => $m): ?><li><a href="#<?= e($k) ?>"><?= e($m) ?></a></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>
  <?php partial('filter_form', ['action' => $listPath, 'raw' => $raw, 'filters' => $filters, 'errors' => $errors, 'archived' => $archived]); ?>
</section>

<section aria-labelledby="lista-title" class="list-section">
  <h2 id="lista-title" class="result-count" aria-live="polite">
    <?= (int)$result['total'] ?> <?= $result['total'] === 1 ? 'veículo encontrado' : 'veículos encontrados' ?>
  </h2>

  <?php if (!$rows): ?>
    <div class="empty card">
      <?php if ($baseQuery): ?>
        <p><strong>Nenhum veículo com esses filtros.</strong></p>
        <p class="muted">Tente outra palavra, amplie as faixas de preço e ano ou limpe os filtros.</p>
        <p><a class="btn btn-secondary" href="<?= e(url($listPath)) ?>">Limpar filtros</a></p>
      <?php elseif ($archived): ?>
        <p><strong>Nenhum veículo arquivado.</strong></p>
        <p class="muted">Quando você arquivar um veículo, ele aparece aqui e pode ser restaurado.</p>
      <?php else: ?>
        <p><strong>O estoque ainda está vazio.</strong></p>
        <p class="muted">Cadastre o primeiro veículo para começar a acompanhar o estoque.</p>
        <p><a class="btn btn-primary" href="<?= e(url('/veiculos/novo')) ?>">Cadastrar veículo</a></p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap" role="region" aria-labelledby="lista-title" tabindex="0">
      <table>
        <caption class="sr-only"><?= $archived ? 'Veículos arquivados' : 'Veículos do estoque' ?>, página <?= (int)$result['page'] ?> de <?= (int)$result['pages'] ?></caption>
        <thead><tr>
          <th scope="col"><span class="sr-only">Foto</span></th>
          <th scope="col">Veículo</th><th scope="col">Ano</th><th scope="col">Cor</th><th scope="col">Placa</th>
          <th scope="col" class="num">Preço</th><th scope="col">Status</th><th scope="col">Vendedor</th><th scope="col">Ações</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $v): $name = $v['brand'] . ' ' . $v['model']; ?>
          <tr>
            <td class="thumb-cell">
              <?php if ($v['cover_photo_id']): ?>
                <img class="thumb" src="<?= e(url('/fotos/' . $v['cover_photo_id'], ['t' => 1])) ?>" alt="<?= e($v['cover_alt']) ?>" width="72" height="54" loading="lazy">
              <?php else: ?>
                <span class="thumb thumb-empty" role="img" aria-label="Sem foto">Sem foto</span>
              <?php endif; ?>
            </td>
            <th scope="row" class="vehicle-name"><a href="<?= e(url('/veiculos/' . $v['id'])) ?>"><?= e($name) ?></a></th>
            <td><?= (int)$v['year'] ?></td>
            <td><?= e($v['color']) ?></td>
            <td class="plate"><?= e(plate_fmt($v['plate'])) ?></td>
            <td class="num"><?= e(money($v['price'])) ?></td>
            <td><?= status_badge($v['status']) ?></td>
            <td><?= e($v['seller_name'] ?? '—') ?></td>
            <td class="row-actions">
              <?php if (!can_manage($v)): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/veiculos/' . $v['id'])) ?>">Ver<span class="sr-only"> <?= e($name) ?></span></a>
              <?php elseif ($archived): ?>
                <form method="post" action="<?= e(url('/veiculos/' . $v['id'] . '/restaurar')) ?>" data-busy-text="Restaurando…">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-secondary btn-sm">Restaurar<span class="sr-only"> <?= e($name) ?></span></button>
                </form>
              <?php else: ?>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('/veiculos/' . $v['id'] . '/editar')) ?>">Editar<span class="sr-only"> <?= e($name) ?></span></a>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/veiculos/' . $v['id'] . '/arquivar')) ?>">Arquivar<span class="sr-only"> <?= e($name) ?></span></a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($result['pages'] > 1): $cur = $result['page']; $last = $result['pages']; ?>
    <nav class="pager" aria-label="Paginação">
      <?php if ($cur > 1): ?><a class="btn btn-secondary" rel="prev" href="<?= e(url($listPath, $baseQuery + ['page' => $cur - 1])) ?>">Anterior</a><?php endif; ?>
      <span class="pager-info">Página <?= (int)$cur ?> de <?= (int)$last ?></span>
      <?php if ($cur < $last): ?><a class="btn btn-secondary" rel="next" href="<?= e(url($listPath, $baseQuery + ['page' => $cur + 1])) ?>">Próxima</a><?php endif; ?>
    </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
