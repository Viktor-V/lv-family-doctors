<?php

declare(strict_types=1);

namespace App\Domain\Import;

use App\Domain\Region;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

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
        public DateTimeImmutable $importedAt,
        public ?DateTimeImmutable $sourceModifiedAt,
        public ImportVersionStatus $status,
        public int $rowCount,
        public array $validation = [],
    ) {
        if (trim($fileName) === '') {
            throw new InvalidArgumentException('The source file name must not be empty.');
        }

        if (preg_match('/^[a-f0-9]{64}$/', $fileHash) !== 1) {
            throw new InvalidArgumentException('The source file hash must be a lowercase SHA-256 hash.');
        }

        if ($rowCount < 0) {
            throw new InvalidArgumentException('The row count must not be negative.');
        }
    }

    public function withId(int $id): self
    {
        return new self(
            $id,
            $this->region,
            $this->fileName,
            $this->fileHash,
            $this->importedAt,
            $this->sourceModifiedAt,
            $this->status,
            $this->rowCount,
            $this->validation,
        );
    }

    /**
     * @param array<string, mixed> $validation
     */
    public function withResult(int $rowCount, array $validation): self
    {
        return new self(
            $this->id,
            $this->region,
            $this->fileName,
            $this->fileHash,
            $this->importedAt,
            $this->sourceModifiedAt,
            $this->status,
            $rowCount,
            $validation,
        );
    }

    public function activate(): self
    {
        if ($this->status === ImportVersionStatus::Active) {
            return $this;
        }

        if ($this->status !== ImportVersionStatus::Candidate) {
            throw new DomainException('Only a candidate version can be activated.');
        }

        return $this->withStatus(ImportVersionStatus::Active);
    }

    public function markSuperseded(): self
    {
        if ($this->status === ImportVersionStatus::Superseded) {
            return $this;
        }

        if ($this->status !== ImportVersionStatus::Active) {
            throw new DomainException('Only an active version can be superseded.');
        }

        return $this->withStatus(ImportVersionStatus::Superseded);
    }

    public function reopen(): self
    {
        if ($this->status === ImportVersionStatus::Candidate) {
            return $this;
        }

        return $this->withStatus(ImportVersionStatus::Candidate);
    }

    public function reject(): self
    {
        if ($this->status === ImportVersionStatus::Rejected) {
            return $this;
        }

        if ($this->status !== ImportVersionStatus::Candidate) {
            throw new DomainException('Only a candidate version can be rejected.');
        }

        return $this->withStatus(ImportVersionStatus::Rejected);
    }

    public function isActive(): bool
    {
        return $this->status === ImportVersionStatus::Active;
    }

    public function isUsable(): bool
    {
        return $this->status->isUsable();
    }

    private function withStatus(ImportVersionStatus $status): self
    {
        return new self(
            $this->id,
            $this->region,
            $this->fileName,
            $this->fileHash,
            $this->importedAt,
            $this->sourceModifiedAt,
            $status,
            $this->rowCount,
            $this->validation,
        );
    }
}
