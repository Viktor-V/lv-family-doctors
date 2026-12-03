<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Geocoding;

use App\Domain\Address\Address;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Region;
use App\Infrastructure\Geocoding\AddressNormalizer;
use App\Infrastructure\Geocoding\Vzd\VzdAddressIndex;
use App\Infrastructure\Geocoding\Vzd\VzdAddressLoader;
use App\Infrastructure\Geocoding\Vzd\VzdCsvReader;
use App\Tests\Support\TemporaryDirectory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class VzdAddressIndexTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TemporaryDirectory::create('vzd-index-');
        $this->writeCsv($this->directory.'/aw_eka.csv', [
            ['KODS', 'TIPS_CD', 'STATUSS', 'APSTIPR', 'APST_PAK', 'VKUR_CD', 'VKUR_TIPS', 'NOSAUKUMS', 'SORT_NOS', 'ATRIB', 'PNOD_CD', 'DAT_SAK', 'DAT_MOD', 'DAT_BEIG', 'FOR_BUILD', 'PLAN_ADR', 'STD', 'KOORD_X', 'KOORD_Y', 'DD_N', 'DD_E'],
            ['1', '108', 'EKS', 'Y', '252', '1', '107', '2', '0002', 'LV-5401', '1', '', '', '', 'N', 'N', 'Viestura iela 2, Daugavpils, LV-5401', '', '', '55.87', '26.52'],
            ['2', '108', 'EKS', 'Y', '252', '1', '107', '5', '0005', 'LV-1001', '1', '', '', '', 'N', 'N', 'Bruņinieku iela 5 k-1, Rīga, LV-1001', '', '', '56.95', '24.12'],
            ['3', '108', 'DEL', 'Y', '252', '1', '107', '5', '0005', 'LV-1001', '1', '', '', '', 'N', 'N', 'Bruņinieku iela 5, Rīga, LV-1001', '', '', '1.0', '2.0'],
        ]);
        $this->writeCsv($this->directory.'/centroids.csv', [
            ['KODS', 'TIPS_CD', 'NOSAUKUMS', 'VKUR_CD', 'VKUR_TIPS', 'STD', 'KOORD_X', 'KOORD_Y', 'DD_N', 'DD_E'],
            ['1', '106', 'Rīga', '1', '105', 'Rīga, Rīgas nov.', '', '', '56.949', '24.105'],
        ]);
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->directory);
    }

    #[Test]
    public function itMatchesExactSecondaryAndLocalityCoordinates(): void
    {
        $normalizer = new AddressNormalizer();
        $loader = new VzdAddressLoader($normalizer, new VzdCsvReader());
        $index = new VzdAddressIndex($normalizer, $loader, $this->directory.'/aw_eka.csv', $this->directory.'/centroids.csv');

        $exact = $this->address(1, 'Viestura iela 2, Daugavpils, LV-5401');
        $secondary = $this->address(2, 'Bruņinieku iela 5 k-23, Rīga, LV-1001');
        $locality = $this->address(3, 'Nezināma iela 1, Rīga, LV-1001');
        $unknown = $this->address(4, 'Nezināma iela 1, Liepāja, LV-3401');

        $index->load([$exact, $secondary, $locality, $unknown]);

        $exactResult = $index->find($exact);
        self::assertNotNull($exactResult);
        self::assertSame(GeocodePrecision::House, $exactResult->precision);
        self::assertSame(55.87, $exactResult->lat);

        $secondaryResult = $index->find($secondary);
        self::assertNotNull($secondaryResult);
        self::assertSame(GeocodePrecision::House, $secondaryResult->precision);
        self::assertSame(56.95, $secondaryResult->lat);

        $localityResult = $index->find($locality);
        self::assertNotNull($localityResult);
        self::assertSame(GeocodePrecision::Locality, $localityResult->precision);
        self::assertSame(56.949, $localityResult->lat);

        self::assertNull($index->find($unknown));
    }

    private function address(int $id, string $rawAddress): Address
    {
        return new Address(
            $id,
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

    /**
     * @param list<list<string>> $rows
     */
    private function writeCsv(string $path, array $rows): void
    {
        $handle = fopen($path, 'w');
        self::assertIsResource($handle);

        foreach ($rows as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }

        fclose($handle);
    }
}
