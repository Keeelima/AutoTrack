<?php
declare(strict_types=1);
namespace TrackCar\Validation;

/** Lê e valida os filtros GET da listagem e do CSV. Valores inválidos são descartados com mensagem. */
final class FilterParser
{
    public const SORTS = [
        'created_at' => 'Cadastro mais recente',
        'price'      => 'Preço',
        'year'       => 'Ano',
        'brand'      => 'Marca e modelo',
        'plate'      => 'Placa',
    ];

    /** @return array{filters:array<string,mixed>,raw:array<string,string>,errors:array<string,string>} */
    public static function parse(array $q): array
    {
        $errors = [];
        $get = static fn(string $k): string => is_string($q[$k] ?? null) ? $q[$k] : '';

        $raw = [];
        foreach (['q', 'status', 'price_min', 'price_max', 'year_min', 'year_max'] as $k) {
            $raw[$k] = mb_substr(Input::text($get($k)), 0, 60);
        }

        $f = ['q' => $raw['q'], 'status' => '', 'price_min' => '', 'price_max' => '', 'year_min' => '', 'year_max' => '',
              'sort' => 'created_at', 'dir' => 'desc', 'page' => 1];

        if ($raw['status'] !== '') {
            if (array_key_exists($raw['status'], VehicleValidator::STATUSES)) {
                $f['status'] = $raw['status'];
            } else {
                $errors['status'] = 'Status inválido.';
            }
        }
        foreach (['price_min' => 'Preço mínimo', 'price_max' => 'Preço máximo'] as $k => $label) {
            if ($raw[$k] !== '') {
                $p = Input::price($raw[$k]);
                if ($p === null) { $errors[$k] = $label . ' inválido.'; } else { $f[$k] = $p; }
            }
        }
        foreach (['year_min' => 'Ano inicial', 'year_max' => 'Ano final'] as $k => $label) {
            if ($raw[$k] !== '') {
                $y = Input::year($raw[$k]);
                if ($y === null) { $errors[$k] = $label . ' inválido.'; } else { $f[$k] = $y; }
            }
        }
        if ($f['price_min'] !== '' && $f['price_max'] !== '' && (float)$f['price_min'] > (float)$f['price_max']) {
            $errors['price_max'] = 'O preço máximo deve ser maior ou igual ao mínimo.';
            $f['price_min'] = $f['price_max'] = '';
        }
        if ($f['year_min'] !== '' && $f['year_max'] !== '' && $f['year_min'] > $f['year_max']) {
            $errors['year_max'] = 'O ano final deve ser maior ou igual ao inicial.';
            $f['year_min'] = $f['year_max'] = '';
        }

        $sort = $get('sort');
        if (array_key_exists($sort, self::SORTS)) { $f['sort'] = $sort; }
        $f['dir'] = $get('dir') === 'asc' ? 'asc' : 'desc';
        if ($sort === '' && $get('dir') === '') { $f['dir'] = 'desc'; }
        $page = $get('page');
        $f['page'] = preg_match('/^\d{1,6}$/', $page) ? max(1, (int)$page) : 1;

        return ['filters' => $f, 'raw' => $raw, 'errors' => $errors];
    }
}
