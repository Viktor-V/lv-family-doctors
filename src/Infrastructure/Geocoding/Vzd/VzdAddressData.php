<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Vzd;

final readonly class VzdAddressData
{
    /**
     * @param array<string, array{0: float, 1: float}> $exact
     * @param array<string, array{0: float, 1: float}> $secondary
     * @param array<string, array{0: float, 1: float}> $centroids
     */
    public function __construct(
        public array $exact,
        public array $secondary,
        public array $centroids,
    ) {
    }
}
