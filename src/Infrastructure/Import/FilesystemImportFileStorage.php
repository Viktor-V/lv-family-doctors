<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use App\Application\Import\ImportFileStorage;
use App\Domain\Region;
use RuntimeException;

final readonly class FilesystemImportFileStorage implements ImportFileStorage
{
    public function __construct(private string $stagingDir)
    {
    }

    public function store(Region $region, string $fileHash, string $temporaryPath): void
    {
        $directory = $this->directory($region);

        if (!is_dir($directory)
            && !mkdir($directory, 0o775, true)
            && !is_dir($directory)) {
            throw new RuntimeException(\sprintf('Unable to create staging directory: %s', $directory));
        }

        if (!rename($temporaryPath, $this->path($region, $fileHash))) {
            throw new RuntimeException(\sprintf('Unable to move import file to staging: %s', $temporaryPath));
        }
    }

    public function exists(Region $region, string $fileHash): bool
    {
        return is_file($this->path($region, $fileHash));
    }

    public function delete(Region $region, string $fileHash): void
    {
        $path = $this->path($region, $fileHash);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function deleteTemporary(string $temporaryPath): void
    {
        if (is_file($temporaryPath)) {
            @unlink($temporaryPath);
        }
    }

    private function directory(Region $region): string
    {
        return $this->stagingDir.'/'.$region->value;
    }

    private function path(Region $region, string $fileHash): string
    {
        return $this->directory($region).'/'.$fileHash.'.xlsx';
    }
}
