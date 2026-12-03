<?php

declare(strict_types=1);

namespace App\Application\Practice;

use App\Domain\Region;

final readonly class SettlementResolver
{
    public function label(Region $region, string $address, ?string $territory): string
    {
        if ($region === Region::Riga && $territory !== null && trim($territory) !== '') {
            return trim($territory);
        }

        return $this->resolve($address, $territory);
    }

    public function resolve(string $address, ?string $territory): string
    {
        $parts = array_map(trim(...), explode(',', $address));
        $parts = array_values(array_filter(
            $parts,
            static fn (string $part): bool => $part !== '' && preg_match('/^LV[-\s–—]?\d{4}$/iu', $part) !== 1,
        ));

        for ($index = \count($parts) - 1; $index >= 0; --$index) {
            $part = $parts[$index];

            if (preg_match('/\bnovads\b|\bnov\./iu', $part) === 1) {
                continue;
            }

            if ($this->looksLikeStreet($part)) {
                continue;
            }

            return $part;
        }

        $territory = trim((string) $territory);

        return $territory === '' ? 'Nezināma vieta' : $territory;
    }

    private function looksLikeStreet(string $part): bool
    {
        if (preg_match('/(iela|prospekts|bulvāris|līnija|šoseja|gatve|ceļš|laukums|k-)/iu', $part) === 1) {
            return true;
        }

        return preg_match('/^\d/u', $part) === 1;
    }
}
