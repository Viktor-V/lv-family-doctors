<?php

declare(strict_types=1);

namespace App\Application\Import;

use App\Domain\Region;

final readonly class DownloadResult
{
    public function __construct(
        public Region $region,
        public DownloadStatus $status,
        public ?string $fileHash = null,
        public ?string $message = null,
    ) {
    }
}
