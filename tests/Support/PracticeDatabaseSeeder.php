<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Address\Address;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Practice\Practice;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalAddressRepository;
use App\Infrastructure\Persistence\Dbal\DbalImportVersionRepository;
use App\Infrastructure\Persistence\Dbal\DbalPracticeRepository;
use App\Infrastructure\Persistence\Dbal\Mapper\AddressRowMapper;
use App\Infrastructure\Persistence\Dbal\Mapper\ImportVersionRowMapper;
use App\Infrastructure\Persistence\Dbal\Mapper\PracticeRowMapper;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;

final readonly class PracticeDatabaseSeeder
{
    public function __construct(private Connection $connection)
    {
    }

    public function version(): ImportVersion
    {
        return $this->versions()->save(new ImportVersion(
            null,
            Region::Riga,
            'doctors.xlsx',
            str_repeat('a', 64),
            new DateTimeImmutable('2026-12-03 10:00:00'),
            null,
            ImportVersionStatus::Active,
            0,
        ));
    }

    public function address(
        GeocodeStatus $status = GeocodeStatus::Exact,
        GeocodePrecision $precision = GeocodePrecision::House,
    ): Address {
        return $this->addresses()->save(new Address(
            null,
            'Bruņinieku iela 5, Rīga, LV-1001',
            'Bruņinieku iela 5, Rīga, LV-1001',
            Region::Riga,
            56.95,
            24.12,
            $status,
            $precision,
            'vzd',
            null,
        ));
    }

    /**
     * @param list<string> $phones
     * @param list<string> $emails
     */
    public function practice(
        int $versionId,
        int $addressId,
        string $name = 'Anna Bērziņa',
        array $phones = ['111', '222'],
        array $emails = ['anna@example.com', 'second@example.com'],
    ): Practice {
        return $this->practices()->save(new Practice(
            null,
            $versionId,
            $addressId,
            $name,
            'Ģimenes ārsts',
            '12345',
            'Rīgas poliklīnika',
            $phones,
            $emails,
            'Centrs',
            100,
            10,
            [],
            [],
        ));
    }

    private function versions(): DbalImportVersionRepository
    {
        return new DbalImportVersionRepository($this->connection, new ImportVersionRowMapper());
    }

    private function addresses(): DbalAddressRepository
    {
        return new DbalAddressRepository($this->connection, new AddressRowMapper());
    }

    private function practices(): DbalPracticeRepository
    {
        return new DbalPracticeRepository($this->connection, new PracticeRowMapper());
    }
}
