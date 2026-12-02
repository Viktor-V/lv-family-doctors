<?php

declare(strict_types=1);

namespace App\Application\Import;

interface ImportSourceProvider
{
    /**
     * @return list<ImportSource>
     */
    public function provide(?string $sourceDir = null): array;
}
