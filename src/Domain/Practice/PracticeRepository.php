<?php

declare(strict_types=1);

namespace App\Domain\Practice;

interface PracticeRepository
{
    public function findById(int $id): ?Practice;

    /**
     * @return list<Practice>
     */
    public function findByVersionId(int $versionId): array;

    public function save(Practice $practice): Practice;

    public function deleteByVersionId(int $versionId): void;
}
