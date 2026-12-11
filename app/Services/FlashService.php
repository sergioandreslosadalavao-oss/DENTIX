<?php

declare(strict_types=1);

namespace Dentix\Services;

/**
 * Owns the session flash keys already used by DENTIX. Channel names keep the
 * legacy key names intact: admin uses mensaje/tipo_mensaje, patient uses
 * paciente_flash/paciente_error.
 */
final class FlashService
{
    public const ADMIN = 'admin';
    public const PATIENT = 'paciente';

    private const CHANNELS = [
        self::ADMIN => ['message' => 'mensaje', 'type' => 'tipo_mensaje'],
        self::PATIENT => ['message' => 'paciente_flash', 'type' => 'paciente_error'],
    ];

    public function set(string $message, string $type, string $channel = self::ADMIN): void
    {
        [$messageKey, $typeKey] = self::keys($channel);
        $_SESSION[$messageKey] = $message;
        $_SESSION[$typeKey] = $type;
    }

    /** @return array{message:string,type:string} */
    public function take(string $channel = self::ADMIN): array
    {
        [$messageKey, $typeKey] = self::keys($channel);
        $message = isset($_SESSION[$messageKey]) ? (string) $_SESSION[$messageKey] : '';
        $type = isset($_SESSION[$typeKey]) ? (string) $_SESSION[$typeKey] : 'exito';
        unset($_SESSION[$messageKey], $_SESSION[$typeKey]);
        return ['message' => $message, 'type' => $type];
    }

    /** @return array{0:string,1:string} */
    private static function keys(string $channel): array
    {
        $keys = self::CHANNELS[$channel] ?? self::CHANNELS[self::ADMIN];
        return [$keys['message'], $keys['type']];
    }
}
