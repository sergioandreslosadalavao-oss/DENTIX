<?php

/**
 * [AYUDA POO — HERENCIA + POLIMORFISMO]
 * Hereda tarifa y validaciones de ServicioBase; define su categoría como "Odontología General".
 */
final class ServicioGeneral extends ServicioBase
{
    public function obtenerEtiquetaCategoria(): string
    {
        return 'Odontología General';
    }
}
