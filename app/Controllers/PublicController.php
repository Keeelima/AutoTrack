<?php
declare(strict_types=1);
namespace TrackCar\Controllers;

use TrackCar\Core\{Config, HttpException, Request, View};
use TrackCar\Repositories\{PhotoRepository, VehicleRepository};
use TrackCar\Services\WhatsApp;
use TrackCar\Validation\FilterParser;

/** Vitrine pública: sem login, somente leitura, sem placa e sem dados internos. */
final class PublicController
{
    /** GET / e GET /buscar */
    public static function index(Request $r, array $p): void
    {
        $parsed = FilterParser::parse($r->query);
        $f = $parsed['filters'];
        $result = (new VehicleRepository())->search($f, 'public', (int)Config::get('app.per_page', 12));
        View::render('public/index', [
            'title' => 'Veículos à venda', 'filters' => $f, 'raw' => $parsed['raw'], 'errors' => $parsed['errors'],
            'result' => $result, 'baseQuery' => VehicleController::baseQuery($f),
        ], 200, 'public');
    }

    /** GET /carros/{id} - arquivado ou inexistente = 404 */
    public static function show(Request $r, array $p): void
    {
        $v = (new VehicleRepository())->find($p['id']);
        if ($v === null || $v['deleted_at'] !== null) {
            throw new HttpException(404, 'Este anúncio não está mais disponível.');
        }
        unset($v['plate'], $v['created_at'], $v['updated_at'], $v['deleted_at']);
        View::render('public/show', [
            'title' => $v['brand'] . ' ' . $v['model'] . ' ' . $v['year'], 'vehicle' => $v,
            'photos' => (new PhotoRepository())->forVehicle($v['id']), 'whatsapp' => WhatsApp::link($v),
        ], 200, 'public');
    }
}
