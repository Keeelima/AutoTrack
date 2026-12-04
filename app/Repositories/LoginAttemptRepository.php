<?php
declare(strict_types=1);
namespace TrackCar\Repositories;

use TrackCar\Core\Database;

final class LoginAttemptRepository
{
    public function countByKey(string $keyHash, int $window): int
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM login_attempts WHERE key_hash = :k AND attempted_at > (NOW() - INTERVAL :w SECOND)');
        $st->bindValue(':k', $keyHash);
        $st->bindValue(':w', $window, \PDO::PARAM_INT);
        $st->execute();
        return (int)$st->fetchColumn();
    }

    public function countByIp(string $ip, int $window): int
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND attempted_at > (NOW() - INTERVAL :w SECOND)');
        $st->bindValue(':ip', $ip);
        $st->bindValue(':w', $window, \PDO::PARAM_INT);
        $st->execute();
        return (int)$st->fetchColumn();
    }

    public function add(string $keyHash, string $ip): void
    {
        $st = Database::pdo()->prepare('INSERT INTO login_attempts (key_hash, ip) VALUES (:k, :ip)');
        $st->execute([':k' => $keyHash, ':ip' => $ip]);
    }

    public function clearKey(string $keyHash): void
    {
        $st = Database::pdo()->prepare('DELETE FROM login_attempts WHERE key_hash = :k');
        $st->execute([':k' => $keyHash]);
    }

    public function purgeOld(int $seconds): void
    {
        $st = Database::pdo()->prepare('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL :w SECOND)');
        $st->bindValue(':w', $seconds, \PDO::PARAM_INT);
        $st->execute();
    }
}
