<?php

declare(strict_types=1);

namespace App\Domain\Practice;

final readonly class Practice
{
    /**
     * @param list<string> $phones
     * @param array<string, string|null> $practiceHours
     * @param array<string, string|null> $receptionHours
     * @param array<string, mixed> $rawData
     */
    public function __construct(
        public ?int $id,
        public int $versionId,
        public ?int $addressId,
        public string $doctorName,
        public ?string $specialty,
        public ?string $institutionCode,
        public ?string $institutionName,
        public array $phones,
        public ?string $email,
        public ?string $territory,
        public ?int $patientsTotal,
        public ?int $patientsChildren,
        public array $practiceHours,
        public array $receptionHours,
        public array $rawData = [],
    ) {
        if (trim($doctorName) === '') {
            throw new \InvalidArgumentException('The doctor name must not be empty.');
        }

        if ($patientsTotal !== null && $patientsTotal < 0) {
            throw new \InvalidArgumentException('The total patient count must not be negative.');
        }

        if ($patientsChildren !== null && $patientsChildren < 0) {
            throw new \InvalidArgumentException('The child patient count must not be negative.');
        }
    }

    public function hasPatientCounts(): bool
    {
        return $this->patientsTotal !== null;
    }
}
