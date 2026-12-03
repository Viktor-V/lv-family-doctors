<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Photon;

final readonly class PhotonPlace
{
    public function __construct(
        public float $lat,
        public float $lon,
        public ?string $street,
        public ?string $housenumber,
        public ?string $name,
        public ?string $city,
        public ?string $locality,
        public ?string $district,
        public ?string $county,
        public string $countryCode,
        public ?string $type,
        public ?string $osmValue,
    ) {
    }
}
