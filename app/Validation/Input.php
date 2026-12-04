<?php
declare(strict_types=1);
namespace TrackCar\Validation;

/** Normalização de entrada. Tudo que vem do navegador passa por aqui antes de validar/gravar. */
final class Input
{
    /** Texto limpo: UTF-8 válido, espaços colapsados, sem caracteres de controle. */
    public static function text(mixed $v): string
    {
        if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
            return '';
        }
        $v = preg_replace('/[\p{Z}\s]+/u', ' ', $v) ?? '';
        $v = preg_replace('/\p{C}+/u', '', $v) ?? '';
        return trim($v);
    }

    public static function brand(mixed $v): string { return mb_strtoupper(self::text($v)); }

    public static function color(mixed $v): string
    {
        $t = mb_strtolower(self::text($v));
        return $t === '' ? '' : mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
    }

    /** Placa sem hífen/espaços, maiúscula (ex.: "abc-1d23" => "ABC1D23"). */
    public static function plate(mixed $v): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', self::text($v)) ?? '');
    }

    /**
     * Preço "1.234,56", "1234,5", "1234.56", "R$ 45.000" => "1234.56". null se inválido.
     * "45.000" (ponto + 3 dígitos) é lido como 45 mil; "45.50" como 45,50.
     */
    public static function price(mixed $v): ?string
    {
        $s = self::text($v);
        $s = str_replace(' ', '', preg_replace('/^R\$\s*/i', '', $s) ?? '');
        if ($s === '' || !preg_match('/^[0-9.,]+$/', $s)) {
            return null;
        }
        if (str_contains($s, ',')) {
            if (substr_count($s, ',') > 1) {
                return null;
            }
            [$int, $dec] = explode(',', $s);
            $s = str_replace('.', '', $int) . '.' . $dec;
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        } elseif (substr_count($s, '.') > 1) {
            return null;
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $s)) {
            return null;
        }
        return number_format((float)$s, 2, '.', '');
    }

    /** Ano com 4 dígitos entre 1900 e (ano atual + 1). */
    public static function year(mixed $v): ?int
    {
        $s = self::text($v);
        if (!preg_match('/^\d{4}$/', $s)) {
            return null;
        }
        $y = (int)$s;
        return ($y >= 1900 && $y <= (int)date('Y') + 1) ? $y : null;
    }

    /**
     * Telefone/WhatsApp => dígitos em formato internacional, sem "+" (ex.: 5512988887777).
     * Aceita "(12) 98888-7777", "12988887777", "+55 12 98888-7777" ou outro país com "+".
     * Números sem "+" são tratados como brasileiros (DDD + número). null se inválido.
     */
    public static function phone(mixed $v): ?string
    {
        $s = self::text($v);
        if ($s === '' || !preg_match('/^\+?[0-9 ()\-.]+$/', $s)) {
            return null;
        }
        $intl = str_starts_with($s, '+');
        $d    = preg_replace('/\D/', '', $s) ?? '';
        if (!$intl && preg_match('/^00[0-9 ]/', $s)) {
            $d = substr($d, 2);
            $intl = true;
        }
        if (!$intl && in_array(strlen($d), [10, 11], true)) {
            $d = '55' . $d;
        }
        if (str_starts_with($d, '55')) {                       // Brasil
            if (!in_array(strlen($d), [12, 13], true) || !preg_match('/^55[1-9][1-9]/', $d)) {
                return null;
            }
            $num = substr($d, 4);
            if (strlen($num) === 9 ? $num[0] !== '9' : !preg_match('/^[2-9]/', $num)) {
                return null;
            }
            return $d;
        }
        return ($intl && preg_match('/^[1-9][0-9]{7,14}$/', $d)) ? $d : null;
    }

    /** "5512988887777" => "(12) 98888-7777"; outros países => "+dígitos". */
    public static function formatPhone(?string $d): string
    {
        if ($d === null || $d === '') { return ''; }
        if (preg_match('/^55([1-9][1-9])(9?[0-9]{4})([0-9]{4})$/', $d, $m)) {
            return "({$m[1]}) {$m[2]}-{$m[3]}";
        }
        return '+' . $d;
    }

    /** Placa válida: antiga (ABC1234) ou Mercosul (ABC1D23). */
    public static function isPlate(string $p): bool
    {
        return (bool)preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', $p);
    }
}
