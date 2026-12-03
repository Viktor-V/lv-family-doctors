<?php

declare(strict_types=1);

namespace App\Application\Import;

final readonly class DoctorRow
{
    /**
     * @param array<string, ?string> $practiceHours
     * @param array<string, ?string> $receptionHours
     * @param array{row: int, values: array<string, string>} $rawData
     */
    public function __construct(
        public int $rowNumber,
        public string $doctorName,
        public ?string $institutionCode,
        public ?string $institutionName,
        public ?string $specialty,
        public ?string $address,
        public ?string $phones,
        public ?string $emails,
        public ?string $territory,
        public ?string $patients,
        public array $practiceHours,
        public array $receptionHours,
        public array $rawData,
    ) {
    }
}
