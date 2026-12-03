<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Geocoding;

use App\Infrastructure\Geocoding\AddressNormalizer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AddressNormalizerTest extends TestCase
{
    private AddressNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new AddressNormalizer();
    }

    #[Test]
    public function itNormalizesLatvianAddresses(): void
    {
        self::assertSame(
            'bruņinieku iela 5,rīga',
            $this->normalizer->normalize('Bruņinieku iela 5, Rīga, LV-1001'),
        );
        self::assertSame(
            'staburadze,sermīte,laidu pag.,kuldīgas nov.',
            $this->normalizer->normalize('„Staburadze”, Sermīte, Laidu pagasts, Kuldīgas novads, LV–3330'),
        );
        self::assertSame(
            '18. novembra iela 19,daugavpils',
            $this->normalizer->normalize('18.novembra iela 19, Daugavpils, LV-5401'),
        );
        self::assertSame(
            'raiņa bulvāris 13,preiļi',
            $this->normalizer->normalize('Raiņa bulvāris iela 13, Preiļi, LV-5301'),
        );
    }

    #[Test]
    public function itBuildsAddressVariants(): void
    {
        self::assertContains(
            'bruņinieku iela 5,rīga',
            $this->normalizer->variants('Bruņinieku iela 5 k-23, Rīga, LV-1001'),
        );
        self::assertContains(
            'bruņinieku iela 5,rīga',
            $this->normalizer->variants('Bruņinieku 5, Rīga, LV-1001'),
        );
    }

    #[Test]
    public function itExtractsStreetAndHouseNumber(): void
    {
        self::assertSame('bruņinieku', $this->normalizer->streetBase('Bruņinieku iela 5 k-23, Rīga'));
        self::assertSame('5', $this->normalizer->houseNumber('Bruņinieku iela 5 k-23, Rīga'));
        self::assertSame('68', $this->normalizer->houseNumber('Brīvības iela 68-9, Rīga'));
        self::assertSame('41', $this->normalizer->houseNumber('18.novembra iela 41, Rēzekne'));
    }

    #[Test]
    public function itExtractsPlacesAndPostalCode(): void
    {
        self::assertSame(
            ['sermīte', 'laidu pag.', 'laidu', 'kuldīgas nov.', 'kuldīgas'],
            $this->normalizer->placeParts('„Staburadze”, Sermīte, Laidu pagasts, Kuldīgas novads, LV–3330'),
        );
        self::assertSame('1001', $this->normalizer->postal('Bruņinieku iela 5, Rīga, LV-1001'));
        self::assertNull($this->normalizer->postal('Bruņinieku iela 5, Rīga'));
    }

    #[Test]
    public function itFoldsDiacritics(): void
    {
        self::assertSame(
            $this->normalizer->fold('Melīdas iela 10, Rīga'),
            $this->normalizer->fold('Melidas iela 10, Riga'),
        );
    }
}
