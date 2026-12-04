<?php
declare(strict_types=1);
namespace TrackCar\Repositories;

use TrackCar\Core\Database;

final class PhotoRepository
{
    /** @return list<array> */
    public function forVehicle(int $vehicleId): array
    {
        $st = Database::pdo()->prepare('SELECT id, vehicle_id, file_path, thumb_path, mime_type, alt_text, position, is_cover
            FROM vehicle_photos WHERE vehicle_id = :v ORDER BY position');
        $st->execute([':v' => $vehicleId]);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT id, vehicle_id, file_path, thumb_path, mime_type, alt_text, position, is_cover FROM vehicle_photos WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function insert(int $vehicleId, string $file, ?string $thumb, string $mime, string $alt, int $position, bool $cover): int
    {
        $st = Database::pdo()->prepare('INSERT INTO vehicle_photos (vehicle_id, file_path, thumb_path, mime_type, alt_text, position, is_cover)
            VALUES (:v, :f, :t, :m, :a, :p, :c)');
        $st->execute([':v' => $vehicleId, ':f' => $file, ':t' => $thumb, ':m' => $mime, ':a' => $alt, ':p' => $position, ':c' => $cover ? 1 : 0]);
        return (int)Database::pdo()->lastInsertId();
    }

    public function delete(int $id): void
    {
        $st = Database::pdo()->prepare('DELETE FROM vehicle_photos WHERE id = :id');
        $st->execute([':id' => $id]);
    }

    public function setCover(int $vehicleId, int $photoId): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE vehicle_photos SET is_cover = 0 WHERE vehicle_id = :v AND is_cover = 1')->execute([':v' => $vehicleId]);
        $pdo->prepare('UPDATE vehicle_photos SET is_cover = 1 WHERE id = :id AND vehicle_id = :v')->execute([':id' => $photoId, ':v' => $vehicleId]);
    }

    /** Trava a linha do veículo (serializa uploads concorrentes). */
    public function lockVehicle(int $vehicleId): bool
    {
        $st = Database::pdo()->prepare('SELECT id FROM vehicles WHERE id = :id FOR UPDATE');
        $st->execute([':id' => $vehicleId]);
        return (bool)$st->fetchColumn();
    }
}
