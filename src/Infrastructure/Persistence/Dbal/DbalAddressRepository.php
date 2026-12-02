<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Domain\Address\Address;
use App\Domain\Address\AddressRepository;
use App\Infrastructure\Persistence\Dbal\Mapper\RowMapper;
use Doctrine\DBAL\Connection;

final readonly class DbalAddressRepository implements AddressRepository
{
    use DbalValueEncoding;

    /**
     * @param RowMapper<Address> $mapper
     */
    public function __construct(
        private Connection $connection,
        private RowMapper $mapper,
    ) {
    }

    public function findByNormalizedAddress(string $normalizedAddress): ?Address
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM addresses WHERE normalized_address = ?',
            [$normalizedAddress],
        );

        return $row === false ? null : $this->mapper->map($row);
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
}
