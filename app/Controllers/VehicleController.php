<?php
declare(strict_types=1);
namespace TrackCar\Controllers;

use TrackCar\Core\{Auth, Config, Csrf, Http, HttpException, Request, Session, View};
use TrackCar\Repositories\{DuplicatePlateException, PhotoRepository, VehicleRepository};
use TrackCar\Services\PhotoService;
use TrackCar\Validation\{FilterParser, Input, VehicleValidator};

final class VehicleController
{
    private const FIELDS = ['brand', 'model', 'year', 'color', 'plate', 'price', 'status'];
    private const BRANDS = ['AUDI', 'BMW', 'BYD', 'CHEVROLET', 'CITROËN', 'FIAT', 'FORD', 'HONDA', 'HYUNDAI', 'JEEP', 'KIA', 'MERCEDES-BENZ',
        'MITSUBISHI', 'NISSAN', 'PEUGEOT', 'RENAULT', 'TOYOTA', 'VOLKSWAGEN', 'VOLVO'];

    public static function index(Request $r, array $p): void    { self::listing($r, 'active'); }
    public static function archived(Request $r, array $p): void { self::listing($r, 'archived'); }

    private static function listing(Request $r, string $scope): void
    {
        $parsed = FilterParser::parse($r->query);
        $f      = $parsed['filters'];
        $repo   = new VehicleRepository();
        $result = $repo->search($f, $scope, (int)Config::get('app.per_page', 12));

        View::render('vehicles/index', [
            'title'         => $scope === 'archived' ? 'Veículos arquivados' : 'Estoque',
            'scope'         => $scope,
            'filters'       => $f,
            'raw'           => $parsed['raw'],
            'errors'        => $parsed['errors'],
            'result'        => $result,
            'stats'         => $repo->stats(),
            'archivedCount' => $repo->archivedCount(),
            'baseQuery'     => self::baseQuery($f),
        ]);
    }

    /** Filtros ativos (sem página) para links de paginação, CSV e limpar. */
    public static function baseQuery(array $f): array
    {
        $q = [];
        foreach (['q', 'status', 'price_min', 'price_max', 'year_min', 'year_max'] as $k) {
            if ($f[$k] !== '' && $f[$k] !== null) { $q[$k] = $f[$k]; }
        }
        if ($f['sort'] !== 'created_at' || $f['dir'] !== 'desc') { $q['sort'] = $f['sort']; $q['dir'] = $f['dir']; }
        return $q;
    }

    private static function formData(?array $v = null): array
    {
        $d = array_fill_keys(self::FIELDS, '');
        $d['status'] = 'disponivel';
        if ($v) {
            foreach (self::FIELDS as $k) { $d[$k] = $k === 'plate' ? plate_fmt((string)$v[$k]) : (string)$v[$k]; }
            $d['price'] = number_format((float)$v['price'], 2, ',', '.');
        }
        return $d;
    }

    private static function brandOptions(): array
    {
        $all = array_unique(array_merge(self::BRANDS, (new VehicleRepository())->brands()));
        sort($all);
        return $all;
    }

    private static function load(int $id): array
    {
        $v = (new VehicleRepository())->find($id);
        if ($v === null) { throw new HttpException(404, 'Veículo não encontrado.'); }
        return $v;
    }

    /** 403 se o usuário não é administrador nem o vendedor que cadastrou o veículo. */
    public static function authorize(array $v): void
    {
        if (!Auth::canManage($v)) {
            throw new HttpException(403, 'Você só pode alterar veículos cadastrados por você. Peça a um administrador.');
        }
    }

    public static function create(Request $r, array $p): void
    {
        View::render('vehicles/form', ['title' => 'Novo veículo', 'vehicle' => null, 'data' => self::formData(),
            'errors' => [], 'brands' => self::brandOptions(), 'photos' => [], 'sellerName' => Auth::user()['name']]);
    }

    public static function store(Request $r, array $p): void
    {
        Csrf::require($r);
        $v = VehicleValidator::validate($r->post);
        $errors = $v['errors'];
        $id = null;
        $me = Auth::requireUser();
        if (!$errors) {
            try {
                $id = (new VehicleRepository())->insert($v['data'] + ['seller_id' => (int)$me['id']]);   // dono = quem cadastrou
            } catch (DuplicatePlateException) {
                $errors['plate'] = 'Já existe um veículo com esta placa (ele pode estar na lista de arquivados).';
            }
        }
        if ($id === null) {
            $old = [];
            foreach (self::FIELDS as $k) { $old[$k] = Input::text($r->post($k)); }
            if (!array_key_exists($old['status'], VehicleValidator::STATUSES)) { $old['status'] = 'disponivel'; }
            View::render('vehicles/form', ['title' => 'Novo veículo', 'vehicle' => null, 'data' => $old, 'errors' => $errors,
                'brands' => self::brandOptions(), 'photos' => [], 'sellerName' => $me['name']], 422);
            return;
        }
        $vehicle = self::load($id);
        Session::flash('success', 'Veículo cadastrado.');
        $up = (new PhotoService())->addUploads($vehicle, $r->files, $r->post['alt'] ?? []);
        foreach ($up['errors'] as $msg) { Session::flash('error', $msg); }
        Http::redirect('/veiculos/' . $id);
    }

