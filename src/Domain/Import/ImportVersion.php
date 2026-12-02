<?php

declare(strict_types=1);

namespace App\Domain\Import;

use App\Domain\Region;

final readonly class ImportVersion
{
    /**
     * @param array<string, mixed> $validation
     */
    public function __construct(
        public ?int $id,
        public Region $region,
        public string $fileName,
        public string $fileHash,
        public \DateTimeImmutable $importedAt,
        public ?\DateTimeImmutable $sourceModifiedAt,
        public ImportVersionStatus $status,
        public int $rowCount,
        public array $validation = [],
    ) {
        if (trim($fileName) === '') {
            throw new \InvalidArgumentException('The source file name must not be empty.');
        }

        if (preg_match('/^[a-f0-9]{64}$/', $fileHash) !== 1) {
            throw new \InvalidArgumentException('The source file hash must be a lowercase SHA-256 hash.');
        }

        if ($rowCount < 0) {
            throw new \InvalidArgumentException('The row count must not be negative.');
        }
    }

    public function withId(int $id): self
    {
        return new self(
            id: $id,
            region: $this->region,
            fileName: $this->fileName,
            fileHash: $this->fileHash,
            importedAt: $this->importedAt,
            sourceModifiedAt: $this->sourceModifiedAt,
            status: $this->status,
            rowCount: $this->rowCount,
            validation: $this->validation,
        );
    }

    public function isActive(): bool
    {
        return $this->status === ImportVersionStatus::Active;
    }

    public function isUsable(): bool
    {
        return $this->status->isUsable();
    }
}
