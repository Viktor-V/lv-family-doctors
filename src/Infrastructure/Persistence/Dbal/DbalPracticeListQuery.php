<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Application\Practice\PracticeGroup;
use App\Application\Practice\PracticeListItem;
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

    public function find(int $id): ?PracticeListItem
    {
        $row = $this->connection->fetchAssociative(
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
                    p.practice_hours,
                    p.reception_hours,
                    a.raw_address,
                    a.lat,
                    a.lon,
                    v.source_key
                FROM practices p
                JOIN addresses a ON a.id = p.address_id
                JOIN import_version v ON v.id = p.version_id AND v.status = ?
                WHERE p.id = ?
                LIMIT 1
                SQL,
            [ImportVersionStatus::Active->value, $id],
        );

        return $row === false ? null : $this->mapper->map($row);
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
                    p.practice_hours,
                    p.reception_hours,
                    a.raw_address,
                    a.lat,
                    a.lon,
                    v.source_key
                FROM practices p
                JOIN addresses a ON a.id = p.address_id
                JOIN import_version v ON v.id = p.version_id AND v.status = ?
                ORDER BY v.source_key, p.doctor_name, p.id
                SQL,
            [ImportVersionStatus::Active->value],
        );

        /** @var array<string, array<string, array{title: string, subtitle: ?string, practices: list<PracticeListItem>}>> $grouped */
        $grouped = [];

        foreach ($rows as $row) {
            $practice = $this->mapper->map($row);
            $title = $this->settlements->title($practice->address, $practice->territory);
            $subtitle = $this->settlements->subtitle($practice->region, $practice->address, $practice->territory);
            $key = $title."\0".($subtitle ?? '');

            $grouped[$practice->region->value][$key] ??= [
                'title' => $title,
                'subtitle' => $subtitle,
                'practices' => [],
            ];
            $grouped[$practice->region->value][$key]['practices'][] = $practice;
        }

        $regions = [];

        foreach (Region::cases() as $region) {
            $items = $grouped[$region->value] ?? [];

            if ($items === []) {
                continue;
            }

            $groups = [];
            $count = 0;

            foreach ($items as $item) {
                $groups[] = new PracticeGroup($item['title'], $item['subtitle'], $item['practices']);
                $count += \count($item['practices']);
            }

            usort($groups, static function (PracticeGroup $a, PracticeGroup $b): int {
                $byTitle = strnatcasecmp($a->title, $b->title);

                return $byTitle !== 0
                    ? $byTitle
                    : strnatcasecmp((string) $a->subtitle, (string) $b->subtitle);
            });

            $regions[] = new RegionPractices($region, $groups, $count);
        }

        return $regions;
    }
}
