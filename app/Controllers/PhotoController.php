<?php
declare(strict_types=1);
namespace TrackCar\Controllers;

use TrackCar\Core\{Auth, Csrf, Http, HttpException, Logger, Request, Session};
use TrackCar\Repositories\{PhotoRepository, VehicleRepository};
use TrackCar\Services\PhotoService;

final class PhotoController
{
    public static function upload(Request $r, array $p): void
    {
        Csrf::require($r);
        $v = (new VehicleRepository())->find($p['id']);
        if ($v === null) { throw new HttpException(404, 'Veículo não encontrado.'); }
        VehicleController::authorize($v);
        if ($v['deleted_at'] !== null) {
            Session::flash('error', 'Restaure o veículo antes de alterar as fotos.');
            Http::redirect('/veiculos/' . $v['id']);
        }
        $res = (new PhotoService())->addUploads($v, $r->files, $r->post['alt'] ?? []);
        if ($res['added'] > 0) {
            Session::flash('success', $res['added'] === 1 ? 'Foto adicionada.' : $res['added'] . ' fotos adicionadas.');
        } elseif (!$res['errors']) {
            Session::flash('error', 'Escolha ao menos uma foto para enviar.');
        }
        foreach ($res['errors'] as $msg) { Session::flash('error', $msg); }
        Http::redirect('/veiculos/' . $v['id'] . '/editar');
    }

    private static function loadPhoto(int $id): array
    {
        $ph = (new PhotoRepository())->find($id);
        if ($ph === null) { throw new HttpException(404, 'Foto não encontrada.'); }
        return $ph;
    }

    private static function authorizePhoto(array $ph): void
    {
        $v = (new VehicleRepository())->find((int)$ph['vehicle_id']);
        if ($v === null) { throw new HttpException(404, 'Veículo não encontrado.'); }
        VehicleController::authorize($v);
    }

    public static function cover(Request $r, array $p): void
    {
        Csrf::require($r);
        $ph = self::loadPhoto($p['id']);
        self::authorizePhoto($ph);
        (new PhotoService())->setCover($ph);
        Session::flash('success', 'Foto de capa atualizada.');
        Http::redirect('/veiculos/' . $ph['vehicle_id'] . '/editar');
    }

    public static function remove(Request $r, array $p): void
    {
        Csrf::require($r);
        $ph = self::loadPhoto($p['id']);
        self::authorizePhoto($ph);
        (new PhotoService())->remove($ph);
        Session::flash('success', 'Foto removida.');
        Http::redirect('/veiculos/' . $ph['vehicle_id'] . '/editar');
    }

    /**
     * Entrega a imagem. Fotos de anúncios NÃO arquivados são públicas (vitrine);
     * as de arquivados só para vendedor logado. O caminho vem do banco, nunca da URL.
     */
    public static function show(Request $r, array $p): void
    {
        $ph    = self::loadPhoto($p['id']);
        $veh   = (new VehicleRepository())->find((int)$ph['vehicle_id']);
        $public = $veh !== null && $veh['deleted_at'] === null;
        if (!$public && Auth::user() === null) {
            throw new HttpException(404, 'Foto não encontrada.');
        }
        $thumb = isset($r->query['t']) && is_string($ph['thumb_path']) && $ph['thumb_path'] !== '';
        $name  = basename((string)($thumb ? $ph['thumb_path'] : $ph['file_path']));
        $path  = PhotoService::dir() . '/' . $name;
        if (!is_file($path)) {
            Logger::error('Arquivo de foto ausente', ['photo' => $ph['id']]);
            throw new HttpException(404, 'Foto não encontrada.');
        }
        $etag = '"' . md5($name . filemtime($path)) . '"';
        header('Content-Type: ' . $ph['mime_type']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: ' . ($public ? 'public' : 'private') . ', max-age=3600');
        header('ETag: ' . $etag);
        header("Content-Security-Policy: default-src 'none'; sandbox");
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            return;
        }
        header('Content-Length: ' . filesize($path));
        if ($r->method !== 'HEAD') { readfile($path); }
    }
}
