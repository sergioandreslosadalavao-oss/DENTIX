<?php

use Dentix\Models\OdontologoCatalogoModel;

/**
 * Cita — Entidad de dominio con ENCAPSULAMIENTO ESTRICTO (Módulo 1 POO, issue #4).
 *
 * Ninguna propiedad es pública: todo cambio pasa por métodos que validan las reglas de
 * negocio de DENTIX y lanzan excepciones controladas cuando se incumplen:
 *
 *  - InvalidArgumentException → dato inválido (horario, motivo vacío, especialidad distinta...).
 *  - DomainException          → transición de estado no permitida (p. ej. confirmar sin odontólogo).
 *
 * Reglas que replica a nivel PHP (la base de datos las sigue garantizando como última barrera):
 *  - ck_cita_horario      → hora entre 08:00 y 19:30 en bloques de 30 minutos.
 *  - ck_cita_cancelacion  → cancelar exige motivo (RN-06).
 *  - RN-21 / RF-044       → la especialidad del odontólogo debe coincidir 1:1 con el servicio.
 */
class Cita
{
    // Valores EXACTOS del tipo ENUM `estado_cita` de PostgreSQL.
    public const ESTADO_PENDIENTE  = 'pendiente';
    public const ESTADO_CONFIRMADA = 'confirmada';
    public const ESTADO_FINALIZADA = 'completada';
    public const ESTADO_NO_ASISTIO = 'no_show';
    public const ESTADO_CANCELADA  = 'cancelada';

