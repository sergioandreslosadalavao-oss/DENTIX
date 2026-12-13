<?php

/**
 * [AYUDA POO — PILAR 2: ENCAPSULAMIENTO]
 * Todas sus propiedades son `private` (`id`, `codigo`, `sede`, `ocupado`, `odontologoAsignado`).
 * Centraliza la regla RN-20 en `puedeEliminarse()`: solo permite borrar si está libre y sin odontólogo.
 */
class Consultorio
{
    private int $id;
    private string $codigo;
    private string $sede;
    private bool $ocupado;
    private ?string $odontologoAsignado;

    public function __construct(
        int $id,
        string $codigo,
        string $sede,
        bool $ocupado,
        ?string $odontologoAsignado = null
    ) {
        $this->id = $id;
        $this->codigo = trim($codigo);
        $this->sede = trim($sede);
        $this->ocupado = $ocupado;
        $odontologoAsignado = $odontologoAsignado !== null ? trim($odontologoAsignado) : '';
        $this->odontologoAsignado = $odontologoAsignado !== '' ? $odontologoAsignado : null;
    }

    public function obtenerId(): int
    {
        return $this->id;
    }

    public function obtenerCodigo(): string
    {
        return $this->codigo;
    }

    public function obtenerSede(): string
    {
        return $this->sede;
    }

    public function estaOcupado(): bool
    {
        return $this->ocupado;
    }

    public function obtenerOdontologoAsignado(): ?string
    {
        return $this->odontologoAsignado;
    }

    /**
     * Normaliza y valida el nombre del consultorio sin tocar la persistencia.
     *
     * @return array{0: string|null, 1: string|null}
     */
    public static function validarNombre(string $nombre): array
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', $nombre) ?? $nombre);
        $longitud = function_exists('mb_strlen') ? mb_strlen($nombre, 'UTF-8') : strlen($nombre);
        if ($nombre === '' || $longitud < 2 || $longitud > 30) {
            return [null, 'El nombre del consultorio debe tener entre 2 y 30 caracteres.'];
        }
        if (!preg_match('/^[\p{L}\p{N}\s\-\.#°\/]+$/u', $nombre)) {
            return [null, 'El nombre del consultorio contiene caracteres no permitidos.'];
        }

        return [$nombre, null];
    }

    /**
     * RN-20: solo se elimina si está libre y no tiene odontólogo asignado.
     */
    public function puedeEliminarse(): bool
    {
        return !$this->ocupado && $this->odontologoAsignado === null;
    }
}
