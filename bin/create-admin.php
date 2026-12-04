<?php
declare(strict_types=1);

/**
 * Cria o PRIMEIRO administrador (ou outro) - SOMENTE por linha de comando.
 *
 *   php bin/create-admin.php
 *   php bin/create-admin.php --name="Maria Silva" --email=maria@empresa.com --phone="(12) 98888-7777"
 *
 * Senha lida sem eco (nunca como argumento) e gravada só como password_hash().
 * Para vendedores comuns, use bin/manage-sellers.php.
 */
require_once __DIR__ . '/_cli.php';
require_once dirname(__DIR__) . '/app/bootstrap.php';

use TrackCar\Core\Logger;
use TrackCar\Repositories\AdminRepository;
use TrackCar\Validation\Input;

$opts  = cli_opts($argv);
$name  = Input::text($opts['name'] ?? '') ?: Input::text(cli_ask('Nome do administrador: '));
$email = mb_strtolower(Input::text($opts['email'] ?? '') ?: Input::text(cli_ask('E-mail: ')));
$rawPhone = Input::text($opts['phone'] ?? '') ?: Input::text(cli_ask('Telefone/WhatsApp (Enter para pular): '));

if ($name === '' || mb_strlen($name) > 100) { cli_fail('Informe um nome com até 100 caracteres.'); }
if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { cli_fail('E-mail inválido.'); }
$phone = null;
if ($rawPhone !== '') {
    $phone = Input::phone($rawPhone) ?? cli_fail('Telefone inválido. Use DDD + número, ex.: (12) 98888-7777.');
}
$pass = cli_new_password($email);

try {
    $repo = new AdminRepository();
    if ($repo->emailExists($email)) { cli_fail('Já existe um usuário com esse e-mail.'); }
    $id = $repo->create($name, $email, $phone, 'admin', password_hash($pass, PASSWORD_DEFAULT));
} catch (PDOException $e) {
    Logger::error('create-admin falhou', ['msg' => $e->getMessage()]);
    cli_fail('Não foi possível gravar no banco. Confira config/local.php e se o banco foi importado/migrado (detalhes em storage/logs).');
}
Logger::info('Administrador criado via CLI', ['id' => $id]);
fwrite(STDOUT, "Administrador #$id criado: $email\n");
if ($phone === null) {
    fwrite(STDOUT, "Aviso: sem telefone, o botão \"Quero Comprar!\" dos seus anúncios fica desativado. Cadastre em \"Meu perfil\".\n");
}
