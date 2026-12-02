<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal\Mapper;

/**
 * Persistence adapter contract: maps between database rows and domain objects.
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

    /**
     * @param T $object
     *
     * @return array<string, mixed>
     */
    public function toRow(object $object): array;
}
