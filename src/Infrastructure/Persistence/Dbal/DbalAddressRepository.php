<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Domain\Address\Address;
use App\Domain\Address\AddressRepository;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Region;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(AddressRepository::class)]
final readonly class DbalAddressRepository implements AddressRepository
{
    use DbalRowMapping;

    public function __construct(private Connection $connection)
    {
    }

    public function findByNormalizedAddress(string $normalizedAddress): ?Address
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM addresses WHERE normalized_address = ?',
            [$normalizedAddress],
        );

        return $row === false ? null : $this->map($row);
    }

    public function save(Address $address): Address
    {
        $parameters = [
            'normalized_address' => $address->normalizedAddress,
            'raw_address' => $address->rawAddress,
            'city' => $address->city,
            'region' => $address->region?->value,
            'lat' => $address->lat,
            'lon' => $address->lon,
            'geocode_status' => $address->geocodeStatus->value,
            'geocode_precision' => $address->geocodePrecision?->value,
            'geocode_provider' => $address->geocodeProvider,
            'geocoded_at' => $address->geocodedAt instanceof \DateTimeImmutable ? $this->formatDate($address->geocodedAt) : null,
        ];

        if ($address->id === null) {
            $this->connection->executeStatement(
                <<<'SQL'
                    INSERT INTO addresses
                        (normalized_address, raw_address, city, region, lat, lon, geocode_status, geocode_precision, geocode_provider, geocoded_at)
                    VALUES
                        (:normalized_address, :raw_address, :city, :region, :lat, :lon, :geocode_status, :geocode_precision, :geocode_provider, :geocoded_at)
                    SQL,
                $parameters,
            );

            return $address->withId((int) $this->connection->lastInsertId());
        }

        $this->connection->executeStatement(
            <<<'SQL'
                UPDATE addresses SET
                    normalized_address = :normalized_address,
                    raw_address = :raw_address,
                    city = :city,
                    region = :region,
                    lat = :lat,
                    lon = :lon,
                    geocode_status = :geocode_status,
                    geocode_precision = :geocode_precision,
                    geocode_provider = :geocode_provider,
                    geocoded_at = :geocoded_at
                WHERE id = :id
                SQL,
            $parameters + ['id' => $address->id],
        );

        return $address;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function map(array $row): Address
    {
        $region = $this->nullableString($row['region'] ?? null);
        $precision = $this->nullableString($row['geocode_precision'] ?? null);

        return new Address(
            id: $this->int($row['id']),
            normalizedAddress: $this->string($row['normalized_address']),
            rawAddress: $this->string($row['raw_address']),
            city: $this->nullableString($row['city'] ?? null),
            region: $region === null ? null : Region::from($region),
            lat: $this->nullableFloat($row['lat'] ?? null),
            lon: $this->nullableFloat($row['lon'] ?? null),
            geocodeStatus: GeocodeStatus::from($this->string($row['geocode_status'])),
            geocodePrecision: $precision === null ? null : GeocodePrecision::from($precision),
            geocodeProvider: $this->nullableString($row['geocode_provider'] ?? null),
            geocodedAt: $this->nullableDateTime($row['geocoded_at'] ?? null),
        );
    }
}
