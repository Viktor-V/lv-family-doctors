<?php

declare(strict_types=1);

namespace App\Application\Practice;

use App\Domain\Region;

final readonly class SettlementResolver
{
    public function title(string $address, ?string $territory): string
    {
        return $this->settlement($address) ?? $this->fallback($territory);
    }

    public function subtitle(Region $region, string $address, ?string $territory): ?string
    {
        if ($region === Region::Riga) {
            $territory = trim((string) $territory);

            return $territory === '' ? null : $territory;
        }

        return $this->municipality($address);
    }

    public function settlement(string $address): ?string
    {
        $parts = $this->addressParts($address);

        for ($index = \count($parts) - 1; $index >= 0; --$index) {
            $part = $parts[$index];

            if ($this->isMunicipality($part)) {
                continue;
            }

            if ($this->looksLikeStreet($part)) {
                continue;
            }

            return $part;
        }

        return null;
    }

    public function municipality(string $address): ?string
    {
        $parts = $this->addressParts($address);

        for ($index = \count($parts) - 1; $index >= 0; --$index) {
            $part = $parts[$index];

            if ($this->isMunicipality($part)) {
                return preg_replace('/\bnov\.\s*$/iu', 'novads', $part) ?? $part;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function addressParts(string $address): array
    {
        $parts = array_map(trim(...), explode(',', $address));

        return array_values(array_filter(
            $parts,
            static fn (string $part): bool => $part !== '' && preg_match('/^LV[-\s–—]?\d{4}$/iu', $part) !== 1,
        ));
    }

    private function fallback(?string $territory): string
    {
        $territory = trim((string) $territory);

        return $territory === '' ? 'Nezināma vieta' : $territory;
    }

    private function isMunicipality(string $part): bool
    {
        return preg_match('/\bnovads\b|\bnov\./iu', $part) === 1;
    }

    private function looksLikeStreet(string $part): bool
    {
        if (preg_match('/(iela|prospekts|bulvāris|līnija|šoseja|gatve|ceļš|laukums|k-)/iu', $part) === 1) {
            return true;
        }

        return preg_match('/^\d/u', $part) === 1;
    }
}
