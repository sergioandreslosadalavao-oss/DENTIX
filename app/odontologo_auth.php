<?php

require_once __DIR__ . '/oop/autoload.php';

function sesion_odontologo_oop(): OdontologoAuthSession
{
    static $sesion = null;
    if ($sesion === null) {
        $sesion = new OdontologoAuthSession();
    }
    return $sesion;
}

function iniciar_sesion_odontologo(): void
{
    sesion_odontologo_oop()->iniciarSesionSiEsNecesario();
}

function requerir_odontologo(string $rutaLogin): void
{
    sesion_odontologo_oop()->requerirAutenticacion($rutaLogin);
    token_csrf_odontologo();
}

function token_csrf_odontologo(): string
{
    if (!isset($_SESSION['csrf_odontologo'])) {
        $_SESSION['csrf_odontologo'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_odontologo'];
}

function validar_csrf_odontologo(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token)
        && isset($_SESSION['csrf_odontologo'])
        && hash_equals($_SESSION['csrf_odontologo'], $token);
}

function usuario_odontologo_actual(?array $datos = null): ?Odontologo
{
    $sesion = sesion_odontologo_oop();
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

