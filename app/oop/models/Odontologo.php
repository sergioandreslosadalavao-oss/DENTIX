<?php

/**
 * [AYUDA POO — PILARES: HERENCIA + ENCAPSULAMIENTO + POLIMORFISMO]
 * - Herencia (`extends UsuarioBase`): reutiliza id, nombre, correo y teléfono.
 * - Polimorfismo: sobrescribe obtenerNombreMostrado() para anteponer "Dr." o "Dra." (RN-22).
 */
class Odontologo extends UsuarioBase
{
    // Datos exclusivos del odontólogo (encapsulados con `private`).
    private $especialidad;
    private $consultorioId;
    private $slugPublico;

    public function __construct(
        $id,
        ?string $nombre,
        ?string $correo = null,
        ?string $telefono = null,
        ?string $especialidad = null,
        $consultorioId = null,
        ?string $slugPublico = null
    ) {
        parent::__construct($id, $nombre, $correo, $telefono);
        $this->especialidad = $especialidad !== null ? trim($especialidad) : null;
        $this->consultorioId = $consultorioId;
        $this->slugPublico = $slugPublico !== null ? trim($slugPublico) : null;
    }

    public function getEspecialidad(): ?string
    {
        return $this->especialidad;
    }

    public function getConsultorioId()
    {
        return $this->consultorioId;
    }

    public function getSlugPublico(): ?string
    {
        return $this->slugPublico;
    }

    public function obtenerRol(): string
    {
        return 'Odontólogo';
    }

    public function obtenerRutaDashboard(): string
    {
        return 'view/odontologo/panel_odontologo.php';
    }

    // [POLIMORFISMO — RN-22] Misma firma que en UsuarioBase, pero aquí agrega automáticamente Dr. / Dra.
    public function obtenerNombreMostrado(): string
    {
        $nombre = trim($this->nombre);
        if (preg_match('/^(Dr|Dra)\.?\s+/iu', $nombre)) {
            if (preg_match('/^dra\.?\s+/iu', $nombre)) {
                $resto = trim(preg_replace('/^dra\.?\s+/iu', '', $nombre) ?? $nombre);
                return 'Dra. ' . $resto;
            }
            $resto = trim(preg_replace('/^dr\.?\s+/iu', '', $nombre) ?? $nombre);
            return 'Dr. ' . $resto;
        }

        $primerNombre = mb_strtolower(
            (string) (preg_split('/\s+/u', $nombre)[0] ?? ''),
            'UTF-8'
        );
        $primerNombreSinTilde = strtr($primerNombre, [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
        ]);
        $nombresFemeninos = [
            'abril', 'ailin', 'amparo', 'angie', 'araceli', 'astrid', 'beatriz', 'belen',
            'carmen', 'carol', 'celeste', 'chloe', 'cindy', 'consuelo', 'daisy', 'deisy',
            'denisse', 'dolores', 'edith', 'elizabeth', 'esther', 'evelyn', 'flor', 'genesis',
            'guadalupe', 'heidy', 'ingrid', 'irene', 'iris', 'isabel', 'janeth', 'jennifer',
            'johanna', 'josefina', 'karina', 'laura', 'lina', 'luz', 'maria', 'mariana',
            'marina', 'martina', 'monica', 'natalia', 'nora', 'paola', 'patricia',
            'paulina', 'rosa', 'rosaura', 'silvia', 'sofia', 'valentina', 'veronica',
            'victoria', 'virginia', 'ximena', 'yuli', 'zulema', 'ana', 'adriana', 'alejandra',
            'andrea', 'angela', 'camila', 'carolina', 'catalina', 'claudia', 'daniela',
            'diana', 'elena', 'gabriela', 'gloria', 'liliana', 'lucia', 'luisa', 'marta',
        ];

        $prefijo = in_array($primerNombreSinTilde, $nombresFemeninos, true) ? 'Dra.' : 'Dr.';
        return $nombre === '' ? '' : $prefijo . ' ' . $nombre;
    }
}
