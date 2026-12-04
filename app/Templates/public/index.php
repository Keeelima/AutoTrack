<?php
/** @var array $filters @var array $raw @var array $errors @var array $result @var array $baseQuery */
$rows = $result['rows'];
?>
<section class="showroom-hero" aria-labelledby="showroom-title">
  <div class="showroom-copy">
    <p class="showroom-kicker"><span class="kicker-dot" aria-hidden="true"></span> TRACKCAR · VITRINE DE VEÍCULOS</p>
    <h1 id="showroom-title">Seu próximo carro<br><span>começa por aqui.</span></h1>
    <p class="showroom-intro">Explore o estoque, compare modelos e fale direto com quem está anunciando.</p>
    <div class="showroom-actions">
      <a class="showroom-cta" href="#estoque">Explorar veículos <span aria-hidden="true">↓</span></a>
      <span class="showroom-note">Compra simples. Conversa direta.</span>
    </div>
  </div>
  <div class="showroom-art" aria-hidden="true">
    <img class="showroom-photo" src="<?= e(asset('images/trackcar-hero.jpg')) ?>" alt="" fetchpriority="high">
    <span class="art-orbit orbit-one"></span><span class="art-orbit orbit-two"></span>
    <span class="art-label">ENCONTRE SEU CAMINHO</span>
    <svg class="showroom-car showroom-fallback" viewBox="0 0 620 260" role="presentation" focusable="false">
      <defs>
        <linearGradient id="carBody" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff"/><stop offset=".62" stop-color="#dce7f8"/><stop offset="1" stop-color="#a9bdd9"/></linearGradient>
        <linearGradient id="carGlass" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8fc7ef"/><stop offset="1" stop-color="#16335c"/></linearGradient>
      </defs>
      <ellipse cx="322" cy="218" rx="245" ry="20" fill="#071a33" opacity=".45"/>
      <path d="M79 174 103 143q17-18 48-23l91-20 66-61q17-15 43-15h80q20 0 34 15l49 57 59 18q25 8 31 31l7 29q4 20-15 25l-28 5H93q-25 0-18-30Z" fill="url(#carBody)" stroke="#fff" stroke-width="4"/>
      <path d="m266 102 55-51q9-8 28-8h39v59Zm138-59v59h102l-42-48q-8-11-23-11Z" fill="url(#carGlass)" stroke="#bbcee8" stroke-width="4"/>
      <path d="m102 151 71-13m334 2 63 18" fill="none" stroke="#f47c20" stroke-width="7" stroke-linecap="round"/>
      <path d="M284 111v49m141-49v49" fill="none" stroke="#8fa7c6" stroke-width="3"/>
      <circle cx="183" cy="188" r="37" fill="#112b4c"/><circle cx="183" cy="188" r="20" fill="#dce7f8"/><circle cx="183" cy="188" r="8" fill="#7188a5"/>
      <circle cx="472" cy="188" r="37" fill="#112b4c"/><circle cx="472" cy="188" r="20" fill="#dce7f8"/><circle cx="472" cy="188" r="8" fill="#7188a5"/>
      <path d="M84 174h43m431 13h39" stroke="#f47c20" stroke-width="6" stroke-linecap="round"/>
    </svg>
    <div class="art-caption"><span>01</span><span>O carro certo muda o caminho.</span></div>
  </div>
  <div class="showroom-count"><strong><?= (int)$result['total'] ?></strong><span><?= $result['total'] === 1 ? 'veículo no estoque' : 'veículos no estoque' ?></span></div>
</section>

<section class="filter-panel" id="busca" aria-labelledby="filtros-title">
  <div class="filter-heading"><div><p class="section-eyebrow">BUSCA PERSONALIZADA</p><h2 id="filtros-title">Encontre seu carro</h2></div><span class="filter-mark" aria-hidden="true">⌕</span></div>
  <?php partial('filter_form', ['action' => '/buscar', 'raw' => $raw, 'filters' => $filters, 'errors' => $errors, 'archived' => false, 'searchHint' => 'Para buscar pela placa, digite a placa completa.']); ?>
</section>

<section class="stock-section" id="estoque" aria-labelledby="lista-title">
  <div class="stock-heading"><div><p class="section-eyebrow">ESCOLHAS TRACKCAR</p><h2 id="lista-title">Carros para descobrir</h2></div>
    <p class="result-count" aria-live="polite"><strong><?= (int)$result['total'] ?></strong> <?= $result['total'] === 1 ? 'veículo encontrado' : 'veículos encontrados' ?></p>
  </div>

  <?php if (!$rows): ?>
    <div class="empty card">
      <?php if ($baseQuery): ?>
        <p><strong>Nenhum veículo com esses filtros.</strong></p>
        <p class="muted">Tente outra palavra ou amplie as faixas de preço e ano.</p>
        <p><a class="btn btn-secondary" href="<?= e(url('/')) ?>">Limpar filtros</a></p>
      <?php else: ?>
        <p><strong>Ainda não há veículos anunciados.</strong></p>
        <p class="muted">Volte em breve para ver as novidades do estoque.</p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <ul class="vehicle-grid">
      <?php foreach ($rows as $v): $name = $v['brand'] . ' ' . $v['model']; ?>
        <li class="vehicle-card<?= $v['status'] === 'vendido' ? ' is-sold' : '' ?>" data-reveal>
          <div class="vehicle-card-media">
            <?php if ($v['cover_photo_id']): ?>
              <img src="<?= e(url('/fotos/' . $v['cover_photo_id'], ['t' => 1])) ?>" alt="<?= e($v['cover_alt']) ?>" width="360" height="270" loading="lazy">
            <?php else: ?>
              <div class="no-photo" role="img" aria-label="Anúncio sem foto"><span aria-hidden="true">TC</span><small>Foto em breve</small></div>
            <?php endif; ?>
            <span class="vehicle-status"><?= status_badge($v['status']) ?></span>
            <span class="vehicle-id">ANÚNCIO #<?= (int)$v['id'] ?></span>
          </div>
          <div class="vehicle-card-body">
            <h3><a class="card-link" href="<?= e(url('/carros/' . $v['id'])) ?>"><?= e($name) ?></a></h3>
            <p class="vehicle-meta"><span><?= (int)$v['year'] ?></span><span aria-hidden="true">·</span><span><?= e($v['color']) ?></span></p>
            <div class="vehicle-card-bottom"><p class="price"><?= e(money($v['price'])) ?></p><span class="vehicle-arrow" aria-hidden="true">↗</span></div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($result['pages'] > 1): $cur = $result['page']; $last = $result['pages']; ?>
    <nav class="pager" aria-label="Paginação">
      <?php if ($cur > 1): ?><a class="btn btn-secondary" rel="prev" href="<?= e(url('/buscar', $baseQuery + ['page' => $cur - 1])) ?>">Anterior</a><?php endif; ?>
      <span class="pager-info">Página <?= (int)$cur ?> de <?= (int)$last ?></span>
      <?php if ($cur < $last): ?><a class="btn btn-secondary" rel="next" href="<?= e(url('/buscar', $baseQuery + ['page' => $cur + 1])) ?>">Próxima</a><?php endif; ?>
    </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
