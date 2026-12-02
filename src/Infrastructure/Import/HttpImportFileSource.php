<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use App\Application\Import\DownloadedImportFile;
use App\Application\Import\ImportFileSource;
use App\Application\Import\ImportSource;
use DateTimeImmutable;
use Exception;
use HashContext;
use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Throwable;

final readonly class HttpImportFileSource implements ImportFileSource
{
    private const int MAX_FILE_SIZE = 50 * 1024 * 1024;

    public function __construct(
        private HttpClientInterface $client,
        private string $temporaryDir,
    ) {
    }

    public function fetch(ImportSource $source): DownloadedImportFile
    {
        if ($source->localPath !== null) {
            return $this->fetchLocal($source->localPath);
        }

        if ($source->url === null) {
            throw new RuntimeException('The import source has neither a URL nor a local path.');
        }

        return $this->fetchHttp($source->url);
    }

    private function fetchLocal(string $path): DownloadedImportFile
    {
        if (!is_file($path)) {
            throw new RuntimeException(\sprintf('Source file not found: %s', $path));
        }

        $size = filesize($path);

        if ($size === false || $size <= 0) {
            throw new RuntimeException(\sprintf('Source file is empty: %s', $path));
        }

        if ($size > self::MAX_FILE_SIZE) {
            throw new RuntimeException(\sprintf('Source file is too large: %s', $path));
        }

        if (!$this->isXlsx($path)) {
            throw new RuntimeException(\sprintf('Source file is not an XLSX file: %s', $path));
        }

        $temporaryPath = $this->createTemporaryFile();

        if (!copy($path, $temporaryPath)) {
            @unlink($temporaryPath);

            throw new RuntimeException(\sprintf('Unable to copy source file: %s', $path));
        }

        $fileHash = hash_file('sha256', $temporaryPath);

        if ($fileHash === false) {
            @unlink($temporaryPath);

            throw new RuntimeException(\sprintf('Unable to hash source file: %s', $path));
        }

        $modifiedAt = filemtime($path);

        return new DownloadedImportFile(
            $temporaryPath,
            $fileHash,
            $size,
            $modifiedAt === false ? null : new DateTimeImmutable()->setTimestamp($modifiedAt),
        );
    }

    private function fetchHttp(string $url): DownloadedImportFile
    {
        $temporaryPath = $this->createTemporaryFile();
        $handle = fopen($temporaryPath, 'w');

        if ($handle === false) {
            @unlink($temporaryPath);

            throw new RuntimeException('Unable to create a temporary import file.');
        }

        $hash = hash_init('sha256');

        try {
            $response = $this->request($url);
            $size = $this->writeResponse($response, $handle, $hash);
        } catch (Throwable $exception) {
            fclose($handle);
            @unlink($temporaryPath);

            throw $exception;
        }

        fclose($handle);

        if (!$this->isXlsx($temporaryPath)) {
            @unlink($temporaryPath);

            throw new RuntimeException(\sprintf('Downloaded file is not an XLSX file: %s', $url));
        }

        return new DownloadedImportFile(
            $temporaryPath,
            hash_final($hash),
            $size,
            $this->lastModified($response),
        );
    }

    private function request(string $url): ResponseInterface
    {
        $response = $this->client->request('GET', $url, [
            'timeout' => 60,
            'max_duration' => 300,
            'headers' => [
                'Accept' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/octet-stream,*/*',
                'User-Agent' => 'lv-family-doctors-import/1.0',
            ],
        ]);

        $statusCode = $response->getStatusCode();

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(\sprintf('Unexpected HTTP status %d for %s', $statusCode, $url));
        }

        return $response;
    }

    /**
     * @param resource $handle
     */
    private function writeResponse(ResponseInterface $response, $handle, HashContext $hash): int
    {
        $size = 0;

        foreach ($this->client->stream($response) as $chunk) {
            if ($chunk->isTimeout()) {
                throw new RuntimeException('Timed out while downloading the import file.');
            }

            $content = $chunk->getContent();

            if ($content === '') {
                continue;
            }

            $size += \strlen($content);

            if ($size > self::MAX_FILE_SIZE) {
                throw new RuntimeException('The downloaded import file is too large.');
            }

            hash_update($hash, $content);

            if (fwrite($handle, $content) !== \strlen($content)) {
                throw new RuntimeException('Unable to write downloaded import data.');
            }
        }

        return $size;
    }

    private function createTemporaryFile(): string
    {
        if (!is_dir($this->temporaryDir)
            && !mkdir($this->temporaryDir, 0o775, true)
            && !is_dir($this->temporaryDir)) {
            throw new RuntimeException(\sprintf('Unable to create temporary directory: %s', $this->temporaryDir));
        }

        $path = tempnam($this->temporaryDir, 'import-');

        if ($path === false) {
            throw new RuntimeException(\sprintf('Unable to create a temporary file in %s', $this->temporaryDir));
        }

        return $path;
    }

    private function isXlsx(string $path): bool
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return false;
        }

        $magic = fread($handle, 4);
        fclose($handle);

        return $magic === "PK\x03\x04";
    }

    private function lastModified(ResponseInterface $response): ?DateTimeImmutable
    {
        $value = $response->getHeaders(false)['last-modified'][0] ?? null;

        if (!\is_string($value)) {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception) {
            return null;
        }
    }
}
