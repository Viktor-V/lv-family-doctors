<?php

declare(strict_types=1);

namespace App\Application\Practice;

final readonly class SpecialtyResolver
{
    public function key(?string $specialty): ?string
    {
        $value = mb_strtolower(trim((string) $specialty));

        if ($value === '') {
            return null;
        }

        if (str_contains($value, 'ģimenes') || str_contains($value, 'family')) {
            return 'family';
        }

        if (str_contains($value, 'pediatr')) {
            return 'pediatrician';
        }

        if (str_contains($value, 'internist')) {
            return 'internist';
        }

        return null;
    }
}