    public static function show(Request $r, array $p): void
    {
        $v = self::load($p['id']);
        View::render('vehicles/show', ['title' => $v['brand'] . ' ' . $v['model'], 'vehicle' => $v,
            'photos' => (new PhotoRepository())->forVehicle($v['id'])]);
    }

    public static function edit(Request $r, array $p): void
    {
        $v = self::load($p['id']);
        self::authorize($v);
        self::requireActive($v);
        View::render('vehicles/form', ['title' => 'Editar veículo', 'vehicle' => $v, 'data' => self::formData($v), 'errors' => [],
            'brands' => self::brandOptions(), 'photos' => (new PhotoRepository())->forVehicle($v['id']), 'sellerName' => $v['seller_name']]);
    }

    private static function requireActive(array $v): void
    {
        if ($v['deleted_at'] !== null) {
            Session::flash('error', 'Este veículo está arquivado. Restaure-o para poder editar.');
            Http::redirect('/veiculos/' . $v['id']);
        }
    }

    public static function update(Request $r, array $p): void
    {
        Csrf::require($r);
        $v = self::load($p['id']);
        self::authorize($v);
        self::requireActive($v);
        $res = VehicleValidator::validate($r->post);
        $errors = $res['errors'];
        if (!$errors) {
            try {
                (new VehicleRepository())->update($v['id'], $res['data']);
            } catch (DuplicatePlateException) {
                $errors['plate'] = 'Já existe outro veículo com esta placa (ele pode estar na lista de arquivados).';
            }
        }
        if ($errors) {
            $old = [];
            foreach (self::FIELDS as $k) { $old[$k] = Input::text($r->post($k)); }
            if (!array_key_exists($old['status'], VehicleValidator::STATUSES)) { $old['status'] = $v['status']; }
            View::render('vehicles/form', ['title' => 'Editar veículo', 'vehicle' => $v, 'data' => $old, 'errors' => $errors,
                'brands' => self::brandOptions(), 'photos' => (new PhotoRepository())->forVehicle($v['id']), 'sellerName' => $v['seller_name']], 422);
            return;
        }
        Session::flash('success', 'Alterações salvas.');
        Http::redirect('/veiculos/' . $v['id']);
    }

    /** POST /veiculos/{id}/status - troca rápida de status (disponível/reservado/vendido). */
    public static function status(Request $r, array $p): void
    {
        Csrf::require($r);
        $v = self::load($p['id']);
        self::authorize($v);
        self::requireActive($v);
        $status = $r->post('status');
        if (!array_key_exists($status, VehicleValidator::STATUSES)) {
            Session::flash('error', 'Status inválido.');
        } else {
            (new VehicleRepository())->setStatus($v['id'], $status);
            Session::flash('success', 'Status atualizado para ' . VehicleValidator::STATUSES[$status] . '.');
        }
        Http::redirect('/veiculos/' . $v['id']);
    }

    public static function confirmArchive(Request $r, array $p): void
    {
        $v = self::load($p['id']);
        self::authorize($v);
        self::requireActive($v);
        View::render('vehicles/confirm_archive', ['title' => 'Arquivar veículo', 'vehicle' => $v]);
    }

    public static function archive(Request $r, array $p): void
    {
        Csrf::require($r);
        $v = self::load($p['id']);
        self::authorize($v);
        if ((new VehicleRepository())->archive($v['id'])) {
            Session::flash('success', 'Veículo arquivado. Você pode restaurá-lo em "Arquivados".');
        }
        Http::redirect('/veiculos');
    }

    public static function restore(Request $r, array $p): void
    {
        Csrf::require($r);
        $v = self::load($p['id']);
        self::authorize($v);
        if ((new VehicleRepository())->restore($v['id'])) {
            Session::flash('success', 'Veículo restaurado para o estoque.');
        }
        Http::redirect('/veiculos/' . $v['id']);
    }
}
