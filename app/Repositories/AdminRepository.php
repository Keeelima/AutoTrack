<?php
declare(strict_types=1);
namespace TrackCar\Repositories;

use PDO;
use TrackCar\Core\Database;

/** Vendedores/administradores (tabela `admins`). */
final class AdminRepository
{
    private const COLS = 'id, name, email, phone, role, is_active, password_hash';

    public function findActiveById(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT ' . self::COLS . ' FROM admins WHERE id = :id AND is_active = 1');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function findActiveByEmail(string $email): ?array
    {
        $st = Database::pdo()->prepare('SELECT ' . self::COLS . ' FROM admins WHERE email = :e AND is_active = 1');
        $st->execute([':e' => $email]);
        return $st->fetch() ?: null;
    }

    /** Qualquer situação (ativo ou não) - usado pela CLI. */
    public function findByEmail(string $email): ?array
    {
        $st = Database::pdo()->prepare('SELECT ' . self::COLS . ' FROM admins WHERE email = :e');
        $st->execute([':e' => $email]);
        return $st->fetch() ?: null;
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    /** @return list<array> com a contagem de veículos de cada um */
    public function all(): array
    {
        return Database::pdo()->query('SELECT a.id, a.name, a.email, a.phone, a.role, a.is_active,
            (SELECT COUNT(*) FROM vehicles v WHERE v.seller_id = a.id) AS vehicles
            FROM admins a ORDER BY a.id')->fetchAll();
    }

    public function create(string $name, string $email, ?string $phone, string $role, string $hash): int
    {
        $st = Database::pdo()->prepare('INSERT INTO admins (name, email, phone, role, password_hash) VALUES (:n, :e, :p, :r, :h)');
        $st->execute([':n' => $name, ':e' => $email, ':p' => $phone, ':r' => $role, ':h' => $hash]);
        return (int)Database::pdo()->lastInsertId();
    }

    /** Anúncios leem nome/telefone por JOIN: a mudança vale para todos os anúncios na hora. */
    public function updateProfile(int $id, string $name, ?string $phone): void
    {
        $st = Database::pdo()->prepare('UPDATE admins SET name = :n, phone = :p WHERE id = :id');
        $st->execute([':n' => $name, ':p' => $phone, ':id' => $id]);
    }

    public function updateHash(int $id, string $hash): void
    {
        $st = Database::pdo()->prepare('UPDATE admins SET password_hash = :h WHERE id = :id');
        $st->execute([':h' => $hash, ':id' => $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $st = Database::pdo()->prepare('UPDATE admins SET is_active = :a WHERE id = :id');
        $st->execute([':a' => $active ? 1 : 0, ':id' => $id]);
    }

    public function setRole(int $id, string $role): void
    {
        $st = Database::pdo()->prepare('UPDATE admins SET role = :r WHERE id = :id');
        $st->execute([':r' => $role, ':id' => $id]);
    }

    public function activeAdminCount(): int
    {
        return (int)Database::pdo()->query("SELECT COUNT(*) FROM admins WHERE role = 'admin' AND is_active = 1")->fetchColumn();
    }

    public function vehicleCount(int $id): int
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM vehicles WHERE seller_id = :id');
        $st->execute([':id' => $id]);
        return (int)$st->fetchColumn();
    }

    /** Passa TODOS os anúncios (inclusive arquivados) de um vendedor para outro. Retorna quantos. */
    public function transferVehicles(int $from, int $to): int
    {
        $st = Database::pdo()->prepare('UPDATE vehicles SET seller_id = :to WHERE seller_id = :from');
        $st->execute([':to' => $to, ':from' => $from]);
        return $st->rowCount();
    }

    /** Só apaga quem não tem anúncios (a FK também garante isso no banco). */
    public function delete(int $id): bool
    {
        $st = Database::pdo()->prepare('DELETE FROM admins WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount() === 1;
    }
}
