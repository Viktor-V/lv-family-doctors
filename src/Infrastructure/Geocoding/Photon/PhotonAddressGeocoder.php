<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Photon;

use App\Application\Geocoding\AddressGeocoder;
use App\Application\Geocoding\GeocodeResult;
use App\Domain\Address\Address;
use App\Domain\Address\GeocodePrecision;
use App\Infrastructure\Geocoding\AddressNormalizer;

final readonly class PhotonAddressGeocoder implements AddressGeocoder
{
    public function __construct(
        private PhotonClient $client,
        private AddressNormalizer $normalizer,
    ) {
    }

    public function prepare(array $addresses, bool $refresh = false): void
    {
    }

    public function geocode(Address $address): ?GeocodeResult
    {
        $place = $this->client->search($address->rawAddress);

        if (!$place instanceof PhotonPlace) {
            return null;
        }

        if ($place->countryCode !== '' && $place->countryCode !== 'LV') {
            return null;
        }

        $precision = $this->precision($address, $place);

        if (!$precision instanceof GeocodePrecision) {
            return null;
        }

        return new GeocodeResult($place->lat, $place->lon, $precision, 'photon');
    }

    private function precision(Address $address, PhotonPlace $place): ?GeocodePrecision
    {
        if ($this->streetMatches($address, $place)) {
            return $this->houseMatches($address, $place)
                ? GeocodePrecision::House
                : GeocodePrecision::Street;
        }

        if ($this->nameMatches($address, $place)) {
            return GeocodePrecision::House;
        }

        return $this->settlementMatches($address, $place) ? GeocodePrecision::Locality : null;
    }

    private function streetMatches(Address $address, PhotonPlace $place): bool
    {
        $expected = $this->normalizer->streetBase($address->rawAddress);
        $street = $place->street ?? (\in_array($place->type, ['street', 'road'], true) ? $place->name : null);
        $actual = $this->normalizer->streetBase((string) $street);

        return $expected !== null && $actual !== null && $this->similar($expected, $actual);
    }

    private function houseMatches(Address $address, PhotonPlace $place): bool
    {
        $expected = $this->normalizer->houseNumber($address->rawAddress);
        $actual = $this->normalizer->houseNumber((string) $place->housenumber);

        return $expected !== null && $actual !== null && $this->sameNumber($expected, $actual);
    }

    private function nameMatches(Address $address, PhotonPlace $place): bool
    {
        if (\in_array($place->type, ['street', 'district', 'city', 'county'], true)
            || \in_array($place->osmValue, ['bus_stop', 'village', 'town', 'locality', 'administrative', 'city_district', 'road', 'street', 'path', 'track'], true)) {
            return false;
        }

        $expected = $this->expectedName($address->rawAddress);
        $actual = $this->normalizer->fold((string) $place->name);

        if ($expected === null || $actual === '') {
            return false;
        }

        return str_contains($actual, $expected) || str_contains($expected, $actual);
    }

    private function settlementMatches(Address $address, PhotonPlace $place): bool
    {
        $places = array_map($this->normalizer->fold(...), $this->normalizer->placeParts($address->rawAddress));
        $values = [$place->city, $place->locality, $place->district, $place->county, $place->name];

        return array_any($values, fn (?string $value): bool => $value !== null && \in_array($this->normalizer->fold($value), $places, true));
    }

    private function expectedName(string $address): ?string
    {
        $firstPart = $this->normalizer->firstParts($address)[0] ?? '';
        $name = trim((string) preg_replace('/\s+\d+[a-z]?(?:[-\/]\d+[a-z]?)*$/u', '', $firstPart));
        $folded = $this->normalizer->fold($name);

        return mb_strlen($folded) >= 4 ? $folded : null;
    }

    private function similar(string $left, string $right): bool
    {
        $left = $this->normalizer->fold($left);
        $right = $this->normalizer->fold($right);

        if ($left === $right) {
            return true;
        }

        $leftTokens = explode(' ', $left);
        $rightTokens = explode(' ', $right);

        if (end($leftTokens) === end($rightTokens)) {
            return true;
        }

        return levenshtein($left, $right) <= 1;
    }

    private function sameNumber(string $left, string $right): bool
    {
        preg_match_all('/\d+/', $left, $leftMatches);
        preg_match_all('/\d+/', $right, $rightMatches);

        return array_intersect($leftMatches[0], $rightMatches[0]) !== [];
    }
}
