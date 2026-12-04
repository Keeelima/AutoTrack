<?php
declare(strict_types=1);

define('TRACKCAR_ROOT', dirname(__DIR__));

error_reporting(E_ALL);
ini_set('display_errors', '0');          // nunca mostrar erros ao usuário
ini_set('log_errors', '1');
ini_set('error_log', TRACKCAR_ROOT . '/storage/logs/php-error.log');
mb_internal_encoding('UTF-8');

foreach ([
    'Core/HttpException', 'Core/Config', 'Core/Logger', 'Core/Database', 'Core/Http', 'Core/Request',
    'Core/Session', 'Core/Csrf', 'Core/Router', 'Core/View', 'Core/Auth', 'Core/helpers',
    'Validation/Input', 'Validation/VehicleValidator', 'Validation/FilterParser',
    'Repositories/AdminRepository', 'Repositories/VehicleRepository', 'Repositories/PhotoRepository',
    'Repositories/LoginAttemptRepository',
    'Services/LoginThrottle', 'Services/PhotoService', 'Services/CsvExporter', 'Services/WhatsApp',
    'Controllers/AuthController', 'Controllers/VehicleController', 'Controllers/PhotoController',
    'Controllers/ReportController', 'Controllers/PublicController', 'Controllers/ProfileController',
] as $file) {
    require_once __DIR__ . '/' . $file . '.php';
}

\TrackCar\Core\Config::load(TRACKCAR_ROOT . '/config/config.php');
date_default_timezone_set((string)\TrackCar\Core\Config::get('app.timezone', 'America/Sao_Paulo'));
