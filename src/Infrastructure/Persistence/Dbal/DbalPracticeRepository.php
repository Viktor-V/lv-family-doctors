<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Domain\Practice\Practice;
use App\Domain\Practice\PracticeRepository;
use App\Infrastructure\Persistence\Dbal\Mapper\RowMapper;
use Doctrine\DBAL\Connection;

final readonly class DbalPracticeRepository implements PracticeRepository
{
    /**
     * @param RowMapper<Practice> $mapper
     */
    public function __construct(
        private Connection $connection,
        private RowMapper $mapper,
    ) {
    }

    public function findById(int $id): ?Practice
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM practices WHERE id = ?',
            [$id],
        );

        return $row === false ? null : $this->mapper->map($row);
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
            $practices[] = $this->mapper->map($row);
        }

        return $practices;
    }

    public function deleteByVersionId(int $versionId): void
    {
        $this->connection->executeStatement('DELETE FROM practices WHERE version_id = ?', [$versionId]);
    }

    public function save(Practice $practice): Practice
    {
        $row = $this->mapper->toRow($practice);

        if ($practice->id === null) {
            $this->connection->insert('practices', $row);

            return $practice->withId((int) $this->connection->lastInsertId());
        }

        $this->connection->update('practices', $row, ['id' => $practice->id]);

        return $practice;
    }
}
