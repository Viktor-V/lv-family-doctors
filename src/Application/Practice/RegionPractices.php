<?php

declare(strict_types=1);

namespace App\Application\Practice;

use App\Domain\Region;

final readonly class RegionPractices
{
    /**
     * @param list<PracticeGroup> $groups
     */
    public function __construct(
        public Region $region,
        public array $groups,
        public int $count,
    ) {
    }
}
