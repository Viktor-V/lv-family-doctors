<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Photon;

use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class PhotonClient
{
    public function __construct(
        private HttpClientInterface $client,
        private string $endpoint,
        private int $delayMicroseconds = 1000000,
    ) {
    }

    public function search(string $address): ?PhotonPlace
    {
        for ($attempt = 1; $attempt <= 3; ++$attempt) {
            try {
                $place = $this->requestOnce($address);
                $this->wait($attempt);

                return $place;
            } catch (RetryableGeocoderException|TransportExceptionInterface) {
                $this->wait($attempt);
            }
        }

        return null;
    }

    private function requestOnce(string $address): ?PhotonPlace
    {
        $response = $this->client->request('GET', $this->endpoint, [
            'timeout' => 20,
            'query' => ['q' => $address, 'limit' => 1],
            'headers' => ['User-Agent' => 'lv-family-doctors-geocode/1.0'],
        ]);

        $statusCode = $response->getStatusCode();

        if ($statusCode === 429 || $statusCode >= 500) {
            throw new RetryableGeocoderException();
        }

        if ($statusCode !== 200) {
            return null;
        }

        try {
            $payload = $response->toArray(false);
        } catch (DecodingExceptionInterface) {
            return null;
        }

        $features = $payload['features'] ?? null;

        if (!\is_array($features) || $features === []) {
            return null;
        }

        $feature = $features[0];

        return \is_array($feature) ? $this->place($feature) : null;
    }

    /**
     * @param array<mixed> $feature
     */
    private function place(array $feature): ?PhotonPlace
    {
        $properties = $feature['properties'] ?? null;
        $geometry = $feature['geometry'] ?? null;

        if (!\is_array($properties) || !\is_array($geometry)) {
            return null;
        }

        $coordinates = $geometry['coordinates'] ?? null;

        if (!\is_array($coordinates) || !isset($coordinates[0], $coordinates[1])
            || !is_numeric($coordinates[0]) || !is_numeric($coordinates[1])) {
            return null;
        }

        return new PhotonPlace(
            (float) $coordinates[1],
            (float) $coordinates[0],
            $this->string($properties, 'street'),
            $this->string($properties, 'housenumber'),
            $this->string($properties, 'name'),
            $this->string($properties, 'city'),
            $this->string($properties, 'locality'),
            $this->string($properties, 'district'),
            $this->string($properties, 'county'),
            strtoupper($this->string($properties, 'countrycode') ?? ''),
            $this->string($properties, 'type'),
            $this->string($properties, 'osm_value'),
        );
    }

    /**
     * @param array<mixed> $properties
     */
    private function string(array $properties, string $key): ?string
    {
        $value = $properties[$key] ?? null;

        return \is_string($value) && $value !== '' ? $value : null;
    }

    private function wait(int $attempt): void
    {
        if ($this->delayMicroseconds > 0) {
            usleep($this->delayMicroseconds * $attempt);
        }
    }
}
