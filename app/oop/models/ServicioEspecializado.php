<?php

/**
 * Servicio de especialidad clínica (ortodoncia, endodoncia, cirugía).
 * Sobrescribe el cálculo de tarifa para aplicar el recargo clínico.
 */
final class ServicioEspecializado extends ServicioBase
{
    private float $recargoClinico;

    public function __construct(
        int $id,
        string $nombre,
        float $precioBase,
        int $duracionMinutos = 30,
        string $descripcion = '',
        float $recargoClinico = 0.0
    ) {
        parent::__construct($id, $nombre, $precioBase, $duracionMinutos, $descripcion);
        if ($recargoClinico < 0) {
            throw new InvalidArgumentException('El recargo clínico no puede ser negativo.');
        }
        $this->recargoClinico = $recargoClinico;
    }

    public function obtenerRecargoClinico(): float
    {
        return $this->recargoClinico;
    }

    public function calcularPrecioCop(): float
    {
        return parent::calcularPrecioCop() + $this->recargoClinico;
    }

    public function obtenerEtiquetaCategoria(): string
    {
        return 'Especialidad Clínica';
    }
}
