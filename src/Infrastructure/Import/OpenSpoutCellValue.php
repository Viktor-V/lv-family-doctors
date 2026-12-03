<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use DateTimeInterface;
use OpenSpout\Common\Entity\Comment\TextRun;

final class OpenSpoutCellValue
{
    private function __construct()
    {
    }

    public static function convert(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (\is_string($value)) {
            return $value;
        }

        if (\is_int($value)) {
            return (string) $value;
        }

        if (\is_float($value)) {
            return (string) $value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (\is_array($value)) {
            return self::textRuns($value);
        }

        return '';
    }

    /**
     * @param array<array-key, mixed> $runs
     */
    private static function textRuns(array $runs): string
    {
        $text = '';

        foreach ($runs as $run) {
            if ($run instanceof TextRun) {
                $text .= $run->text;
            }
        }

        return $text;
    }
}
