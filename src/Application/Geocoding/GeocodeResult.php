<?php

declare(strict_types=1);

namespace App\Application\Geocoding;

use App\Domain\Address\GeocodePrecision;

final readonly class GeocodeResult
{
    public function __construct(
        public float $lat,
        public float $lon,
        public GeocodePrecision $precision,
        public string $provider,
    ) {
    }
}
