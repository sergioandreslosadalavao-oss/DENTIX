<?php

/** [AYUDA POO — HERENCIA/POLIMORFISMO] Sesión concreta para el rol Odontólogo (`$_SESSION['odontologo_id']`). */
class OdontologoAuthSession extends AuthSessionBase
{
    protected function claveUsuario(): string
    {
        return 'odontologo_id';
    }

    public function obtenerRol(): string
    {
        return 'Odontólogo';
    }
}
