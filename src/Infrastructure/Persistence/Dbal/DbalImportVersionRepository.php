<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionRepository;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\Mapper\RowMapper;
use Doctrine\DBAL\Connection;

final readonly class DbalImportVersionRepository implements ImportVersionRepository
{
    /**
     * @param RowMapper<ImportVersion> $mapper
     */
    public function __construct(
        private Connection $connection,
        private RowMapper $mapper,
    ) {
    }

    public function findByRegionAndHash(Region $region, string $fileHash): ?ImportVersion
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM import_version WHERE source_key = ? AND file_hash = ?',
            [$region->value, $fileHash],
        );

        return $row === false ? null : $this->mapper->map($row);
    }

    public function existsByRegionAndHash(Region $region, string $fileHash): bool
    {
        $row = $this->connection->fetchOne(
            'SELECT 1 FROM import_version WHERE source_key = ? AND file_hash = ? LIMIT 1',
            [$region->value, $fileHash],
        );

        return $row !== false;
    }

    public function findActiveByRegion(Region $region): ?ImportVersion
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM import_version WHERE source_key = ? AND status = ? LIMIT 1',
            [$region->value, ImportVersionStatus::Active->value],
        );

        return $row === false ? null : $this->mapper->map($row);
    }

    public function save(ImportVersion $version): ImportVersion
    {
        $row = $this->mapper->toRow($version);

        if ($version->id === null) {
            $this->connection->insert('import_version', $row);

            return $version->withId((int) $this->connection->lastInsertId());
        }

        $this->connection->update('import_version', $row, ['id' => $version->id]);

        return $version;
    }

    public function activate(ImportVersion $version): void
    {
        if ($version->id === null) {
            throw new \InvalidArgumentException('The import version must be saved before activation.');
        }

        $this->connection->beginTransaction();

        try {
            $this->connection->executeStatement(
                'UPDATE import_version SET status = ? WHERE source_key = ? AND status = ? AND id <> ?',
                [
                    ImportVersionStatus::Superseded->value,
                    $version->region->value,
                    ImportVersionStatus::Active->value,
                    $version->id,
                ],
            );
            $this->connection->executeStatement(
                'UPDATE import_version SET status = ? WHERE id = ?',
                [ImportVersionStatus::Active->value, $version->id],
            );
            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();

            throw $exception;
        }
    }

    public function markSuperseded(ImportVersion $version): void
    {
        if ($version->id === null) {
            throw new \InvalidArgumentException('The import version must be saved before it can be superseded.');
        }

        $this->connection->executeStatement(
            'UPDATE import_version SET status = ? WHERE id = ?',
            [ImportVersionStatus::Superseded->value, $version->id],
        );
    }
}
