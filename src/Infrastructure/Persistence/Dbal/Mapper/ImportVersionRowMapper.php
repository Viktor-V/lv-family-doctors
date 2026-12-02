<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal\Mapper;

use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalRowMapping;

/**
 * @implements RowMapper<ImportVersion>
 */
final readonly class ImportVersionRowMapper implements RowMapper
{
    use DbalRowMapping;

    /**
     * @param array<string, mixed> $row
     */
    public function map(array $row): ImportVersion
    {
        $sourceModifiedAt = $this->nullableString($row['source_modified_at'] ?? null);

        return new ImportVersion(
            $this->int($row['id']),
            Region::from($this->string($row['source_key'])),
            $this->string($row['file_name']),
            $this->string($row['file_hash']),
            new \DateTimeImmutable($this->string($row['imported_at'])),
            $sourceModifiedAt === null ? null : new \DateTimeImmutable($sourceModifiedAt),
            ImportVersionStatus::from($this->string($row['status'])),
            $this->int($row['row_count']),
            $this->json($row['validation'] ?? null),
        );
    }
}
