<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Vzd;

use App\Domain\Address\Address;
use App\Infrastructure\Geocoding\AddressNormalizer;

final readonly class VzdAddressKeys
{
    /**
     * @param array<string, true> $full
     * @param array<string, true> $secondary
     * @param array<string, true> $postalCodes
     * @param array<string, true> $places
     */
    private function __construct(
        public array $full,
        public array $secondary,
        public array $postalCodes,
        public array $places,
    ) {
    }

    /**
     * @param list<Address> $addresses
     */
    public static function fromAddresses(AddressNormalizer $normalizer, array $addresses): self
    {
        $full = [];
        $secondary = [];
        $postalCodes = [];
        $places = [];

        foreach ($addresses as $address) {
            self::addAddress($normalizer, $address, $full, $secondary, $postalCodes, $places);
        }

        return new self($full, $secondary, $postalCodes, $places);
    }

    /**
     * @param array<string, true> $full
     * @param array<string, true> $secondary
     * @param array<string, true> $postalCodes
     * @param array<string, true> $places
     */
    private static function addAddress(
        AddressNormalizer $normalizer,
        Address $address,
        array &$full,
        array &$secondary,
        array &$postalCodes,
        array &$places,
    ): void {
        $rawAddress = $address->rawAddress;

        foreach ($normalizer->variants($rawAddress) as $variant) {
            $full[$variant] = true;
        }

        $postal = $normalizer->postal($rawAddress);

        if ($postal !== null) {
            $postalCodes[$postal] = true;
            self::addSecondary($normalizer, $rawAddress, $postal, $secondary);
        }

        foreach ($normalizer->placeParts($rawAddress) as $place) {
            $places[$place] = true;
        }
    }

    /**
     * @param array<string, true> $secondary
     */
    private static function addSecondary(
        AddressNormalizer $normalizer,
        string $rawAddress,
        string $postal,
        array &$secondary,
    ): void {
        foreach ($normalizer->firstParts($rawAddress) as $firstPart) {
            $secondary[$postal."\0".$firstPart] = true;
        }
    }

    public function hasFull(string $key): bool
    {
        return isset($this->full[$key]);
    }

    public function hasSecondary(string $postal, string $firstPart): bool
    {
        return isset($this->secondary[$postal."\0".$firstPart]);
    }

    public function hasPostal(string $postal): bool
    {
        return isset($this->postalCodes[$postal]);
    }

    public function hasPlace(string $place): bool
    {
        return isset($this->places[$place]);
    }
}
