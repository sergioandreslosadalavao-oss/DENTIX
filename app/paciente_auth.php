<?php

require_once __DIR__ . '/oop/autoload.php';

function sesion_paciente_oop(): PacienteAuthSession
{
    static $sesion = null;
    if ($sesion === null) {
        $sesion = new PacienteAuthSession();
    }
    return $sesion;
}

function iniciar_sesion_paciente(): void
{
    sesion_paciente_oop()->iniciarSesionSiEsNecesario();
}

function token_csrf_paciente(): string
{
    if (!isset($_SESSION['csrf_paciente'])) {
        $_SESSION['csrf_paciente'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_paciente'];
}

function validar_csrf_paciente(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token)
        && isset($_SESSION['csrf_paciente'])
        && hash_equals($_SESSION['csrf_paciente'], $token);
}

function paciente_autenticado(): bool
{
    return sesion_paciente_oop()->estaAutenticado();
}

function usuario_paciente_actual(?array $datos = null): ?Paciente
{
    if (!paciente_autenticado()) {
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
