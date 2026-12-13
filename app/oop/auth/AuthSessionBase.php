<?php

/**
 * [AYUDA POO — PILAR 1: ABSTRACCIÓN + HERENCIA]
 * - Molde abstracto para manejar sesiones seguras (cookies HttpOnly/SameSite) y validación de rol.
 * - Sus 3 hijas (PacienteAuthSession, OdontologoAuthSession, RecepcionistaAuthSession)
 *   solo definen qué clave de $_SESSION usan y qué rol representan.
 */
abstract class AuthSessionBase
{
    abstract protected function claveUsuario(): string;

    abstract public function obtenerRol(): string;

    public function iniciarSesionSiEsNecesario(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_set_cookie_params([
                'httponly' => true,
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function estaAutenticado(): bool
    {
        $clave = $this->claveUsuario();
        return isset($_SESSION[$clave]) && ctype_digit((string) $_SESSION[$clave]);
    }

    public function verificarRol(string $rolEsperado): bool
    {
        return $this->estaAutenticado()
            && mb_strtolower($this->obtenerRol(), 'UTF-8') === mb_strtolower($rolEsperado, 'UTF-8');
    }

    public function requerirAutenticacion(string $rutaLogin): void
    {
        $this->iniciarSesionSiEsNecesario();
        if (!$this->estaAutenticado()) {
            header('Location: ' . $rutaLogin);
            exit;
        }
    }
}
