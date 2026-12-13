<?php

/**
 * [AYUDA POO — PILARES: HERENCIA + ENCAPSULAMIENTO + POLIMORFISMO]
 * - Herencia (`extends UsuarioBase`): hereda id, nombre, correo, teléfono y sus getters.
 * - Encapsulamiento (`private`): protege cédula, fecha de nacimiento, alergias y términos.
 */
class Paciente extends UsuarioBase
{
    // Datos exclusivos del paciente (solo accesibles desde esta clase mediante getters/métodos).
    private $cedula;
    private $fechaNacimiento;
    private $alergias;
    private $aceptoTerminos;

    public function __construct(
        $id,
        ?string $nombre,
        ?string $correo = null,
        ?string $telefono = null,
        ?string $cedula = null,
        ?string $fechaNacimiento = null,
        ?string $alergias = null,
        bool $aceptoTerminos = false
    ) {
        // Llama al constructor del padre (UsuarioBase) para guardar datos comunes y aplicar Title Case.
        parent::__construct($id, $nombre, $correo, $telefono);
        $this->cedula = $cedula !== null ? trim($cedula) : null;
        $this->fechaNacimiento = $fechaNacimiento !== null && trim($fechaNacimiento) !== ''
            ? trim($fechaNacimiento)
            : null;
        $this->alergias = $alergias !== null ? trim($alergias) : null;
        $this->aceptoTerminos = $aceptoTerminos;
    }

    public function getCedula(): ?string
    {
        return $this->cedula;
    }

    public function getFechaNacimiento(): ?string
    {
        return $this->fechaNacimiento;
    }

    public function getAlergias(): ?string
    {
        return $this->alergias;
    }

    public function aceptoTerminos(): bool
    {
        return $this->aceptoTerminos;
    }

    public function tieneAlergias(): bool
    {
        return $this->alergias !== null && $this->alergias !== '';
    }

    public function calcularEdad(): ?int
    {
        if ($this->fechaNacimiento === null) {
            return null;
        }

        try {
            $nacimiento = new DateTimeImmutable($this->fechaNacimiento);
            $hoy = new DateTimeImmutable('today');
            if ($nacimiento > $hoy) {
                return null;
            }
            return $nacimiento->diff($hoy)->y;
        } catch (Exception $e) {
            return null;
        }
    }

    // [PILAR 4: POLIMORFISMO] Sobrescribe los 3 métodos abstractos del padre con datos propios de Paciente.
    public function obtenerRol(): string
    {
        return 'Paciente';
    }

    public function obtenerRutaDashboard(): string
    {
        return 'view/paciente/portal_paciente.php';
    }

    public function obtenerNombreMostrado(): string
    {
        return $this->nombre;
    }
}
