<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal\Mapper;

/**
 * Persistence adapter contract: maps a database row to a domain object.
 *
 * @template T of object
 */
interface RowMapper
{
    /**
     * @param array<string, mixed> $row
     *
     * @return T
     */
    public function map(array $row): object;
}
