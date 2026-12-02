<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal\Mapper;

use App\Domain\Practice\Practice;
use App\Infrastructure\Persistence\Dbal\DbalRowMapping;

/**
 * @implements RowMapper<Practice>
 */
final readonly class PracticeRowMapper implements RowMapper
{
    use DbalRowMapping;

    /**
     * @param array<string, mixed> $row
     */
    public function map(array $row): Practice
    {
        return new Practice(
            $this->int($row['id']),
            $this->int($row['version_id']),
            $this->nullableInt($row['address_id'] ?? null),
            $this->string($row['doctor_name']),
            $this->nullableString($row['specialty'] ?? null),
            $this->nullableString($row['institution_code'] ?? null),
            $this->nullableString($row['institution_name'] ?? null),
            $this->stringList($row['phones'] ?? null),
            $this->nullableString($row['email'] ?? null),
            $this->nullableString($row['territory'] ?? null),
            $this->nullableInt($row['patients_total'] ?? null),
            $this->nullableInt($row['patients_children'] ?? null),
            $this->nullableStringMap($row['practice_hours'] ?? null),
            $this->nullableStringMap($row['reception_hours'] ?? null),
            $this->json($row['raw_data'] ?? null),
        );
    }
}
