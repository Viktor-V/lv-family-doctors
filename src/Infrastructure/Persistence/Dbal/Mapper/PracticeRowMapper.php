<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal\Mapper;

use App\Domain\Practice\Practice;
use App\Infrastructure\Persistence\Dbal\DbalRowMapping;
use InvalidArgumentException;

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
            $this->stringList($row['emails'] ?? null),
            $this->nullableString($row['territory'] ?? null),
            $this->nullableInt($row['patients_total'] ?? null),
            $this->nullableInt($row['patients_children'] ?? null),
            $this->nullableStringMap($row['practice_hours'] ?? null),
            $this->nullableStringMap($row['reception_hours'] ?? null),
            $this->json($row['raw_data'] ?? null),
        );
    }

    /**
     * @param Practice $object
     *
     * @return array<string, mixed>
     */
    public function toRow(object $object): array
    {
        if (!$object instanceof Practice) {
            throw new InvalidArgumentException('Expected a Practice instance.');
        }

        return [
            'version_id' => $object->versionId,
            'address_id' => $object->addressId,
            'doctor_name' => $object->doctorName,
            'specialty' => $object->specialty,
            'institution_code' => $object->institutionCode,
            'institution_name' => $object->institutionName,
            'phones' => $this->encodeJson($object->phones),
            'emails' => $this->encodeJson($object->emails),
            'territory' => $object->territory,
            'patients_total' => $object->patientsTotal,
            'patients_children' => $object->patientsChildren,
            'practice_hours' => $this->encodeJson($object->practiceHours),
            'reception_hours' => $this->encodeJson($object->receptionHours),
            'raw_data' => $this->encodeJson($object->rawData),
        ];
    }
}
