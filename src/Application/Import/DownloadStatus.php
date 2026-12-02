<?php

declare(strict_types=1);

namespace App\Application\Import;

enum DownloadStatus: string
{
    case Stored = 'stored';
    case Skipped = 'skipped';
    case Failed = 'failed';
}
