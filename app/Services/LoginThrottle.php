<?php
declare(strict_types=1);
namespace TrackCar\Services;

use TrackCar\Core\Config;
use TrackCar\Repositories\LoginAttemptRepository;

/** Limita tentativas: por par e-mail+IP e, com folga maior, por IP. */
final class LoginThrottle
{
    private LoginAttemptRepository $repo;
    private int $max;
    private int $window;

    public function __construct()
    {
        $this->repo   = new LoginAttemptRepository();
        $this->max    = (int)Config::get('login.max_attempts', 5);
        $this->window = (int)Config::get('login.window', 900);
    }

    private static function key(string $email, string $ip): string
    {
        return hash('sha256', mb_strtolower($email) . '|' . $ip);
    }

    public function isBlocked(string $email, string $ip): bool
    {
        return $this->repo->countByKey(self::key($email, $ip), $this->window) >= $this->max
            || $this->repo->countByIp($ip, $this->window) >= $this->max * 4;
    }

    public function fail(string $email, string $ip): void
    {
        $this->repo->add(self::key($email, $ip), $ip);
        if (random_int(1, 20) === 1) {
            $this->repo->purgeOld($this->window * 4);
        }
    }

    public function success(string $email, string $ip): void { $this->repo->clearKey(self::key($email, $ip)); }
    public function retryAfter(): int { return $this->window; }
}