    private const ESTADOS_VALIDOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_CONFIRMADA,
        self::ESTADO_FINALIZADA,
        self::ESTADO_NO_ASISTIO,
        self::ESTADO_CANCELADA,
    ];

    private const HORA_MINIMA = '08:00';
    private const HORA_MAXIMA = '19:30';
    private const LONGITUD_MAX_MOTIVO = 200; // VARCHAR(200) en la tabla cita.

    private ?int $id;
    private int $pacienteId;
    private ?int $odontologoId;
    private int $servicioId;
    private string $fecha;
    private string $hora;
    private string $estado;
    private ?string $motivoCancelacion;

    /** Estado con el que la cita se cargó de la BD (lo usa el repositorio para evitar carreras). */
    private string $estadoOriginal;

    public function __construct(
        int $pacienteId,
        int $servicioId,
        string $fecha,
        string $hora,
        string $estado = self::ESTADO_PENDIENTE,
        ?int $id = null,
        ?int $odontologoId = null,
        ?string $motivoCancelacion = null
    ) {
        if ($pacienteId <= 0) {
            throw new InvalidArgumentException('El paciente de la cita no es válido.');
        }
        if ($servicioId <= 0) {
            throw new InvalidArgumentException('El servicio de la cita no es válido.');
        }
        if ($id !== null && $id <= 0) {
            throw new InvalidArgumentException('El identificador de la cita no es válido.');
        }
        if ($odontologoId !== null && $odontologoId <= 0) {
            throw new InvalidArgumentException('El odontólogo de la cita no es válido.');
        }
        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            throw new InvalidArgumentException("El estado \"{$estado}\" no es un estado válido de cita.");
        }

        $this->id = $id;
        $this->pacienteId = $pacienteId;
        $this->odontologoId = $odontologoId;
        $this->servicioId = $servicioId;
        $this->setFecha($fecha);
        $this->setHora($hora);
        $this->estado = $estado;
        $this->estadoOriginal = $estado;
        $this->motivoCancelacion = ($motivoCancelacion !== null && trim($motivoCancelacion) !== '')
            ? trim($motivoCancelacion)
            : null;
    }

    /**
     * Fábrica: reconstruye una Cita a partir de una fila de la tabla `cita` (PDO::FETCH_ASSOC).
     */
    public static function desdeFila(array $fila): self
    {
        return new self(
            (int) $fila['paciente_id'],
            (int) $fila['servicio_id'],
            (string) $fila['fecha'],
            (string) $fila['hora'],
            (string) $fila['estado'],
            isset($fila['id']) ? (int) $fila['id'] : null,
            isset($fila['odontologo_id']) ? (int) $fila['odontologo_id'] : null,
            isset($fila['motivo_cancelacion']) ? (string) $fila['motivo_cancelacion'] : null
        );
    }

    // ------------------------------------------------------------------
    // Setters con validación de reglas de negocio
    // ------------------------------------------------------------------

    private function setFecha(string $fecha): void
    {
        $fecha = trim($fecha);
        $objeto = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errores = DateTimeImmutable::getLastErrors();
        $hayErrores = is_array($errores) && ($errores['warning_count'] > 0 || $errores['error_count'] > 0);

        if ($objeto === false || $hayErrores || $objeto->format('Y-m-d') !== $fecha) {
            throw new InvalidArgumentException('La fecha de la cita no es válida (formato esperado AAAA-MM-DD).');
        }

        $this->fecha = $fecha;
    }

    /**
     * ck_cita_horario: entre 08:00 y 19:30 y solo en bloques de 30 minutos.
     * Acepta "HH:MM" o "HH:MM:SS" (con segundos en cero) y devuelve "HH:MM".
     * Única definición de la regla: el setter y los formularios delegan aquí.
     */
    public static function normalizarHorario(string $hora): string
    {
        $hora = trim($hora);

        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $hora, $partes)) {
            throw new InvalidArgumentException('La hora de la cita no es válida (formato esperado HH:MM).');
        }

        $segundos = $partes[3] ?? '00';
        $horaNormalizada = $partes[1] . ':' . $partes[2];

        if ($segundos !== '00'
            || !in_array($partes[2], ['00', '30'], true)
            || $horaNormalizada < self::HORA_MINIMA
            || $horaNormalizada > self::HORA_MAXIMA
        ) {
            throw new InvalidArgumentException(
                'El horario debe estar entre 08:00 y 19:30 en intervalos de 30 minutos.'
            );
        }

        return $horaNormalizada;
    }

    public static function esHorarioValido(string $hora): bool
    {
        try {
            self::normalizarHorario($hora);
            return true;
        } catch (InvalidArgumentException $exception) {
            return false;
        }
    }

    public function setHora(string $hora): void
    {
        $this->hora = self::normalizarHorario($hora);
    }

    /**
     * RF-044 / RN-21: solo se puede asignar un odontólogo cuya especialidad coincida
     * estrictamente con el servicio solicitado. Solo aplica mientras la cita está pendiente.
     */
    public function asignarOdontologo(int $odontologoId, string $especialidadOdontologo, string $nombreServicio): void
    {
        if ($this->estado !== self::ESTADO_PENDIENTE) {
            throw new DomainException('La cita ya no está pendiente. Actualiza la página para ver su estado.');
        }
        if ($odontologoId <= 0) {
            throw new InvalidArgumentException('Selecciona un odontólogo válido para la cita.');
        }

        // Una sola definición de RN-21 en todo el proyecto (OdontologoCatalogoModel).
        if (!OdontologoCatalogoModel::coincideEspecialidadConServicio($especialidadOdontologo, $nombreServicio)) {
            throw new InvalidArgumentException(
                "Solo puedes asignar un odontólogo especializado en \"{$nombreServicio}\". "
                . "El especialista seleccionado tiene la especialidad \"{$especialidadOdontologo}\" (RN-21)."
            );
        }

        $this->odontologoId = $odontologoId;
    }

    // ------------------------------------------------------------------
    // Ciclo de vida: pendiente → confirmada → completada | no_show ; cancelable antes de atenderse
    // ------------------------------------------------------------------

    /** Pendiente → Confirmada. Exige odontólogo ya asignado. */
    public function confirmar(): void
    {
        if ($this->estado !== self::ESTADO_PENDIENTE) {
            throw new DomainException('La cita ya no está pendiente. Actualiza la página para ver su estado.');
        }
        if ($this->odontologoId === null) {
            throw new DomainException('No se puede confirmar la cita sin un odontólogo asignado.');
        }

        $this->estado = self::ESTADO_CONFIRMADA;
    }

    /** RN-06: el motivo es obligatorio. Única definición para entidad y modelos. */
    public static function validarMotivoCancelacion(string $motivo): string
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new InvalidArgumentException('Debes indicar el motivo de cancelación.');
        }

        return $motivo;
    }

    /** Pendiente | Confirmada → Cancelada. RN-06: el motivo es obligatorio. */
    public function cancelar(string $motivo): void
    {
        $motivo = self::validarMotivoCancelacion($motivo);
        if (!in_array($this->estado, [self::ESTADO_PENDIENTE, self::ESTADO_CONFIRMADA], true)) {
            throw new DomainException('Solo se pueden cancelar citas en estado pendiente o confirmada.');
        }

        $this->motivoCancelacion = mb_substr($motivo, 0, self::LONGITUD_MAX_MOTIVO, 'UTF-8');
        $this->estado = self::ESTADO_CANCELADA;
    }

    /** Confirmada → No asistió. */
    public function marcarNoAsistio(): void
    {
        if ($this->estado !== self::ESTADO_CONFIRMADA) {
            throw new DomainException('Solo se puede registrar inasistencia sobre citas confirmadas.');
        }

        $this->estado = self::ESTADO_NO_ASISTIO;
    }

    /** Confirmada → Finalizada (completada). */
    public function finalizar(): void
    {
        if ($this->estado !== self::ESTADO_CONFIRMADA) {
            throw new DomainException('Solo se puede finalizar una cita confirmada.');
        }

        $this->estado = self::ESTADO_FINALIZADA;
    }

    // ------------------------------------------------------------------
    // Getters públicos
    // ------------------------------------------------------------------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPacienteId(): int
    {
        return $this->pacienteId;
    }

    public function getOdontologoId(): ?int
    {
        return $this->odontologoId;
    }

    public function getServicioId(): int
    {
        return $this->servicioId;
    }

    /** Fecha en formato AAAA-MM-DD. */
    public function getFecha(): string
    {
        return $this->fecha;
    }

    /** Hora en formato HH:MM. */
    public function getHora(): string
    {
        return $this->hora;
    }

    public function getEstado(): string
    {
        return $this->estado;
    }

    /** Estado con el que se cargó la cita desde la BD (control de concurrencia en el repositorio). */
    public function getEstadoOriginal(): string
    {
        return $this->estadoOriginal;
    }

    public function getMotivoCancelacion(): ?string
    {
        return $this->motivoCancelacion;
    }

    /** Etiqueta legible del estado para mostrar en las tablas. */
    public function getEtiquetaEstado(): string
    {
        return self::etiquetaDeEstado($this->estado);
    }

    /** Clases Bootstrap del badge de estado para las tablas HTML. */
    public function getBadgeEstadoCss(): string
    {
        return self::badgeCssDeEstado($this->estado);
    }

    /** Etiqueta legible de un estado (útil cuando la vista aún no tiene el objeto Cita). */
    public static function etiquetaDeEstado(string $estado): string
    {
        return match ($estado) {
            self::ESTADO_PENDIENTE  => 'Pendiente',
            self::ESTADO_CONFIRMADA => 'Confirmada',
            self::ESTADO_FINALIZADA => 'Finalizada',
            self::ESTADO_NO_ASISTIO => 'No asistió',
            self::ESTADO_CANCELADA  => 'Cancelada',
            default                 => ucfirst($estado),
        };
    }

    /** Clases Bootstrap del badge de un estado. */
    public static function badgeCssDeEstado(string $estado): string
    {
        return match ($estado) {
            self::ESTADO_PENDIENTE  => 'bg-warning-subtle text-warning-emphasis',
            self::ESTADO_CONFIRMADA => 'bg-success-subtle text-success',
            self::ESTADO_FINALIZADA => 'bg-primary-subtle text-primary',
            self::ESTADO_NO_ASISTIO => 'bg-secondary-subtle text-secondary',
            self::ESTADO_CANCELADA  => 'bg-danger-subtle text-danger',
            default                 => 'bg-secondary-subtle text-secondary',
        };
    }

    /** Ejemplo: "10/12/2026 08:30". */
    public function getFechaHoraFormateada(): string
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $this->fecha);

        return ($fecha !== false ? $fecha->format('d/m/Y') : $this->fecha) . ' ' . $this->hora;
    }

    /** Valida identificadores antes de tocar la base de datos, sin cambiar firmas públicas. */
    public static function validarIdentificadores(int ...$ids): void
    {
        foreach ($ids as $id) {
            if ($id <= 0) {
                throw new InvalidArgumentException('Los identificadores de la cita deben ser mayores a 0.');
            }
        }
    }

    /** Traducción única de los errores de base de datos de citas para los controladores. */
    public static function mensajeErrorBaseDatos(PDOException $exception, string $fallback): string
    {
        $raw = $exception->getMessage();

        return match (true) {
            (string) $exception->getCode() === '23505' =>
                'El odontólogo ya tiene una cita en esa misma fecha y hora.',
            str_contains($raw, 'El paciente ya cuenta con una cita') =>
                'El paciente ya tiene una cita registrada para ese mismo día (máximo 1 cita por día).',
            str_contains($raw, 'Deben pasar al menos 4 días') =>
                'Deben pasar al menos 4 días completos entre citas para el mismo paciente.',
            str_contains($raw, 'El odontólogo ya tiene una cita asignada') =>
                'El odontólogo seleccionado ya tiene una cita asignada ese día (máximo 1 cita por odontólogo al día).',
            str_contains($raw, 'no coincide con el servicio solicitado') || str_contains($raw, 'RN-21') =>
                'Solo puedes asignar un odontólogo cuya especialidad coincida con el servicio solicitado por el paciente (RN-21).',
            str_contains($raw, 'ck_cita_horario') =>
                'El horario debe estar entre 08:00 y 19:30 en intervalos de 30 minutos.',
            str_contains($raw, 'ck_cita_cancelacion') =>
                'Debes ingresar un motivo de cancelación para cancelar la cita.',
            default => $fallback,
        };
    }
}
