<?php
declare(strict_types=1);
namespace TrackCar\Core;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $files,
        public readonly string $base,
    ) {}

    public static function capture(): self
    {
        $method  = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $uriPath = rawurldecode((string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'));

        $base = Config::get('app.base_path');
        if (!is_string($base)) {
            $script    = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
            $scriptDir = str_ends_with($script, '/index.php') ? rtrim(dirname($script), '/') : '';
            $base      = $scriptDir;
            // Acesso via .htaccess da raiz (/Sites/TrackCar/...): remove o "/public" da base.
            if (str_ends_with($scriptDir, '/public')
                && !str_starts_with($uriPath, $scriptDir . '/') && $uriPath !== $scriptDir) {
                $base = substr($scriptDir, 0, -7);
            }
        }
        $base = rtrim($base, '/');

        $path = $uriPath;
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }
        if (str_ends_with($path, '/index.php')) {
            $path = substr($path, 0, -10);
        }
        $path = '/' . trim($path, '/');

        return new self($method, $path, $_GET, $_POST, $_FILES, $base);
    }

    /** Texto vindo do cliente: sempre string (arrays injetados viram ''). */
    public function post(string $key): string
    {
        return is_string($this->post[$key] ?? null) ? $this->post[$key] : '';
    }

    /** post_max_size estourado: o PHP descarta $_POST e $_FILES por completo. */
    public function postTooLarge(): bool
    {
        return $this->method === 'POST' && $this->post === [] && $this->files === []
            && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    }
}
