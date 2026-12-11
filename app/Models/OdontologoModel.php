<?php

declare(strict_types=1);

namespace Dentix\Models;

use Dentix\Core\DatabaseInterface;
use PDO;
use PDOException;

final class OdontologoModel
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return array<string,mixed>|false */
    public function findActiveByEmail(string $email): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre, especialidad, consultorio, password_hash
             FROM odontologo
             WHERE LOWER(email) = LOWER(?) AND activo = TRUE
             LIMIT 1'
        );
        $statement->execute([$email]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function recordLogin(int $id): void
    {
        $statement = $this->db->prepare(
            'UPDATE odontologo SET ultimo_acceso = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $statement->execute([$id]);
    }

    /** @return array<string,mixed>|false */
    public function findById(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre, especialidad, consultorio, slug_publico, email, activo
             FROM odontologo
             WHERE id = :id'
        );
        $statement->execute([':id' => $id]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM odontologo WHERE slug_publico = :slug';
        $params = [':slug' => $slug];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptId;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (bool) $statement->fetchColumn();
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM odontologo WHERE lower(email) = lower(:email)';
        $params = [':email' => $email];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptId;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (bool) $statement->fetchColumn();
    }

    public function activeRoomOccupant(string $room, ?int $exceptId = null): string|false
    {
        $sql = 'SELECT nombre FROM odontologo
                WHERE lower(trim(consultorio)) = lower(trim(:consultorio))
                  AND activo IS TRUE';
        $params = [':consultorio' => $room];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptId;
        }
        $sql .= ' LIMIT 1';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $occupant = $statement->fetchColumn();
        return $occupant === false ? false : (string) $occupant;
    }

    public function create(
        string $name,
        string $specialty,
        ?string $room,
        string $slug,
        string $email,
        string $passwordHash
    ): void {
        $statement = $this->db->prepare(
            'INSERT INTO odontologo
                (nombre, especialidad, consultorio, slug_publico, email, password_hash, activo)
             VALUES
                (:nombre, :especialidad, :consultorio, :slug, :email, :password_hash, TRUE)'
        );
        $statement->execute([
            ':nombre' => $name,
            ':especialidad' => $specialty,
            ':consultorio' => $room,
            ':slug' => $slug,
            ':email' => $email,
            ':password_hash' => $passwordHash,
        ]);
    }

    public function update(
        int $id,
        string $name,
        string $specialty,
        ?string $room,
        string $slug,
        string $email,
        bool $active
    ): bool {
        $statement = $this->db->prepare(
            'UPDATE odontologo
             SET nombre = :nombre,
                 especialidad = :especialidad,
                 consultorio = :consultorio,
                 slug_publico = :slug,
                 email = :email,
                 activo = :activo
             WHERE id = :id'
        );
        $statement->execute([
            ':nombre' => $name,
            ':especialidad' => $specialty,
            ':consultorio' => $room,
            ':slug' => $slug,
            ':email' => $email,
            ':activo' => $active,
            ':id' => $id,
        ]);
        return $this->findById($id) !== false;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM odontologo WHERE id = :id');
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }

    /** @return list<array<string,mixed>> */
    public function agenda(int $id): array
    {
        $statement = $this->db->prepare(
            "SELECT c.id, c.fecha, c.hora, c.motivo,
                    p.nombre AS paciente_nombre, p.cedula AS paciente_cedula,
                    p.telefono AS paciente_telefono, p.alergias AS paciente_alergias,
                    s.nombre AS servicio_nombre, s.duracion_min
             FROM cita c
             INNER JOIN paciente p ON p.id = c.paciente_id
             INNER JOIN servicio s ON s.id = c.servicio_id
             WHERE c.odontologo_id = ?
               AND c.estado = 'confirmada'
             ORDER BY c.fecha ASC, c.hora ASC"
        );
        $statement->execute([$id]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function completedAppointments(int $id): array
    {
        $statement = $this->db->prepare(
            "SELECT c.id, c.fecha, c.hora,
                    p.nombre AS paciente_nombre, p.cedula AS paciente_cedula,
                    s.nombre AS servicio_nombre,
                    dc.detalle, dc.procedimiento, dc.nota_clinica, dc.fecha_salida,
                    dc.hora_salida, dc.creado_en AS detalle_fecha
             FROM cita c
             INNER JOIN paciente p ON p.id = c.paciente_id
             INNER JOIN servicio s ON s.id = c.servicio_id
             LEFT JOIN detalle_cita dc ON dc.cita_id = c.id
             WHERE c.odontologo_id = ?
               AND c.estado = 'completada'
             ORDER BY COALESCE(dc.creado_en, c.creado_en) DESC, c.fecha DESC, c.hora DESC"
        );
        $statement->execute([$id]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function finishAppointment(
        int $appointmentId,
        int $odontologistId,
        string $detail,
        string $procedure,
        string $clinicalNote,
        string $exitDate,
        string $exitTime
    ): bool {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                "UPDATE cita
                 SET estado = 'completada'
                 WHERE id = ?
                   AND odontologo_id = ?
                   AND estado = 'confirmada'
                 RETURNING servicio_id"
            );
            $statement->execute([$appointmentId, $odontologistId]);
            $serviceId = $statement->fetchColumn();
            if (!$serviceId) {
                $this->db->rollBack();
                return false;
            }

            $detailStatement = $this->db->prepare(
                'INSERT INTO detalle_cita
                    (cita_id, servicio_id, detalle, procedimiento, nota_clinica, fecha_salida, hora_salida)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $detailStatement->execute([
                $appointmentId,
                $serviceId,
                $detail,
                $procedure,
                $clinicalNote !== '' ? $clinicalNote : 'Sin novedades o problemáticas reportadas.',
                $exitDate,
                $exitTime,
            ]);
            $this->db->commit();
            return true;
        } catch (PDOException $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /** @return list<array<string,mixed>> */
    public function completedHistory(int $id): array
    {
        try {
            $statement = $this->db->prepare(
                "SELECT cita_id AS id, fecha, hora,
                        paciente AS paciente_nombre, paciente_cedula,
                        paciente_telefono, alergias AS paciente_alergias,
                        servicio AS servicio_nombre, duracion_min,
                        detalle, procedimiento, nota_clinica, fecha_salida, hora_salida, detalle_fecha
                 FROM v_historial_paciente
                 WHERE odontologo_id = ?
                   AND estado = 'completada'
                 ORDER BY detalle_fecha DESC, fecha DESC, hora DESC"
            );
            $statement->execute([$id]);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            $statement = $this->db->prepare(
                "SELECT c.id, c.fecha, c.hora,
                        p.nombre AS paciente_nombre, p.cedula AS paciente_cedula,
                        p.telefono AS paciente_telefono, p.alergias AS paciente_alergias,
                        s.nombre AS servicio_nombre, s.duracion_min,
                        dc.detalle, dc.procedimiento, dc.nota_clinica, dc.fecha_salida,
                        dc.hora_salida, dc.creado_en AS detalle_fecha
                 FROM cita c
                 INNER JOIN paciente p ON p.id = c.paciente_id
                 INNER JOIN servicio s ON s.id = c.servicio_id
                 LEFT JOIN detalle_cita dc ON dc.cita_id = c.id
                 WHERE c.odontologo_id = ?
                   AND c.estado = 'completada'
                 ORDER BY COALESCE(dc.creado_en, c.creado_en) DESC, c.fecha DESC, c.hora DESC"
            );
            $statement->execute([$id]);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    /** @return list<array<string,mixed>> */
    public function allWithAvailability(string $date, string $time): array
    {
        $statement = $this->db->prepare(
            "SELECT o.*,
                    COUNT(c.id) FILTER (
                        WHERE c.fecha = :fecha_hoy::date
                          AND :hora_actual::time >= c.hora
                          AND :hora_actual::time < (c.hora + (COALESCE(s.duracion_min, 30) || ' minutes')::interval)
                    ) AS en_cita_ahora,
                    COUNT(c.id) FILTER (WHERE c.fecha = :fecha_hoy::date) AS citas_hoy,
                    COUNT(c.id) FILTER (WHERE c.fecha > :fecha_hoy::date) AS citas_futuras
             FROM odontologo o
             LEFT JOIN cita c ON c.odontologo_id = o.id AND c.estado = 'confirmada'
             LEFT JOIN servicio s ON s.id = c.servicio_id
             GROUP BY o.id
             ORDER BY o.id ASC"
        );
        $statement->execute([':fecha_hoy' => $date, ':hora_actual' => $time]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
