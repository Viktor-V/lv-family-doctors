<?php

declare(strict_types=1);

namespace App\Application\Practice;

use App\Domain\Region;

final readonly class PracticeListItem
{
    /**
     * @param list<string> $phones
     * @param list<string> $emails
     * @param array<string, string|null> $receptionHours
     */
    public function __construct(
        public int $id,
        public Region $region,
        public string $doctorName,
        public ?string $specialty,
        public ?string $institutionName,
        public string $address,
        public ?string $territory,
        public array $phones,
        public array $emails,
        public ?int $patientsTotal,
        public ?int $patientsChildren,
        public array $receptionHours,
    ) {
    }
}
