<?php
declare(strict_types=1);

/** Ponto de entrada único: inicialização, sessão, cabeçalhos de segurança e despacho de rotas. */
try {
    require_once dirname(__DIR__) . '/app/bootstrap.php';
} catch (Throwable $e) {
    // Normalmente: config/local.php ausente. Sem detalhes técnicos para o visitante.
    @error_log('[TrackCar] Falha na inicialização: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>TrackCar</title>'
       . '<body style="font-family:sans-serif;max-width:40rem;margin:3rem auto;padding:0 1rem">'
       . '<h1>Sistema não configurado</h1><p>O TrackCar ainda não foi configurado neste servidor. '
       . 'Siga a seção de configuração do README.md e tente de novo.</p></body></html>';
    exit;
}

use TrackCar\Core\{Http, HttpException, Logger, Request, Session, View};

function trackcar_error_page(int $status, string $message): void
{
    if (headers_sent()) { return; }
    try {
        View::render('error', ['title' => 'Erro ' . $status, 'status' => $status, 'message' => $message], $status, 'bare');
    } catch (Throwable) {
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "Erro $status";
    }
}

try {
    Http::securityHeaders();
    $request = Request::capture();
    Http::setBase($request->base);
    // Vitrine pública: visitantes sem cookie não ganham sessão (nada a guardar para eles).
    $isPublic = $request->method === 'GET' && (bool)preg_match('#^/(buscar|carros/\d+|fotos/\d+)?$#', $request->path);
    if ($isPublic && !isset($_COOKIE[(string)\TrackCar\Core\Config::get('session.name', 'trackcar_session')])) {
        $_SESSION = [];
    } else {
        Session::start();
    }
    $router = require TRACKCAR_ROOT . '/app/routes.php';
    $router->dispatch($request);
} catch (HttpException $e) {
    foreach ($e->headers as $k => $v) { header($k . ': ' . $v); }
    trackcar_error_page($e->status, $e->getMessage());
} catch (Throwable $e) {
    // Detalhes técnicos só no log privado; o usuário recebe mensagem genérica.
    Logger::error('Erro não tratado', ['type' => get_class($e), 'msg' => $e->getMessage(), 'file' => basename($e->getFile()), 'line' => $e->getLine()]);
    trackcar_error_page(500, 'Algo deu errado do nosso lado. Tente novamente; se continuar, avise o responsável pelo sistema.');
}
