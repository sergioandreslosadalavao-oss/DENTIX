<?php

require_once __DIR__ . '/Services/AuthService.php';
require_once __DIR__ . '/oop/autoload.php';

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

function usuario_odontologo_actual(?array $datos = null): ?Odontologo
{
    $sesion = new OdontologoAuthSession();
    $sesion->iniciarSesionSiEsNecesario();
    if (!$sesion->estaAutenticado()) {
        return null;
    }

    $datos = $datos ?? [];
    $nombre = (string) ($datos['nombre'] ?? $_SESSION['odontologo_nombre'] ?? '');
    $correo = $_SESSION['odontologo_correo'] ?? $datos['email'] ?? $datos['correo'] ?? null;
    $telefono = $datos['telefono'] ?? null;
    $especialidad = $_SESSION['odontologo_especialidad'] ?? $datos['especialidad'] ?? null;
    $consultorio = $_SESSION['odontologo_consultorio'] ?? $datos['consultorio'] ?? null;
    $slug = $_SESSION['odontologo_slug'] ?? $datos['slug_publico'] ?? null;

    return new Odontologo(
        (int) $_SESSION['odontologo_id'],
        $nombre,
        is_string($correo) ? $correo : null,
        is_string($telefono) ? $telefono : null,
        is_string($especialidad) ? $especialidad : null,
        $consultorio,
        is_string($slug) ? $slug : null
    );
}
