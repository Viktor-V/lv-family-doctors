<?php

declare(strict_types=1);

namespace App\Application\Practice;

interface MapPracticeQuery
{
    /**
     * @return list<MapAddress>
     */
    public function getAddresses(): array;
}
