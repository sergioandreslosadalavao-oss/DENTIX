<?php

declare(strict_types=1);

namespace Dentix\Core;

use PDO;

/**
 * The statement surface actually used by DENTIX (execute/fetch/fetchAll/
 * fetchColumn/bindValue/rowCount). Kept small so models can be tested without
 * a live PostgreSQL connection.
 */
interface StatementInterface
{
    public function execute(?array $params = null): bool;

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool;

    public function fetch(int $mode = PDO::FETCH_ASSOC): mixed;

    public function fetchAll(int $mode = PDO::FETCH_ASSOC): array;

    public function fetchColumn(int $column = 0): mixed;

    public function rowCount(): int;
}
