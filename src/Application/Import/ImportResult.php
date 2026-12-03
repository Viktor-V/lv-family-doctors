<?php

declare(strict_types=1);

namespace App\Application\Import;

use App\Domain\Region;

final readonly class ImportResult
{
    /**
     * @param list<array{row: int, message: string}> $warnings
     */
    public function __construct(
        public Region $region,
        public int $rowsTotal,
        public int $rowsImported,
        public int $rowsSkipped,
        public array $warnings,
    ) {
    }
}
