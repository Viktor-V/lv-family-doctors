<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Persistence\Dbal;

use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalImportVersionRepository;
use App\Migrations\Version20261202000000;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class DbalImportVersionRepositoryTest extends TestCase
{
    private Connection $connection;
    private DbalImportVersionRepository $repository;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $migration = new Version20261202000000($this->connection, new NullLogger());
        $migration->up(new Schema());

        foreach ($migration->getSql() as $query) {
            /** @var array<int<0, max>|string, mixed> $parameters */
            $parameters = $query->getParameters();
            /** @var array<int<0, max>|string, \Doctrine\DBAL\ArrayParameterType|\Doctrine\DBAL\ParameterType|\Doctrine\DBAL\Types\Type|string> $types */
            $types = $query->getTypes();

            $this->connection->executeStatement(
                $query->getStatement(),
                $parameters,
                $types,
            );
        }

        $this->repository = new DbalImportVersionRepository($this->connection);
    }

    #[Test]
    public function itSavesAndFindsAVersionByRegionAndHash(): void
    {
        $saved = $this->repository->save($this->createVersion(str_repeat('a', 64)));

        self::assertNotNull($saved->id);

        $found = $this->repository->findByRegionAndHash(Region::Riga, str_repeat('a', 64));

        self::assertNotNull($found);
        self::assertSame($saved->id, $found->id);
        self::assertSame(Region::Riga, $found->region);
        self::assertSame('riga.xlsx', $found->fileName);
        self::assertSame(str_repeat('a', 64), $found->fileHash);
        self::assertSame(ImportVersionStatus::Candidate, $found->status);
        self::assertSame(12, $found->rowCount);
        self::assertSame(['warnings' => 1], $found->validation);
        self::assertSame('2026-12-02 10:00:00', $found->importedAt->format('Y-m-d H:i:s'));
        self::assertNull($found->sourceModifiedAt);
    }

    #[Test]
    public function itDetectsAnExistingHash(): void
    {
        self::assertFalse($this->repository->existsByRegionAndHash(Region::Riga, str_repeat('a', 64)));

        $this->repository->save($this->createVersion(str_repeat('a', 64)));

        self::assertTrue($this->repository->existsByRegionAndHash(Region::Riga, str_repeat('a', 64)));
        self::assertFalse($this->repository->existsByRegionAndHash(Region::Riga, str_repeat('b', 64)));
        self::assertFalse($this->repository->existsByRegionAndHash(Region::Kurzeme, str_repeat('a', 64)));
    }

    #[Test]
    public function itReturnsNullForAnUnknownRegion(): void
    {
        $this->repository->save($this->createVersion(str_repeat('a', 64)));

        self::assertNull($this->repository->findByRegionAndHash(Region::Kurzeme, str_repeat('a', 64)));
        self::assertNull($this->repository->findActiveByRegion(Region::Kurzeme));
    }

    #[Test]
    public function itActivatesANewVersionAndSupersedesThePreviousOne(): void
    {
        $first = $this->repository->save($this->createVersion(str_repeat('a', 64)));
        $this->repository->activate($first);

        self::assertSame($first->id, $this->repository->findActiveByRegion(Region::Riga)?->id);

        $second = $this->repository->save($this->createVersion(str_repeat('b', 64)));
        $this->repository->activate($second);

        self::assertSame($second->id, $this->repository->findActiveByRegion(Region::Riga)?->id);
        self::assertSame(
            ImportVersionStatus::Superseded,
            $this->repository->findByRegionAndHash(Region::Riga, str_repeat('a', 64))?->status,
        );
    }

    #[Test]
    public function itMarksAVersionAsSuperseded(): void
    {
        $version = $this->repository->save($this->createVersion(str_repeat('a', 64)));

        $this->repository->markSuperseded($version);

        self::assertSame(
            ImportVersionStatus::Superseded,
            $this->repository->findByRegionAndHash(Region::Riga, str_repeat('a', 64))?->status,
        );
        self::assertNull($this->repository->findActiveByRegion(Region::Riga));
    }

    #[Test]
    public function itRejectsActivationOfAnUnsavedVersion(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('The import version must be saved before activation.');

        $this->repository->activate($this->createVersion(str_repeat('a', 64)));
    }

    private function createVersion(string $fileHash): ImportVersion
    {
        return new ImportVersion(
            id: null,
            region: Region::Riga,
            fileName: 'riga.xlsx',
            fileHash: $fileHash,
            importedAt: new \DateTimeImmutable('2026-12-02 10:00:00'),
            sourceModifiedAt: null,
            status: ImportVersionStatus::Candidate,
            rowCount: 12,
            validation: ['warnings' => 1],
        );
    }
}
