<?php
declare(strict_types=1);
namespace TrackCar\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function rotate(): void { unset($_SESSION['_csrf']); }

    /** Exigido em TODO POST. Falha => 403. */
    public static function require(Request $r): void
    {
        $sent = $r->post('_csrf');
        if ($sent === '' || !hash_equals(self::token(), $sent)) {
            throw new HttpException(403, 'Não foi possível confirmar o envio do formulário. Recarregue a página e tente de novo.');
        }
    }
}
