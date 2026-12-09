<?php

declare(strict_types=1);

namespace Dentix\Core;

use PDO;

/** Adapts a native PDOStatement to StatementInterface. */
final class PdoStatement implements StatementInterface
{
    public function __construct(private readonly \PDOStatement $statement)
    {
    }

    public function execute(?array $params = null): bool
    {
        return $params === null
            ? $this->statement->execute()
            : $this->statement->execute($params);
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        return $this->statement->bindValue($param, $value, $type);
    }

    public function fetch(int $mode = PDO::FETCH_ASSOC): mixed
    {
        return $this->statement->fetch($mode);
    }

    public function fetchAll(int $mode = PDO::FETCH_ASSOC): array
    {
        return $this->statement->fetchAll($mode);
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->statement->fetchColumn($column);
    }

    public function rowCount(): int
    {
        return $this->statement->rowCount();
    }
}
