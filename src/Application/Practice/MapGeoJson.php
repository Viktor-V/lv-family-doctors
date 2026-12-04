<?php

declare(strict_types=1);

namespace App\Application\Practice;

final readonly class MapGeoJson
{
    /**
     * @param list<MapAddress> $addresses
     *
     * @return array{type: string, features: list<array<string, mixed>>}
     */
    public function featureCollection(array $addresses): array
    {
        $features = [];

        foreach ($addresses as $address) {
            $practices = [];

            foreach ($address->practices as $practice) {
                $practices[] = [
                    'id' => $practice->id,
                    'name' => $practice->name,
                    'phone' => $practice->phone,
                    'email' => $practice->email,
                ];
            }

            $features[] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [$address->lon, $address->lat],
                ],
                'properties' => [
                    'address' => $address->address,
                    'approximate' => $address->precision === 'locality',
                    'practices' => $practices,
                ],
            ];
        }

        return ['type' => 'FeatureCollection', 'features' => $features];
    }
}
