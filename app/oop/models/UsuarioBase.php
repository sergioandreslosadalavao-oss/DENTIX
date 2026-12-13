<?php

/**
 * [AYUDA POO — PILAR 1: ABSTRACCIÓN]
 * - Qué es: molde general (`abstract class`) para cualquier usuario de DENTIX.
 * - Regla clave: NO se puede hacer `new UsuarioBase()` directamente; solo sirve
 *   para que hereden de ella Paciente, Odontologo y Recepcionista.
 */
abstract class UsuarioBase
{
    // [PILAR 2: ENCAPSULAMIENTO] `protected` = solo esta clase y sus hijas pueden leer/modificar estos datos.
    protected $id;
    protected $nombre;
    protected $correo;
    protected $telefono;

    // Constructor: se ejecuta automáticamente al crear cualquier hijo (`parent::__construct(...)`).
    public function __construct($id, ?string $nombre, ?string $correo = null, ?string $telefono = null)
    {
        $this->id = $id === null ? null : (int) $id;
        $this->nombre = self::formatearNombreTitleCase($nombre ?? '');
        $this->correo = $correo !== null ? trim($correo) : null;
        $this->telefono = $telefono !== null ? trim($telefono) : null;
    }

    protected static function formatearNombreTitleCase(string $nombre): string
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', $nombre) ?? $nombre);
        if ($nombre === '') {
            return '';
        }

        $conectores = ['de', 'del', 'la', 'las', 'los', 'y', 'da', 'do', 'dos'];
        $palabras = preg_split('/\s+/u', mb_strtolower($nombre, 'UTF-8')) ?: [];

        foreach ($palabras as $indice => $palabra) {
            $partes = preg_split('/(-)/u', $palabra, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
            $formateada = '';

            foreach ($partes as $parte) {
                if ($parte === '-' || $parte === "'" || $parte === '’') {
                    $formateada .= $parte;
                } elseif ($parte !== '') {
                    $formateada .= mb_convert_case($parte, MB_CASE_TITLE, 'UTF-8');
                }
            }

            if ($indice > 0 && in_array(mb_strtolower($palabra, 'UTF-8'), $conectores, true)) {
                $formateada = mb_strtolower($palabra, 'UTF-8');
            }
            $palabras[$indice] = $formateada;
        }

        return implode(' ', $palabras);
    }

    public function getId()
    {
        return $this->id;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getCorreo(): ?string
    {
        return $this->correo;
    }

    public function getTelefono(): ?string
    {
        return $this->telefono;
    }

    // [PILAR 4: POLIMORFISMO] Métodos `abstract`: obligan a cada clase hija a responder a su manera.
    abstract public function obtenerRol(): string;

    abstract public function obtenerRutaDashboard(): string;

    abstract public function obtenerNombreMostrado(): string;
}
