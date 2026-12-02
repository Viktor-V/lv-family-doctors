<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Domain\Practice\Practice;
use App\Domain\Practice\PracticeRepository;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(PracticeRepository::class)]
final readonly class DbalPracticeRepository implements PracticeRepository
{
    use DbalRowMapping;

    public function __construct(private Connection $connection)
    {
    }

    public function findById(int $id): ?Practice
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM practices WHERE id = ?',
            [$id],
        );

        return $row === false ? null : $this->map($row);
    }

    /**
     * @return list<Practice>
     */
    public function findByVersionId(int $versionId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM practices WHERE version_id = ? ORDER BY doctor_name, id',
            [$versionId],
        );

        $practices = [];

        foreach ($rows as $row) {
            $practices[] = $this->map($row);
        }

        return $practices;
    }

    public function save(Practice $practice): Practice
    {
        $parameters = [
            'version_id' => $practice->versionId,
            'address_id' => $practice->addressId,
            'doctor_name' => $practice->doctorName,
            'specialty' => $practice->specialty,
            'institution_code' => $practice->institutionCode,
            'institution_name' => $practice->institutionName,
            'phones' => $this->encodeJson($practice->phones),
            'email' => $practice->email,
            'territory' => $practice->territory,
            'patients_total' => $practice->patientsTotal,
            'patients_children' => $practice->patientsChildren,
            'practice_hours' => $this->encodeJson($practice->practiceHours),
            'reception_hours' => $this->encodeJson($practice->receptionHours),
            'raw_data' => $this->encodeJson($practice->rawData),
        ];

        if ($practice->id === null) {
            $this->connection->executeStatement(
                <<<'SQL'
                    INSERT INTO practices
                        (version_id, address_id, doctor_name, specialty, institution_code, institution_name, phones, email, territory, patients_total, patients_children, practice_hours, reception_hours, raw_data)
                    VALUES
                        (:version_id, :address_id, :doctor_name, :specialty, :institution_code, :institution_name, :phones, :email, :territory, :patients_total, :patients_children, :practice_hours, :reception_hours, :raw_data)
                    SQL,
                $parameters,
            );

            return $practice->withId((int) $this->connection->lastInsertId());
        }

        $this->connection->executeStatement(
            <<<'SQL'
                UPDATE practices SET
                    version_id = :version_id,
                    address_id = :address_id,
                    doctor_name = :doctor_name,
                    specialty = :specialty,
                    institution_code = :institution_code,
                    institution_name = :institution_name,
                    phones = :phones,
                    email = :email,
                    territory = :territory,
                    patients_total = :patients_total,
                    patients_children = :patients_children,
                    practice_hours = :practice_hours,
                    reception_hours = :reception_hours,
                    raw_data = :raw_data
                WHERE id = :id
                SQL,
            $parameters + ['id' => $practice->id],
        );

        return $practice;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function map(array $row): Practice
    {
        return new Practice(
            id: $this->int($row['id']),
            versionId: $this->int($row['version_id']),
            addressId: $this->nullableInt($row['address_id'] ?? null),
            doctorName: $this->string($row['doctor_name']),
            specialty: $this->nullableString($row['specialty'] ?? null),
            institutionCode: $this->nullableString($row['institution_code'] ?? null),
            institutionName: $this->nullableString($row['institution_name'] ?? null),
            phones: $this->stringList($row['phones'] ?? null),
            email: $this->nullableString($row['email'] ?? null),
            territory: $this->nullableString($row['territory'] ?? null),
            patientsTotal: $this->nullableInt($row['patients_total'] ?? null),
            patientsChildren: $this->nullableInt($row['patients_children'] ?? null),
            practiceHours: $this->nullableStringMap($row['practice_hours'] ?? null),
            receptionHours: $this->nullableStringMap($row['reception_hours'] ?? null),
            rawData: $this->json($row['raw_data'] ?? null),
        );
    }
}
