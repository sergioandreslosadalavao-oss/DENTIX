<?php

/**
 * Validaciones puras del formulario de odontólogos, extraídas del controlador.
 * Las comprobaciones que requieren base de datos (slug, correo y ocupante)
 * siguen en el controlador/modelo, sin cambiar mensajes ni firmas.
 */
final class OdontologoFormulario
{
    /**
     * @param array<string, mixed> $contexto
     * @return array{0: array<string, mixed>|null, 1: string|null}
     */
    public static function validar(array $contexto): array
    {
        $accion = (string) ($contexto['accion'] ?? '');
        $id = $contexto['id'] ?? null;
        $id = $id === null ? null : (int) $id;
        $nombre = trim((string) ($contexto['nombre'] ?? ''));
        $especialidad = trim((string) ($contexto['especialidad'] ?? ''));
        $room = trim((string) ($contexto['consultorio'] ?? ''));
        $email = trim((string) ($contexto['email'] ?? ''));
        $password = (string) ($contexto['password'] ?? '');
        $activo = (bool) ($contexto['activo'] ?? true);

        if ($accion === 'actualizar' && ($id === null || $id <= 0)) {
            return [null, 'Error: el ID del odontólogo no es válido.'];
        }
        if ($nombre === '') {
            return [null, 'Error: el nombre es obligatorio.'];
        }
        if ($especialidad === '') {
            return [null, 'Error: selecciona una especialidad válida correspondiente a uno de los servicios activos de la clínica (RN-21).'];
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [null, 'Error: el correo electrónico es obligatorio y debe ser válido.'];
        }
        if ($accion === 'registrar' && $room === '') {
            return [null, 'Por favor, completa los campos obligatorios (Nombre, Especialidad, Consultorio libre, Correo y Contraseña).'];
        }
        if ($accion === 'registrar' && ($password === '' || strlen($password) < 6 || strlen($password) > 72)) {
            return [null, 'Error: la contraseña debe tener entre 6 y 72 caracteres.'];
        }
        if ($accion !== 'registrar' && $accion !== 'actualizar') {
            return [null, 'Error: la acción solicitada no es válida.'];
        }

        return [[
            'accion' => $accion,
            'id' => $id,
            'nombre' => $nombre,
            'especialidad' => $especialidad,
            'consultorio' => $room === '' ? null : $room,
            'email' => $email,
            'password' => $password,
            'activo' => $activo,
        ], null];
    }
}
