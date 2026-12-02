<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Import;

use App\Domain\Region;
use App\Infrastructure\Import\FilesystemImportFileStorage;
use App\Tests\Support\TemporaryDirectory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FilesystemImportFileStorageTest extends TestCase
{
    private const string HASH = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TemporaryDirectory::create('import-storage-');
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->directory);
    }

    #[Test]
    public function itStoresAndDeletesAFile(): void
    {
        $temporaryPath = $this->directory.'/temporary.xlsx';
        file_put_contents($temporaryPath, 'content');

        $storage = new FilesystemImportFileStorage($this->directory.'/staging');
        $storage->store(Region::Riga, self::HASH, $temporaryPath);

        self::assertFalse(is_file($temporaryPath));
        self::assertTrue($storage->exists(Region::Riga, self::HASH));

        $storedFiles = glob($this->directory.'/staging/riga/*.xlsx');
        self::assertIsArray($storedFiles);
        self::assertCount(1, $storedFiles);
        self::assertSame('content', file_get_contents($storedFiles[0]));

        $storage->delete(Region::Riga, self::HASH);

        self::assertFalse($storage->exists(Region::Riga, self::HASH));
    }

    #[Test]
    public function itDeletesATemporaryFile(): void
    {
        $temporaryPath = $this->directory.'/temporary.xlsx';
        file_put_contents($temporaryPath, 'content');

        $storage = new FilesystemImportFileStorage($this->directory.'/staging');
        $storage->deleteTemporary($temporaryPath);

        self::assertFalse(is_file($temporaryPath));
    }
}
