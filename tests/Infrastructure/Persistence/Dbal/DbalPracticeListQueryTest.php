<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Persistence\Dbal;

use App\Application\Practice\SettlementResolver;
use App\Application\Practice\SpecialtyResolver;
use App\Infrastructure\Persistence\Dbal\DbalPracticeListQuery;
use App\Infrastructure\Persistence\Dbal\Mapper\PracticeListItemRowMapper;
use App\Tests\Support\PracticeDatabaseSeeder;
use App\Tests\Support\SqliteDatabase;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DbalPracticeListQueryTest extends TestCase
{
    private Connection $connection;
    private PracticeDatabaseSeeder $seeder;

    protected function setUp(): void
    {
        $this->connection = SqliteDatabase::create();
        $this->seeder = new PracticeDatabaseSeeder($this->connection);
    }

    #[Test]
    public function itFindsAPracticeWithCoordinatesAndContacts(): void
    {
        $version = $this->seeder->version();
        self::assertNotNull($version->id);

        $address = $this->seeder->address();
        self::assertNotNull($address->id);

        $practice = $this->seeder->practice($version->id, $address->id);
        self::assertNotNull($practice->id);

        $query = new DbalPracticeListQuery(
            $this->connection,
            new PracticeListItemRowMapper(new SpecialtyResolver()),
            new SettlementResolver(),
        );

        $found = $query->find($practice->id);

        self::assertNotNull($found);
        self::assertSame('Anna Bērziņa', $found->doctorName);
        self::assertSame('Bruņinieku iela 5, Rīga, LV-1001', $found->address);
        self::assertSame(56.95, $found->lat);
        self::assertSame(24.12, $found->lon);
        self::assertSame(['111', '222'], $found->phones);
        self::assertSame(['anna@example.com', 'second@example.com'], $found->emails);
        self::assertSame([], $found->receptionHours);
        self::assertNull($query->find(999));
    }
}
