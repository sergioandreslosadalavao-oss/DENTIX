<?php

use Dentix\Core\DatabaseInterface;

/**
 * CitaRepository — Persistencia de la entidad Cita (Módulo 1 POO, issue #5).
 *
 * Recibe la conexión por constructor (Inyección de Dependencias). Se usa DatabaseInterface,
 * el contrato de acceso a datos del proyecto: en producción es PdoDatabase (envuelve el PDO de
 * config/database.php) y en las pruebas FakeDatabase, así que se puede probar sin PostgreSQL.
 * Todas las consultas son preparadas.
 *
 * Los errores de la BD (triggers RN-01/RN-07/RN-08/RN-21, constraints) NO se silencian:
 * se propagan como PDOException para que el controlador los traduzca al usuario.
 */
class CitaRepository
{
    private const COLUMNAS = 'id, paciente_id, odontologo_id, servicio_id, fecha, hora, estado, motivo_cancelacion';

    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    /** Devuelve la Cita con ese id o null si no existe. */
    public function buscarPorId(int $id): ?Cita
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNAS . ' FROM cita WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? Cita::desdeFila($fila) : null;
    }

    /**
     * Persiste el estado, el odontólogo asignado y el motivo de cancelación de una Cita existente.
     *
     * El UPDATE solo se aplica si la cita sigue en el estado con el que fue cargada
     * (control de concurrencia: evita pisar un cambio hecho por otra sesión).
     *
     * @param int|null $recepcionistaId Recepcionista autenticada que gestionó la cita.
     * @return bool true si se actualizó; false si la cita no existe o su estado cambió mientras tanto.
     */
    public function guardarCambioEstado(Cita $cita, ?int $recepcionistaId = null): bool
    {
        if ($cita->getId() === null) {
            throw new InvalidArgumentException('No se puede actualizar una cita que aún no existe en la base de datos.');
        }

        $stmt = $this->db->prepare(
            'UPDATE cita
             SET estado = CAST(:estado AS estado_cita),
                 odontologo_id = :odontologo_id,
                 motivo_cancelacion = :motivo_cancelacion,
                 recepcionista_id = COALESCE(:recepcionista_id, recepcionista_id)
             WHERE id = :id
               AND estado = CAST(:estado_original AS estado_cita)
             RETURNING id'
        );
        $stmt->execute([
            ':estado' => $cita->getEstado(),
            ':odontologo_id' => $cita->getOdontologoId(),
            ':motivo_cancelacion' => $cita->getMotivoCancelacion(),
            ':recepcionista_id' => $recepcionistaId,
            ':id' => $cita->getId(),
            ':estado_original' => $cita->getEstadoOriginal(),
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Todas las citas de un paciente, de la más reciente a la más antigua.
     *
     * @return Cita[]
     */
    public function listarPorPaciente(int $pacienteId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNAS . '
             FROM cita
             WHERE paciente_id = :paciente_id
             ORDER BY fecha DESC, hora DESC, id DESC'
        );
        $stmt->execute([':paciente_id' => $pacienteId]);

        return array_map(
            static fn(array $fila): Cita => Cita::desdeFila($fila),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * Citas cuyo estado esté en la lista indicada, indexadas por id (para cruzarlas con los listados).
     *
     * @param string[] $estados Valores de Cita::ESTADO_*
     * @return array<int, Cita>
     */
    public function listarPorEstados(array $estados): array
    {
        if ($estados === []) {
            return [];
        }

        $marcadores = [];
        $parametros = [];
        foreach (array_values($estados) as $i => $estado) {
            $marcadores[] = 'CAST(:estado' . $i . ' AS estado_cita)';
            $parametros[':estado' . $i] = (string) $estado;
        }

        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNAS . '
             FROM cita
             WHERE estado IN (' . implode(', ', $marcadores) . ')
             ORDER BY fecha, hora, id'
        );
        $stmt->execute($parametros);

        $citas = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $cita = Cita::desdeFila($fila);
            $citas[$cita->getId()] = $cita;
        }

        return $citas;
    }
}
