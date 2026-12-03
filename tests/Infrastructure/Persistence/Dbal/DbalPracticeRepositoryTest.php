<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Persistence\Dbal;

use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Practice\Practice;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\DbalImportVersionRepository;
use App\Infrastructure\Persistence\Dbal\DbalPracticeRepository;
use App\Infrastructure\Persistence\Dbal\Mapper\ImportVersionRowMapper;
use App\Infrastructure\Persistence\Dbal\Mapper\PracticeRowMapper;
use App\Tests\Support\SqliteDatabase;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DbalPracticeRepositoryTest extends TestCase
{
    private Connection $connection;
    private DbalPracticeRepository $repository;
    private DbalImportVersionRepository $versionRepository;

    protected function setUp(): void
    {
        $this->connection = SqliteDatabase::create();
        $this->repository = new DbalPracticeRepository(
            $this->connection,
            new PracticeRowMapper(),
        );
        $this->versionRepository = new DbalImportVersionRepository(
            $this->connection,
            new ImportVersionRowMapper(),
        );
    }

    #[Test]
    public function itSavesAndFindsAPractice(): void
    {
        $version = $this->createVersion(str_repeat('a', 64));
        self::assertNotNull($version->id);

        $saved = $this->repository->save($this->createPractice($version->id));
        self::assertNotNull($saved->id);

        $found = $this->repository->findById($saved->id);

        self::assertNotNull($found);
        self::assertSame($saved->id, $found->id);
        self::assertSame($version->id, $found->versionId);
        self::assertNull($found->addressId);
        self::assertSame('Anna Bērziņa', $found->doctorName);
        self::assertSame('Ģimenes ārsts', $found->specialty);
        self::assertSame('12345', $found->institutionCode);
        self::assertSame('Rīgas 1. poliklīnika', $found->institutionName);
        self::assertSame(['+371 12345678'], $found->phones);
        self::assertSame(['anna@example.com'], $found->emails);
        self::assertSame('Rīga', $found->territory);
        self::assertSame(1500, $found->patientsTotal);
        self::assertSame(200, $found->patientsChildren);
        self::assertSame(['monday' => '08:00-17:00', 'tuesday' => null], $found->practiceHours);
        self::assertSame(['monday' => '09:00-12:00'], $found->receptionHours);
        self::assertSame(['source_row' => 42, 'nested' => ['a' => 1]], $found->rawData);
        self::assertTrue($found->hasPatientCounts());
    }

    #[Test]
    public function itUpdatesAnExistingPractice(): void
    {
        $version = $this->createVersion(str_repeat('a', 64));
        self::assertNotNull($version->id);

        $saved = $this->repository->save($this->createPractice($version->id));
        self::assertNotNull($saved->id);

        $updated = $this->repository->save($this->createPractice(
            versionId: $version->id,
            id: $saved->id,
            phones: ['+371 99999999'],
            patientsTotal: 1600,
        ));
        self::assertNotNull($updated->id);

        $found = $this->repository->findById($updated->id);

        self::assertNotNull($found);
        self::assertSame($saved->id, $found->id);
        self::assertSame(['+371 99999999'], $found->phones);
        self::assertSame(1600, $found->patientsTotal);
    }

    #[Test]
    public function itFindsPracticesByVersion(): void
    {
        $firstVersion = $this->createVersion(str_repeat('a', 64));
        $secondVersion = $this->createVersion(str_repeat('b', 64));
        self::assertNotNull($firstVersion->id);
        self::assertNotNull($secondVersion->id);

        $this->repository->save($this->createPractice($firstVersion->id, doctorName: 'Zane Ozola'));
        $this->repository->save($this->createPractice($firstVersion->id, doctorName: 'Anna Bērziņa'));
        $this->repository->save($this->createPractice($secondVersion->id, doctorName: 'Other Doctor'));

        $found = $this->repository->findByVersionId($firstVersion->id);

        self::assertCount(2, $found);
        self::assertSame(
            ['Anna Bērziņa', 'Zane Ozola'],
            array_map(static fn (Practice $practice): string => $practice->doctorName, $found),
        );
    }

    #[Test]
    public function itSavesAPracticeWithoutOptionalData(): void
    {
        $version = $this->createVersion(str_repeat('a', 64));
        self::assertNotNull($version->id);

        $saved = $this->repository->save(new Practice(
            null,
            $version->id,
            null,
            'Jānis Kalniņš',
            null,
            null,
            null,
            [],
            [],
            null,
            null,
            null,
            [],
            [],
        ));
        self::assertNotNull($saved->id);

        $found = $this->repository->findById($saved->id);

        self::assertNotNull($found);
        self::assertSame([], $found->phones);
        self::assertSame([], $found->emails);
        self::assertSame([], $found->practiceHours);
        self::assertSame([], $found->receptionHours);
        self::assertSame([], $found->rawData);
        self::assertNull($found->patientsTotal);
        self::assertFalse($found->hasPatientCounts());
    }

    #[Test]
    public function itStoresMultiplePhonesAndEmails(): void
    {
        $version = $this->createVersion(str_repeat('a', 64));
        self::assertNotNull($version->id);

        $saved = $this->repository->save($this->createPractice(
            $version->id,
            phones: ['+371 11111111', '+371 22222222'],
            emails: ['first@example.com', 'second@example.com'],
        ));
        self::assertNotNull($saved->id);

        $found = $this->repository->findById($saved->id);

        self::assertNotNull($found);
        self::assertSame(['+371 11111111', '+371 22222222'], $found->phones);
        self::assertSame(['first@example.com', 'second@example.com'], $found->emails);
    }

    #[Test]
    public function itReturnsNullForAnUnknownPractice(): void
    {
        self::assertNull($this->repository->findById(999));
        self::assertSame([], $this->repository->findByVersionId(999));
    }

    private function createVersion(string $fileHash): ImportVersion
    {
        return $this->versionRepository->save(new ImportVersion(
            null,
            Region::Riga,
            'doctors.xlsx',
            $fileHash,
            new DateTimeImmutable('2026-12-02 10:00:00'),
            null,
            ImportVersionStatus::Candidate,
            0,
        ));
    }

    /**
     * @param list<string> $phones
     * @param list<string> $emails
     */
    private function createPractice(
        int $versionId,
        ?int $id = null,
        string $doctorName = 'Anna Bērziņa',
        array $phones = ['+371 12345678'],
        ?int $patientsTotal = 1500,
        array $emails = ['anna@example.com'],
    ): Practice {
        return new Practice(
            $id,
            $versionId,
            null,
            $doctorName,
            'Ģimenes ārsts',
            '12345',
            'Rīgas 1. poliklīnika',
            $phones,
            $emails,
            'Rīga',
            $patientsTotal,
            200,
            ['monday' => '08:00-17:00', 'tuesday' => null],
            ['monday' => '09:00-12:00'],
            ['source_row' => 42, 'nested' => ['a' => 1]],
        );
    }
}
