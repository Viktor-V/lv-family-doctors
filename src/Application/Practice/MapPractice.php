<?php

declare(strict_types=1);

namespace App\Application\Practice;

final readonly class MapPractice
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $phone,
        public ?string $email,
    ) {
    }
}
