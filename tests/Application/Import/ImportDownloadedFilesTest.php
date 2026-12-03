<?php

declare(strict_types=1);

namespace App\Tests\Application\Import;

use App\Application\Import\HoursNormalizer;
use App\Application\Import\ImportDownloadedFiles;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionActivator;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Region;
use App\Infrastructure\Import\FilesystemImportFileStorage;
use App\Infrastructure\Import\OpenSpoutDoctorListReader;
use App\Infrastructure\Persistence\Dbal\DbalAddressRepository;
use App\Infrastructure\Persistence\Dbal\DbalImportVersionRepository;
use App\Infrastructure\Persistence\Dbal\DbalPracticeRepository;
use App\Infrastructure\Persistence\Dbal\DbalTransactionManager;
use App\Infrastructure\Persistence\Dbal\Mapper\AddressRowMapper;
use App\Infrastructure\Persistence\Dbal\Mapper\ImportVersionRowMapper;
use App\Infrastructure\Persistence\Dbal\Mapper\PracticeRowMapper;
use App\Tests\Support\DoctorWorkbook;
use App\Tests\Support\SqliteDatabase;
use App\Tests\Support\TemporaryDirectory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ImportDownloadedFilesTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TemporaryDirectory::create('doctor-import-');
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->directory);
    }

    #[Test]
    public function itImportsAStagedWorkbook(): void
    {
        $connection = SqliteDatabase::create();
        $versions = new DbalImportVersionRepository($connection, new ImportVersionRowMapper());
        $practices = new DbalPracticeRepository($connection, new PracticeRowMapper());
        $addresses = new DbalAddressRepository($connection, new AddressRowMapper());
        $storage = new FilesystemImportFileStorage($this->directory.'/staging');

        $sourcePath = $this->directory.'/source.xlsx';
        DoctorWorkbook::write($sourcePath);
        $hash = hash_file('sha256', $sourcePath);
        self::assertIsString($hash);

        $storage->store(Region::Kurzeme, $hash, $sourcePath);
        $version = $versions->save(new ImportVersion(
            null,
            Region::Kurzeme,
            'doctors.xlsx',
            $hash,
            new DateTimeImmutable('2026-12-03 10:00:00'),
            null,
            ImportVersionStatus::Candidate,
            0,
        ));
        self::assertNotNull($version->id);

        $service = new ImportDownloadedFiles(
            $versions,
            new ImportVersionActivator($versions),
            $practices,
            $addresses,
            new OpenSpoutDoctorListReader(),
            new HoursNormalizer(),
            $storage,
            new DbalTransactionManager($connection),
        );

        $result = $service->import($version);

        self::assertSame(2, $result->rowsTotal);
        self::assertSame(2, $result->rowsImported);
        self::assertSame(0, $result->rowsSkipped);
        self::assertCount(1, $result->warnings);
        self::assertSame(9, $result->warnings[0]['row']);
        self::assertFalse($storage->exists(Region::Kurzeme, $hash));

        $active = $versions->findActiveByRegion(Region::Kurzeme);

        self::assertNotNull($active);
        self::assertSame($version->id, $active->id);
        self::assertSame(2, $active->rowCount);
        self::assertSame(2, $active->validation['rows_total']);
        $warnings = $active->validation['warnings'];
        self::assertIsArray($warnings);
        self::assertCount(1, $warnings);

        $imported = $practices->findByVersionId($version->id);

        self::assertCount(2, $imported);
        self::assertSame('Anna Bērziņa', $imported[0]->doctorName);
        self::assertSame(['123', '456'], $imported[0]->phones);
        self::assertSame(['a@example.com', 'b@example.com'], $imported[0]->emails);
        self::assertSame(100, $imported[0]->patientsTotal);
        self::assertSame(5, $imported[0]->patientsChildren);
        self::assertSame([
            'mon' => '08:00–16:00',
            'tue' => '08:00–16:00',
            'wed' => '08:00–16:00',
            'thu' => '08:00–16:00',
            'fri' => '08:00–16:00',
            'sat' => '08:00–16:00',
            'sun' => '08:00–16:00',
        ], $imported[0]->practiceHours);
        self::assertSame([
            'mon' => '09:00–13:00',
            'tue' => '09:00–13:00',
            'wed' => '09:00–13:00',
            'thu' => '09:00–13:00',
            'fri' => '09:00–13:00',
            'sat' => '09:00–13:00',
            'sun' => '09:00–13:00',
        ], $imported[0]->receptionHours);
        self::assertSame('Jānis Kalniņš', $imported[1]->doctorName);
        self::assertSame([], $imported[1]->phones);
        self::assertSame([], $imported[1]->emails);
        self::assertNull($imported[1]->patientsTotal);

        $address = $addresses->findByNormalizedAddress('Address 1');

        self::assertNotNull($address);
        self::assertSame('Address 1', $address->rawAddress);
        self::assertSame(Region::Kurzeme, $address->region);
        self::assertSame(GeocodeStatus::Pending, $address->geocodeStatus);
        self::assertFalse($address->isMappable());
    }
}
