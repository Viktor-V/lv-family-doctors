<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Application\Practice\MapAddress;
use App\Application\Practice\MapPractice;
use App\Application\Practice\MapPracticeQuery;
use Doctrine\DBAL\Connection;

final readonly class DbalMapPracticeQuery implements MapPracticeQuery
{
    use DbalRowMapping;

    public function __construct(private Connection $connection)
    {
    }

    /**
     * @return list<MapAddress>
     */
    public function getAddresses(): array
    {
        $rows = $this->connection->fetchAllAssociative(<<<'SQL'
            SELECT
                p.id,
                p.doctor_name,
                p.phones,
                p.emails,
                a.id AS address_id,
                a.raw_address,
                a.lat,
                a.lon,
                a.geocode_precision
            FROM practices p
            JOIN import_version v ON v.id = p.version_id AND v.status = 'active'
            JOIN addresses a ON a.id = p.address_id
            WHERE a.lat IS NOT NULL AND a.lon IS NOT NULL
            ORDER BY a.id, p.doctor_name
            SQL);

        $groups = [];

        foreach ($rows as $row) {
            $addressId = $this->int($row['address_id']);
            $phones = $this->stringList($row['phones'] ?? null);
            $emails = $this->stringList($row['emails'] ?? null);

            $groups[$addressId] ??= [
                'id' => $addressId,
                'address' => $this->string($row['raw_address']),
                'lat' => (float) $this->nullableFloat($row['lat']),
                'lon' => (float) $this->nullableFloat($row['lon']),
                'precision' => $this->nullableString($row['geocode_precision'] ?? null),
                'practices' => [],
            ];
            $groups[$addressId]['practices'][] = new MapPractice(
                $this->int($row['id']),
                $this->string($row['doctor_name']),
                $phones[0] ?? null,
                $emails[0] ?? null,
            );
        }

        $addresses = [];

        foreach ($groups as $group) {
            $addresses[] = new MapAddress(
                $group['id'],
                $group['address'],
                $group['lat'],
                $group['lon'],
                $group['practices'],
                $group['precision'],
            );
        }

        return $addresses;
    }
}
