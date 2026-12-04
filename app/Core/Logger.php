<?php
declare(strict_types=1);
namespace TrackCar\Core;

/** Log privado em storage/logs (fora do acesso público). Nunca registre senhas. */
final class Logger
{
    public static function error(string $message, array $context = []): void { self::write('ERROR', $message, $context); }
    public static function warning(string $message, array $context = []): void { self::write('WARNING', $message, $context); }
    public static function info(string $message, array $context = []): void { self::write('INFO', $message, $context); }

    private static function write(string $level, string $message, array $context): void
    {
        $file = TRACKCAR_ROOT . '/storage/logs/app-' . date('Y-m-d') . '.log';
        $line = sprintf("[%s] %s %s %s\n", date('c'), $level, $message,
            $context ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) : '');
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }
}
