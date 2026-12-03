<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Vzd;

use App\Application\Geocoding\AddressGeocoder;
use App\Application\Geocoding\GeocodeResult;
use App\Domain\Address\Address;
use RuntimeException;

final class VzdAddressGeocoder implements AddressGeocoder
{
    private bool $prepared = false;

    public function __construct(
        private readonly VzdSourceDownloader $sources,
        private readonly VzdAddressIndex $index,
    ) {
    }

    public function prepare(array $addresses, bool $refresh = false): void
    {
        $this->sources->ensure($refresh);
        $this->index->load($addresses);
        $this->prepared = true;
    }

    public function geocode(Address $address): ?GeocodeResult
    {
        if (!$this->prepared) {
            throw new RuntimeException('The VZD geocoder has not been prepared.');
        }

        return $this->index->find($address);
    }
}
