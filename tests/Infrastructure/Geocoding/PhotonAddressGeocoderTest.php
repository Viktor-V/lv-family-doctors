<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Geocoding;

use App\Domain\Address\Address;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Region;
use App\Infrastructure\Geocoding\AddressNormalizer;
use App\Infrastructure\Geocoding\Photon\PhotonAddressGeocoder;
use App\Infrastructure\Geocoding\Photon\PhotonClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class PhotonAddressGeocoderTest extends TestCase
{
    #[Test]
    public function itAcceptsAHouseLevelResult(): void
    {
        $geocoder = $this->geocoder([
            'street' => 'Brīvības iela',
            'housenumber' => '68',
            'name' => null,
            'city' => 'Rīga',
            'postcode' => 'LV-1011',
            'countrycode' => 'LV',
        ]);

        $result = $geocoder->geocode($this->address('Brīvības iela 68-9, Rīga, LV-1011'));

        self::assertNotNull($result);
        self::assertSame(GeocodePrecision::House, $result->precision);
        self::assertSame('photon', $result->provider);
        self::assertSame(56.9573, $result->lat);
    }

    #[Test]
    public function itDowngradesAWrongStreetToTheLocality(): void
    {
        $geocoder = $this->geocoder([
            'street' => 'Baznīcas iela',
            'housenumber' => '7',
            'name' => null,
            'city' => 'Skaistkalne',
            'postcode' => 'LV-3924',
            'countrycode' => 'LV',
        ]);

        $result = $geocoder->geocode($this->address('Slimnīcas iela 7, Skaistkalne, Skaistkalnes pagasts, Bauskas novads, LV-3924'));

        self::assertNotNull($result);
        self::assertSame(GeocodePrecision::Locality, $result->precision);
    }

    #[Test]
    public function itRejectsResultsFromAnotherCountry(): void
    {
        $geocoder = $this->geocoder([
            'street' => 'Brīvības iela',
            'housenumber' => '68',
            'name' => null,
            'city' => 'Rīga',
            'postcode' => 'LV-1011',
            'countrycode' => 'DE',
        ]);

        self::assertNull($geocoder->geocode($this->address('Brīvības iela 68-9, Rīga, LV-1011')));
    }

    #[Test]
    public function itReturnsNullWhenNothingIsFound(): void
    {
        $client = new MockHttpClient(new MockResponse('{"features":[]}'));
        $geocoder = new PhotonAddressGeocoder(new PhotonClient($client, 'https://photon.test', 0), new AddressNormalizer());

        self::assertNull($geocoder->geocode($this->address('Nezināma iela 1, Rīga, LV-1001')));
    }

    /**
     * @param array<string, string|null> $properties
     */
    private function geocoder(array $properties): PhotonAddressGeocoder
    {
        $payload = [
            'features' => [[
                'geometry' => ['coordinates' => [24.1234, 56.9573]],
                'properties' => $properties,
            ]],
        ];
        $client = new MockHttpClient(new MockResponse((string) json_encode($payload)));

        return new PhotonAddressGeocoder(new PhotonClient($client, 'https://photon.test', 0), new AddressNormalizer());
    }

    private function address(string $rawAddress): Address
    {
        return new Address(
            1,
            $rawAddress,
            $rawAddress,
            Region::Riga,
            null,
            null,
            GeocodeStatus::Pending,
            null,
            null,
            null,
        );
    }
}
