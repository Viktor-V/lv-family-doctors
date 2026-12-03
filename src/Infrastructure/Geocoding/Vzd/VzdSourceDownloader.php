<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Vzd;

use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Throwable;

final readonly class VzdSourceDownloader
{
    public function __construct(
        private HttpClientInterface $client,
        private string $sourceDir,
        private string $addressUrl,
        private string $centroidsUrl,
    ) {
    }

    public function ensure(bool $refresh = false): void
    {
        $this->download('aw_eka.csv', $this->addressUrl, $refresh);
        $this->download('aw_vietu_centroidi.csv', $this->centroidsUrl, $refresh);
    }

    private function download(string $fileName, string $url, bool $refresh): void
    {
        $target = rtrim($this->sourceDir, '/').'/'.$fileName;

        if (!$refresh && $this->isReady($target)) {
            return;
        }

        $this->ensureDirectory();
        $this->fetch($url, $target);
    }

    private function isReady(string $path): bool
    {
        return is_file($path) && filesize($path) > 0;
    }

    private function ensureDirectory(): void
    {
        if (is_dir($this->sourceDir) || mkdir($this->sourceDir, 0o775, true) || is_dir($this->sourceDir)) {
            return;
        }

        throw new RuntimeException(\sprintf('Unable to create geocoding source directory: %s', $this->sourceDir));
    }

    private function fetch(string $url, string $target): void
    {
        $temporary = $target.'.tmp';
        $handle = fopen($temporary, 'w');

        if ($handle === false) {
            throw new RuntimeException(\sprintf('Unable to create geocoding source file: %s', $temporary));
        }

        try {
            $this->write($url, $handle);
        } catch (Throwable $exception) {
            fclose($handle);
            @unlink($temporary);

            throw $exception;
        }

        fclose($handle);

        if (!rename($temporary, $target)) {
            @unlink($temporary);

            throw new RuntimeException(\sprintf('Unable to store geocoding source: %s', $target));
        }
    }

    /**
     * @param resource $handle
     */
    private function write(string $url, mixed $handle): void
    {
        $response = $this->client->request('GET', $url, [
            'timeout' => 60,
            'max_duration' => 900,
            'headers' => ['User-Agent' => 'lv-family-doctors-geocode/1.0'],
        ]);

        $this->assertStatus($response, $url);

        foreach ($this->client->stream($response) as $chunk) {
            if ($chunk->isTimeout()) {
                throw new RuntimeException(\sprintf('Timeout while downloading %s', $url));
            }

            if (fwrite($handle, $chunk->getContent()) === false) {
                throw new RuntimeException(\sprintf('Unable to write geocoding source: %s', $url));
            }
        }
    }

    private function assertStatus(ResponseInterface $response, string $url): void
    {
        $statusCode = $response->getStatusCode();

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(\sprintf('Unexpected HTTP status %d for %s', $statusCode, $url));
        }
    }
}
