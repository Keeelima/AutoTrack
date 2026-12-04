<?php
declare(strict_types=1);
namespace TrackCar\Core;

final class Router
{
    /** @var list<array{string,string,callable,bool}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler, bool $auth = true): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d{1,18})', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $auth];
    }

    public function dispatch(Request $r): void
    {
        $method  = $r->method === 'HEAD' ? 'GET' : $r->method;
        $allowed = [];
        foreach ($this->routes as [$m, $regex, $handler, $auth]) {
            if (!preg_match($regex, $r->path, $mt)) {
                continue;
            }
            if ($m !== $method) {
                $allowed[$m] = true;
                continue;
            }
            if ($auth) {
                Auth::requireUser();
            }
            if ($r->postTooLarge()) {
                throw new HttpException(413, 'Os arquivos enviados somam mais do que o servidor aceita. Envie menos fotos ou fotos menores.');
            }
            $params = array_map('intval', array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY));
            $handler($r, $params);
            return;
        }
        if ($allowed) {
            if (isset($allowed['GET'])) {
                $allowed['HEAD'] = true;
            }
            throw new HttpException(405, 'Método não permitido.', ['Allow' => implode(', ', array_keys($allowed))]);
        }
        throw new HttpException(404, 'Página não encontrada.');
    }
}
