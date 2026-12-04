<?php
declare(strict_types=1);

/**
 * Carrega a configuração: padrões seguros + config/local.php (NÃO versionado)
 * + variáveis de ambiente opcionais (TRACKCAR_DB_HOST, _PORT, _NAME, _USER, _PASSWORD).
 * Nenhuma credencial fica neste arquivo.
 */
$defaults = [
    'app' => [
        'debug'     => false,                  // nunca exibe detalhes ao usuário, mesmo true
        'timezone'  => 'America/Sao_Paulo',
        'base_path' => null,                   // null = detectar automaticamente
        'per_page'  => 12,
    ],
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'trackcar',
        'user'    => '',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'     => 'trackcar_session',
        'lifetime' => 7200,                    // inatividade máxima (segundos)
        'secure'   => null,                    // null = automático (true se HTTPS)
    ],
    'login' => [
        'max_attempts' => 5,                   // falhas por e-mail+IP na janela
        'window'       => 900,                 // janela em segundos (15 min)
    ],
    'uploads' => [
        'max_photos'    => 5,
        'max_bytes'     => 5 * 1024 * 1024,    // por arquivo
        'max_dimension' => 2000,               // lado maior após reprocessar
        'thumb'         => 360,
    ],
];

$local = __DIR__ . '/local.php';
if (!is_file($local)) {
    throw new RuntimeException('config/local.php não encontrado.');
}
$override = require $local;
if (!is_array($override)) {
    throw new RuntimeException('config/local.php inválido.');
}
$config = array_replace_recursive($defaults, $override);

foreach (['host' => 'HOST', 'port' => 'PORT', 'name' => 'NAME', 'user' => 'USER', 'pass' => 'PASSWORD'] as $key => $env) {
    $v = getenv('TRACKCAR_DB_' . $env);
    if ($v !== false && $v !== '') {
        $config['db'][$key] = $key === 'port' ? (int)$v : $v;
    }
}
return $config;
