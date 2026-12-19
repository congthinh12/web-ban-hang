<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Response
{
    /** @var array<string, mixed> */
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function view(string $template, array $data = [], int $status = 200, string $layout = 'layouts/main'): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        $viewFile = __DIR__ . '/../../views/' . $template . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$template}");
        }

        $merged = array_merge(self::$shared, $data);
        extract($merged, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout !== '') {
            $layoutFile = __DIR__ . '/../../views/' . $layout . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout not found: {$layout}");
            }
            require $layoutFile;
            return;
        }

        echo $content;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function redirect(string $url, int $status = 302): void
    {
        http_response_code($status);
        header('Location: ' . $url);
        exit;
    }
}
