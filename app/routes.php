<?php
declare(strict_types=1);

use TrackCar\Controllers\{AuthController, PhotoController, ProfileController, PublicController, ReportController, VehicleController};
use TrackCar\Core\{Http, Router};

$router = new Router();

// ================= PÚBLICAS (visitante, sem login, somente leitura) =================
$router->add('GET', '/',              [PublicController::class, 'index'], false);
$router->add('GET', '/buscar',        [PublicController::class, 'index'], false);
$router->add('GET', '/carros/{id}',   [PublicController::class, 'show'],  false);
$router->add('GET', '/fotos/{id}',    [PhotoController::class, 'show'],   false);   // só fotos de anúncios não arquivados

// login do vendedor (a tela já existia; apenas mudou de endereço)
$router->add('GET',  '/vendedor/entrar', [AuthController::class, 'showLogin'], false);
$router->add('POST', '/vendedor/entrar', [AuthController::class, 'login'], false);
$router->add('GET',  '/login',           static function () { Http::redirect('/vendedor/entrar', 301); }, false);  // endereço antigo

// ================= ÁREA DO VENDEDOR (exige login; autorização no servidor) =================
$router->add('POST', '/vendedor/sair',   [AuthController::class, 'logout']);
$router->add('GET',  '/vendedor/perfil', [ProfileController::class, 'show']);
$router->add('POST', '/vendedor/perfil', [ProfileController::class, 'update']);
$router->add('GET',  '/painel',          static function () { Http::redirect('/veiculos', 302); });

$router->add('GET',  '/veiculos',                [VehicleController::class, 'index']);
$router->add('POST', '/veiculos',                [VehicleController::class, 'store']);
$router->add('GET',  '/veiculos/novo',           [VehicleController::class, 'create']);
$router->add('GET',  '/veiculos/arquivados',     [VehicleController::class, 'archived']);
$router->add('GET',  '/veiculos/{id}',           [VehicleController::class, 'show']);
$router->add('POST', '/veiculos/{id}',           [VehicleController::class, 'update']);
$router->add('GET',  '/veiculos/{id}/editar',    [VehicleController::class, 'edit']);
$router->add('POST', '/veiculos/{id}/status',    [VehicleController::class, 'status']);
$router->add('GET',  '/veiculos/{id}/arquivar',  [VehicleController::class, 'confirmArchive']);
$router->add('POST', '/veiculos/{id}/arquivar',  [VehicleController::class, 'archive']);
$router->add('POST', '/veiculos/{id}/restaurar', [VehicleController::class, 'restore']);
$router->add('POST', '/veiculos/{id}/fotos',     [PhotoController::class, 'upload']);

$router->add('POST', '/fotos/{id}/capa',         [PhotoController::class, 'cover']);
$router->add('POST', '/fotos/{id}/excluir',      [PhotoController::class, 'remove']);

$router->add('GET',  '/relatorios/estoque.csv',  [ReportController::class, 'stockCsv']);

return $router;
