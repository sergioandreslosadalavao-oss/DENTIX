<?php

/**
 * Contrato polimórfico para el cálculo de tarifas de los servicios odontológicos.
 */
interface TarifaCalculableInterface
{
    public function calcularPrecioCop(): float;

    public function calcularPrecioUsd(float $tasaCambio): float;

    public function obtenerEtiquetaCategoria(): string;
}
