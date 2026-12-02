<?php

declare(strict_types=1);

namespace App\Domain\Address;

interface AddressRepository
{
    public function findByNormalizedAddress(string $normalizedAddress): ?Address;

    public function save(Address $address): Address;
}
