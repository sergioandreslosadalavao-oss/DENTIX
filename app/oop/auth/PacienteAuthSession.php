<?php

/** Sesión autenticada para el rol Paciente (`paciente_id`). */
class PacienteAuthSession extends AuthSessionBase
{
    protected function claveUsuario(): string
    {
        return 'paciente_id';
    }

    public function obtenerRol(): string
    {
        return 'Paciente';
    }
}
