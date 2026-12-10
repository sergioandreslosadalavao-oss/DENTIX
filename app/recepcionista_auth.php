<?php

require_once __DIR__ . '/oop/autoload.php';

function sesion_recepcionista_oop(): RecepcionistaAuthSession
{
    static $sesion = null;
    if ($sesion === null) {
        $sesion = new RecepcionistaAuthSession();
    }
    return $sesion;
}

function requerir_recepcionista(string $rutaLogin): void
{
    sesion_recepcionista_oop()->requerirAutenticacion($rutaLogin);
    token_csrf_recepcionista();
}

function token_csrf_recepcionista(): string
{
    if (!isset($_SESSION['csrf_recepcionista'])) {
        $_SESSION['csrf_recepcionista'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_recepcionista'];
}

function validar_csrf_recepcionista(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token)
        && isset($_SESSION['csrf_recepcionista'])
        && hash_equals($_SESSION['csrf_recepcionista'], $token);
}

function usuario_recepcionista_actual(?array $datos = null): ?Recepcionista
{
    $sesion = sesion_recepcionista_oop();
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
