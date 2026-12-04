<?php /** @var int $status @var string $message */ ?>
<section class="card" aria-labelledby="err-title">
  <h1 id="err-title">Erro <?= (int)$status ?></h1>
  <p><?= e($message) ?></p>
  <p><a class="btn btn-primary" href="<?= e(url('/')) ?>">Voltar à vitrine</a></p>
</section>
