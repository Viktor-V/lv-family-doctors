<?php

declare(strict_types=1);

namespace App\Domain\Address;

interface AddressRepository
{
    public function findByNormalizedAddress(string $normalizedAddress): ?Address;

    /**
     * @return list<Address>
     */
    public function findAll(): array;

    public function save(Address $address): Address;
}
