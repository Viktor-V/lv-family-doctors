<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Persistence\Dbal;

use App\Domain\Address\Address;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalAddressRepository;
use App\Tests\Support\SqliteDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DbalAddressRepositoryTest extends TestCase
{
    private DbalAddressRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new DbalAddressRepository(SqliteDatabase::create());
    }

    #[Test]
    public function itSavesAndFindsAnAddress(): void
    {
        $saved = $this->repository->save($this->createAddress());

        self::assertNotNull($saved->id);

        $found = $this->repository->findByNormalizedAddress('riga, brivibas iela 1');

        self::assertNotNull($found);
        self::assertSame($saved->id, $found->id);
        self::assertSame('riga, brivibas iela 1', $found->normalizedAddress);
        self::assertSame('Rīga, Brīvības iela 1', $found->rawAddress);
        self::assertSame('Rīga', $found->city);
        self::assertSame(Region::Riga, $found->region);
        self::assertNull($found->lat);
        self::assertNull($found->lon);
        self::assertSame(GeocodeStatus::Pending, $found->geocodeStatus);
        self::assertNull($found->geocodePrecision);
        self::assertNull($found->geocodeProvider);
        self::assertNull($found->geocodedAt);
        self::assertFalse($found->isMappable());
    }

    #[Test]
    public function itUpdatesAnExistingAddressWithGeocoding(): void
    {
        $saved = $this->repository->save($this->createAddress());
        self::assertNotNull($saved->id);

        $geocoded = $saved->withGeocode(
            lat: 56.9496,
            lon: 24.1052,
            geocodeStatus: GeocodeStatus::Exact,
            geocodePrecision: GeocodePrecision::House,
            geocodeProvider: 'nominatim',
            geocodedAt: new \DateTimeImmutable('2026-12-02 12:00:00'),
        );

        $this->repository->save($geocoded);

        $found = $this->repository->findByNormalizedAddress('riga, brivibas iela 1');

        self::assertNotNull($found);
        self::assertSame($saved->id, $found->id);
        self::assertEqualsWithDelta(56.9496, $found->lat, 0.000001);
        self::assertEqualsWithDelta(24.1052, $found->lon, 0.000001);
        self::assertSame(GeocodeStatus::Exact, $found->geocodeStatus);
        self::assertSame(GeocodePrecision::House, $found->geocodePrecision);
        self::assertSame('nominatim', $found->geocodeProvider);
        self::assertSame('2026-12-02 12:00:00', $found->geocodedAt?->format('Y-m-d H:i:s'));
        self::assertTrue($found->isMappable());
    }

    #[Test]
    public function itReturnsNullForAnUnknownAddress(): void
    {
        self::assertNull($this->repository->findByNormalizedAddress('unknown'));
    }

    private function createAddress(): Address
    {
        return new Address(
            id: null,
            normalizedAddress: 'riga, brivibas iela 1',
            rawAddress: 'Rīga, Brīvības iela 1',
            city: 'Rīga',
            region: Region::Riga,
            lat: null,
            lon: null,
            geocodeStatus: GeocodeStatus::Pending,
            geocodePrecision: null,
            geocodeProvider: null,
            geocodedAt: null,
        );
    }
}
