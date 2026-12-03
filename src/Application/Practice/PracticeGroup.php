<?php

declare(strict_types=1);

namespace App\Application\Practice;

final readonly class PracticeGroup
{
    /**
     * @param list<PracticeListItem> $practices
     */
    public function __construct(
        public string $label,
        public array $practices,
    ) {
    }
}
