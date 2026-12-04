<?php
declare(strict_types=1);
namespace TrackCar\Core;

final class Session
{
    public static function start(): void
    {
        $secure = Config::get('session.secure');
        $secure = $secure === null ? Http::isHttps() : (bool)$secure;

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');

        $dir = TRACKCAR_ROOT . '/storage/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }
        session_name((string)Config::get('session.name', 'trackcar_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => Http::base() === '' ? '/' : Http::base() . '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $max  = (int)Config::get('session.lifetime', 7200);
        $last = (int)($_SESSION['_last'] ?? time());
        if (time() - $last > $max) {
            self::destroy();
            session_start();
        }
        $_SESSION['_last'] = time();
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
                'httponly' => true, 'samesite' => 'Lax']);
            session_destroy();
        }
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type:string,message:string}> */
    public static function takeFlashes(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($f) ? $f : [];
    }
}
