<?php

declare(strict_types=1);

namespace App\Tests\Application\Practice;

use App\Application\Practice\MapAddress;
use App\Application\Practice\MapGeoJson;
use App\Application\Practice\MapPractice;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MapGeoJsonTest extends TestCase
{
    #[Test]
    public function itBuildsGeoJsonFromAddresses(): void
    {
        $address = new MapAddress(
            1,
            'Viestura iela 2, Daugavpils, LV-5401',
            55.87,
            26.52,
            [
                new MapPractice(783, 'Aleksejs Jefremkins', '22115559', 'doctor@example.com'),
            ],
            'locality',
        );

        $data = new MapGeoJson()->featureCollection([$address]);

        self::assertSame('FeatureCollection', $data['type']);
        self::assertCount(1, $data['features']);

        /** @var array{type: string, geometry: array{coordinates: array{float, float}}, properties: array{address: string, approximate: bool, practices: list<array{id: int, name: string, phone: string, email: string}>}} $feature */
        $feature = $data['features'][0];

        self::assertSame([26.52, 55.87], $feature['geometry']['coordinates']);
        self::assertSame('Viestura iela 2, Daugavpils, LV-5401', $feature['properties']['address']);
        self::assertTrue($feature['properties']['approximate']);
        self::assertSame([
            [
                'id' => 783,
                'name' => 'Aleksejs Jefremkins',
                'phone' => '22115559',
                'email' => 'doctor@example.com',
            ],
        ], $feature['properties']['practices']);
    }

    #[Test]
    public function itBuildsAnEmptyFeatureCollection(): void
    {
        self::assertSame(
            ['type' => 'FeatureCollection', 'features' => []],
            new MapGeoJson()->featureCollection([]),
        );
    }
}
