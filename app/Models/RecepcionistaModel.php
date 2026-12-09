<?php

declare(strict_types=1);

namespace Dentix\Models;

use Dentix\Core\DatabaseInterface;
use PDO;

final class RecepcionistaModel
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return array<string,mixed>|false */
    public function findActiveByEmail(string $email): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre, email, password_hash
             FROM recepcionista
             WHERE LOWER(email) = LOWER(?) AND activo = TRUE
             LIMIT 1'
        );
        $statement->execute([$email]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->db->prepare('SELECT id FROM recepcionista WHERE email = ?');
        $statement->execute([$email]);
        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function create(string $name, string $phone, string $email, string $passwordHash): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO recepcionista (nombre, telefono, email, password_hash)
             VALUES (?, ?, ?, ?) RETURNING id'
        );
        $statement->execute([$name, $phone, $email, $passwordHash]);
        $statement->fetchColumn();
    }
}
