<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal\Mapper;

use App\Domain\Address\Address;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalRowMapping;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * @implements RowMapper<Address>
 */
final readonly class AddressRowMapper implements RowMapper
{
    use DbalRowMapping;

    /**
     * @param array<string, mixed> $row
     */
    public function map(array $row): Address
    {
        $region = $this->nullableString($row['region'] ?? null);
        $precision = $this->nullableString($row['geocode_precision'] ?? null);

        return new Address(
            $this->int($row['id']),
            $this->string($row['normalized_address']),
            $this->string($row['raw_address']),
            $this->nullableString($row['city'] ?? null),
            $region === null ? null : Region::from($region),
            $this->nullableFloat($row['lat'] ?? null),
            $this->nullableFloat($row['lon'] ?? null),
            GeocodeStatus::from($this->string($row['geocode_status'])),
            $precision === null ? null : GeocodePrecision::from($precision),
            $this->nullableString($row['geocode_provider'] ?? null),
            $this->nullableDateTime($row['geocoded_at'] ?? null),
        );
    }

    /**
     * @param Address $object
     *
     * @return array<string, mixed>
     */
    public function toRow(object $object): array
    {
        if (!$object instanceof Address) {
            throw new InvalidArgumentException('Expected an Address instance.');
        }

        return [
            'normalized_address' => $object->normalizedAddress,
            'raw_address' => $object->rawAddress,
            'city' => $object->city,
            'region' => $object->region?->value,
            'lat' => $object->lat,
            'lon' => $object->lon,
            'geocode_status' => $object->geocodeStatus->value,
            'geocode_precision' => $object->geocodePrecision?->value,
            'geocode_provider' => $object->geocodeProvider,
            'geocoded_at' => $object->geocodedAt instanceof DateTimeImmutable ? $this->formatDate($object->geocodedAt) : null,
        ];
    }
}
