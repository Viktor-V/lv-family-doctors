<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Geocoding;

use App\Infrastructure\Geocoding\Vzd\VzdSourceDownloader;
use App\Tests\Support\TemporaryDirectory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class VzdSourceDownloaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TemporaryDirectory::create('vzd-download-');
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->directory);
    }

    #[Test]
    public function itDownloadsBothSourceFilesOnce(): void
    {
        $client = new MockHttpClient([
            new MockResponse("STD,ATRIB\nAddress,LV-1001\n"),
            new MockResponse("NOSAUKUMS,DD_N,DD_E\nRīga,56.9,24.1\n"),
        ]);
        $downloader = new VzdSourceDownloader(
            $client,
            $this->directory,
            'https://vzd.test/addresses.csv',
            'https://vzd.test/centroids.csv',
        );

        $downloader->ensure();
        $downloader->ensure();

        self::assertStringContainsString('Address', (string) file_get_contents($this->directory.'/aw_eka.csv'));
        self::assertStringContainsString('Rīga', (string) file_get_contents($this->directory.'/aw_vietu_centroidi.csv'));
    }
}
