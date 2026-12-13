<?php

/** [AYUDA POO — HERENCIA/POLIMORFISMO] Sesión concreta para el rol Recepcionista (`$_SESSION['recepcionista_id']`). */
class RecepcionistaAuthSession extends AuthSessionBase
{
    protected function claveUsuario(): string
    {
        return 'recepcionista_id';
    }

    public function obtenerRol(): string
    {
        return 'Recepcionista';
    }
}
