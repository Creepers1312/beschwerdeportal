<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $title = ''): void
    {
        $content = self::partial($template, $data);
        echo self::partial('layout', ['content' => $content, 'title' => $title] + $data);
    }

    public static function partial(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__, 2) . '/templates/' . $template . '.php';
        return (string) ob_get_clean();
    }
}
