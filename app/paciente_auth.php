<?php

require_once __DIR__ . '/Services/AuthService.php';

/** Backward-compatible wrapper; AuthService owns the implementation. */
function iniciar_sesion_paciente(): void
{
    (new \Dentix\Services\AuthService())->startSession(\Dentix\Services\AuthService::PACIENTE);
}

function token_csrf_paciente(): string
{
    return (new \Dentix\Services\AuthService())->token(\Dentix\Services\AuthService::PACIENTE);
}

function validar_csrf_paciente(): bool
{
    return (new \Dentix\Services\AuthService())->validateCsrf(\Dentix\Services\AuthService::PACIENTE);
}

function paciente_autenticado(): bool
{
    return (new \Dentix\Services\AuthService())->authenticated(\Dentix\Services\AuthService::PACIENTE);
}
