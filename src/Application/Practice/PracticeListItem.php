<?php

declare(strict_types=1);

namespace App\Application\Practice;

use App\Domain\Region;

final readonly class PracticeListItem
{
    /**
     * @param list<string> $phones
     * @param list<string> $emails
     * @param array<string, string|null> $practiceHours
     * @param array<string, string|null> $receptionHours
     */
    public function __construct(
        public int $id,
        public Region $region,
        public string $doctorName,
        public ?string $specialty,
        public ?string $specialtyKey,
        public ?string $institutionName,
        public string $address,
        public ?string $territory,
        public array $phones,
        public array $emails,
        public ?int $patientsTotal,
        public ?int $patientsChildren,
        public array $practiceHours,
        public array $receptionHours,
        public ?float $lat = null,
        public ?float $lon = null,
    ) {
    }

    public function hasPracticeHours(): bool
    {
        return $this->hasHours($this->practiceHours);
    }

    public function hasReceptionHours(): bool
    {
        return $this->hasHours($this->receptionHours);
    }

    /**
     * @param array<string, string|null> $hours
     */
    private function hasHours(array $hours): bool
    {
        return array_any($hours, static fn (?string $value): bool => $value !== null);
    }

    public function hasDuplicateInstitutionName(): bool
    {
        if ($this->institutionName === null || trim($this->institutionName) === '') {
            return false;
        }

        $tokens = preg_split('/\s+/u', mb_strtolower(trim($this->doctorName)), -1, \PREG_SPLIT_NO_EMPTY);

        if ($tokens === false || $tokens === []) {
            return false;
        }

        $institution = mb_strtolower($this->institutionName);

        return array_all($tokens, static fn (string $token): bool => str_contains($institution, $token));
    }
}
