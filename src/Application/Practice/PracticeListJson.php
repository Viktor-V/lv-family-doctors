<?php

declare(strict_types=1);

namespace App\Application\Practice;

final readonly class PracticeListJson
{
    /**
     * @param list<RegionPractices> $regions
     *
     * @return array{regions: list<array<string, mixed>>}
     */
    public function encode(array $regions): array
    {
        $data = [];

        foreach ($regions as $region) {
            $groups = [];

            foreach ($region->groups as $group) {
                $practices = [];

                foreach ($group->practices as $practice) {
                    $practices[] = $this->practice($practice);
                }

                $groups[] = [
                    'title' => $group->title,
                    'subtitle' => $group->subtitle,
                    'practices' => $practices,
                ];
            }

            $data[] = [
                'key' => $region->region->value,
                'count' => $region->count,
                'groups' => $groups,
            ];
        }

        return ['regions' => $data];
    }

    /**
     * @return array<string, mixed>
     */
    private function practice(PracticeListItem $practice): array
    {
        return [
            'id' => $practice->id,
            'name' => $practice->doctorName,
            'specialty' => $practice->specialty,
            'specialtyKey' => $practice->specialtyKey,
            'institution' => $practice->hasDuplicateInstitutionName() ? null : $practice->institutionName,
            'address' => $practice->address,
            'territory' => $practice->territory,
            'phones' => $practice->phones,
            'emails' => $practice->emails,
            'patientsTotal' => $practice->patientsTotal,
            'patientsChildren' => $practice->patientsChildren,
            'practiceHours' => $practice->practiceHours,
            'receptionHours' => $practice->receptionHours,
        ];
    }
}
