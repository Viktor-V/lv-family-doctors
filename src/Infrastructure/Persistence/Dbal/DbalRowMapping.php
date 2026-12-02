<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

trait DbalRowMapping
{
    private function formatDate(\DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    private function string(mixed $value): string
    {
        return \is_string($value) ? $value : throw new \UnexpectedValueException('Expected a database string value.');
    }

    private function nullableString(mixed $value): ?string
    {
        return $value === null ? null : $this->string($value);
    }

    private function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : throw new \UnexpectedValueException('Expected a database integer value.');
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        return is_numeric($value) ? (float) $value : throw new \UnexpectedValueException('Expected a database float value.');
    }

    private function nullableDateTime(mixed $value): ?\DateTimeImmutable
    {
        $date = $this->nullableString($value);

        return $date === null ? null : new \DateTimeImmutable($date);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = json_decode($this->string($value), true, 512, \JSON_THROW_ON_ERROR);

        if (!\is_array($decoded)) {
            return [];
        }

        $result = [];

        foreach ($decoded as $key => $item) {
            if (!\is_string($key)) {
                return [];
            }

            $result[$key] = $item;
        }

        return $result;
    }
}
