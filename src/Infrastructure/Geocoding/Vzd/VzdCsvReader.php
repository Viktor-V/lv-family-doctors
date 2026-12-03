<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Vzd;

use Generator;
use RuntimeException;

final readonly class VzdCsvReader
{
    /**
     * @return list<string>
     */
    public function headers(string $path): array
    {
        $handle = $this->open($path);

        try {
            $headers = fgetcsv($handle, null, ',', '"', '');

            if ($headers === false) {
                throw new RuntimeException('The geocoding source file is empty.');
            }

            $headers = array_values(array_map(
                static fn (?string $header): string => trim((string) $header),
                $headers,
            ));
            $headers[0] = (string) preg_replace('/^\x{FEFF}/u', '', $headers[0]);

            return $headers;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return Generator<int, array<int, string|null>>
     */
    public function rows(string $path): Generator
    {
        $handle = $this->open($path);

        try {
            fgetcsv($handle, null, ',', '"', '');

            while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
                yield $row;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param list<string> $headers
     */
    public function column(array $headers, string $name): int
    {
        $index = array_search($name, $headers, true);

        if (!\is_int($index)) {
            throw new RuntimeException(\sprintf('Missing geocoding source column: %s', $name));
        }

        return $index;
    }

    /**
     * @return resource
     */
    private function open(string $path): mixed
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException(\sprintf('Unable to read geocoding source: %s', $path));
        }

        return $handle;
    }
}
