<?php
declare(strict_types=1);
namespace TrackCar\Repositories;

use PDO;
use TrackCar\Core\Database;
use TrackCar\Validation\Input;

final class DuplicatePlateException extends \RuntimeException {}

final class VehicleRepository
{
    private const SORT_SQL = [
        'created_at' => 'v.created_at', 'price' => 'v.price', 'year' => 'v.year',
        'brand' => 'v.brand', 'plate' => 'v.plate',
    ];

    /** @return array{0:string,1:array<string,mixed>} */
    private function where(array $f, string $scope): array
    {
        $w = [$scope === 'archived' ? 'v.deleted_at IS NOT NULL' : 'v.deleted_at IS NULL'];
        $p = [];
        $public = $scope === 'public';

        // Cada palavra da busca precisa aparecer em marca, modelo ou placa.
        $i = 0;
        foreach (array_slice(array_filter(explode(' ', (string)$f['q'])), 0, 5) as $tok) {
            $esc   = static fn(string $s): string => str_replace(['|', '%', '_'], ['||', '|%', '|_'], $s);
            $like  = '%' . $esc($tok) . '%';
            $plate = Input::plate($tok);
            $clause = "v.brand LIKE :b$i ESCAPE '|' OR v.model LIKE :m$i ESCAPE '|'";
            $p[":b$i"] = $like;
            $p[":m$i"] = $like;
            if ($public) {
                // Vitrine: placa só por correspondência EXATA e completa (evita varrer placas por prefixo).
                if (Input::isPlate($plate)) {
                    $clause .= " OR v.plate = :p$i";
                    $p[":p$i"] = $plate;
                }
            } elseif ($plate !== '') {
                $clause .= " OR v.plate LIKE :p$i ESCAPE '|'";
                $p[":p$i"] = '%' . $esc($plate) . '%';
            }
            $w[] = "($clause)";
            $i++;
        }
        if ($f['status'] !== '')    { $w[] = 'v.status = :status';       $p[':status'] = $f['status']; }
        if ($f['price_min'] !== '') { $w[] = 'v.price >= :price_min';    $p[':price_min'] = $f['price_min']; }
        if ($f['price_max'] !== '') { $w[] = 'v.price <= :price_max';    $p[':price_max'] = $f['price_max']; }
        if ($f['year_min'] !== '')  { $w[] = 'v.year >= :year_min';      $p[':year_min'] = $f['year_min']; }
        if ($f['year_max'] !== '')  { $w[] = 'v.year <= :year_max';      $p[':year_max'] = $f['year_max']; }
        return [implode(' AND ', $w), $p];
    }

    private function orderBy(array $f): string
    {
        $col = self::SORT_SQL[$f['sort']] ?? 'v.created_at';          // allowlist
        $dir = $f['dir'] === 'asc' ? 'ASC' : 'DESC';
        $extra = $f['sort'] === 'brand' ? ", v.model $dir" : '';
        return "$col $dir$extra, v.id DESC";
    }

    private const SELECT = 'SELECT v.id, v.brand, v.model, v.year, v.color, v.plate, v.price, v.status, v.seller_id, v.created_at, v.updated_at, v.deleted_at,
        s.name AS seller_name, s.phone AS seller_phone, s.is_active AS seller_active,
        (SELECT p.id FROM vehicle_photos p WHERE p.vehicle_id = v.id AND p.is_cover = 1 LIMIT 1) AS cover_photo_id,
        (SELECT p.alt_text FROM vehicle_photos p WHERE p.vehicle_id = v.id AND p.is_cover = 1 LIMIT 1) AS cover_alt
        FROM vehicles v LEFT JOIN admins s ON s.id = v.seller_id';

