<?php

declare(strict_types=1);

namespace App\Application\Geocoding;

use App\Domain\Address\Address;

final readonly class GeocodeReport
{
    /**
     * @param array<string, int> $statusCounts
     * @param list<Address> $failed
     */
    public function __construct(
        public int $total,
        public array $statusCounts,
        public array $failed,
        public bool $dryRun,
    ) {
    }
}
