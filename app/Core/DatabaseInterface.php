<?php

declare(strict_types=1);

namespace Dentix\Core;

/**
 * Minimal database contract for models. PdoDatabase is the production
 * implementation; tests supply a fake that records queries.
 */
interface DatabaseInterface
{
    public function prepare(string $sql): StatementInterface;

    public function query(string $sql): StatementInterface;

    public function exec(string $sql): int|false;

    public function lastInsertId(?string $name = null): string|false;

    public function beginTransaction(): bool;

    public function commit(): bool;

    public function rollBack(): bool;
}
