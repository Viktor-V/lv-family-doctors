<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding;

final readonly class AddressNormalizer
{
    private const string STREET_WORDS = 'iela|prospekts|bulvāris|gatve|ceļš|šoseja|laukums|līnija';

    public function normalize(string $address): string
    {
        $value = str_replace(['„', '“', '”', '’', '‘'], ['"', '"', '"', "'", "'"], $address);
        $value = mb_strtolower($value);
        $value = str_replace("\u{00A0}", ' ', $value);
        $value = preg_replace('/\blv\s*[-–—]?\s*\d{4,5}\b/iu', '', $value) ?? $value;
        $value = preg_replace('/\bpagasts\b/iu', 'pag.', $value) ?? $value;
        $value = preg_replace('/\bnovads\b/iu', 'nov.', $value) ?? $value;
        $value = preg_replace('/[–—−]/u', '-', $value) ?? $value;
        $value = str_replace('"', '', $value);
        $value = preg_replace('/(\d)\.(?=[^\d\s])/u', '$1. ', $value) ?? $value;
        $value = preg_replace('/\b(iela|prospekts|bulvāris|gatve|ceļš|laukums|līnija)(\d)/u', '$1 $2', $value) ?? $value;
        $value = preg_replace('/([a-zāčēģīķļņšūž])\.(?=[a-zāčēģīķļņšūž])/u', '$1. ', $value) ?? $value;
        $value = preg_replace('/(\d)\s*-\s*(\d)/u', '$1-$2', $value) ?? $value;
        $value = preg_replace('/(\d)\s+([a-z])(?=,|$)/u', '$1$2', $value) ?? $value;
        $value = preg_replace('/\b('.self::STREET_WORDS.')\s+('.self::STREET_WORDS.')\b/u', '$1', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s*,\s*/u', ',', $value) ?? $value;

        return trim($value, ' ,');
    }

    public function fold(string $address): string
    {
        $value = $this->normalize($address);
        $transliterated = transliterator_transliterate('Any-Latin; Latin-ASCII', $value);

        return mb_strtolower($transliterated === false ? $value : $transliterated);
    }

    /**
     * @return list<string>
     */
    public function variants(string $address): array
    {
        $base = $this->normalize($address);
        $stripped = $this->stripApartment($base);
        $variants = [$base, $stripped];

        foreach ([$base, $stripped] as $value) {
            $withStreetType = $this->addStreetType($value);

            if ($withStreetType !== null) {
                $variants[] = $withStreetType;
            }
        }

        return array_values(array_unique($variants));
    }

    /**
     * @return list<string>
     */
    public function firstParts(string $address): array
    {
        $parts = [];

        foreach ($this->variants($address) as $variant) {
            $parts[] = $this->firstPart($variant);
        }

        return array_values(array_unique($parts));
    }

    /**
     * @return list<string>
     */
    public function placeParts(string $address): array
    {
        $parts = array_map(trim(...), explode(',', $address));
        $places = [];

        foreach ($parts as $index => $part) {
            if ($index === 0 || $part === '' || preg_match('/^lv\s*[-–—]?\s*\d{4,5}$/iu', $part) === 1) {
                continue;
            }

            $normalized = $this->normalize($part);
            $places[] = $normalized;
            $places[] = trim((string) preg_replace('/\s+(pag\.|nov\.)$/u', '', $normalized));
        }

        return array_values(array_unique(array_filter($places, static fn (string $place): bool => $place !== '')));
    }

    public function postal(string $address): ?string
    {
        if (preg_match('/\blv\s*[-–—]?\s*(\d{4,5})\b/iu', $address, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    public function streetBase(string $address): ?string
    {
        $firstPart = $this->stripApartment($this->firstPart($this->normalize($address)));
        $firstPart = preg_replace('/\s+\d+[a-z]?(?:[-\/]\d+[a-z]?)*$/u', '', $firstPart) ?? $firstPart;
        $firstPart = preg_replace('/\b('.self::STREET_WORDS.')\b/u', ' ', $firstPart) ?? $firstPart;
        $firstPart = trim((string) preg_replace('/\s+/u', ' ', $firstPart));

        return $firstPart === '' ? null : $firstPart;
    }

    public function houseNumber(string $address): ?string
    {
        $firstPart = $this->firstPart($this->stripApartment($this->normalize($address)));

        if (preg_match('/(\d+[a-z]?)(?:\s+k[\d-][\w-]*)?(?:[-\/]\d+[a-z]?)*\s*$/u', $firstPart, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    private function stripApartment(string $value): string
    {
        $value = preg_replace('/\s+k[\d-][\w-]*(?=,|$)/u', '', $value) ?? $value;
        $value = preg_replace('/(\s\d+[a-z]?)-\d+[a-z]?(?=,|$)/u', '$1', $value) ?? $value;
        $value = preg_replace('/(?<=[a-z"])-\d+[a-z]?(?=,|$)/u', '', $value) ?? $value;
        $value = preg_replace('/\/\d+[a-z]?(?=,|$)/u', '', $value) ?? $value;
        $value = preg_replace('/-\w+(?=,|$)/u', '', $value) ?? $value;

        return trim((string) preg_replace('/\s+/u', ' ', $value), ' ,');
    }

    private function addStreetType(string $value): ?string
    {
        $firstPart = $this->firstPart($value);

        if (preg_match('/\b('.self::STREET_WORDS.')\b/u', $firstPart) === 1) {
            return null;
        }

        $replaced = preg_replace('/^([^,]+?)\s+(\d+[a-z]?)(?=,|$)/u', '$1 iela $2', $value, 1);

        return $replaced === $value ? null : $replaced;
    }

    private function firstPart(string $value): string
    {
        return trim((string) preg_replace('/,.*$/u', '', $value));
    }
}
