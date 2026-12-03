<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Dbal;

use App\Domain\Address\Address;
use App\Domain\Address\AddressRepository;
use App\Infrastructure\Persistence\Dbal\Mapper\RowMapper;
use Doctrine\DBAL\Connection;

final readonly class DbalAddressRepository implements AddressRepository
{
    /**
     * @param RowMapper<Address> $mapper
     */
    public function __construct(
        private Connection $connection,
        private RowMapper $mapper,
    ) {
    }

    public function findByNormalizedAddress(string $normalizedAddress): ?Address
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM addresses WHERE normalized_address = ?',
            [$normalizedAddress],
        );

        return $row === false ? null : $this->mapper->map($row);
    }

    /**
     * @return list<Address>
     */
    public function findAll(): array
    {
        $rows = $this->connection->fetchAllAssociative('SELECT * FROM addresses ORDER BY id');
        $addresses = [];

        foreach ($rows as $row) {
            $addresses[] = $this->mapper->map($row);
        }

        return $addresses;
    }

    public function save(Address $address): Address
    {
        $row = $this->mapper->toRow($address);

        if ($address->id === null) {
            $this->connection->insert('addresses', $row);

            return $address->withId((int) $this->connection->lastInsertId());
        }

        $this->connection->update('addresses', $row, ['id' => $address->id]);

        return $address;
    }
}
