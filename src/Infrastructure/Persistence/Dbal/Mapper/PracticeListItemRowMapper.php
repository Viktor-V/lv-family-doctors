<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal\Mapper;

use App\Application\Practice\PracticeListItem;
use App\Application\Practice\SpecialtyResolver;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalRowMapping;

final readonly class PracticeListItemRowMapper
{
    use DbalRowMapping;

    public function __construct(private SpecialtyResolver $specialties)
    {
    }

    /**
     * @param array<string, mixed> $row
     */
    public function map(array $row): PracticeListItem
    {
        $specialty = $this->nullableString($row['specialty'] ?? null);

        return new PracticeListItem(
            $this->int($row['id']),
            Region::from($this->string($row['source_key'])),
            $this->string($row['doctor_name']),
            $specialty,
            $this->specialties->key($specialty),
            $this->nullableString($row['institution_name'] ?? null),
            $this->string($row['raw_address']),
            $this->nullableString($row['territory'] ?? null),
            $this->stringList($row['phones'] ?? null),
            $this->stringList($row['emails'] ?? null),
            $this->nullableInt($row['patients_total'] ?? null),
            $this->nullableInt($row['patients_children'] ?? null),
            $this->nullableStringMap($row['practice_hours'] ?? null),
            $this->nullableStringMap($row['reception_hours'] ?? null),
            $this->nullableFloat($row['lat'] ?? null),
            $this->nullableFloat($row['lon'] ?? null),
        );
    }
}
