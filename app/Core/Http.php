<?php
declare(strict_types=1);
namespace TrackCar\Core;

final class Http
{
    private static string $base = '';

    public static function setBase(string $base): void { self::$base = rtrim($base, '/'); }
    public static function base(): string { return self::$base; }

    /** @param array<string,scalar|null> $query */
    public static function url(string $path = '/', array $query = []): string
    {
        $url = self::$base . '/' . ltrim($path, '/');
        $query = array_filter($query, static fn($v) => $v !== null && $v !== '');
        return $query ? $url . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : $url;
    }

    /** Redireciona para um caminho INTERNO da aplicação. */
    public static function redirect(string $path, int $status = 303): never
    {
        header('Location: ' . self::url($path), true, $status);
        exit;
    }

    public static function isHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    }

    public static function securityHeaders(): void
    {
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; "
            . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('X-Robots-Tag: noindex, nofollow');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=15552000');
        }
    }
}
