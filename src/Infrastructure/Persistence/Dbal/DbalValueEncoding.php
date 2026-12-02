<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

trait DbalValueEncoding
{
    private function formatDate(\DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    private function encodeJson(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);
    }
}
