<?php

declare(strict_types=1);

namespace App\Application\Import;

final readonly class HoursNormalizer
{
    /**
     * @var list<string>
     */
    public const array DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public function normalize(string $value): ?string
    {
        $value = $this->clean($value);

        if ($value === '' || preg_match('/^[–—−_-]+$/u', $value) === 1) {
            return null;
        }

        if (preg_match('/^\d+\.\s*prakses vieta$/iu', $value) === 1) {
            return null;
        }

        $parts = array_map(trim(...), explode(';', $value));
        $ranges = [];

        foreach ($parts as $part) {
            $range = $this->range($part);

            if ($range === null) {
                return $this->normalizeInsideText($value);
            }

            $ranges[] = $range;
        }

        return implode('; ', $ranges);
    }

    /**
     * @param array<string, ?string> $values
     *
     * @return array<string, string|null>
     */
    public function schedule(array $values): array
    {
        $schedule = [];

        foreach (self::DAYS as $day) {
            $schedule[$day] = $this->normalize((string) ($values[$day] ?? ''));
        }

        return $schedule;
    }

    private function range(string $value): ?string
    {
        if (preg_match('/^(\d{1,2})(?:[.:](\d{2}))?\s*[–—−-]\s*(\d{1,2})(?:[.:](\d{2}))?$/u', $value, $matches) !== 1) {
            return null;
        }

        return $this->time((int) $matches[1], $this->minutes($matches[2]))
            .'–'
            .$this->time((int) $matches[3], $this->minutes($matches[4] ?? ''));
    }

    private function normalizeInsideText(string $value): string
    {
        return preg_replace_callback(
            '/(?<!\d)(\d{1,2})(?:[.:](\d{2}))?\s*[–—−-]\s*(\d{1,2})(?:[.:](\d{2}))?(?!\d)/u',
            fn (array $matches): string => $this->time((int) $matches[1], $this->minutes($matches[2]))
                .'–'
                .$this->time((int) $matches[3], $this->minutes($matches[4] ?? '')),
            $value,
        ) ?? $value;
    }

    private function minutes(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    private function time(int $hour, ?string $minutes): string
    {
        return \sprintf('%02d:%s', $hour, $minutes ?? '00');
    }

    private function clean(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $value)) ?? $value);
    }
}
