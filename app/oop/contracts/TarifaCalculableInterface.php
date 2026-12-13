<?php

/**
 * [AYUDA POO — PILAR 4: POLIMORFISMO CON INTERFACES]
 * Contrato obligatorio para cualquier servicio odontológico: garantiza calcular COP, USD y categoría.
 */
interface TarifaCalculableInterface
{
    public function calcularPrecioCop(): float;

    public function calcularPrecioUsd(float $tasaCambio): float;

    public function obtenerEtiquetaCategoria(): string;
}
