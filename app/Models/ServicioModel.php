<?php

declare(strict_types=1);

namespace Dentix\Models;

use Dentix\Core\DatabaseInterface;
use PDO;

final class ServicioModel
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return list<array<string,mixed>> */
    public function allForAdmin(): array
    {
        return $this->db->query('SELECT * FROM servicio ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function allForPublicCatalog(): array
    {
        return $this->db->query(
            'SELECT id, nombre, descripcion, duracion_min, precio
             FROM servicio
             ORDER BY nombre'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|false */
    public function findById(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nombre, descripcion, duracion_min, precio FROM servicio WHERE id = :id'
        );
        $statement->execute([':id' => $id]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM servicio WHERE lower(nombre) = lower(:nombre)';
        $params = [':nombre' => $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptId;
        }

        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    /** @param array{nombre:string,descripcion:string,duracion_min:int,precio:string} $data */
    public function create(array $data): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO servicio (nombre, descripcion, duracion_min, precio)
             VALUES (:nombre, :descripcion, :duracion, :precio)'
        );
        $statement->execute([
            ':nombre' => $data['nombre'],
            ':descripcion' => $data['descripcion'] === '' ? null : $data['descripcion'],
            ':duracion' => $data['duracion_min'],
            ':precio' => $data['precio'],
        ]);
    }

    /** @param array{nombre:string,descripcion:string,duracion_min:int,precio:string} $data */
    public function update(int $id, array $data): bool
    {
        $previousNameStatement = $this->db->prepare('SELECT nombre FROM servicio WHERE id = :id');
        $previousNameStatement->execute([':id' => $id]);
        $previousName = (string) ($previousNameStatement->fetchColumn() ?: '');

        $statement = $this->db->prepare(
            'UPDATE servicio
             SET nombre = :nombre,
                 descripcion = :descripcion,
                 duracion_min = :duracion,
                 precio = :precio
             WHERE id = :id'
        );
        $statement->execute([
            ':nombre' => $data['nombre'],
            ':descripcion' => $data['descripcion'],
            ':duracion' => $data['duracion_min'],
            ':precio' => $data['precio'],
            ':id' => $id,
        ]);

        if ($previousName !== '' && strcasecmp(trim($previousName), trim($data['nombre'])) !== 0) {
            $syncStatement = $this->db->prepare(
                'UPDATE odontologo
                 SET especialidad = :nuevo
                 WHERE lower(trim(especialidad)) = lower(trim(:anterior))'
            );
            $syncStatement->execute([
                ':nuevo' => $data['nombre'],
                ':anterior' => $previousName,
            ]);
        }

        return $this->findById($id) !== false;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM servicio WHERE id = :id');
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }
}
