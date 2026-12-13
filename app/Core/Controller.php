<?php

declare(strict_types=1);

namespace Dentix\Core;

/** Shared request/response helpers for all thin entry-point controllers. */
abstract class Controller
{
    public function __construct(protected readonly DatabaseInterface $db)
    {
    }

    protected function requestMethod(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    protected function isPost(): bool
    {
        return $this->requestMethod() === 'POST';
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    protected function queryParam(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    protected function redirect(string $location): never
    {
        header('Location: ' . $location, true, 302);
        exit;
    }

    /** @param array<string,mixed> $data */
    protected function render(string $template, array $data = []): void
    {
        echo View::render($template, $data);
    }
}
