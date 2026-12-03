<?php

declare(strict_types=1);

namespace App\Tests\Application\Geocoding;

use App\Application\Geocoding\AddressGeocoder;
use App\Application\Geocoding\GeocodeAddresses;
use App\Application\Geocoding\GeocodeResult;
use App\Application\TransactionManager;
use App\Domain\Address\Address;
use App\Domain\Address\AddressRepository;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Region;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class GeocodeAddressesTest extends TestCase
{
    #[Test]
    public function itPrefersAPreciseFallbackOverALocalityFromThePrimaryGeocoder(): void
    {
        $first = $this->address(1, 'Viestura iela 2, Daugavpils, LV-5401');
        $second = $this->address(2, 'Smilšu iela 9 k-2-60, Baloži, LV-2112');

        $primary = $this->createMock(AddressGeocoder::class);
        $primary->expects(self::once())->method('prepare');
        $primary->expects(self::exactly(2))->method('geocode')->willReturnCallback(
            static fn (Address $address): GeocodeResult => $address->id === 1
                ? new GeocodeResult(55.87, 26.52, GeocodePrecision::House, 'vzd')
                : new GeocodeResult(56.87, 24.23, GeocodePrecision::Locality, 'vzd'),
        );

        $fallback = $this->createMock(AddressGeocoder::class);
        $fallback->expects(self::once())->method('prepare');
        $fallback->expects(self::once())->method('geocode')->willReturn(
            new GeocodeResult(56.88, 24.24, GeocodePrecision::House, 'photon'),
        );

        $repository = $this->createMock(AddressRepository::class);
        $repository->expects(self::once())->method('findAll')->willReturn([$first, $second]);
        $repository->expects(self::exactly(2))->method('save')->willReturnArgument(0);

        $report = $this->service($repository, $primary, $fallback)->geocode();

        self::assertSame(2, $report->total);
        self::assertSame(['exact' => 2], $report->statusCounts);
        self::assertSame([], $report->failed);
    }

    #[Test]
    public function itMarksAnAddressAsFailedWhenNoGeocoderFindsIt(): void
    {
        $address = $this->address(1, 'Nezināma iela 1, Rīga, LV-1001');

        $primary = self::createStub(AddressGeocoder::class);
        $primary->method('geocode')->willReturn(null);
        $fallback = self::createStub(AddressGeocoder::class);
        $fallback->method('geocode')->willReturn(null);

        $repository = $this->createMock(AddressRepository::class);
        $repository->method('findAll')->willReturn([$address]);
        $repository->expects(self::once())->method('save')->with(self::callback(
            static fn (Address $saved): bool => $saved->geocodeStatus === GeocodeStatus::Failed
                && $saved->lat === null
                && $saved->lon === null,
        ))->willReturnArgument(0);

        $report = $this->service($repository, $primary, $fallback)->geocode();

        self::assertSame(['failed' => 1], $report->statusCounts);
        self::assertCount(1, $report->failed);
    }

    #[Test]
    public function itSkipsMappableAddressesUnlessForced(): void
    {
        $address = $this->address(1, 'Viestura iela 2, Daugavpils, LV-5401', 55.87, 26.52);

        $primary = $this->createMock(AddressGeocoder::class);
        $primary->expects(self::never())->method('prepare');
        $fallback = $this->createMock(AddressGeocoder::class);
        $fallback->expects(self::never())->method('prepare');

        $repository = self::createStub(AddressRepository::class);
        $repository->method('findAll')->willReturn([$address]);

        $report = $this->service($repository, $primary, $fallback)->geocode();

        self::assertSame(0, $report->total);
    }

    private function service(
        AddressRepository $repository,
        AddressGeocoder $primary,
        AddressGeocoder $fallback,
    ): GeocodeAddresses {
        $transactions = self::createStub(TransactionManager::class);
        $transactions->method('transactional')->willReturnCallback(
            static fn (callable $operation): mixed => $operation(),
        );

        return new GeocodeAddresses($repository, $primary, $fallback, $transactions);
    }

    private function address(
        int $id,
        string $rawAddress,
        ?float $lat = null,
        ?float $lon = null,
    ): Address {
        $status = $lat === null ? GeocodeStatus::Pending : GeocodeStatus::Exact;
        $precision = $lat === null ? null : GeocodePrecision::House;

        return new Address(
            $id,
            $rawAddress,
            $rawAddress,
            Region::Riga,
            $lat,
            $lon,
            $status,
            $precision,
            $lat === null ? null : 'vzd',
            null,
        );
    }
}
