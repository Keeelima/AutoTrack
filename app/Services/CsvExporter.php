<?php
declare(strict_types=1);
namespace TrackCar\Services;

use TrackCar\Validation\VehicleValidator;

final class CsvExporter
{
    /** Neutraliza injeção de fórmulas (=, +, -, @, TAB, CR no início) prefixando apóstrofo. */
    public static function safe(string $v): string
    {
        if (preg_match('/^[\t\r\n ]*[=+\-@]/', $v) || preg_match('/^[\t\r]/', $v)) {
            return "'" . $v;
        }
        return $v;
    }

    /** @param iterable<array> $rows */
    public static function stream(iterable $rows): void
    {
        $name = 'estoque-trackcar-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");               // BOM: Excel abre acentos corretamente
        $put = static fn(array $r) => fputcsv($out, $r, ';', '"', '');
        $put(['ID', 'Marca', 'Modelo', 'Ano', 'Cor', 'Placa', 'Preço (R$)', 'Status', 'Vendedor', 'Cadastrado em']);
        foreach ($rows as $r) {
            $put([
                (int)$r['id'],
                self::safe((string)$r['brand']),
                self::safe((string)$r['model']),
                (int)$r['year'],
                self::safe((string)$r['color']),
                self::safe((string)$r['plate']),
                number_format((float)$r['price'], 2, ',', ''),
                VehicleValidator::STATUSES[$r['status']] ?? $r['status'],
                self::safe((string)($r['seller_name'] ?? '')),
                (string)$r['created_at'],
            ]);
        }
        fclose($out);
    }
}
