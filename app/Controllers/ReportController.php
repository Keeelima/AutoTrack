<?php
declare(strict_types=1);
namespace TrackCar\Controllers;

use TrackCar\Core\Request;
use TrackCar\Repositories\VehicleRepository;
use TrackCar\Services\CsvExporter;
use TrackCar\Validation\FilterParser;

final class ReportController
{
    /** CSV do estoque com os MESMOS filtros da listagem (visão ativa ou arquivados). */
    public static function stockCsv(Request $r, array $p): void
    {
        $parsed = FilterParser::parse($r->query);
        $scope  = ($r->query['visao'] ?? '') === 'arquivados' ? 'archived' : 'active';
        CsvExporter::stream((new VehicleRepository())->export($parsed['filters'], $scope));
    }
}
