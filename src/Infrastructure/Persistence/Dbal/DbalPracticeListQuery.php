<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Application\Practice\PracticeGroup;
use App\Application\Practice\PracticeListQuery;
use App\Application\Practice\RegionPractices;
use App\Application\Practice\SettlementResolver;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Region;
use App\Infrastructure\Persistence\Dbal\Mapper\PracticeListItemRowMapper;
use Doctrine\DBAL\Connection;

final readonly class DbalPracticeListQuery implements PracticeListQuery
{
    public function __construct(
        private Connection $connection,
        private PracticeListItemRowMapper $mapper,
        private SettlementResolver $settlements,
    ) {
    }

    /**
     * @return list<RegionPractices>
     */
    public function getRegions(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT
                    p.id,
                    p.doctor_name,
                    p.specialty,
                    p.institution_name,
                    p.territory,
                    p.phones,
                    p.emails,
                    p.patients_total,
                    p.patients_children,
                    p.reception_hours,
                    a.raw_address,
                    v.source_key
                FROM practices p
                JOIN addresses a ON a.id = p.address_id
                JOIN import_version v ON v.id = p.version_id AND v.status = ?
                ORDER BY v.source_key, p.doctor_name, p.id
                SQL,
            [ImportVersionStatus::Active->value],
        );

        /** @var array<string, array<string, list<\App\Application\Practice\PracticeListItem>>> $grouped */
        $grouped = [];

        foreach ($rows as $row) {
            $practice = $this->mapper->map($row);
            $label = $this->settlements->label($practice->region, $practice->address, $practice->territory);
            $grouped[$practice->region->value][$label][] = $practice;
        }

        $regions = [];

        foreach (Region::cases() as $region) {
            $items = $grouped[$region->value] ?? [];

            if ($items === []) {
                continue;
            }

            $groups = [];
            $count = 0;

            foreach ($items as $label => $practices) {
                $groups[] = new PracticeGroup($label, $practices);
                $count += \count($practices);
            }

            usort($groups, static fn (PracticeGroup $a, PracticeGroup $b): int => strnatcasecmp($a->label, $b->label));

            $regions[] = new RegionPractices($region, $groups, $count);
        }

        return $regions;
    }
}
