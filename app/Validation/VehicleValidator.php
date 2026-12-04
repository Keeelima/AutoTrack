<?php
declare(strict_types=1);
namespace TrackCar\Validation;

final class VehicleValidator
{
    public const STATUSES = ['disponivel' => 'Disponível', 'reservado' => 'Reservado', 'vendido' => 'Vendido'];

    /**
     * @param array<string,mixed> $in  dados brutos do POST
     * @return array{data:array<string,mixed>,errors:array<string,string>}
     */
    public static function validate(array $in): array
    {
        $errors = [];
        $brand  = Input::brand($in['brand'] ?? null);
        $model  = Input::text($in['model'] ?? null);
        $color  = Input::color($in['color'] ?? null);
        $plate  = Input::plate($in['plate'] ?? null);
        $year   = Input::year($in['year'] ?? null);
        $price  = Input::price($in['price'] ?? null);
        $status = is_string($in['status'] ?? null) ? $in['status'] : '';

        if ($brand === '' || mb_strlen($brand) < 2 || mb_strlen($brand) > 60
            || !preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .&\'\-\/]*$/u', $brand)) {
            $errors['brand'] = 'Informe a marca com 2 a 60 caracteres (letras, números, espaço, ponto, hífen ou &).';
        }
        if ($model === '' || mb_strlen($model) > 80) {
            $errors['model'] = 'Informe o modelo com até 80 caracteres.';
        }
        if ($year === null) {
            $errors['year'] = 'Informe um ano com 4 dígitos, entre 1900 e ' . ((int)date('Y') + 1) . '.';
        }
        if ($color === '' || mb_strlen($color) < 2 || mb_strlen($color) > 40
            || !preg_match('/^[\p{L}][\p{L} \-]*$/u', $color)) {
            $errors['color'] = 'Informe a cor com 2 a 40 letras (ex.: Prata).';
        }
        if (!Input::isPlate($plate)) {
            $errors['plate'] = 'Placa inválida. Use o formato ABC-1234 ou ABC1D23.';
        }
        if ($price === null || (float)$price <= 0) {
            $errors['price'] = 'Informe um preço maior que zero, como 45.900,00.';
        }
        if (!array_key_exists($status, self::STATUSES)) {
            $errors['status'] = 'Escolha um status válido.';
        }

        return ['data' => compact('brand', 'model', 'year', 'color', 'plate', 'price', 'status'), 'errors' => $errors];
    }
}
