<?php

declare(strict_types=1);

namespace App\Application\Import;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class DownloadedImportFile
{
    public function __construct(
        public string $temporaryPath,
        public string $fileHash,
        public int $size,
        public ?DateTimeImmutable $sourceModifiedAt,
    ) {
        if (preg_match('/^[a-f0-9]{64}$/', $fileHash) !== 1) {
            throw new InvalidArgumentException('The downloaded file hash must be a lowercase SHA-256 hash.');
        }

        if ($size <= 0) {
            throw new InvalidArgumentException('The downloaded file must not be empty.');
        }
    }
}
