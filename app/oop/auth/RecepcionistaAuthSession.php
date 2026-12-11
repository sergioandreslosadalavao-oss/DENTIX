<?php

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
