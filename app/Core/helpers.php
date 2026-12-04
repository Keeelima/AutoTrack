<?php
declare(strict_types=1);

use TrackCar\Core\Csrf;
use TrackCar\Core\Http;
use TrackCar\Validation\VehicleValidator;

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/', array $query = []): string
{
    return Http::url($path, $query);
}

function asset(string $path): string
{
    $file = TRACKCAR_ROOT . '/public/assets/' . ltrim($path, '/');
    return Http::url('/assets/' . ltrim($path, '/')) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function money(mixed $v): string
{
    return 'R$ ' . number_format((float)$v, 2, ',', '.');
}

function plate_fmt(string $p): string
{
    return preg_match('/^([A-Z]{3})([0-9]{4})$/', $p, $m) ? $m[1] . '-' . $m[2] : $p;
}

function status_label(string $s): string
{
    return VehicleValidator::STATUSES[$s] ?? $s;
}

function status_badge(string $s): string
{
    return '<span class="badge badge-' . e($s) . '">' . e(status_label($s)) . '</span>';
}

function field_error(array $errors, string $name): string
{
    return isset($errors[$name]) ? '<p class="field-error" id="' . e($name) . '-error">' . e($errors[$name]) . '</p>' : '';
}

/** Atributos de acessibilidade do campo: aria-invalid + aria-describedby (erro e dica). */
function field_aria(array $errors, string $name, bool $hint = false): string
{
    $ids = [];
    if ($hint) { $ids[] = $name . '-hint'; }
    if (isset($errors[$name])) { $ids[] = $name . '-error'; }
    return ($ids ? ' aria-describedby="' . e(implode(' ', $ids)) . '"' : '') . (isset($errors[$name]) ? ' aria-invalid="true"' : '');
}

function can_manage(array $vehicle): bool
{
    return \TrackCar\Core\Auth::canManage($vehicle);
}

function phone_fmt(?string $p): string
{
    return \TrackCar\Validation\Input::formatPhone($p);
}

/** Renderiza um trecho de template reutilizável (app/Templates/partials). */
function partial(string $name, array $vars = []): void
{
    (static function (string $__file, array $__vars): void {
        extract($__vars, EXTR_SKIP);
        require $__file;
    })(TRACKCAR_ROOT . '/app/Templates/partials/' . $name . '.php', $vars);
}
