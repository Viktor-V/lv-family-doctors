<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Persistence\Dbal;

use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Infrastructure\Persistence\Dbal\DbalMapPracticeQuery;
use App\Tests\Support\PracticeDatabaseSeeder;
use App\Tests\Support\SqliteDatabase;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DbalMapPracticeQueryTest extends TestCase
{
    private Connection $connection;
    private PracticeDatabaseSeeder $seeder;

    protected function setUp(): void
    {
        $this->connection = SqliteDatabase::create();
        $this->seeder = new PracticeDatabaseSeeder($this->connection);
    }

    #[Test]
    public function itGroupsPracticesByAddressAndKeepsThePrimaryContacts(): void
    {
        $version = $this->seeder->version();
        self::assertNotNull($version->id);

        $address = $this->seeder->address(GeocodeStatus::Locality, GeocodePrecision::Locality);
        self::assertNotNull($address->id);

        $this->seeder->practice($version->id, $address->id);
        $this->seeder->practice($version->id, $address->id, 'Jānis Kalniņš', ['333'], []);

        $addresses = new DbalMapPracticeQuery($this->connection)->getAddresses();

        self::assertCount(1, $addresses);
        self::assertSame('Bruņinieku iela 5, Rīga, LV-1001', $addresses[0]->address);
        self::assertSame('locality', $addresses[0]->precision);
        self::assertCount(2, $addresses[0]->practices);
        self::assertSame('Anna Bērziņa', $addresses[0]->practices[0]->name);
        self::assertSame('111', $addresses[0]->practices[0]->phone);
        self::assertSame('anna@example.com', $addresses[0]->practices[0]->email);
    }
}
