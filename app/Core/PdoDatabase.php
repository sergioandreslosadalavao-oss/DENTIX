<?php

declare(strict_types=1);

namespace Dentix\Core;

/**
 * Production DatabaseInterface implementation wrapping the existing PDO
 * connection created by config/database.php.
 */
final class PdoDatabase implements DatabaseInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function prepare(string $sql): StatementInterface
    {
        $statement = $this->pdo->prepare($sql);
        if ($statement === false) {
            throw new \RuntimeException('Unable to prepare statement: ' . $sql);
        }
        return new PdoStatement($statement);
    }

    public function query(string $sql): StatementInterface
    {
        $statement = $this->pdo->query($sql);
        if ($statement === false) {
            throw new \RuntimeException('Unable to execute query: ' . $sql);
        }
        return new PdoStatement($statement);
    }

    public function exec(string $sql): int|false
    {
        return $this->pdo->exec($sql);
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return $this->pdo->lastInsertId($name);
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }
}
