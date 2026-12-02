<?php

declare(strict_types=1);

namespace App\Application\Import;

use App\Domain\Region;
use InvalidArgumentException;

final readonly class ImportSource
{
    public function __construct(
        public Region $region,
        public string $fileName,
        public ?string $url = null,
        public ?string $localPath = null,
    ) {
        if (trim($fileName) === '') {
            throw new InvalidArgumentException('The source file name must not be empty.');
        }

        $hasUrl = $url !== null;
        $hasLocalPath = $localPath !== null;

        if ($hasUrl === $hasLocalPath) {
            throw new InvalidArgumentException('An import source must have either a URL or a local path.');
        }

        if ($url !== null && trim($url) === '') {
            throw new InvalidArgumentException('The source URL must not be empty.');
        }

        if ($localPath !== null && trim($localPath) === '') {
            throw new InvalidArgumentException('The source path must not be empty.');
        }
    }
}
