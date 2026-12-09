<?php

require_once __DIR__ . '/Services/AuthService.php';

/** Backward-compatible wrapper; AuthService owns the implementation. */
function requerir_recepcionista(string $rutaLogin): void
{
    (new \Dentix\Services\AuthService())->requireRole(
        \Dentix\Services\AuthService::RECEPCIONISTA,
        $rutaLogin
    );
}

function token_csrf_recepcionista(): string
{
    return (new \Dentix\Services\AuthService())->token(\Dentix\Services\AuthService::RECEPCIONISTA);
}

function validar_csrf_recepcionista(): bool
{
    return (new \Dentix\Services\AuthService())->validateCsrf(\Dentix\Services\AuthService::RECEPCIONISTA);
}
