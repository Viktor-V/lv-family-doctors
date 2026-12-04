<?php

declare(strict_types=1);

namespace App\Application\Practice;

interface PracticeListQuery
{
    /**
     * @return list<RegionPractices>
     */
    public function getRegions(): array;

    public function find(int $id): ?PracticeListItem;
}
