<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Vzd;

use App\Infrastructure\Geocoding\AddressNormalizer;

final readonly class VzdAddressLoader
{
    public function __construct(
        private AddressNormalizer $normalizer,
        private VzdCsvReader $reader,
    ) {
    }

    public function load(string $addressPath, string $centroidsPath, VzdAddressKeys $keys): VzdAddressData
    {
        [$exact, $secondary] = $this->loadAddresses($addressPath, $keys);

        return new VzdAddressData($exact, $secondary, $this->loadCentroids($centroidsPath, $keys));
    }

    /**
     * @return array{0: array<string, array{0: float, 1: float}>, 1: array<string, array{0: float, 1: float}>}
     */
    private function loadAddresses(string $path, VzdAddressKeys $keys): array
    {
        $headers = $this->reader->headers($path);
        $rows = $this->reader->rows($path);

        $stdIndex = $this->reader->column($headers, 'STD');
        $postalIndex = $this->reader->column($headers, 'ATRIB');
        $statusIndex = $this->reader->column($headers, 'STATUSS');
        $latIndex = $this->reader->column($headers, 'DD_N');
        $lonIndex = $this->reader->column($headers, 'DD_E');
        $exact = [];
        $secondary = [];

        foreach ($rows as $row) {
            $this->addAddressRow($row, $keys, $exact, $secondary, $stdIndex, $postalIndex, $statusIndex, $latIndex, $lonIndex);
        }

        return [$exact, $secondary];
    }

    /**
     * @param array<int, string|null> $row
     * @param array<string, array{0: float, 1: float}> $exact
     * @param array<string, array{0: float, 1: float}> $secondary
     */
    private function addAddressRow(
        array $row,
        VzdAddressKeys $keys,
        array &$exact,
        array &$secondary,
        int $stdIndex,
        int $postalIndex,
        int $statusIndex,
        int $latIndex,
        int $lonIndex,
    ): void {
        if (($row[$statusIndex] ?? '') !== 'EKS') {
            return;
        }

        $postal = $this->postal($row[$postalIndex] ?? '');

        if ($postal === null || !$keys->hasPostal($postal)) {
            return;
        }

        $coordinates = $this->coordinates($row[$latIndex] ?? null, $row[$lonIndex] ?? null);

        if ($coordinates === null) {
            return;
        }

        $std = $row[$stdIndex] ?? '';
        $this->addExact($std, $coordinates, $keys, $exact);
        $this->addSecondary($std, $postal, $coordinates, $keys, $secondary);
    }

    /**
     * @param array{0: float, 1: float} $coordinates
     * @param array<string, array{0: float, 1: float}> $exact
     */
    private function addExact(string $std, array $coordinates, VzdAddressKeys $keys, array &$exact): void
    {
        foreach ($this->normalizer->variants($std) as $variant) {
            if ($keys->hasFull($variant) && !isset($exact[$variant])) {
                $exact[$variant] = $coordinates;
            }
        }
    }

    /**
     * @param array{0: float, 1: float} $coordinates
     * @param array<string, array{0: float, 1: float}> $secondary
     */
    private function addSecondary(
        string $std,
        string $postal,
        array $coordinates,
        VzdAddressKeys $keys,
        array &$secondary,
    ): void {
        foreach ($this->normalizer->firstParts($std) as $firstPart) {
            $key = $postal."\0".$firstPart;

            if ($keys->hasSecondary($postal, $firstPart) && !isset($secondary[$key])) {
                $secondary[$key] = $coordinates;
            }
        }
    }

    /**
     * @return array<string, array{0: float, 1: float}>
     */
    private function loadCentroids(string $path, VzdAddressKeys $keys): array
    {
        $headers = $this->reader->headers($path);
        $rows = $this->reader->rows($path);

        $nameIndex = $this->reader->column($headers, 'NOSAUKUMS');
        $latIndex = $this->reader->column($headers, 'DD_N');
        $lonIndex = $this->reader->column($headers, 'DD_E');
        $centroids = [];

        foreach ($rows as $row) {
            $name = $this->normalizer->normalize($row[$nameIndex] ?? '');
            $coordinates = $this->coordinates($row[$latIndex] ?? null, $row[$lonIndex] ?? null);

            if ($name === '' || !$keys->hasPlace($name) || $coordinates === null) {
                continue;
            }

            $centroids[$name] ??= $coordinates;
        }

        return $centroids;
    }

    private function postal(string $value): ?string
    {
        $postal = (string) preg_replace('/^LV\s*[-–—]?\s*/iu', '', trim($value));

        return $postal === '' ? null : $postal;
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private function coordinates(mixed $lat, mixed $lon): ?array
    {
        if (!is_numeric($lat) || !is_numeric($lon)) {
            return null;
        }

        return [(float) $lat, (float) $lon];
    }
}
