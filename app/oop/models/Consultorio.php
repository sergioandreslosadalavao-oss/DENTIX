<?php

/**
 * Consultorio de DENTIX. Encapsula su identificación, sede y disponibilidad,
 * y centraliza la regla RN-20 de eliminación.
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
     * RN-20: solo se elimina si está libre y no tiene odontólogo asignado.
     */
    public function puedeEliminarse(): bool
    {
        return !$this->ocupado && $this->odontologoAsignado === null;
    }
}
