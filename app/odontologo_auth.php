<?php

require_once __DIR__ . '/Services/AuthService.php';

/** Backward-compatible wrapper; AuthService owns the implementation. */
function iniciar_sesion_odontologo(): void
{
    (new \Dentix\Services\AuthService())->startSession(\Dentix\Services\AuthService::ODONTOLOGO);
}

function requerir_odontologo(string $rutaLogin): void
{
    (new \Dentix\Services\AuthService())->requireRole(
        \Dentix\Services\AuthService::ODONTOLOGO,
        $rutaLogin
    );
}

function token_csrf_odontologo(): string
{
    return (new \Dentix\Services\AuthService())->token(\Dentix\Services\AuthService::ODONTOLOGO);
}

function validar_csrf_odontologo(): bool
{
    return (new \Dentix\Services\AuthService())->validateCsrf(\Dentix\Services\AuthService::ODONTOLOGO);
}
