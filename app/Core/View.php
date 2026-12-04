<?php
declare(strict_types=1);
namespace TrackCar\Core;

final class View
{
    /** @param 'app'|'public'|'bare' $layout */
    public static function render(string $template, array $data = [], int $status = 200, string $layout = 'app'): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');

        $content = (static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            require $__file;
            return (string)ob_get_clean();
        })(TRACKCAR_ROOT . '/app/Templates/' . $template . '.php', $data);

        $title = $data['title'] ?? 'TrackCar';
        $user  = $layout !== 'bare' ? Auth::user() : null;
        $flashes = $layout !== 'bare' ? Session::takeFlashes() : [];
        require TRACKCAR_ROOT . '/app/Templates/layout_' . $layout . '.php';
    }
}
