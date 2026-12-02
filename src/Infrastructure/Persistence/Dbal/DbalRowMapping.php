<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use DateTimeImmutable;
use UnexpectedValueException;

trait DbalRowMapping
{
    private function formatDate(DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    private function string(mixed $value): string
    {
        return \is_string($value) ? $value : throw new UnexpectedValueException('Expected a database string value.');
    }

    private function nullableString(mixed $value): ?string
    {
        return $value === null ? null : $this->string($value);
    }

    private function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : throw new UnexpectedValueException('Expected a database integer value.');
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null ? null : $this->int($value);
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        return is_numeric($value) ? (float) $value : throw new UnexpectedValueException('Expected a database float value.');
    }

    private function nullableDateTime(mixed $value): ?DateTimeImmutable
    {
        $date = $this->nullableString($value);

        return $date === null ? null : new DateTimeImmutable($date);
    }

    private function encodeJson(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return json_decode($this->string($value), true, 512, \JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        $decoded = $this->decodeJson($value);

        if (!\is_array($decoded)) {
            return [];
        }

        $result = [];

        foreach ($decoded as $item) {
            if (!\is_string($item)) {
                return [];
            }

            $result[] = $item;
        }

        return $result;
    }

    /**
     * @return array<string, string|null>
     */
    private function nullableStringMap(mixed $value): array
    {
        $decoded = $this->decodeJson($value);

        if (!\is_array($decoded)) {
            return [];
        }

        $result = [];

        foreach ($decoded as $key => $item) {
            if (!\is_string($key) || ($item !== null && !\is_string($item))) {
                return [];
            }

            $result[$key] = $item;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(mixed $value): array
    {
        $decoded = $this->decodeJson($value);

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
