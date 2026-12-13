<?php

/** Sesión autenticada para el rol Odontólogo (`odontologo_id`). */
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
