<?php

declare(strict_types=1);

namespace App\Application\Import;

interface ImportFileSource
{
    public function fetch(ImportSource $source): DownloadedImportFile;
}
