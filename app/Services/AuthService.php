<?php

declare(strict_types=1);

namespace Dentix\Services;

/**
 * Single implementation of the three role-scoped auth/CSRF helpers that used
 * to live in app/{recepcionista,paciente,odontologo}_auth.php.
 *
 * Session keys, token field name and digit checks mirror the original code:
 * - recepcionista: isset($_SESSION['recepcionista_id']) only, bare session_start()
 * - paciente: ctype_digit($_SESSION['paciente_id']), hardened cookie
 * - odontologo: ctype_digit($_SESSION['odontologo_id']), hardened cookie
 */
class AuthService
{
    public const RECEPCIONISTA = 'recepcionista';
    public const PACIENTE = 'paciente';
    public const ODONTOLOGO = 'odontologo';

    private const SESSION_KEYS = [
        self::RECEPCIONISTA => 'recepcionista_id',
        self::PACIENTE => 'paciente_id',
        self::ODONTOLOGO => 'odontologo_id',
    ];

    private const CSRF_KEYS = [
        self::RECEPCIONISTA => 'csrf_recepcionista',
        self::PACIENTE => 'csrf_paciente',
        self::ODONTOLOGO => 'csrf_odontologo',
    ];

    public function startSession(string $role): void
    {
        $this->assertRole($role);
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if ($role !== self::RECEPCIONISTA) {
            session_set_cookie_params([
                'httponly' => true,
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax',
            ]);
        }
        session_start();
    }

    public function authenticated(string $role): bool
    {
        $this->assertRole($role);
        $key = self::SESSION_KEYS[$role];
        if (!isset($_SESSION[$key])) {
            return false;
        }
        if ($role === self::RECEPCIONISTA) {
            return true;
        }
        return ctype_digit((string) $_SESSION[$key]);
    }

    public function requireRole(string $role, string $loginPath): void
    {
        $this->startSession($role);
        if (!$this->authenticated($role)) {
            $this->abort($loginPath);
        }
        $this->token($role);
    }

    public function token(string $role): string
    {
        $this->assertRole($role);
        $key = self::CSRF_KEYS[$role];
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION[$key];
    }

    public function validateCsrf(string $role): bool
    {
        $this->assertRole($role);
        $token = $_POST['csrf_token'] ?? '';
        $key = self::CSRF_KEYS[$role];

        return is_string($token)
            && isset($_SESSION[$key])
            && hash_equals((string) $_SESSION[$key], $token);
    }

    protected function abort(string $path): never
    {
        header('Location: ' . $path, true, 302);
        exit;
    }

    private function assertRole(string $role): void
    {
        if (!isset(self::SESSION_KEYS[$role])) {
            throw new \InvalidArgumentException('Unknown DENTIX role: ' . $role);
        }
    }
}
