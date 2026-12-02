<?php

declare(strict_types=1);

namespace App\Tests\Domain\Import;

use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionActivator;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalImportVersionRepository;
use App\Infrastructure\Persistence\Dbal\Mapper\ImportVersionRowMapper;
use App\Tests\Support\SqliteDatabase;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ImportVersionActivatorTest extends TestCase
{
    private DbalImportVersionRepository $repository;
    private ImportVersionActivator $activator;

    protected function setUp(): void
    {
        $this->repository = new DbalImportVersionRepository(
            SqliteDatabase::create(),
            new ImportVersionRowMapper(),
        );
        $this->activator = new ImportVersionActivator($this->repository);
    }

    #[Test]
    public function itActivatesTheFirstVersion(): void
    {
        $version = $this->repository->save($this->createVersion(str_repeat('a', 64)));

        $this->activator->activate($version);

        $found = $this->repository->findByRegionAndHash(Region::Riga, str_repeat('a', 64));

        self::assertNotNull($found);
        self::assertSame(ImportVersionStatus::Active, $found->status);
        self::assertSame($found->id, $this->repository->findActiveByRegion(Region::Riga)?->id);
    }

    #[Test]
    public function itSupersedesTheCurrentActiveVersion(): void
    {
        $first = $this->repository->save($this->createVersion(str_repeat('a', 64)));
        $this->activator->activate($first);

        $second = $this->repository->save($this->createVersion(str_repeat('b', 64)));
        $this->activator->activate($second);

        self::assertSame($second->id, $this->repository->findActiveByRegion(Region::Riga)?->id);
        self::assertSame(
            ImportVersionStatus::Superseded,
            $this->repository->findByRegionAndHash(Region::Riga, str_repeat('a', 64))?->status,
        );
        self::assertSame(
            ImportVersionStatus::Active,
            $this->repository->findByRegionAndHash(Region::Riga, str_repeat('b', 64))?->status,
        );
    }

    #[Test]
    public function itIsIdempotentForTheActiveVersion(): void
    {
        $version = $this->repository->save($this->createVersion(str_repeat('a', 64)));
        $this->activator->activate($version);

        $active = $this->repository->findActiveByRegion(Region::Riga);
        self::assertNotNull($active);

        $this->activator->activate($active);

        self::assertSame($active->id, $this->repository->findActiveByRegion(Region::Riga)?->id);
    }

    #[Test]
    public function itCanActivateAnUnsavedVersion(): void
    {
        $this->activator->activate($this->createVersion(str_repeat('a', 64)));

        $found = $this->repository->findByRegionAndHash(Region::Riga, str_repeat('a', 64));

        self::assertNotNull($found);
        self::assertSame(ImportVersionStatus::Active, $found->status);
    }

    #[Test]
    public function itRejectsActivationOfASupersededVersion(): void
    {
        $version = $this->repository->save($this->createVersion(str_repeat('a', 64)));
        $this->activator->activate($version);

        $active = $this->repository->findActiveByRegion(Region::Riga);
        self::assertNotNull($active);

        $superseded = $this->repository->save($active->markSuperseded());

        $this->expectException(DomainException::class);

        $this->activator->activate($superseded);
    }

    private function createVersion(string $fileHash): ImportVersion
    {
        return new ImportVersion(
            null,
            Region::Riga,
            'riga.xlsx',
            $fileHash,
            new DateTimeImmutable('2026-12-02 10:00:00'),
            null,
            ImportVersionStatus::Candidate,
            12,
            ['warnings' => 1],
        );
    }
}
