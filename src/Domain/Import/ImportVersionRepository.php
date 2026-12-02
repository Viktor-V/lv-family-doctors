<?php

declare(strict_types=1);

namespace App\Domain\Import;

use App\Domain\Region;

interface ImportVersionRepository
{
    public function findByRegionAndHash(Region $region, string $fileHash): ?ImportVersion;

    public function existsByRegionAndHash(Region $region, string $fileHash): bool;

    public function findActiveByRegion(Region $region): ?ImportVersion;

    public function save(ImportVersion $version): ImportVersion;

    public function activate(ImportVersion $version): void;

    public function markSuperseded(ImportVersion $version): void;
}
