<?php

require_once __DIR__ . '/Services/AuthService.php';
require_once __DIR__ . '/oop/autoload.php';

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

function usuario_recepcionista_actual(?array $datos = null): ?Recepcionista
{
    $sesion = new RecepcionistaAuthSession();
    $sesion->iniciarSesionSiEsNecesario();
    if (!$sesion->estaAutenticado()) {
        return null;
    }

    $datos = $datos ?? [];
    $nombre = (string) ($datos['nombre'] ?? $_SESSION['recepcionista_nombre'] ?? '');
    $correo = $_SESSION['recepcionista_correo'] ?? $datos['email'] ?? $datos['correo'] ?? null;
    $telefono = $datos['telefono'] ?? null;

    return new Recepcionista(
        (int) $_SESSION['recepcionista_id'],
        $nombre,
        is_string($correo) ? $correo : null,
        is_string($telefono) ? $telefono : null
    );
}
