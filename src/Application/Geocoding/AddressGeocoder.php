<?php

declare(strict_types=1);

namespace App\Application\Geocoding;

use App\Domain\Address\Address;

interface AddressGeocoder
{
    /**
     * @param list<Address> $addresses
     */
    public function prepare(array $addresses, bool $refresh = false): void;

    public function geocode(Address $address): ?GeocodeResult;
}
