<?php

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
