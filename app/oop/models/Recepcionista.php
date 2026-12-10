<?php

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
