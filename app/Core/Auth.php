<?php
declare(strict_types=1);
namespace TrackCar\Core;

use TrackCar\Repositories\AdminRepository;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    /** Administrador logado e ainda ativo (revalidado no banco a cada requisição). */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = $_SESSION['admin_id'] ?? null;
        if (!is_int($id)) {
            return null;
        }
        $u = (new AdminRepository())->findActiveById($id);
        if ($u === null) {
            self::logout();
            return null;
        }
        return self::$user = $u;
    }

    public static function requireUser(): array
    {
        $u = self::user();
        if ($u === null) {
            Http::redirect('/vendedor/entrar', 302);
        }
        return $u;
    }

    /** Administrador gerencia tudo; vendedor só os veículos que ele cadastrou. */
    public static function canManage(array $vehicle): bool
    {
        $u = self::user();
        return $u !== null && ($u['role'] === 'admin' || (int)$vehicle['seller_id'] === (int)$u['id']);
    }

    public static function login(array $admin): void
    {
        session_regenerate_id(true);
        Csrf::rotate();
        $_SESSION['admin_id'] = (int)$admin['id'];
        self::$user = $admin;
        self::$loaded = true;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
        self::$loaded = true;
    }
}
