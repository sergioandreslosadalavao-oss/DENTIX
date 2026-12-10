<?php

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
