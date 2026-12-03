<?php

declare(strict_types=1);

namespace App\Domain\Import;

use App\Domain\Region;

interface ImportVersionRepository
{
    public function findByRegionAndHash(Region $region, string $fileHash): ?ImportVersion;

    public function existsByRegionAndHash(Region $region, string $fileHash): bool;

    public function findActiveByRegion(Region $region): ?ImportVersion;

    /**
     * @return list<ImportVersion>
     */
    public function findCandidates(): array;

    public function save(ImportVersion $version): ImportVersion;

    /**
     * Saves all versions in one transaction, preserving the given order.
     *
     * @param list<ImportVersion> $versions
     */
    public function saveAll(array $versions): void;
}
