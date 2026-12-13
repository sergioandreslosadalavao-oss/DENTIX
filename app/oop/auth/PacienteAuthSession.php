<?php

/** [AYUDA POO — HERENCIA/POLIMORFISMO] Sesión concreta para el rol Paciente (`$_SESSION['paciente_id']`). */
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
