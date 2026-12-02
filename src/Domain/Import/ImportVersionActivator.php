<?php

declare(strict_types=1);

namespace App\Domain\Import;

final readonly class ImportVersionActivator
{
    public function __construct(private ImportVersionRepository $versions)
    {
    }

    public function activate(ImportVersion $version): void
    {
        $current = $this->versions->findActiveByRegion($version->region);

        if ($current instanceof ImportVersion && $current->id !== $version->id) {
            $this->versions->saveAll([
                $current->markSuperseded(),
                $version->activate(),
            ]);

            return;
        }

        $this->versions->save($version->activate());
    }
}
