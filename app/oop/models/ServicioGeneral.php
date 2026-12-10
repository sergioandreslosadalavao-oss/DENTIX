<?php

/**
 * Servicio de odontología general (limpieza, valoración, consulta).
 */
final class ServicioGeneral extends ServicioBase
{
    public function obtenerEtiquetaCategoria(): string
    {
        return 'Odontología General';
    }
}
