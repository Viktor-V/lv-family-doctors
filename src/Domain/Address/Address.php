<?php

declare(strict_types=1);

namespace App\Domain\Address;

use App\Domain\Region;

final readonly class Address
{
    public function __construct(
        public ?int $id,
        public string $normalizedAddress,
        public string $rawAddress,
        public ?string $city,
        public ?Region $region,
        public ?float $lat,
        public ?float $lon,
        public GeocodeStatus $geocodeStatus,
        public ?GeocodePrecision $geocodePrecision,
        public ?string $geocodeProvider,
        public ?\DateTimeImmutable $geocodedAt,
    ) {
        $this->assertAddress($normalizedAddress, $rawAddress);
        $this->assertCoordinates($lat, $lon);
        $this->assertGeocodeStatus($geocodeStatus, $lat, $lon);
    }

    private function assertAddress(string $normalizedAddress, string $rawAddress): void
    {
        if (trim($normalizedAddress) === '') {
            throw new \InvalidArgumentException('The normalized address must not be empty.');
        }

        if (trim($rawAddress) === '') {
            throw new \InvalidArgumentException('The raw address must not be empty.');
        }
    }

    private function assertCoordinates(?float $lat, ?float $lon): void
    {
        if (($lat === null) !== ($lon === null)) {
            throw new \InvalidArgumentException('Latitude and longitude must both be set or both be null.');
        }

        if ($lat !== null && ($lat < -90.0 || $lat > 90.0)) {
            throw new \InvalidArgumentException('Latitude must be between -90 and 90.');
        }

        if ($lon !== null && ($lon < -180.0 || $lon > 180.0)) {
            throw new \InvalidArgumentException('Longitude must be between -180 and 180.');
        }
    }

    private function assertGeocodeStatus(GeocodeStatus $geocodeStatus, ?float $lat, ?float $lon): void
    {
        if ($geocodeStatus->isMappable() && ($lat === null || $lon === null)) {
            throw new \InvalidArgumentException('A mappable address must have coordinates.');
        }
    }

    public function withId(int $id): self
    {
        return new self(
            id: $id,
            normalizedAddress: $this->normalizedAddress,
            rawAddress: $this->rawAddress,
            city: $this->city,
            region: $this->region,
            lat: $this->lat,
            lon: $this->lon,
            geocodeStatus: $this->geocodeStatus,
            geocodePrecision: $this->geocodePrecision,
            geocodeProvider: $this->geocodeProvider,
            geocodedAt: $this->geocodedAt,
        );
    }

    public function withGeocode(
        ?float $lat,
        ?float $lon,
        GeocodeStatus $geocodeStatus,
        ?GeocodePrecision $geocodePrecision,
        ?string $geocodeProvider,
        ?\DateTimeImmutable $geocodedAt,
    ): self {
        return new self(
            id: $this->id,
            normalizedAddress: $this->normalizedAddress,
            rawAddress: $this->rawAddress,
            city: $this->city,
            region: $this->region,
            lat: $lat,
            lon: $lon,
            geocodeStatus: $geocodeStatus,
            geocodePrecision: $geocodePrecision,
            geocodeProvider: $geocodeProvider,
            geocodedAt: $geocodedAt,
        );
    }

    public function hasCoordinates(): bool
    {
        return $this->lat !== null && $this->lon !== null;
    }

    public function isMappable(): bool
    {
        return $this->hasCoordinates() && $this->geocodeStatus->isMappable();
    }
}
