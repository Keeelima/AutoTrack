<?php
/**
 * Copie este arquivo para config/local.php e ajuste.  config/local.php NÃO é versionado.
 * No XAMPP padrão o usuário é "root" sem senha - aceitável só para testes locais.
 * Para uso real crie um usuário com privilégios mínimos (veja README).
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'trackcar',
        'user' => 'root',
        'pass' => '',
    ],
    // 'app' => ['base_path' => '/Sites/TrackCar'],   // só se a detecção automática falhar
];
