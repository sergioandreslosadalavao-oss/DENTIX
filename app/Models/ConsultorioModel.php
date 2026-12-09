<?php

declare(strict_types=1);

namespace Dentix\Models;

use Dentix\Core\DatabaseInterface;
use PDO;

final class ConsultorioModel
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function existsByName(string $name): bool
    {
        $statement = $this->db->prepare(
            'SELECT id FROM consultorio
             WHERE lower(trim(nombre)) = lower(trim(:nombre))
             LIMIT 1'
        );
        $statement->execute([':nombre' => $name]);
        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function create(string $name): void
    {
        $statement = $this->db->prepare('INSERT INTO consultorio (nombre) VALUES (:nombre)');
        $statement->execute([':nombre' => $name]);
    }

    /** @return array<string,mixed>|false */
    public function findById(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre FROM consultorio WHERE id = :id LIMIT 1'
        );
        $statement->execute([':id' => $id]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function activeOccupant(string $name): string|false
    {
        $statement = $this->db->prepare(
            'SELECT nombre
             FROM odontologo
             WHERE activo IS TRUE
               AND consultorio IS NOT NULL
               AND lower(trim(consultorio)) = lower(trim(:nombre))
             LIMIT 1'
        );
        $statement->execute([':nombre' => $name]);
        $occupant = $statement->fetchColumn();
        return $occupant === false ? false : (string) $occupant;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM consultorio WHERE id = :id');
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }
}
