<?php

/**
 * [AYUDA POO — PILARES: ABSTRACCIÓN + ENCAPSULAMIENTO + POLIMORFISMO]
 * - `abstract class ServicioBase implements TarifaCalculableInterface`: molde común para servicios.
 * - Encapsula `$precioBase` y `$duracionMinutos` como `private` (impide valores <= 0 en sus setters).
 * - `desdeRegistro()` actúa como fábrica: devuelve ServicioGeneral o ServicioEspecializado según el nombre.
 */
abstract class ServicioBase implements TarifaCalculableInterface
{
    /** Tasa que usa el toggle de moneda del frontend (dentix-i18n.js). */
    public const TASA_CAMBIO_COP_USD = 4000.0;

    protected int $id;
    protected string $nombre;
    protected string $descripcion;
    private float $precioBase;
    private int $duracionMinutos;

    public function __construct(
        int $id,
        string $nombre,
        float $precioBase,
        int $duracionMinutos = 30,
        string $descripcion = ''
    ) {
        $this->id = $id;
        $this->nombre = trim($nombre);
        $this->descripcion = trim($descripcion);
        $this->establecerPrecioBase($precioBase);
        $this->establecerDuracionMinutos($duracionMinutos);
    }

    public function obtenerId(): int
    {
        return $this->id;
    }

    public function obtenerNombre(): string
    {
        return $this->nombre;
    }

    public function obtenerDescripcion(): string
    {
        return $this->descripcion;
    }

    public function obtenerPrecioBase(): float
    {
        return $this->precioBase;
    }

    public function obtenerDuracionMinutos(): int
    {
        return $this->duracionMinutos;
    }

    public function establecerPrecioBase(float $precio): void
    {
        if ($precio <= 0) {
            throw new InvalidArgumentException('El precio base del servicio debe ser mayor a 0.');
        }
        $this->precioBase = $precio;
    }

    public function establecerDuracionMinutos(int $minutos): void
    {
        if ($minutos <= 0) {
            throw new InvalidArgumentException('La duración del servicio debe ser mayor a 0 minutos.');
        }
        $this->duracionMinutos = $minutos;
    }

    public function calcularPrecioCop(): float
    {
        return $this->precioBase;
    }

    public function calcularPrecioUsd(float $tasaCambio): float
    {
        if ($tasaCambio <= 0) {
            throw new InvalidArgumentException('La tasa de cambio debe ser mayor a 0.');
        }

        return round($this->calcularPrecioCop() / $tasaCambio, 2);
    }

    /**
     * Construye la subclase adecuada a partir de una fila de la tabla servicio.
     *
     * @param array<string, mixed> $fila
     */
    public static function desdeRegistro(array $fila): self
    {
        $id = (int) ($fila['id'] ?? 0);
        $nombre = (string) ($fila['nombre'] ?? '');
        $precio = (float) ($fila['precio'] ?? 0);
        $duracion = (int) ($fila['duracion_min'] ?? 30);
        $descripcion = (string) ($fila['descripcion'] ?? '');

        $nombreNormalizado = function_exists('mb_strtolower')
            ? mb_strtolower($nombre, 'UTF-8')
            : strtolower($nombre);
        $esGeneral = str_contains($nombreNormalizado, 'limpieza')
            || str_contains($nombreNormalizado, 'valoracion')
            || str_contains($nombreNormalizado, 'valoración')
            || str_contains($nombreNormalizado, 'consulta')
            || str_contains($nombreNormalizado, 'general');

        if ($esGeneral) {
            return new ServicioGeneral($id, $nombre, $precio, $duracion, $descripcion);
        }

        return new ServicioEspecializado($id, $nombre, $precio, $duracion, $descripcion);
    }
}
