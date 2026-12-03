<?php

declare(strict_types=1);

namespace App\Application\Import;

interface DoctorListReader
{
    /**
     * @return list<DoctorRow>
     */
    public function read(string $path): array;
}
