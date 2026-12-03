<?php

declare(strict_types=1);

namespace App\Application\Import;

use App\Domain\Region;

interface ImportFileStorage
{
    public function store(Region $region, string $fileHash, string $temporaryPath): void;

    public function exists(Region $region, string $fileHash): bool;

    public function path(Region $region, string $fileHash): string;

    public function delete(Region $region, string $fileHash): void;

    public function deleteTemporary(string $temporaryPath): void;
}
