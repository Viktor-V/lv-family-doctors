<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Persistence\Dbal;

use App\Domain\Address\Address;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Practice\Practice;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalAddressRepository;
use App\Infrastructure\Persistence\Dbal\DbalImportVersionRepository;
use App\Infrastructure\Persistence\Dbal\DbalMapPracticeQuery;
use App\Infrastructure\Persistence\Dbal\DbalPracticeRepository;
use App\Infrastructure\Persistence\Dbal\Mapper\AddressRowMapper;
use App\Infrastructure\Persistence\Dbal\Mapper\ImportVersionRowMapper;
use App\Infrastructure\Persistence\Dbal\Mapper\PracticeRowMapper;
use App\Tests\Support\SqliteDatabase;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DbalMapPracticeQueryTest extends TestCase
{
    private Connection $connection;
    private DbalImportVersionRepository $versions;
    private DbalAddressRepository $addresses;
    private DbalPracticeRepository $practices;

    protected function setUp(): void
    {
        $this->connection = SqliteDatabase::create();
        $this->versions = new DbalImportVersionRepository($this->connection, new ImportVersionRowMapper());
        $this->addresses = new DbalAddressRepository($this->connection, new AddressRowMapper());
        $this->practices = new DbalPracticeRepository($this->connection, new PracticeRowMapper());
    }

    #[Test]
    public function itGroupsPracticesByAddressAndKeepsThePrimaryContacts(): void
    {
        $version = $this->versions->save(new ImportVersion(
            null,
            Region::Riga,
            'doctors.xlsx',
            str_repeat('a', 64),
            new DateTimeImmutable('2026-12-03 10:00:00'),
            null,
            ImportVersionStatus::Active,
            0,
        ));
        self::assertNotNull($version->id);

        $address = $this->addresses->save(new Address(
            null,
            'Bruņinieku iela 5, Rīga, LV-1001',
            'Bruņinieku iela 5, Rīga, LV-1001',
            Region::Riga,
            56.95,
            24.12,
            GeocodeStatus::Locality,
            GeocodePrecision::Locality,
            'vzd',
            null,
        ));
        self::assertNotNull($address->id);

        $this->practices->save($this->practice($version->id, $address->id, 'Anna Bērziņa', ['111', '222'], ['anna@example.com', 'second@example.com']));
        $this->practices->save($this->practice($version->id, $address->id, 'Jānis Kalniņš', ['333'], []));

        $addresses = new DbalMapPracticeQuery($this->connection)->getAddresses();

        self::assertCount(1, $addresses);
        self::assertSame('Bruņinieku iela 5, Rīga, LV-1001', $addresses[0]->address);
        self::assertSame('locality', $addresses[0]->precision);
        self::assertCount(2, $addresses[0]->practices);
        self::assertSame('Anna Bērziņa', $addresses[0]->practices[0]->name);
        self::assertSame('111', $addresses[0]->practices[0]->phone);
        self::assertSame('anna@example.com', $addresses[0]->practices[0]->email);
    }

    /**
     * @param list<string> $phones
     * @param list<string> $emails
     */
    private function practice(int $versionId, int $addressId, string $name, array $phones, array $emails): Practice
    {
        return new Practice(
            null,
            $versionId,
            $addressId,
            $name,
            'Ģimenes ārsts',
            null,
            null,
            $phones,
            $emails,
            'Rīga',
            100,
            10,
            [],
            [],
        );
    }
}
