<?php

/**
 * [AYUDA POO — PILARES: HERENCIA + POLIMORFISMO]
 * - Herencia (`extends UsuarioBase`): toma todos los datos comunes sin repetir código.
 * - Polimorfismo: responde con su propio rol ("Recepcionista") y ruta de panel administrativo.
 */
class Recepcionista extends UsuarioBase
{
    public function obtenerRol(): string
    {
        return 'Recepcionista';
    }

    public function obtenerRutaDashboard(): string
    {
        return 'view/recepcionista/lista_recepcionista.php';
    }

    public function obtenerNombreMostrado(): string
    {
        return $this->nombre;
    }
}
