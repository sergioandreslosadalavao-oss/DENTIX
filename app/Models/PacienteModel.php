<?php

declare(strict_types=1);

namespace Dentix\Models;

use Dentix\Core\DatabaseInterface;
use PDO;

final class PacienteModel
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return array<string,mixed>|false */
    public function findByCedulaForRegistration(string $cedula): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre, telefono, email, fecha_nac, alergias, password_hash
             FROM paciente
             WHERE cedula = ?
             LIMIT 1'
        );
        $statement->execute([$cedula]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function activatePreRegistered(
        int $id,
        string $passwordHash,
        string $fechaNac,
        string $allergies
    ): bool {
        $statement = $this->db->prepare(
            'UPDATE paciente
             SET password_hash = ?,
                 fecha_nac = COALESCE(fecha_nac, ?),
                 alergias = ?
             WHERE id = ? AND password_hash IS NULL'
        );
        $statement->execute([$passwordHash, $fechaNac, $allergies, $id]);
        return $statement->rowCount() === 1;
    }

    public function ensureNameFormatConstraint(string $name): void
    {
        if (!preg_match('/( de | del | la | las | los | y | da | do | dos |Mc|Mac|[\'-])/u', $name)) {
            return;
        }

        $this->db->exec("
            ALTER TABLE paciente DROP CONSTRAINT IF EXISTS ck_paciente_nombre_formato;
            ALTER TABLE paciente ADD CONSTRAINT ck_paciente_nombre_formato CHECK (
                nombre ~ '^((Mc|Mac|[A-ZÁÉÍÓÚÜÑ][''-])?[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+(-[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+)*)( ((de|del|la|las|los|y|da|do|dos) )*((Mc|Mac|[A-ZÁÉÍÓÚÜÑ][''-])?[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+(-[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+)*))*$'
            );
        ");
    }

    public function createAccount(
        string $name,
        string $cedula,
        string $phone,
        string $email,
        string $birthDate,
        string $allergies,
        string $passwordHash
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO paciente (nombre, cedula, telefono, email, fecha_nac, alergias, password_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             RETURNING id'
        );
        $statement->execute([$name, $cedula, $phone, $email, $birthDate, $allergies, $passwordHash]);
        return (int) $statement->fetchColumn();
    }

    /** @return array<string,mixed>|false */
    public function findLoginByCedula(string $cedula): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre, password_hash FROM paciente WHERE cedula = ? LIMIT 1'
        );
        $statement->execute([$cedula]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|false */
    public function findProfile(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre, cedula, telefono, email, fecha_nac, alergias
             FROM paciente
             WHERE id = ?'
        );
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function appointments(int $patientId): array
    {
        $statement = $this->db->prepare(
            "SELECT c.id, c.fecha, c.hora, c.estado::text AS estado,
                    c.motivo, c.motivo_cancelacion,
                    s.nombre AS servicio_nombre,
                    o.nombre AS odontologo_nombre,
                    o.especialidad AS odontologo_especialidad
             FROM cita c
             JOIN servicio s ON s.id = c.servicio_id
             LEFT JOIN odontologo o ON o.id = c.odontologo_id
             WHERE c.paciente_id = ?
             ORDER BY c.fecha DESC, c.hora DESC, c.id DESC"
        );
        $statement->execute([$patientId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateAllergies(int $patientId, string $allergies): void
    {
        $statement = $this->db->prepare('UPDATE paciente SET alergias = :alergias WHERE id = :id');
        $statement->execute([':alergias' => $allergies, ':id' => $patientId]);
    }

    /** @param array{name:string,phone:string,email:?string,birthDate:?string,allergies:string} $data */
    public function updateProfile(int $patientId, array $data, ?string $passwordHash): void
    {
        if ($passwordHash !== null) {
            $statement = $this->db->prepare(
                'UPDATE paciente
                 SET nombre = :nombre,
                     telefono = :telefono,
                     email = :email,
                     fecha_nac = :fecha_nac,
                     alergias = :alergias,
                     password_hash = :password_hash
                 WHERE id = :id'
            );
        } else {
            $statement = $this->db->prepare(
                'UPDATE paciente
                 SET nombre = :nombre,
                     telefono = :telefono,
                     email = :email,
                     fecha_nac = :fecha_nac,
                     alergias = :alergias
                 WHERE id = :id'
            );
        }

        $statement->execute([
            ':nombre' => $data['name'],
            ':telefono' => $data['phone'],
            ':email' => $data['email'],
            ':fecha_nac' => $data['birthDate'],
            ':alergias' => $data['allergies'],
            ...($passwordHash !== null ? [':password_hash' => $passwordHash] : []),
            ':id' => $patientId,
        ]);
    }

    /** @return array<string,mixed>|false */
    public function findBasic(int $id): array|false
    {
        $statement = $this->db->prepare('SELECT id, nombre FROM paciente WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function allServices(): array
    {
        return $this->db->query('SELECT id, nombre FROM servicio ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function serviceExists(int $serviceId): bool
    {
        $statement = $this->db->prepare('SELECT id FROM servicio WHERE id = ?');
        $statement->execute([$serviceId]);
        return (bool) $statement->fetchColumn();
    }

    /** @return array<string,mixed>|false */
    public function nearestAppointment(int $patientId, string $date): array|false
    {
        $statement = $this->db->prepare(
            "SELECT fecha
             FROM cita
             WHERE paciente_id = ?
               AND estado IN ('pendiente', 'confirmada', 'completada')
               AND ABS(fecha - ?::date) < 5
             LIMIT 1"
        );
        $statement->execute([$patientId, $date]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function requestAppointment(int $patientId, int $serviceId, string $date, string $time): void
    {
        $statement = $this->db->prepare(
            "INSERT INTO cita (paciente_id, odontologo_id, servicio_id, fecha, hora, estado)
             VALUES (?, NULL, ?, ?, ?, 'pendiente')"
        );
        $statement->execute([$patientId, $serviceId, $date, $time]);
    }

    /** @return list<array<string,mixed>> */
    public function allPatients(): array
    {
        return $this->db->query(
            'SELECT id, nombre, cedula, telefono, email, fecha_nac, alergias
             FROM paciente
             ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM paciente WHERE id = :id');
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }
}
