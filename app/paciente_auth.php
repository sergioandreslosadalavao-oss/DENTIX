<?php

require_once __DIR__ . '/Services/AuthService.php';
require_once __DIR__ . '/oop/autoload.php';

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

function usuario_paciente_actual(?array $datos = null): ?Paciente
{
    $sesion = new PacienteAuthSession();
    if (!$sesion->estaAutenticado()) {
        return null;
    }

    $datos = $datos ?? [];
    $nombre = (string) ($datos['nombre'] ?? $_SESSION['paciente_nombre'] ?? '');
    $correo = $datos['email'] ?? $datos['correo'] ?? null;
    $telefono = $datos['telefono'] ?? null;
    $cedula = $datos['cedula'] ?? null;
    $fechaNacimiento = $datos['fecha_nac'] ?? $datos['fechaNacimiento'] ?? null;
    $alergias = $datos['alergias'] ?? null;

    return new Paciente(
        (int) $_SESSION['paciente_id'],
        $nombre,
        is_string($correo) ? $correo : null,
        is_string($telefono) ? $telefono : null,
        is_string($cedula) ? $cedula : null,
        is_string($fechaNacimiento) ? $fechaNacimiento : null,
        is_string($alergias) ? $alergias : null,
        true
    );
}
