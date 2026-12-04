<?php /** @var array $vehicle @var array $photos @var ?string $whatsapp */
$name = $vehicle['brand'] . ' ' . $vehicle['model'];
$cover = null; foreach ($photos as $ph) { if ((int)$ph['is_cover'] === 1) { $cover = $ph; break; } } $cover ??= $photos[0] ?? null;
$status = $vehicle['status'];
?>
<p class="breadcrumb"><a href="<?= e(url('/')) ?>"><span aria-hidden="true">←</span> Voltar à vitrine</a></p>
<div class="detail-public showroom-detail">
  <section class="detail-gallery" aria-labelledby="fotos-title">
    <h2 id="fotos-title" class="sr-only">Fotos de <?= e($name) ?></h2>
    <?php if ($cover): ?>
      <figure class="hero-photo"><img id="hero-img" src="<?= e(url('/fotos/' . $cover['id'])) ?>" alt="<?= e($cover['alt_text']) ?>" width="800" height="600"><span class="gallery-index">TRACKCAR · ANÚNCIO #<?= (int)$vehicle['id'] ?></span></figure>
      <?php if (count($photos) > 1): ?>
      <ul class="thumbs" aria-label="Outras fotos">
        <?php foreach ($photos as $ph): ?>
          <li><a href="<?= e(url('/fotos/' . $ph['id'])) ?>" target="_blank" rel="noopener"><img src="<?= e(url('/fotos/' . $ph['id'], ['t' => 1])) ?>" alt="<?= e($ph['alt_text']) ?>" loading="lazy"><span class="sr-only">(abre em nova aba)</span></a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    <?php else: ?>
      <div class="no-photo big" role="img" aria-label="Anúncio sem foto">Sem foto</div>
    <?php endif; ?>
  </section>

  <section class="card info detail-info" aria-labelledby="titulo">
    <p class="section-eyebrow">DETALHES DO VEÍCULO · #<?= (int)$vehicle['id'] ?></p>
    <h1 id="titulo"><?= e($name) ?></h1>
    <p><?= status_badge($status) ?></p>
    <p class="price big"><?= e(money($vehicle['price'])) ?></p>
    <p class="detail-pitch">Uma nova experiência sobre quatro rodas começa com uma boa conversa.</p>
    <dl class="facts">
      <div><dt>Marca</dt><dd><?= e($vehicle['brand']) ?></dd></div>
      <div><dt>Modelo</dt><dd><?= e($vehicle['model']) ?></dd></div>
      <div><dt>Ano</dt><dd><?= (int)$vehicle['year'] ?></dd></div>
      <div><dt>Cor</dt><dd><?= e($vehicle['color']) ?></dd></div>
      <div><dt>Anúncio</dt><dd>#<?= (int)$vehicle['id'] ?></dd></div>
    </dl>
    <p class="seller-credit">Anunciado por <strong><?= e($vehicle['seller_name'] ?? 'vendedor da TrackCar') ?></strong></p>

    <?php if ($status === 'disponivel' && $whatsapp): ?>
      <a class="btn btn-buy" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener noreferrer">Quero Comprar!<span class="sr-only"> (abre o WhatsApp do vendedor em nova aba)</span></a>
      <p class="hint">Você conversa direto com o vendedor. Não há pagamento nem reserva pelo site.</p>
    <?php else: ?>
      <button type="button" class="btn btn-buy" disabled aria-disabled="true" aria-describedby="buy-why">Quero Comprar!</button>
      <p class="hint" id="buy-why">
        <?php if ($status === 'reservado'): ?>Este veículo está <strong>reservado</strong> no momento.
        <?php elseif ($status === 'vendido'): ?>Este veículo já foi <strong>vendido</strong>.
        <?php else: ?>O contato do vendedor está indisponível no momento.<?php endif; ?>
      </p>
    <?php endif; ?>
  </section>
</div>
