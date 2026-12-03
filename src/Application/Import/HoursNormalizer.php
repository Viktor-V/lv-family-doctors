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

        $ranges = $this->parseRanges($value);

        if ($ranges !== null) {
            return implode('; ', $ranges);
        }

        return $this->normalizeInsideText($value);
    }

    /**
     * @return list<string>|null
     */
    private function parseRanges(string $value): ?array
    {
        $matches = [];

        if (preg_match_all('/\d{1,2}(?:[.:]\d{2})?\s*[–—−-]\s*\d{1,2}(?:[.:]\d{2})?/u', $value, $matches) === 0) {
            return null;
        }

        $rest = preg_replace('/\d{1,2}(?:[.:]\d{2})?\s*[–—−-]\s*\d{1,2}(?:[.:]\d{2})?/u', '', $value);

        if ($rest === null || preg_match('/^[\s;,]*$/u', $rest) !== 1) {
            return null;
        }

        $ranges = [];

        foreach ($matches[0] as $match) {
            $range = $this->range(trim($match));

            if ($range === null) {
                return null;
            }

            $ranges[] = $range;
        }

        return $ranges;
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
        $result = preg_replace_callback(
            '/(?<!\d)(\d{1,2})(?:[.:](\d{2}))?\s*[–—−-]\s*(\d{1,2})(?:[.:](\d{2}))?(?!\d)/u',
            fn (array $matches): string => $this->time((int) $matches[1], $this->minutes($matches[2]))
                .'–'
                .$this->time((int) $matches[3], $this->minutes($matches[4] ?? '')),
            $value,
        ) ?? $value;

        return preg_replace('/(\d{2}:\d{2}–\d{2}:\d{2})(\*{0,2})[\s,;]+(?=\d{1,2}:\d{2}–)/u', '$1$2; ', $result) ?? $result;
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
