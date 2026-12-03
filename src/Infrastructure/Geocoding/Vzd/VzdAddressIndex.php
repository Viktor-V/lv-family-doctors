<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Vzd;

use App\Application\Geocoding\GeocodeResult;
use App\Domain\Address\Address;
use App\Domain\Address\GeocodePrecision;
use App\Infrastructure\Geocoding\AddressNormalizer;
use RuntimeException;

final class VzdAddressIndex
{
    private bool $loaded = false;

    /**
     * @var array<string, array{0: float, 1: float}>
     */
    private array $exact = [];

    /**
     * @var array<string, array{0: float, 1: float}>
     */
    private array $secondary = [];

    /**
     * @var array<string, array{0: float, 1: float}>
     */
    private array $centroids = [];

    public function __construct(
        private readonly AddressNormalizer $normalizer,
        private readonly VzdAddressLoader $loader,
        private readonly string $addressPath,
        private readonly string $centroidsPath,
    ) {
    }

    /**
     * @param list<Address> $addresses
     */
    public function load(array $addresses): void
    {
        if ($this->loaded) {
            return;
        }

        $keys = VzdAddressKeys::fromAddresses($this->normalizer, $addresses);
        $data = $this->loader->load($this->addressPath, $this->centroidsPath, $keys);
        $this->exact = $data->exact;
        $this->secondary = $data->secondary;
        $this->centroids = $data->centroids;
        $this->loaded = true;
    }

    public function find(Address $address): ?GeocodeResult
    {
        if (!$this->loaded) {
            throw new RuntimeException('The VZD address index has not been loaded.');
        }

        return $this->findExact($address)
            ?? $this->findSecondary($address)
            ?? $this->findCentroid($address);
    }

    private function findExact(Address $address): ?GeocodeResult
    {
        foreach ($this->normalizer->variants($address->rawAddress) as $variant) {
            if (isset($this->exact[$variant])) {
                return $this->result($this->exact[$variant], GeocodePrecision::House);
            }
        }

        return null;
    }

    private function findSecondary(Address $address): ?GeocodeResult
    {
        $postal = $this->normalizer->postal($address->rawAddress);

        if ($postal === null) {
            return null;
        }

        foreach ($this->normalizer->firstParts($address->rawAddress) as $firstPart) {
            $key = $postal."\0".$firstPart;

            if (isset($this->secondary[$key])) {
                return $this->result($this->secondary[$key], GeocodePrecision::House);
            }
        }

        return null;
    }

    private function findCentroid(Address $address): ?GeocodeResult
    {
        foreach ($this->normalizer->placeParts($address->rawAddress) as $place) {
            if (isset($this->centroids[$place])) {
                return $this->result($this->centroids[$place], GeocodePrecision::Locality);
            }
        }

        return null;
    }

    /**
     * @param array{0: float, 1: float} $coordinates
     */
    private function result(array $coordinates, GeocodePrecision $precision): GeocodeResult
    {
        return new GeocodeResult($coordinates[0], $coordinates[1], $precision, 'vzd');
    }
}
