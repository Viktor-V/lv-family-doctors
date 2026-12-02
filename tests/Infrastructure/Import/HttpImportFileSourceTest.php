<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Import;

use App\Application\Import\ImportSource;
use App\Domain\Region;
use App\Infrastructure\Import\HttpImportFileSource;
use App\Tests\Support\TemporaryDirectory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HttpImportFileSourceTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TemporaryDirectory::create('import-source-');
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->directory);
    }

    #[Test]
    public function itReadsALocalXlsxFile(): void
    {
        $path = $this->directory.'/riga.xlsx';
        file_put_contents($path, "PK\x03\x04fake xlsx content");

        $source = new ImportSource(Region::Riga, 'riga.xlsx', null, $path);
        $reader = new HttpImportFileSource(new MockHttpClient(), $this->directory.'/tmp');

        $downloaded = $reader->fetch($source);

        self::assertSame(hash_file('sha256', $path), $downloaded->fileHash);
        self::assertSame(filesize($path), $downloaded->size);
        self::assertFileExists($downloaded->temporaryPath);
        self::assertFileExists($path);
        self::assertNotSame($path, $downloaded->temporaryPath);
        self::assertInstanceOf(DateTimeImmutable::class, $downloaded->sourceModifiedAt);
    }

    #[Test]
    public function itDownloadsAndHashesAnHttpFile(): void
    {
        $content = "PK\x03\x04http xlsx content";
        $client = new MockHttpClient(new MockResponse($content));
        $source = new ImportSource(Region::Riga, 'riga.xlsx', 'https://example.test/riga.xlsx');
        $reader = new HttpImportFileSource($client, $this->directory.'/tmp');

        $downloaded = $reader->fetch($source);

        self::assertSame(hash('sha256', $content), $downloaded->fileHash);
        self::assertSame(\strlen($content), $downloaded->size);
        self::assertFileExists($downloaded->temporaryPath);
    }

    #[Test]
    public function itRejectsANonXlsxLocalFile(): void
    {
        $path = $this->directory.'/riga.xlsx';
        file_put_contents($path, 'not an xlsx file');

        $source = new ImportSource(Region::Riga, 'riga.xlsx', null, $path);
        $reader = new HttpImportFileSource(new MockHttpClient(), $this->directory.'/tmp');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('not an XLSX file');

        $reader->fetch($source);
    }

    #[Test]
    public function itRejectsAMissingLocalFile(): void
    {
        $source = new ImportSource(Region::Riga, 'riga.xlsx', null, $this->directory.'/missing.xlsx');
        $reader = new HttpImportFileSource(new MockHttpClient(), $this->directory.'/tmp');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('not found');

        $reader->fetch($source);
    }
}
