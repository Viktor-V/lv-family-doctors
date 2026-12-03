<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Cli;

use App\Domain\Region;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use ValueError;

trait RegionOption
{
    /**
     * @return list<Region>|null
     */
    private function requestedRegions(InputInterface $input, SymfonyStyle $io): ?array
    {
        $regions = [];
        $values = $input->getOption('region');

        foreach (\is_array($values) ? $values : [] as $value) {
            if (!\is_string($value)) {
                continue;
            }

            try {
                $regions[] = Region::from($value);
            } catch (ValueError) {
                $io->error(\sprintf('Unknown region: %s', $value));

                return null;
            }
        }

        return $regions;
    }
}
