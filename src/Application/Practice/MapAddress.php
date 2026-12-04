<?php

declare(strict_types=1);

namespace App\Application\Practice;

final readonly class MapAddress
{
    /**
     * @param list<MapPractice> $practices
     */
    public function __construct(
        public int $id,
        public string $address,
        public float $lat,
        public float $lon,
        public array $practices,
        public ?string $precision = null,
    ) {
    }
}
