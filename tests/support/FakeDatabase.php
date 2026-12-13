<?php

declare(strict_types=1);

/**
 * Test double for the DatabaseInterface / StatementInterface contracts.
 * It never opens a connection, so tests run without config/database.php.
 */
final class FakeStatement implements \Dentix\Core\StatementInterface
{
    public array $executions = [];
    public array $bound = [];

    /** @param list<array<string,mixed>> $rows */
    public function __construct(private array $rows = [], private string $sql = '')
    {
    }

    public function sql(): string
    {
        return $this->sql;
    }

    public function execute(?array $params = null): bool
    {
        $this->executions[] = $params;
        return true;
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $this->bound[] = [$param, $value, $type];
        return true;
    }

    public function fetch(int $mode = PDO::FETCH_ASSOC): mixed
    {
        return array_shift($this->rows) ?? false;
    }

    public function fetchAll(int $mode = PDO::FETCH_ASSOC): array
    {
        $rows = $this->rows;
        $this->rows = [];
        return $rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        $row = array_shift($this->rows);
        if ($row === null) {
            return false;
        }
        $values = array_values($row);
        return $values[$column] ?? false;
    }

    public function rowCount(): int
    {
        return count($this->rows);
    }
}

final class FakeDatabase implements \Dentix\Core\DatabaseInterface
{
    /** @var list<string> */
    public array $queries = [];
    /** @var list<FakeStatement> */
    public array $statements = [];
    /** @var list<array<string,mixed>> */
    private array $rows;

    /** @param list<array<string,mixed>> $rows */
    public function __construct(array $rows = [])
    {
        $this->rows = $rows;
    }

    private function makeStatement(string $sql): FakeStatement
    {
        $this->queries[] = $sql;
        $statement = new FakeStatement($this->rows, $sql);
        $this->statements[] = $statement;
        return $statement;
    }

    public function prepare(string $sql): \Dentix\Core\StatementInterface
    {
        return $this->makeStatement($sql);
    }

    public function query(string $sql): \Dentix\Core\StatementInterface
    {
        return $this->makeStatement($sql);
    }

    public function exec(string $sql): int|false
    {
        $this->queries[] = $sql;
        return 0;
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return '1';
    }

    public function beginTransaction(): bool
    {
        return true;
    }

    public function commit(): bool
    {
        return true;
    }

    public function rollBack(): bool
    {
        return true;
    }
}
