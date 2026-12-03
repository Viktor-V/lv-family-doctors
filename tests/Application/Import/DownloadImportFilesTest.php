<?php

declare(strict_types=1);

namespace App\Tests\Application\Import;

use App\Application\Import\DownloadedImportFile;
use App\Application\Import\DownloadImportFiles;
use App\Application\Import\DownloadStatus;
use App\Application\Import\ImportFileSource;
use App\Application\Import\ImportFileStorage;
use App\Application\Import\ImportSource;
use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionRepository;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Region;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DownloadImportFilesTest extends TestCase
{
    private const string HASH = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    #[Test]
    public function itStoresANewFileAndCreatesACandidateVersion(): void
    {
        $importSource = $this->createImportSource();
        $downloaded = $this->createDownloadedFile();

        $source = $this->createFileSource($downloaded, $importSource);

        $versions = $this->createMock(ImportVersionRepository::class);
        $versions->expects(self::once())->method('findByRegionAndHash')->with(Region::Riga, self::HASH)->willReturn(null);
        $versions->expects(self::once())->method('save')->with(self::callback(
            static fn (ImportVersion $version): bool => $version->region === Region::Riga
                && $version->fileName === 'riga.xlsx'
                && $version->fileHash === self::HASH
                && $version->status === ImportVersionStatus::Candidate
                && $version->rowCount === 0,
        ))->willReturnArgument(0);

        $storage = $this->createMock(ImportFileStorage::class);
        $storage->expects(self::once())->method('store')->with(Region::Riga, self::HASH, '/tmp/import-file');
        $storage->expects(self::never())->method('deleteTemporary');

        $service = new DownloadImportFiles($versions, $source, $storage);
        $results = $service->download([$importSource]);

        self::assertCount(1, $results);
        self::assertSame(DownloadStatus::Stored, $results[0]->status);
        self::assertSame(self::HASH, $results[0]->fileHash);
    }

    #[Test]
    public function itSkipsAnAlreadyKnownFile(): void
    {
        $importSource = $this->createImportSource();
        $downloaded = $this->createDownloadedFile();

        $source = $this->createFileSource($downloaded);

        $versions = $this->createMock(ImportVersionRepository::class);
        $versions->expects(self::once())->method('findByRegionAndHash')->willReturn($this->createVersion(ImportVersionStatus::Active));
        $versions->expects(self::never())->method('save');

        $storage = $this->createMock(ImportFileStorage::class);
        $storage->expects(self::never())->method('store');
        $storage->expects(self::once())->method('deleteTemporary')->with('/tmp/import-file');

        $service = new DownloadImportFiles($versions, $source, $storage);
        $results = $service->download([$importSource]);

        self::assertCount(1, $results);
        self::assertSame(DownloadStatus::Skipped, $results[0]->status);
    }

    #[Test]
    public function itRestagesAKnownFileWhenForced(): void
    {
        $importSource = $this->createImportSource();
        $downloaded = $this->createDownloadedFile();

        $source = $this->createFileSource($downloaded);

        $versions = $this->createMock(ImportVersionRepository::class);
        $versions->expects(self::once())->method('findByRegionAndHash')->willReturn($this->createVersion(ImportVersionStatus::Active));
        $versions->expects(self::once())->method('save')->with(self::callback(
            static fn (ImportVersion $version): bool => $version->status === ImportVersionStatus::Candidate,
        ))->willReturnArgument(0);

        $storage = $this->createMock(ImportFileStorage::class);
        $storage->expects(self::once())->method('store')->with(Region::Riga, self::HASH, '/tmp/import-file');
        $storage->expects(self::never())->method('deleteTemporary');

        $service = new DownloadImportFiles($versions, $source, $storage);
        $results = $service->download([$importSource], true);

        self::assertCount(1, $results);
        self::assertSame(DownloadStatus::Stored, $results[0]->status);
    }

    #[Test]
    public function itRestoresAMissingStagedFileForACandidate(): void
    {
        $importSource = $this->createImportSource();
        $downloaded = $this->createDownloadedFile();

        $source = $this->createFileSource($downloaded);

        $versions = $this->createMock(ImportVersionRepository::class);
        $versions->expects(self::once())->method('findByRegionAndHash')->willReturn($this->createVersion(ImportVersionStatus::Candidate));
        $versions->expects(self::never())->method('save');

        $storage = $this->createMock(ImportFileStorage::class);
        $storage->expects(self::once())->method('exists')->with(Region::Riga, self::HASH)->willReturn(false);
        $storage->expects(self::once())->method('store')->with(Region::Riga, self::HASH, '/tmp/import-file');
        $storage->expects(self::never())->method('deleteTemporary');

        $service = new DownloadImportFiles($versions, $source, $storage);
        $results = $service->download([$importSource]);

        self::assertCount(1, $results);
        self::assertSame(DownloadStatus::Stored, $results[0]->status);
    }

    #[Test]
    public function itDeletesTheStagedFileWhenSavingTheVersionFails(): void
    {
        $importSource = $this->createImportSource();
        $downloaded = $this->createDownloadedFile();

        $source = $this->createFileSource($downloaded);

        $versions = $this->createMock(ImportVersionRepository::class);
        $versions->expects(self::once())->method('findByRegionAndHash')->willReturn(null);
        $versions->expects(self::once())->method('save')->willThrowException(new RuntimeException('database error'));

        $storage = $this->createMock(ImportFileStorage::class);
        $storage->expects(self::once())->method('store');
        $storage->expects(self::once())->method('delete')->with(Region::Riga, self::HASH);
        $storage->expects(self::once())->method('deleteTemporary')->with('/tmp/import-file');

        $service = new DownloadImportFiles($versions, $source, $storage);
        $results = $service->download([$importSource]);

        self::assertCount(1, $results);
        self::assertSame(DownloadStatus::Failed, $results[0]->status);
        self::assertSame('database error', $results[0]->message);
    }

    #[Test]
    public function itReportsAFetchFailure(): void
    {
        $importSource = $this->createImportSource();

        $source = $this->createMock(ImportFileSource::class);
        $source->expects(self::once())->method('fetch')->willThrowException(new RuntimeException('network error'));

        $versions = $this->createMock(ImportVersionRepository::class);
        $versions->expects(self::never())->method('findByRegionAndHash');

        $storage = $this->createMock(ImportFileStorage::class);
        $storage->expects(self::never())->method('deleteTemporary');

        $service = new DownloadImportFiles($versions, $source, $storage);
        $results = $service->download([$importSource]);

        self::assertCount(1, $results);
        self::assertSame(DownloadStatus::Failed, $results[0]->status);
        self::assertSame('network error', $results[0]->message);
    }

    private function createFileSource(
        DownloadedImportFile $downloaded,
        ?ImportSource $expectedSource = null,
    ): ImportFileSource {
        $source = $this->createMock(ImportFileSource::class);
        $expectation = $source->expects(self::once())->method('fetch');

        if ($expectedSource instanceof ImportSource) {
            $expectation->with($expectedSource);
        }

        $expectation->willReturn($downloaded);

        return $source;
    }

    private function createImportSource(): ImportSource
    {
        return new ImportSource(Region::Riga, 'riga.xlsx', 'https://example.test/riga.xlsx');
    }

    private function createDownloadedFile(): DownloadedImportFile
    {
        return new DownloadedImportFile('/tmp/import-file', self::HASH, 123, null);
    }

    private function createVersion(ImportVersionStatus $status): ImportVersion
    {
        return new ImportVersion(
            1,
            Region::Riga,
            'riga.xlsx',
            self::HASH,
            new DateTimeImmutable('2026-12-02 10:00:00'),
            null,
            $status,
            10,
        );
    }
}