    /** @return array{rows:list<array>,total:int,page:int,pages:int} */
    public function search(array $f, string $scope, int $perPage): array
    {
        $pdo = Database::pdo();
        [$where, $params] = $this->where($f, $scope);

        $st = $pdo->prepare("SELECT COUNT(*) FROM vehicles v WHERE $where");
        $st->execute($params);
        $total = (int)$st->fetchColumn();

        $pages  = max(1, (int)ceil($total / $perPage));
        $page   = min(max(1, (int)$f['page']), $pages);
        $offset = ($page - 1) * $perPage;

        $st = $pdo->prepare(self::SELECT . " WHERE $where ORDER BY " . $this->orderBy($f) . ' LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset);
        $st->execute($params);
        $rows = $st->fetchAll();
        if ($scope === 'public') {                       // a vitrine nunca recebe a placa
            foreach ($rows as &$r) { unset($r['plate']); }
            unset($r);
        }
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /** @return \Generator<array> */
    public function export(array $f, string $scope, int $limit = 50000): \Generator
    {
        [$where, $params] = $this->where($f, $scope);
        $st = Database::pdo()->prepare("SELECT v.id, v.brand, v.model, v.year, v.color, v.plate, v.price, v.status, v.created_at, s.name AS seller_name
            FROM vehicles v LEFT JOIN admins s ON s.id = v.seller_id WHERE $where ORDER BY " . $this->orderBy($f) . ' LIMIT ' . (int)$limit);
        $st->execute($params);
        while (($row = $st->fetch()) !== false) {
            yield $row;
        }
    }

    public function find(int $id): ?array
    {
        $st = Database::pdo()->prepare(self::SELECT . ' WHERE v.id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    /** @return array{total:int,disponivel:int,reservado:int,vendido:int} */
    public function stats(): array
    {
        $r = Database::pdo()->query("SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'disponivel'), 0) AS disponivel,
            COALESCE(SUM(status = 'reservado'), 0)  AS reservado,
            COALESCE(SUM(status = 'vendido'), 0)    AS vendido
            FROM vehicles WHERE deleted_at IS NULL")->fetch();
        return array_map('intval', $r);
    }

    public function archivedCount(): int
    {
        return (int)Database::pdo()->query('SELECT COUNT(*) FROM vehicles WHERE deleted_at IS NOT NULL')->fetchColumn();
    }

    /** @return list<string> */
    public function brands(): array
    {
        return Database::pdo()->query('SELECT DISTINCT brand FROM vehicles ORDER BY brand LIMIT 300')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function insert(array $d): int
    {
        try {
            $st = Database::pdo()->prepare('INSERT INTO vehicles (brand, model, year, color, plate, price, status, seller_id)
                VALUES (:brand, :model, :year, :color, :plate, :price, :status, :seller)');
            $st->execute($this->bind($d) + [':seller' => $d['seller_id']]);
            return (int)Database::pdo()->lastInsertId();
        } catch (\PDOException $e) {
            if (Database::isDuplicate($e)) {
                throw new DuplicatePlateException('plate', 0, $e);
            }
            throw $e;
        }
    }

    public function update(int $id, array $d): void
    {
        try {
            $st = Database::pdo()->prepare('UPDATE vehicles SET brand=:brand, model=:model, year=:year, color=:color,
                plate=:plate, price=:price, status=:status WHERE id=:id AND deleted_at IS NULL');
            $st->execute($this->bind($d) + [':id' => $id]);
        } catch (\PDOException $e) {
            if (Database::isDuplicate($e)) {
                throw new DuplicatePlateException('plate', 0, $e);
            }
            throw $e;
        }
    }

    private function bind(array $d): array
    {
        return [':brand' => $d['brand'], ':model' => $d['model'], ':year' => $d['year'], ':color' => $d['color'],
                ':plate' => $d['plate'], ':price' => $d['price'], ':status' => $d['status']];
    }

    public function setStatus(int $id, string $status): void
    {
        $st = Database::pdo()->prepare('UPDATE vehicles SET status = :s WHERE id = :id AND deleted_at IS NULL');
        $st->execute([':s' => $status, ':id' => $id]);
    }

    public function archive(int $id): bool
    {
        $st = Database::pdo()->prepare('UPDATE vehicles SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL');
        $st->execute([':id' => $id]);
        return $st->rowCount() === 1;
    }

    public function restore(int $id): bool
    {
        $st = Database::pdo()->prepare('UPDATE vehicles SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL');
        $st->execute([':id' => $id]);
        return $st->rowCount() === 1;
    }
}
