<?php
declare(strict_types=1);
namespace TrackCar\Controllers;

use TrackCar\Core\{Auth, Csrf, Http, Request, Session, View};
use TrackCar\Repositories\AdminRepository;
use TrackCar\Validation\Input;

/** Perfil do próprio vendedor: nome, telefone/WhatsApp e senha. E-mail e perfil só mudam por CLI. */
final class ProfileController
{
    private static function render(array $me, array $data, array $errors, int $status = 200): void
    {
        View::render('profile', ['title' => 'Meu perfil', 'me' => $me, 'data' => $data, 'errors' => $errors], $status);
    }

    public static function show(Request $r, array $p): void
    {
        $me = Auth::requireUser();
        self::render($me, ['name' => $me['name'], 'phone' => phone_fmt($me['phone'])], []);
    }

    public static function update(Request $r, array $p): void
    {
        Csrf::require($r);
        $me = Auth::requireUser();
        $repo = new AdminRepository();
        $errors = [];
        $name  = Input::text($r->post('name'));
        $phone = Input::phone($r->post('phone'));
        $cur = $r->post('current_password'); $new = $r->post('new_password'); $conf = $r->post('confirm_password');

        if ($name === '' || mb_strlen($name) > 100) { $errors['name'] = 'Informe seu nome com até 100 caracteres.'; }
        if ($phone === null) { $errors['phone'] = 'Telefone inválido. Use DDD + número, como (12) 98888-7777, ou +código do país.'; }

        $changePw = ($new !== '' || $conf !== '' || $cur !== '');
        if ($changePw) {
            if (!password_verify($cur, $me['password_hash'])) { $errors['current_password'] = 'A senha atual está incorreta.'; }
            if (mb_strlen($new) < 12) { $errors['new_password'] = 'A nova senha precisa ter pelo menos 12 caracteres.'; }
            elseif (strlen($new) > 72) { $errors['new_password'] = 'A nova senha pode ter no máximo 72 bytes.'; }
            elseif (mb_strtolower($new) === mb_strtolower($me['email'])) { $errors['new_password'] = 'Escolha uma senha menos previsível.'; }
            if ($new !== $conf) { $errors['confirm_password'] = 'A confirmação não confere com a nova senha.'; }
        }
        if ($errors) {
            self::render($me, ['name' => $name, 'phone' => Input::text($r->post('phone'))], $errors, 422);
            return;
        }
        $repo->updateProfile((int)$me['id'], $name, $phone);
        if ($changePw) {
            $repo->updateHash((int)$me['id'], password_hash($new, PASSWORD_DEFAULT));
            session_regenerate_id(true);
        }
        Session::flash('success', $changePw ? 'Perfil e senha atualizados.' : 'Perfil atualizado. Seus anúncios já usam os novos dados.');
        Http::redirect('/vendedor/perfil');
    }
}
