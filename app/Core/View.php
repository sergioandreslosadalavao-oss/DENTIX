<?php

declare(strict_types=1);

namespace Dentix\Core;

/** Renders plain PHP templates with prepared data. Templates never query the database. */
final class View
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string,mixed> $data */
    public static function render(string $template, array $data = []): string
    {
        if (!is_file($template)) {
            throw new \InvalidArgumentException('Template not found: ' . $template);
        }

        $render = static function (string $__template, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                include $__template;
                return (string) ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
        };

        return $render($template, $data);
    }

    /** @param array<string,mixed> $data */
    public static function layout(string $layout, string $content, array $data = []): string
    {
        return self::render($layout, $data + ['content' => $content]);
    }
}
