<?php
/** @var string $action @var array $raw @var array $filters @var array $errors @var bool $archived @var ?string $searchHint */
use TrackCar\Validation\{FilterParser, VehicleValidator};
?>
  <form method="get" action="<?= e(url($action)) ?>" class="filters" data-busy-text="Buscando…">
    <div class="field field-wide">
      <label for="q">Marca, modelo ou placa</label>
      <input type="search" id="q" name="q" value="<?= e($raw['q']) ?>" maxlength="60" autocomplete="off" placeholder="Ex.: honda civic"<?= !empty($searchHint) ? ' aria-describedby="q-hint"' : '' ?>>
      <?php if (!empty($searchHint)): ?><p class="hint" id="q-hint"><?= e($searchHint) ?></p><?php endif; ?>
    </div>
    <?php if (empty($archived)): ?>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status"<?= field_aria($errors, 'status') ?>>
        <option value="">Todos</option>
        <?php foreach (VehicleValidator::STATUSES as $k => $label): ?>
          <option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <div class="field">
      <label for="price_min">Preço mínimo (R$)</label>
      <input type="text" inputmode="decimal" id="price_min" name="price_min" value="<?= e($raw['price_min']) ?>" maxlength="14"<?= field_aria($errors, 'price_min') ?>>
    </div>
    <div class="field">
      <label for="price_max">Preço máximo (R$)</label>
      <input type="text" inputmode="decimal" id="price_max" name="price_max" value="<?= e($raw['price_max']) ?>" maxlength="14"<?= field_aria($errors, 'price_max') ?>>
    </div>
    <div class="field">
      <label for="year_min">Ano de</label>
      <input type="text" inputmode="numeric" id="year_min" name="year_min" value="<?= e($raw['year_min']) ?>" maxlength="4"<?= field_aria($errors, 'year_min') ?>>
    </div>
    <div class="field">
      <label for="year_max">Ano até</label>
      <input type="text" inputmode="numeric" id="year_max" name="year_max" value="<?= e($raw['year_max']) ?>" maxlength="4"<?= field_aria($errors, 'year_max') ?>>
    </div>
    <div class="field">
      <label for="sort">Ordenar por</label>
      <select id="sort" name="sort">
        <?php foreach (FilterParser::SORTS as $k => $label): ?>
          <option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="dir">Sentido</label>
      <select id="dir" name="dir">
        <option value="desc"<?= $filters['dir'] === 'desc' ? ' selected' : '' ?>>Decrescente</option>
        <option value="asc"<?= $filters['dir'] === 'asc' ? ' selected' : '' ?>>Crescente</option>
      </select>
    </div>
    <div class="actions field-wide">
      <button type="submit" class="btn btn-primary">Aplicar</button>
      <a class="btn btn-secondary" href="<?= e(url($action)) ?>">Limpar filtros</a>
    </div>
  </form>
