<?php
declare(strict_types=1);

/**
 * Gestão de vendedores por linha de comando (não existe cadastro público).
 *
 *   php bin/manage-sellers.php list
 *   php bin/manage-sellers.php create     [--name= --email= --phone= --role=seller|admin]
 *   php bin/manage-sellers.php update     --email=X [--name= --phone= --role=]
 *   php bin/manage-sellers.php deactivate --email=X
 *   php bin/manage-sellers.php activate   --email=X
 *   php bin/manage-sellers.php transfer   --from=EMAIL --to=EMAIL   (passa todos os anúncios)
 *   php bin/manage-sellers.php delete     --email=X                 (só se não tiver anúncios)
 */
require_once __DIR__ . '/_cli.php';
require_once dirname(__DIR__) . '/app/bootstrap.php';

use TrackCar\Core\{Database, Logger};
use TrackCar\Repositories\AdminRepository;
use TrackCar\Validation\Input;

$cmd  = $argv[1] ?? '';
$opts = cli_opts($argv);
$repo = new AdminRepository();

$emailOf = static fn(string $k): string => mb_strtolower(Input::text($opts[$k] ?? ''));
$must = static function (string $email) use ($repo): array {
    if ($email === '') { cli_fail('Informe o e-mail da conta (--email=...).'); }
    return $repo->findByEmail($email) ?? cli_fail("Nenhuma conta com o e-mail $email.");
};
$lastAdminGuard = static function (array $u) use ($repo): void {
    if ($u['role'] === 'admin' && (int)$u['is_active'] === 1 && $repo->activeAdminCount() <= 1) {
        cli_fail('Esta é a única conta de administrador ativa. Crie outra antes.');
    }
};

try {
    switch ($cmd) {
        case 'list':
            printf("%-4s %-24s %-30s %-18s %-7s %-6s %s\n", 'ID', 'Nome', 'E-mail', 'WhatsApp', 'Perfil', 'Ativo', 'Anúncios');
            foreach ($repo->all() as $a) {
                printf("%-4d %-24s %-30s %-18s %-7s %-6s %d\n", $a['id'], mb_substr($a['name'], 0, 24), $a['email'],
                    Input::formatPhone($a['phone']) ?: '(sem telefone)', $a['role'], $a['is_active'] ? 'sim' : 'não', $a['vehicles']);
            }
            break;

        case 'create':
            $name  = Input::text($opts['name'] ?? '') ?: Input::text(cli_ask('Nome: '));
            $email = $emailOf('email') ?: mb_strtolower(Input::text(cli_ask('E-mail: ')));
            $rawPhone = Input::text($opts['phone'] ?? '') ?: Input::text(cli_ask('Telefone/WhatsApp: '));
            $role  = ($opts['role'] ?? 'seller') === 'admin' ? 'admin' : 'seller';
            if ($name === '' || mb_strlen($name) > 100) { cli_fail('Informe um nome com até 100 caracteres.'); }
            if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { cli_fail('E-mail inválido.'); }
            $phone = Input::phone($rawPhone) ?? cli_fail('Telefone inválido. Use DDD + número, ex.: (12) 98888-7777.');
            if ($repo->emailExists($email)) { cli_fail('Já existe um usuário com esse e-mail.'); }
            $id = $repo->create($name, $email, $phone, $role, password_hash(cli_new_password($email), PASSWORD_DEFAULT));
            Logger::info('Vendedor criado via CLI', ['id' => $id, 'role' => $role]);
            echo "Conta #$id criada ($role): $email\n";
            break;

        case 'update':
            $u = $must($emailOf('email'));
            $name = array_key_exists('name', $opts) ? Input::text($opts['name']) : $u['name'];
            $phone = $u['phone'];
            if (array_key_exists('phone', $opts)) { $phone = Input::phone($opts['phone']) ?? cli_fail('Telefone inválido.'); }
            if ($name === '' || mb_strlen($name) > 100) { cli_fail('Nome inválido.'); }
            $repo->updateProfile((int)$u['id'], $name, $phone);
            if (isset($opts['role'])) {
                if (!in_array($opts['role'], ['admin', 'seller'], true)) { cli_fail('Perfil deve ser admin ou seller.'); }
                if ($opts['role'] !== 'admin') { $lastAdminGuard($u); }
                $repo->setRole((int)$u['id'], $opts['role']);
            }
            echo "Conta atualizada. Os anúncios dela já usam os novos dados.\n";
            break;

        case 'deactivate':
        case 'activate':
            $u = $must($emailOf('email'));
            if ($cmd === 'deactivate') {
                $lastAdminGuard($u);
                $n = $repo->vehicleCount((int)$u['id']);
                if ($n > 0) { echo "Atenção: $n anúncio(s) continuam no site, mas o botão \"Quero Comprar!\" fica desativado até transferir (transfer) ou reativar.\n"; }
            }
            $repo->setActive((int)$u['id'], $cmd === 'activate');
            echo $cmd === 'activate' ? "Conta reativada.\n" : "Conta desativada (não consegue mais entrar).\n";
            break;

        case 'transfer':
            $from = $must($emailOf('from')); $to = $must($emailOf('to'));
            if ($from['id'] === $to['id']) { cli_fail('Origem e destino são a mesma conta.'); }
            if (!(int)$to['is_active']) { cli_fail('A conta de destino está desativada.'); }
            $pdo = Database::pdo(); $pdo->beginTransaction();
            $n = $repo->transferVehicles((int)$from['id'], (int)$to['id']);
            $pdo->commit();
            Logger::info('Anúncios transferidos', ['from' => $from['id'], 'to' => $to['id'], 'qtd' => $n]);
            echo "$n anúncio(s) transferido(s) de {$from['email']} para {$to['email']}.\n";
            break;

        case 'delete':
            $u = $must($emailOf('email'));
            $n = $repo->vehicleCount((int)$u['id']);
            if ($n > 0) { cli_fail("A conta tem $n anúncio(s). Transfira-os antes (comando transfer)."); }
            $lastAdminGuard($u);
            $repo->delete((int)$u['id']);
            echo "Conta removida.\n";
            break;

        default:
            fwrite(STDOUT, "Uso: php bin/manage-sellers.php list|create|update|deactivate|activate|transfer|delete  (veja o cabeçalho do arquivo)\n");
            exit($cmd === '' ? 0 : 1);
    }
} catch (PDOException $e) {
    Logger::error('manage-sellers falhou', ['msg' => $e->getMessage()]);
    cli_fail('Operação recusada pelo banco (detalhes em storage/logs). Se for exclusão, a conta ainda tem anúncios.');
}
