<?php

/** Sesión autenticada para el rol Recepcionista (`recepcionista_id`). */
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
