<?php
declare(strict_types=1);
namespace TrackCar\Controllers;

use TrackCar\Core\{Auth, Csrf, Http, Request, Session, View, Logger, HttpException};
use TrackCar\Repositories\AdminRepository;
use TrackCar\Services\LoginThrottle;
use TrackCar\Validation\Input;

final class AuthController
{
    public static function showLogin(Request $r, array $p): void
    {
        if (Auth::user() !== null) {
            Http::redirect('/veiculos');
        }
        View::render('login', ['title' => 'Entrar como vendedor', 'email' => '', 'error' => null], 200, 'bare');
    }

    public static function login(Request $r, array $p): void
    {
        Csrf::require($r);
        $email    = mb_strtolower(Input::text($r->post('email')));
        $password = $r->post('password');
        $ip       = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $generic  = 'E-mail ou senha incorretos.';
        $throttle = new LoginThrottle();

        if ($throttle->isBlocked($email, $ip)) {
            header('Retry-After: ' . $throttle->retryAfter());
            View::render('login', ['title' => 'Entrar como vendedor', 'email' => $email,
                'error' => 'Muitas tentativas. Aguarde alguns minutos antes de tentar de novo.'], 429, 'bare');
            return;
        }

        $repo  = new AdminRepository();
        $admin = ($email !== '' && $password !== '' && strlen($password) <= 1024) ? $repo->findActiveByEmail($email) : null;
        // Sempre executa um password_verify, para o tempo de resposta não revelar se o e-mail existe.
        $hash  = $admin['password_hash'] ?? '$2y$10$EKhuycNYG1I/qsSJUc5qYeLDA2ovEkC8g0C027Jydz6/k8mmK.sHG';
        $ok    = password_verify($password, $hash) && $admin !== null;

        if (!$ok) {
            $throttle->fail($email, $ip);
            Logger::warning('Login falhou', ['ip' => $ip]);
            View::render('login', ['title' => 'Entrar como vendedor', 'email' => $email, 'error' => $generic], 401, 'bare');
            return;
        }
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            $repo->updateHash((int)$admin['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $throttle->success($email, $ip);
        Auth::login($admin);
        Http::redirect('/veiculos');
    }

    public static function logout(Request $r, array $p): void
    {
        Csrf::require($r);
        Auth::logout();
        Session::start();                      // nova sessão limpa só para a mensagem
        Session::flash('success', 'Você saiu da área de vendedor.');
        Http::redirect('/');
    }
}
