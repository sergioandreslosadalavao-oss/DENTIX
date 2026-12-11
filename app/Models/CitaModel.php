<?php

declare(strict_types=1);

namespace Dentix\Models;

use Dentix\Core\DatabaseInterface;
use PDO;
use PDOException;

final class CitaModel
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return list<array<string,mixed>> */
    public function pendingAppointments(): array
    {
        try {
            return $this->db->query(
                "SELECT cita_id AS id, fecha, hora, paciente AS paciente_nombre, cedula,
                        servicio AS servicio_nombre, odontologo_id
                 FROM v_agenda_dia
                 WHERE estado = 'pendiente'
                 ORDER BY fecha, hora, cita_id"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return $this->db->query(
                "SELECT c.id, c.fecha, c.hora, p.nombre AS paciente_nombre, p.cedula,
                        s.nombre AS servicio_nombre, o.id AS odontologo_id
                 FROM cita c
                 JOIN paciente p ON p.id = c.paciente_id
                 JOIN servicio s ON s.id = c.servicio_id
                 LEFT JOIN odontologo o ON o.id = c.odontologo_id
                 WHERE c.estado = 'pendiente'
                 ORDER BY c.fecha, c.hora, c.id"
            )->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    /** @return list<array<string,mixed>> */
    public function confirmedAppointments(): array
    {
        try {
            return $this->db->query(
                "SELECT cita_id AS id, fecha, hora, paciente AS paciente_nombre, cedula,
                        servicio AS servicio_nombre, odontologo AS odontologo_nombre,
                        odontologo_especialidad
                 FROM v_agenda_dia
                 WHERE estado = 'confirmada' AND odontologo_id IS NOT NULL
                 ORDER BY fecha DESC, hora DESC, cita_id DESC"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return $this->db->query(
                "SELECT c.id, c.fecha, c.hora, p.nombre AS paciente_nombre, p.cedula,
                        s.nombre AS servicio_nombre, o.nombre AS odontologo_nombre,
                        o.especialidad AS odontologo_especialidad
                 FROM cita c
                 JOIN paciente p ON p.id = c.paciente_id
                 JOIN servicio s ON s.id = c.servicio_id
                 JOIN odontologo o ON o.id = c.odontologo_id
                 WHERE c.estado = 'confirmada' AND c.odontologo_id IS NOT NULL
                 ORDER BY c.fecha DESC, c.hora DESC, c.id DESC"
            )->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    /** @return list<array<string,mixed>> */
    public function activeOdontologists(): array
    {
        return $this->db->query(
            'SELECT id, nombre, especialidad
             FROM odontologo
             WHERE activo IS TRUE
             ORDER BY nombre'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|false */
    public function findActiveOdontologist(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre, especialidad FROM odontologo WHERE id = ? AND activo IS TRUE'
        );
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|false */
    public function appointmentForAssignment(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT c.fecha, s.nombre AS servicio_nombre
             FROM cita c
             INNER JOIN servicio s ON s.id = c.servicio_id
             WHERE c.id = ?
             LIMIT 1'
        );
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function odontologistHasAppointment(int $odontologistId, string $date, int $exceptId): bool
    {
        $statement = $this->db->prepare(
            "SELECT id FROM cita
             WHERE odontologo_id = ?
               AND fecha = ?
               AND id <> ?
               AND estado IN ('confirmada', 'completada')
             LIMIT 1"
        );
        $statement->execute([$odontologistId, $date, $exceptId]);
        return (bool) $statement->fetchColumn();
    }

    public function confirmPending(int $appointmentId, int $odontologistId, int $receptionistId): bool
    {
        \Cita::validarIdentificadores($appointmentId, $odontologistId, $receptionistId);

        $statement = $this->db->prepare(
            "UPDATE cita
             SET odontologo_id = ?, estado = 'confirmada', recepcionista_id = ?
             WHERE id = ? AND estado = 'pendiente'
             RETURNING id"
        );
        $statement->execute([$odontologistId, $receptionistId, $appointmentId]);
        return (bool) $statement->fetchColumn();
    }

    public function cancel(int $id, string $reason, int $receptionistId): bool
    {
        \Cita::validarMotivoCancelacion($reason);

        $statement = $this->db->prepare(
            "UPDATE cita
             SET estado = 'cancelada',
                 motivo_cancelacion = :motivo_cancelacion,
                 recepcionista_id = :recepcionista_id
             WHERE id = :id
               AND estado IN ('pendiente', 'confirmada')
             RETURNING id"
        );
        $statement->execute([
            ':motivo_cancelacion' => substr($reason, 0, 200),
            ':recepcionista_id' => $receptionistId,
            ':id' => $id,
        ]);
        return (bool) $statement->fetchColumn();
    }

    public function markNoShow(int $id, int $receptionistId): bool
    {
        \Cita::validarIdentificadores($id, $receptionistId);

        $statement = $this->db->prepare(
            "UPDATE cita
             SET estado = 'no_show',
                 recepcionista_id = :recepcionista_id
             WHERE id = :id
               AND estado = 'confirmada'
             RETURNING id"
        );
        $statement->execute([
            ':recepcionista_id' => $receptionistId,
            ':id' => $id,
        ]);
        return (bool) $statement->fetchColumn();
    }
}
